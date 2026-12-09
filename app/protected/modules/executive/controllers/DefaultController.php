<?php

namespace humhub\modules\executive\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\chat\models\SupportTicket;
use humhub\modules\crm\models\Customer;
use humhub\modules\crm\Module as CrmModule;
use humhub\modules\finance\components\TutuApiClient;
use humhub\modules\finance\models\Transaction;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;
use yii\db\Query;
use yii\web\HttpException;
use yii\web\Response;

class DefaultController extends Controller
{
    public $access = ControllerAccess::class;
    public $subLayout = '@executive/views/_layout';

    protected function getAccessRules()
    {
        return [
            [
                'login' => ['index', 'tutu-save', 'tutu-sync-users', 'tutu-sync-admin', 'tutu-sync-all'],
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

    public function actionIndex()
    {
        $month = date('Y-m');
        $tutuConfig = class_exists(TutuApiClient::class) ? TutuApiClient::loadConfig() : ['is_configured' => false, 'admin_snapshot' => []];
        $tutuSnap = is_array($tutuConfig['admin_snapshot'] ?? null) ? $tutuConfig['admin_snapshot'] : [];

        // 1. Finance metrics
        $finMetrics = class_exists(Transaction::class)
            ? Transaction::computeStartupMetrics($month)
            : ['cashBalance' => 0, 'mrr' => 0, 'arr' => 0, 'monthIncome' => 0, 'monthExpense' => 0, 'monthNet' => 0, 'burnRate' => 0, 'runwayMonths' => null];

        // 2. CRM metrics
        $crmStats = [
            'total' => 0,
            'fromTutu' => 0,
            'openDeals' => 0,
            'pipelineValue' => 0.0,
            'wonCount' => 0,
            'wonValue' => 0.0,
            'conversionPct' => 0,
            'overdueFollowups' => 0,
            'stages' => [],
        ];
        if (Yii::$app->hasModule('crm') && class_exists(Customer::class) && Yii::$app->db->getTableSchema('crm_customer', true) !== null) {
            $all = Customer::find()->all();
            $crmStats['total'] = count($all);
            $stageCounts = [];
            foreach (CrmModule::getStages() as $sk => $sm) {
                $stageCounts[$sk] = ['label' => $sm['short'] ?? $sm['label'], 'color' => $sm['color'] ?? '#3d5aff', 'count' => 0];
            }
            foreach ($all as $c) {
                if ($c->source === 'tutu') {
                    $crmStats['fromTutu']++;
                }
                if (isset($stageCounts[$c->stage])) {
                    $stageCounts[$c->stage]['count']++;
                }
                if ($c->stage === CrmModule::STAGE_WON) {
                    $crmStats['wonCount']++;
                    $crmStats['wonValue'] += (float)$c->deal_value;
                } elseif ($c->stage !== CrmModule::STAGE_LOST) {
                    $crmStats['openDeals']++;
                    $crmStats['pipelineValue'] += (float)$c->deal_value;
                }
                if ($c->isFollowupOverdue()) {
                    $crmStats['overdueFollowups']++;
                }
            }
            $crmStats['conversionPct'] = $crmStats['total'] > 0 ? (int)round(($crmStats['wonCount'] / $crmStats['total']) * 100) : 0;
            $crmStats['stages'] = array_values($stageCounts);
        }

        // 3. System Admin & Operations (HumHub Users, Spaces, Tasks, Support, LMS)
        $adminStats = [
            'usersActive' => (int)User::find()->where(['status' => User::STATUS_ENABLED])->count(),
            'usersNew30d' => (int)User::find()->where(['>=', 'created_at', date('Y-m-d H:i:s', strtotime('-30 days'))])->count(),
            'spacesActive' => (int)Space::find()->where(['status' => Space::STATUS_ENABLED])->count(),
            'tasksOpen' => 0,
            'tasksDone' => 0,
            'tasksOverdue' => 0,
            'supportOpen' => 0,
            'lmsCourses' => 0,
            'lmsEnrollments' => 0,
        ];

        if (Yii::$app->db->getTableSchema('task', true) !== null) {
            try {
                $adminStats['tasksOpen'] = (int)(new Query())->from('task')->where(['!=', 'status', 'done'])->count();
                $adminStats['tasksDone'] = (int)(new Query())->from('task')->where(['status' => 'done'])->count();
                $adminStats['tasksOverdue'] = (int)(new Query())->from('task')
                    ->where(['!=', 'status', 'done'])
                    ->andWhere(['<', 'due_at', time()])
                    ->andWhere(['>', 'due_at', 0])
                    ->count();
            } catch (\Throwable $e) {
            }
        }
        if (class_exists(SupportTicket::class) && SupportTicket::tableExists()) {
            $adminStats['supportOpen'] = (int)SupportTicket::getOpenCount();
        }
        if (Yii::$app->db->getTableSchema('lms_course', true) !== null) {
            $adminStats['lmsCourses'] = (int)(new Query())->from('lms_course')->where(['status' => 'published'])->count();
            if (Yii::$app->db->getTableSchema('lms_enrollment', true) !== null) {
                $adminStats['lmsEnrollments'] = (int)(new Query())->from('lms_enrollment')->count();
            }
        }

        // 4. Strategic Recommendations Engine
        $insights = [];
        if (empty($tutuConfig['is_configured'])) {
            $insights[] = [
                'tone' => 'info',
                'icon' => 'fa-plug',
                'title' => 'Conecte a API do Tutu',
                'text' => 'Vincule sua API do Tutu acima para importar usuários direto no CRM e acompanhar KPIs do Admin em tempo real.',
            ];
        }
        if ($finMetrics['runwayMonths'] !== null && (float)$finMetrics['runwayMonths'] < 6.0) {
            $insights[] = [
                'tone' => 'danger',
                'icon' => 'fa-exclamation-triangle',
                'title' => 'Atenção ao Runway (' . number_format((float)$finMetrics['runwayMonths'], 1, ',', '.') . ' meses)',
                'text' => 'O caixa atual cobre menos de 6 meses no ritmo atual de queima. Revise despesas ou acelere o funil de vendas.',
            ];
        }
        if ($crmStats['overdueFollowups'] > 0) {
            $insights[] = [
                'tone' => 'warn',
                'icon' => 'fa-clock-o',
                'title' => $crmStats['overdueFollowups'] . ' follow-up(s) atrasado(s) no CRM',
                'text' => 'Priorize o contato com leads em aberto para aumentar a conversão do pipeline comercial.',
            ];
        }
        if ($adminStats['supportOpen'] > 0) {
            $insights[] = [
                'tone' => 'warn',
                'icon' => 'fa-life-ring',
                'title' => $adminStats['supportOpen'] . ' atendimento(s) aguardando Suporte Humano',
                'text' => 'Há clientes na fila de Suporte Humano no Chat aguardando resposta da equipe.',
            ];
        }
        if ($adminStats['tasksOverdue'] > 0) {
            $insights[] = [
                'tone' => 'warn',
                'icon' => 'fa-check-square-o',
                'title' => $adminStats['tasksOverdue'] . ' tarefa(s) vencida(s) na operação',
                'text' => 'Revise os quadros Kanban em Tarefas para destravar entregas críticas da equipe.',
            ];
        }
        if (empty($insights)) {
            $insights[] = [
                'tone' => 'ok',
                'icon' => 'fa-check-circle',
                'title' => 'Operação saudável e sob controle',
                'text' => 'Sem alertas críticos de caixa, follow-ups atrasados ou fila de suporte pendente no momento.',
            ];
        }

        $this->view->setPageTitle('Painel Estratégico — Startup OS');

        return $this->render('index', [
            'tutuConfig' => $tutuConfig,
            'tutuSnap' => $tutuSnap,
            'finMetrics' => $finMetrics,
            'crmStats' => $crmStats,
            'adminStats' => $adminStats,
            'insights' => $insights,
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
        $usersEp = '/' . ltrim(trim((string)$this->request->post('users_endpoint', '/api/admin/users')), '/');
        $adminEp = '/' . ltrim(trim((string)$this->request->post('admin_endpoint', '/api/admin/metrics')), '/');
        $txEp = '/' . ltrim(trim((string)$this->request->post('endpoint', '/api/transactions')), '/');
        $authMode = (string)$this->request->post('auth_mode', 'bearer') === 'x-api-key' ? 'x-api-key' : 'bearer';
        $plainToken = trim((string)$this->request->post('token', ''));
        $verifySsl = !empty($this->request->post('verify_ssl')) ? '1' : '0';

        TutuApiClient::saveSetting('tutu_api_url', $apiUrl);
        TutuApiClient::saveSetting('tutu_users_endpoint', $usersEp);
        TutuApiClient::saveSetting('tutu_admin_metrics_endpoint', $adminEp);
        TutuApiClient::saveSetting('tutu_transactions_endpoint', $txEp);
        TutuApiClient::saveSetting('tutu_auth_mode', $authMode);
        TutuApiClient::saveSetting('tutu_verify_ssl', $verifySsl);
        if ($plainToken !== '') {
            TutuApiClient::saveSetting('tutu_api_token_enc', TutuApiClient::encryptToken($plainToken));
        }

        return ['ok' => true, 'message' => 'Integração Tutu (CRM + Admin + Financeiro) salva!'];
    }

    public function actionTutuSyncUsers()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }
        return TutuApiClient::syncUsersToCrm((int)Yii::$app->user->id);
    }

    public function actionTutuSyncAdmin()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }
        return TutuApiClient::syncAdminMetrics();
    }

    public function actionTutuSyncAll()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }
        $uid = (int)Yii::$app->user->id;
        $uRes = TutuApiClient::syncUsersToCrm($uid);
        $aRes = TutuApiClient::syncAdminMetrics();
        $fRes = TutuApiClient::syncNow($uid, date('Y-m'));

        $ok = !empty($uRes['ok']) || !empty($aRes['ok']) || !empty($fRes['ok']);
        $parts = array_filter([
            $uRes['message'] ?? '',
            $aRes['message'] ?? '',
            $fRes['message'] ?? '',
        ]);

        return [
            'ok' => $ok,
            'message' => implode(' | ', $parts),
        ];
    }

    /**
     * Public webhook accepting real-time Tutu users (for CRM) and/or Tutu Admin metrics.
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

        $payload = json_decode((string)$this->request->getRawBody(), true);
        if (!is_array($payload)) {
            return ['ok' => false, 'error' => 'Payload JSON inválido.'];
        }

        $result = ['ok' => true, 'users_imported' => 0, 'users_updated' => 0, 'metrics_updated' => false];

        $users = [];
        if (isset($payload['users']) && is_array($payload['users'])) {
            $users = $payload['users'];
        } elseif (isset($payload['usuarios']) && is_array($payload['usuarios'])) {
            $users = $payload['usuarios'];
        } elseif (isset($payload['user']) && is_array($payload['user'])) {
            $users = [$payload['user']];
        }

        if (!empty($users)) {
            $uRes = TutuApiClient::upsertUsersToCrm($users, 1);
            $result['users_imported'] = $uRes['imported'];
            $result['users_updated'] = $uRes['updated'];
            TutuApiClient::saveSetting('tutu_users_sync_at', (string)time());
            TutuApiClient::saveSetting('tutu_users_sync_status', sprintf('Webhook: %d novo(s), %d atualizado(s).', $uRes['imported'], $uRes['updated']));
        }

        $metricsPayload = null;
        if (isset($payload['metrics']) && is_array($payload['metrics'])) {
            $metricsPayload = $payload['metrics'];
        } elseif (isset($payload['admin_metrics']) && is_array($payload['admin_metrics'])) {
            $metricsPayload = $payload['admin_metrics'];
        } elseif (isset($payload['total_users']) || isset($payload['active_users']) || isset($payload['paying_users'])) {
            $metricsPayload = $payload;
        }

        if ($metricsPayload !== null) {
            $snap = TutuApiClient::normalizeAdminMetrics($metricsPayload);
            TutuApiClient::saveAdminSnapshot($snap);
            TutuApiClient::saveSetting('tutu_admin_sync_at', (string)time());
            $result['metrics_updated'] = true;
        }

        return $result;
    }
}
