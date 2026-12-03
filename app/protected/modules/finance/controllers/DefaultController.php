<?php

namespace humhub\modules\finance\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\crm\models\Customer;
use humhub\modules\finance\components\TutuApiClient;
use humhub\modules\finance\models\Transaction;
use Yii;
use yii\web\HttpException;
use yii\web\Response;

class DefaultController extends Controller
{
    public $subLayout = '@finance/views/_layout';

    public $access = ControllerAccess::class;

    protected function getAccessRules()
    {
        return [
            [
                'login' => ['index', 'save', 'toggle-status', 'delete', 'set-initial-cash', 'export-csv', 'tutu-save', 'tutu-test', 'tutu-sync'],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if ($action->id === 'tutu-webhook') {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionIndex($month = '', $type = '', $status = '', $q = '')
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string)$month) ? (string)$month : date('Y-m');
        $type = in_array((string)$type, [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE], true) ? (string)$type : '';
        $status = in_array((string)$status, [Transaction::STATUS_PAID, Transaction::STATUS_PENDING], true) ? (string)$status : '';
        $q = trim((string)$q);

        $metrics = Transaction::computeStartupMetrics($month);

        $monthStart = $month . '-01';
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        $query = Transaction::find()
            ->where(['between', 'due_date', $monthStart, $monthEnd])
            ->orderBy(['due_date' => SORT_DESC, 'id' => SORT_DESC]);

        if ($type !== '') {
            $query->andWhere(['type' => $type]);
        }
        if ($status !== '') {
            $query->andWhere(['status' => $status]);
        }
        if ($q !== '') {
            $query->andWhere(['or', ['like', 'title', $q], ['like', 'category', $q], ['like', 'notes', $q]]);
        }

        $transactions = Transaction::tableExists() ? $query->all() : [];

        $crmCustomers = [];
        $crmMap = [];
        if (Yii::$app->hasModule('crm') && class_exists(Customer::class)) {
            try {
                $crmCustomers = Customer::find()->orderBy(['name' => SORT_ASC])->limit(200)->all();
                foreach ($crmCustomers as $c) {
                    $crmMap[(int)$c->id] = $c;
                }
            } catch (\Throwable $e) {
            }
        }

        $this->view->setPageTitle('Financeiro & Métricas');

        return $this->render('index', [
            'month' => $month,
            'type' => $type,
            'status' => $status,
            'q' => $q,
            'metrics' => $metrics,
            'transactions' => $transactions,
            'crmCustomers' => $crmCustomers,
            'crmMap' => $crmMap,
            'categories' => Transaction::categoriesByType(),
            'tutuConfig' => TutuApiClient::loadConfig(),
        ]);
    }

    public function actionSave()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }

        $id = (int)$this->request->post('id', 0);
        $tx = $id > 0 ? Transaction::findOne($id) : new Transaction();
        if ($tx === null) {
            return ['ok' => false, 'error' => 'Lançamento não encontrado.'];
        }

        $tx->type = (string)$this->request->post('type', Transaction::TYPE_INCOME);
        $tx->title = trim((string)$this->request->post('title', ''));
        $tx->category = trim((string)$this->request->post('category', 'Outros'));
        $tx->amount_cents = Transaction::parseBrlToCents((string)$this->request->post('amount', '0'));
        $tx->status = (string)$this->request->post('status', Transaction::STATUS_PAID);
        $tx->due_date = trim((string)$this->request->post('due_date', date('Y-m-d')));
        $tx->is_recurring = !empty($this->request->post('is_recurring')) ? 1 : 0;
        $crmId = (int)$this->request->post('crm_customer_id', 0);
        $tx->crm_customer_id = $crmId > 0 ? $crmId : null;
        $tx->notes = trim((string)$this->request->post('notes', '')) ?: null;
        if ($tx->isNewRecord) {
            $tx->created_by = (int)Yii::$app->user->id;
        }

        if (!$tx->save()) {
            $firstErr = '';
            foreach ($tx->getErrors() as $errs) {
                $firstErr = (string)($errs[0] ?? '');
                break;
            }
            return ['ok' => false, 'error' => $firstErr ?: 'Verifique os campos do lançamento.'];
        }

        return [
            'ok' => true,
            'id' => (int)$tx->id,
            'message' => $id > 0 ? 'Lançamento atualizado!' : 'Lançamento registrado com sucesso!',
        ];
    }

    public function actionToggleStatus()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $id = (int)$this->request->post('id', 0);
        $tx = Transaction::findOne($id);
        if ($tx === null) {
            return ['ok' => false, 'error' => 'Lançamento não encontrado.'];
        }

        $tx->status = $tx->status === Transaction::STATUS_PAID
            ? Transaction::STATUS_PENDING
            : Transaction::STATUS_PAID;
        $tx->save(false);

        return ['ok' => true, 'status' => $tx->status];
    }

    public function actionDelete()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $id = (int)$this->request->post('id', 0);
        $tx = Transaction::findOne($id);
        if ($tx === null) {
            return ['ok' => false, 'error' => 'Lançamento não encontrado.'];
        }
        $tx->delete();
        return ['ok' => true];
    }

    public function actionSetInitialCash()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $cents = Transaction::parseBrlToCents((string)$this->request->post('amount', '0'));
        Transaction::setInitialCashCents($cents);
        return ['ok' => true, 'message' => 'Saldo inicial em caixa atualizado!'];
    }

    public function actionExportCsv($month = '')
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string)$month) ? (string)$month : date('Y-m');
        $monthStart = $month . '-01';
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        $rows = Transaction::find()
            ->where(['between', 'due_date', $monthStart, $monthEnd])
            ->orderBy(['due_date' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $out = fopen('php://temp', 'r+');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['Data', 'Tipo', 'Título', 'Categoria', 'Valor (R$)', 'Status', 'Recorrente (MRR)', 'Observações'], ';');
        foreach ($rows as $r) {
            fputcsv($out, [
                $r->due_date,
                $r->type === Transaction::TYPE_INCOME ? 'Receita' : 'Despesa',
                $r->title,
                $r->category,
                number_format($r->amount_cents / 100, 2, ',', '.'),
                $r->status === Transaction::STATUS_PAID ? 'Pago/Recebido' : 'Pendente',
                $r->is_recurring ? 'Sim' : 'Não',
                (string)$r->notes,
            ], ';');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return Yii::$app->response->sendContentAsFile($csv, "financeiro-{$month}.csv", [
            'mimeType' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function actionTutuSave()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }

        $apiUrl = rtrim(trim((string)$this->request->post('api_url', '')), '/');
        if ($apiUrl !== '' && !preg_match('#^https?://#i', $apiUrl)) {
            $apiUrl = 'https://' . $apiUrl;
        }
        $endpoint = '/' . ltrim(trim((string)$this->request->post('endpoint', '/api/transactions')), '/');
        $authMode = (string)$this->request->post('auth_mode', 'bearer') === 'x-api-key' ? 'x-api-key' : 'bearer';
        $plainToken = trim((string)$this->request->post('token', ''));
        $verifySsl = !empty($this->request->post('verify_ssl')) ? '1' : '0';

        TutuApiClient::saveSetting('tutu_api_url', $apiUrl);
        TutuApiClient::saveSetting('tutu_transactions_endpoint', $endpoint);
        TutuApiClient::saveSetting('tutu_auth_mode', $authMode);
        TutuApiClient::saveSetting('tutu_verify_ssl', $verifySsl);
        if ($plainToken !== '') {
            TutuApiClient::saveSetting('tutu_api_token_enc', TutuApiClient::encryptToken($plainToken));
        }

        return ['ok' => true, 'message' => 'Configuração da API do Tutu salva com segurança!'];
    }

    public function actionTutuTest()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }

        $cfg = TutuApiClient::loadConfig();
        $apiUrl = trim((string)$this->request->post('api_url', $cfg['api_url']));
        if ($apiUrl !== '' && !preg_match('#^https?://#i', $apiUrl)) {
            $apiUrl = 'https://' . $apiUrl;
        }
        $endpoint = trim((string)$this->request->post('endpoint', $cfg['endpoint']));
        $authMode = (string)$this->request->post('auth_mode', $cfg['auth_mode']);
        $token = trim((string)$this->request->post('token', ''));
        if ($token === '') {
            $token = (string)$cfg['token'];
        }
        $verifySsl = $this->request->post('verify_ssl') !== null
            ? !empty($this->request->post('verify_ssl'))
            : (bool)$cfg['verify_ssl'];

        return TutuApiClient::testConnection($apiUrl, $endpoint, $authMode, $token, $verifySsl);
    }

    public function actionTutuSync()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }
        $month = trim((string)$this->request->post('month', ''));
        return TutuApiClient::syncNow((int)Yii::$app->user->id, $month !== '' ? $month : null);
    }

    /**
     * Public webhook receiver for real-time push from Tutu Finance API.
     * Authenticated via `?token=<secret>` or header `X-Tutu-Token: <secret>`.
     */
    public function actionTutuWebhook()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Webhook exige POST.');
        }

        $cfg = TutuApiClient::loadConfig();
        $expected = (string)($cfg['webhook_secret'] ?? '');
        $provided = (string)($this->request->get('token') ?: $this->request->headers->get('X-Tutu-Token', ''));

        if ($expected === '' || !hash_equals($expected, $provided)) {
            throw new HttpException(401, 'Token de webhook Tutu inválido.');
        }

        $raw = (string)$this->request->getRawBody();
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'error' => 'Payload JSON inválido.'];
        }

        $items = TutuApiClient::extractItems($payload);
        $res = TutuApiClient::upsertItems($items, 1);

        TutuApiClient::saveSetting('tutu_last_sync_at', (string)time());
        TutuApiClient::saveSetting('tutu_last_sync_status', sprintf('Webhook: %d novo(s), %d atualizado(s).', $res['imported'], $res['updated']));

        return [
            'ok' => true,
            'imported' => $res['imported'],
            'updated' => $res['updated'],
        ];
    }
}
