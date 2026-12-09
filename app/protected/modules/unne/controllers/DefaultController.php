<?php

namespace humhub\modules\unne\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\crm\models\Customer;
use humhub\modules\unne\components\UnneApiClient;
use humhub\modules\unne\models\UnneConfig;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;

class DefaultController extends Controller
{
    public $subLayout = '@unne/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Método não permitido.');
        }
    }

    private function requireAdmin(): void
    {
        $user = Yii::$app->user->identity;
        if ($user === null || !$user->isSystemAdmin()) {
            throw new ForbiddenHttpException('Apenas administradores podem alterar a conexão do servidor Unne.');
        }
    }

    public function actionIndex($tab = 'whatsapp', $jid = '')
    {
        $user = Yii::$app->user->identity;
        $isAdmin = $user !== null && $user->isSystemAdmin();
        $config = UnneConfig::loadCurrent();
        $client = new UnneApiClient($config);
        $isConfigured = $client->isConfigured();

        $allowedTabs = ['whatsapp', 'inbox', 'dispatch', 'crm', 'config'];
        $activeTab = in_array((string)$tab, $allowedTabs, true) ? (string)$tab : 'whatsapp';
        if (!$isConfigured && $activeTab !== 'config') {
            $activeTab = 'config';
        }

        $waSlots = [];
        $threads = [];
        $activeThread = null;
        $lists = [];
        $agents = [];
        $dispatchStatus = null;
        $apiError = null;
        $crmCount = 0;
        $crmStages = [];

        if (class_exists(Customer::class) && Yii::$app->db->schema->getTableSchema('crm_customer', false) !== null) {
            $crmCount = (int)Customer::find()->count();
            $crmStages = Yii::$app->hasModule('crm') && method_exists(\humhub\modules\crm\Module::class, 'getStages')
                ? \humhub\modules\crm\Module::getStages()
                : [];
        }

        if ($isConfigured) {
            if ($activeTab === 'whatsapp') {
                for ($s = 1; $s <= 3; $s++) {
                    $st = $client->getWhatsappStatus($s);
                    $waSlots[$s] = $st['ok'] ? $st['json'] : ['connected' => false, 'status' => 'offline', 'error' => $st['error']];
                    if (!$st['ok'] && $apiError === null) {
                        $apiError = $st['error'];
                    }
                }
                $ag = $client->getAgents();
                if ($ag['ok']) {
                    $agents = $ag['agents'];
                }
            } elseif ($activeTab === 'inbox') {
                $res = $client->getGroupedThreads();
                if ($res['ok']) {
                    $threads = $res['threads'];
                    if ($jid !== '') {
                        foreach ($threads as $t) {
                            if ($t['jid'] === $jid) {
                                $activeThread = $t;
                                break;
                            }
                        }
                    }
                    if ($activeThread === null && !empty($threads)) {
                        $activeThread = $threads[0];
                    }
                } else {
                    $apiError = $res['error'] ?? 'Erro ao carregar conversas do Unne.';
                }
            } elseif ($activeTab === 'dispatch' || $activeTab === 'crm') {
                $lRes = $client->getLists();
                if ($lRes['ok']) {
                    $lists = $lRes['lists'];
                } else {
                    $apiError = $lRes['error'] ?? 'Erro ao carregar listas do Unne.';
                }
                if ($activeTab === 'dispatch') {
                    $dRes = $client->getMassDispatchStatus('');
                    if ($dRes['ok']) {
                        $dispatchStatus = $dRes['json'];
                    }
                }
            }
        }

        $this->view->setPageTitle('Unne — WhatsApp, CRM & Disparos');

        return $this->render('index', [
            'isAdmin' => $isAdmin,
            'config' => $config,
            'isConfigured' => $isConfigured,
            'activeTab' => $activeTab,
            'waSlots' => $waSlots,
            'threads' => $threads,
            'activeThread' => $activeThread,
            'lists' => $lists,
            'agents' => $agents,
            'dispatchStatus' => $dispatchStatus,
            'apiError' => $apiError,
            'crmCount' => $crmCount,
            'crmStages' => $crmStages,
        ]);
    }

    public function actionConfigSave()
    {
        $this->requirePost();
        $this->requireAdmin();
        $req = Yii::$app->request;

        $config = UnneConfig::loadCurrent() ?? new UnneConfig();
        $config->base_url = trim((string)$req->post('base_url', ''));
        $config->identifier = trim((string)$req->post('identifier', ''));
        $config->verify_ssl = (int)$req->post('verify_ssl', 1) ? 1 : 0;

        $plainPass = (string)$req->post('password', '');
        if ($plainPass !== '') {
            $config->setPassword($plainPass);
        }

        if (!$config->isConfigured()) {
            Yii::$app->session->setFlash('error', 'Informe a URL do Unne, o e-mail/@usuário e a senha.');
            return $this->redirect(['index', 'tab' => 'config']);
        }

        if (!$config->save()) {
            Yii::$app->session->setFlash('error', implode(' ', $config->getFirstErrors()) ?: 'Não foi possível salvar.');
            return $this->redirect(['index', 'tab' => 'config']);
        }

        $client = new UnneApiClient($config);
        $login = $client->login();
        if ($login['ok']) {
            Yii::$app->session->setFlash('success', 'Conectado ao servidor Unne com sucesso!');
            return $this->redirect(['index', 'tab' => 'whatsapp']);
        }

        Yii::$app->session->setFlash('error', 'Configuração salva, mas o login no Unne falhou: ' . ($login['error'] ?? 'Erro de conexão.'));
        return $this->redirect(['index', 'tab' => 'config']);
    }

    public function actionWhatsappStatus($slot = 1)
    {
        $client = new UnneApiClient();
        $res = $client->getWhatsappStatus(max(1, min(3, (int)$slot)));
        return $this->asJson([
            'ok' => $res['ok'],
            'data' => $res['json'],
            'error' => $res['error'] ?? '',
        ]);
    }

    public function actionWhatsappStart()
    {
        $this->requirePost();
        $slot = max(1, min(3, (int)Yii::$app->request->post('slot', 1)));
        $forceNew = (bool)Yii::$app->request->post('force_new', false);
        $client = new UnneApiClient();
        $res = $client->startWhatsapp($slot, $forceNew);
        if (Yii::$app->request->isAjax) {
            return $this->asJson(['ok' => $res['ok'], 'data' => $res['json'], 'error' => $res['error'] ?? '']);
        }
        Yii::$app->session->setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Sessão WhatsApp (Linha {$slot}) iniciada! Aguarde o QR Code." : ($res['error'] ?: 'Erro ao iniciar WhatsApp.'));
        return $this->redirect(['index', 'tab' => 'whatsapp']);
    }

    public function actionWhatsappDisconnect()
    {
        $this->requirePost();
        $slot = max(1, min(3, (int)Yii::$app->request->post('slot', 1)));
        $client = new UnneApiClient();
        $res = $client->disconnectWhatsapp($slot);
        if (Yii::$app->request->isAjax) {
            return $this->asJson(['ok' => $res['ok'], 'data' => $res['json'], 'error' => $res['error'] ?? '']);
        }
        Yii::$app->session->setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Linha {$slot} desconectada." : ($res['error'] ?: 'Erro ao desconectar.'));
        return $this->redirect(['index', 'tab' => 'whatsapp']);
    }

    public function actionMessages()
    {
        $client = new UnneApiClient();
        return $this->asJson($client->getGroupedThreads());
    }

    public function actionSend()
    {
        $this->requirePost();
        $req = Yii::$app->request;
        $to = trim((string)$req->post('to', ''));
        $text = trim((string)$req->post('text', ''));
        $channel = trim((string)$req->post('channel', 'whatsapp')) ?: 'whatsapp';
        $contactName = trim((string)$req->post('contact_name', ''));

        if ($to === '' || $text === '') {
            if ($req->isAjax) {
                return $this->asJson(['ok' => false, 'error' => 'Informe destinatário e mensagem.']);
            }
            Yii::$app->session->setFlash('error', 'Informe destinatário e mensagem.');
            return $this->redirect(['index', 'tab' => 'inbox', 'jid' => $to]);
        }

        $client = new UnneApiClient();
        $res = $client->sendMessage($to, $text, $channel, $contactName);
        if ($req->isAjax) {
            return $this->asJson(['ok' => $res['ok'], 'data' => $res['json'], 'error' => $res['error'] ?? '']);
        }
        Yii::$app->session->setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Mensagem enviada via Unne!' : ($res['error'] ?: 'Erro ao enviar mensagem.'));
        return $this->redirect(['index', 'tab' => 'inbox', 'jid' => $to]);
    }

    /**
     * Imports contacts from Unne into HumHub CRM (crm_customer), deduplicating by phone/email.
     */
    public function actionSyncCrm()
    {
        $this->requirePost();
        if (!class_exists(Customer::class)) {
            Yii::$app->session->setFlash('error', 'Módulo CRM não está ativo.');
            return $this->redirect(['index', 'tab' => 'crm']);
        }

        $listId = (int)Yii::$app->request->post('list_id', 0);
        $client = new UnneApiClient();
        $res = $client->getContacts($listId > 0 ? $listId : null);
        if (!$res['ok']) {
            Yii::$app->session->setFlash('error', 'Erro ao buscar contatos do Unne: ' . ($res['error'] ?: 'Falha de conexão.'));
            return $this->redirect(['index', 'tab' => 'crm']);
        }

        $imported = 0;
        $updated = 0;
        $me = (int)Yii::$app->user->id;

        foreach ($res['contacts'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string)($row['name'] ?? $row['push_name'] ?? ''));
            $phoneRaw = trim((string)($row['phone'] ?? $row['whatsapp'] ?? ''));
            $email = strtolower(trim((string)($row['email'] ?? '')));
            $digits = preg_replace('/\D+/', '', $phoneRaw);
            if ($name === '' && $digits === '' && $email === '') {
                continue;
            }
            if ($name === '') {
                $name = $digits ?: $email;
            }

            $existing = null;
            if ($email !== '') {
                $existing = Customer::find()->where(['email' => $email])->one();
            }
            if ($existing === null && $digits !== '') {
                $existing = Customer::find()->where(['or', ['whatsapp' => $phoneRaw], ['phone' => $phoneRaw], ['whatsapp' => $digits]])->one();
            }

            if ($existing !== null) {
                if (empty($existing->whatsapp) && $phoneRaw !== '') {
                    $existing->whatsapp = $phoneRaw;
                }
                if (empty($existing->email) && $email !== '') {
                    $existing->email = $email;
                }
                $existing->save(false);
                $updated++;
            } else {
                $c = new Customer();
                $c->name = mb_substr($name, 0, 160);
                $c->email = $email !== '' ? mb_substr($email, 0, 160) : null;
                $c->phone = $phoneRaw !== '' ? mb_substr($phoneRaw, 0, 40) : null;
                $c->whatsapp = $phoneRaw !== '' ? mb_substr($phoneRaw, 0, 40) : null;
                $c->source = 'whatsapp';
                $c->stage = 'lead';
                $c->owner_id = $me;
                $c->tags = 'unne';
                if ($c->save()) {
                    $imported++;
                }
            }
        }

        Yii::$app->session->setFlash('success', "Sincronização Unne → CRM concluída: {$imported} novo(s), {$updated} atualizado(s).");
        return $this->redirect(['index', 'tab' => 'crm']);
    }

    /**
     * Pushes HumHub CRM customers (optionally filtered by stage) into an Unne contact list for campaigns.
     */
    public function actionPushCrm()
    {
        $this->requirePost();
        if (!class_exists(Customer::class)) {
            Yii::$app->session->setFlash('error', 'Módulo CRM não está ativo.');
            return $this->redirect(['index', 'tab' => 'crm']);
        }

        $req = Yii::$app->request;
        $listId = (int)$req->post('list_id', 0);
        $newListName = trim((string)$req->post('new_list_name', ''));
        $stage = trim((string)$req->post('stage', ''));

        $client = new UnneApiClient();
        if ($listId <= 0 && $newListName !== '') {
            $cr = $client->createList($newListName);
            if (!$cr['ok']) {
                Yii::$app->session->setFlash('error', 'Erro ao criar lista no Unne: ' . ($cr['error'] ?: 'Falha.'));
                return $this->redirect(['index', 'tab' => 'crm']);
            }
            $listId = (int)($cr['json']['id'] ?? $cr['json']['list']['id'] ?? 0);
        }

        if ($listId <= 0) {
            Yii::$app->session->setFlash('error', 'Selecione uma lista do Unne ou informe o nome de uma nova lista.');
            return $this->redirect(['index', 'tab' => 'crm']);
        }

        $q = Customer::find()->orderBy(['id' => SORT_DESC]);
        if ($stage !== '') {
            $q->andWhere(['stage' => $stage]);
        }
        $customers = $q->limit(1000)->all();

        $payload = [];
        foreach ($customers as $c) {
            $phone = preg_replace('/\D+/', '', (string)($c->whatsapp ?: $c->phone));
            if ($phone === '') {
                continue;
            }
            $payload[] = [
                'name' => (string)$c->name,
                'phone' => $phone,
                'email' => (string)($c->email ?? ''),
                'company' => (string)($c->company ?? ''),
            ];
        }

        if (empty($payload)) {
            Yii::$app->session->setFlash('error', 'Nenhum cliente do CRM com telefone/WhatsApp encontrado nesse filtro.');
            return $this->redirect(['index', 'tab' => 'crm']);
        }

        $push = $client->pushContactsBulk($listId, $payload);
        if (!$push['ok']) {
            Yii::$app->session->setFlash('error', 'Erro ao enviar contatos ao Unne: ' . ($push['error'] ?: 'Falha.'));
        } else {
            Yii::$app->session->setFlash('success', count($payload) . ' contato(s) do CRM enviados para a lista #' . $listId . ' no Unne — prontos para disparo!');
        }
        return $this->redirect(['index', 'tab' => 'dispatch']);
    }

    public function actionDispatchStart()
    {
        $this->requirePost();
        $req = Yii::$app->request;
        $listId = trim((string)$req->post('list_id', ''));
        $messageText = trim((string)$req->post('message_text', ''));
        $channel = trim((string)$req->post('channel', 'whatsapp')) ?: 'whatsapp';

        if ($listId === '' || $messageText === '') {
            Yii::$app->session->setFlash('error', 'Escolha a lista de contatos e escreva a mensagem da campanha.');
            return $this->redirect(['index', 'tab' => 'dispatch']);
        }

        $client = new UnneApiClient();
        $res = $client->startMassDispatch([
            'list_id' => $listId,
            'channel' => $channel,
            'message_text' => $messageText,
            'min_delay' => max(5, (int)$req->post('min_delay', 25)),
            'max_delay' => max(10, (int)$req->post('max_delay', 50)),
            'batch_size' => max(1, (int)$req->post('batch_size', 12)),
            'batch_pause' => max(15, (int)$req->post('batch_pause', 120)),
            'daily_safe_limit' => max(5, (int)$req->post('daily_safe_limit', 35)),
            'default_ddi' => trim((string)$req->post('default_ddi', '55')) ?: '55',
            'simulate_typing' => true,
            'enable_anti_hash' => true,
            'enable_daily_limit' => true,
        ]);

        if ($res['ok']) {
            Yii::$app->session->setFlash('success', 'Campanha de disparo em massa iniciada no motor anti-ban do Unne!');
        } else {
            Yii::$app->session->setFlash('error', 'Falha ao iniciar disparo: ' . ($res['error'] ?: 'Erro desconhecido.'));
        }
        return $this->redirect(['index', 'tab' => 'dispatch']);
    }

    public function actionDispatchStatus($listId = '')
    {
        $client = new UnneApiClient();
        $res = $client->getMassDispatchStatus($listId);
        return $this->asJson(['ok' => $res['ok'], 'data' => $res['json'], 'error' => $res['error'] ?? '']);
    }

    public function actionDispatchControl()
    {
        $this->requirePost();
        $req = Yii::$app->request;
        $action = trim((string)$req->post('action', ''));
        $listId = trim((string)$req->post('list_id', ''));

        $client = new UnneApiClient();
        $res = $client->controlMassDispatch($action, $listId);
        if ($req->isAjax) {
            return $this->asJson(['ok' => $res['ok'], 'data' => $res['json'], 'error' => $res['error'] ?? '']);
        }
        Yii::$app->session->setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Comando enviado à campanha (' . $action . ').' : ($res['error'] ?: 'Erro ao controlar campanha.'));
        return $this->redirect(['index', 'tab' => 'dispatch']);
    }
}
