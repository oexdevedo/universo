<?php

namespace humhub\modules\tutu\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\crm\models\Customer;
use humhub\modules\finance\components\TutuApiClient;
use humhub\modules\finance\models\Transaction;
use humhub\modules\tutu\models\TutuAdminConfig;
use Yii;
use yii\helpers\Url;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Admin-only Tutu Admin Data Dashboard inside HumHub.
 * Pulls live CEO metrics, users, churn risk, errors, and revenue natively
 * from Tutu 2.0's Supabase Edge Function (admin-ceo-api). No iframe.
 * Strictly restricted to HumHub System Administrators.
 */
class DefaultController extends Controller
{
    public const DEFAULT_SUPABASE_API_URL = 'https://ucdcjqvggqvjfkhpumdg.supabase.co/functions/v1/admin-ceo-api';

    public $subLayout = '@tutu/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $user = Yii::$app->user->identity;
        if ($user === null || !$user->isSystemAdmin()) {
            throw new ForbiddenHttpException('A área Tutu Admin é exclusiva para administradores do sistema.');
        }
        return true;
    }

    public function actionIndex()
    {
        $tab = (string)$this->request->get('tab', 'overview');
        if (!in_array($tab, ['overview', 'users', 'transactions', 'settings'], true)) {
            $tab = 'overview';
        }
        $search = trim((string)$this->request->get('q', ''));

        $apiCfg = TutuApiClient::loadConfig();
        $portalCfg = TutuAdminConfig::loadCurrent();
        $suggestedApiUrl = $apiCfg['api_url'] !== '' ? $apiCfg['api_url'] : self::DEFAULT_SUPABASE_API_URL;

        // Auto-sync on dashboard open if configured and stale (> 10 min) or never synced
        if (!empty($apiCfg['api_url']) && !empty($apiCfg['token']) && $tab !== 'settings') {
            $lastSync = (int)($apiCfg['last_sync_at'] ?? 0);
            $cacheKey = 'tutu_auto_sync_throttle_v1';
            if (($lastSync <= 0 || (time() - $lastSync) > 600) && !Yii::$app->cache->get($cacheKey)) {
                Yii::$app->cache->set($cacheKey, time(), 300);
                try {
                    TutuApiClient::syncAdminMetrics();
                    TutuApiClient::syncUsersToCrm((int)Yii::$app->user->id);
                    $apiCfg = TutuApiClient::loadConfig();
                } catch (\Throwable $e) {
                    Yii::warning('Tutu auto-sync failed: ' . $e->getMessage(), 'tutu');
                }
            }
        }

        // Load rich users snapshot from admin-ceo-api /users
        $usersSnap = TutuApiClient::loadUsersSnapshot();
        $richUsers = is_array($usersSnap['items'] ?? null) ? $usersSnap['items'] : [];
        if ($search !== '' && $tab === 'users' && !empty($richUsers)) {
            $needle = mb_strtolower($search);
            $richUsers = array_values(array_filter($richUsers, static function ($u) use ($needle): bool {
                $hay = mb_strtolower(
                    ($u['nome'] ?? '') . ' ' .
                    ($u['email'] ?? '') . ' ' .
                    ($u['telefone'] ?? '') . ' ' .
                    ($u['status'] ?? '') . ' ' .
                    ($u['plano'] ?? '') . ' ' .
                    ($u['motivo_risco'] ?? '')
                );
                return str_contains($hay, $needle);
            }));
        }

        // Load synced Tutu users from CRM (source = 'tutu')
        $tutuUsers = [];
        $totalTutuUsersInCrm = 0;
        if (class_exists(Customer::class) && Yii::$app->db->getTableSchema(Customer::tableName(), true) !== null) {
            $uQuery = Customer::find()->where(['source' => 'tutu']);
            $totalTutuUsersInCrm = (int)(clone $uQuery)->count();
            if ($search !== '' && $tab === 'users') {
                $uQuery->andWhere([
                    'or',
                    ['like', 'name', $search],
                    ['like', 'email', $search],
                    ['like', 'phone', $search],
                    ['like', 'whatsapp', $search],
                    ['like', 'company', $search],
                    ['like', 'tags', $search],
                ]);
            }
            $tutuUsers = $uQuery->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])->limit(200)->all();
        }

        // Load synced Tutu transactions from Finance (source = 'tutu')
        $tutuTransactions = [];
        $totalTutuTxCount = 0;
        $tutuIncomeCents = 0;
        $tutuExpenseCents = 0;
        if (class_exists(Transaction::class) && Yii::$app->db->getTableSchema(Transaction::tableName(), true) !== null) {
            $tQuery = Transaction::find()->where(['source' => 'tutu']);
            $totalTutuTxCount = (int)(clone $tQuery)->count();
            $tutuIncomeCents = (int)((clone $tQuery)->andWhere(['type' => Transaction::TYPE_INCOME])->sum('amount_cents') ?? 0);
            $tutuExpenseCents = (int)((clone $tQuery)->andWhere(['type' => Transaction::TYPE_EXPENSE])->sum('amount_cents') ?? 0);
            if ($search !== '' && $tab === 'transactions') {
                $tQuery->andWhere([
                    'or',
                    ['like', 'title', $search],
                    ['like', 'category', $search],
                    ['like', 'notes', $search],
                ]);
            }
            $tutuTransactions = $tQuery->orderBy(['due_date' => SORT_DESC, 'id' => SORT_DESC])->limit(150)->all();
        }

        $webhookUrl = Url::to(['/finance/default/tutu-webhook'], true);
        $this->view->setPageTitle('Tutu Admin');

        return $this->render('index', [
            'tab' => $tab,
            'search' => $search,
            'apiCfg' => $apiCfg,
            'portalCfg' => $portalCfg,
            'suggestedApiUrl' => $suggestedApiUrl,
            'snapshot' => $apiCfg['admin_snapshot'] ?? [],
            'richUsers' => $richUsers,
            'totalRichUsers' => (int)($usersSnap['paginacao']['total'] ?? count($usersSnap['items'] ?? [])),
            'tutuUsers' => $tutuUsers,
            'totalTutuUsersInCrm' => $totalTutuUsersInCrm,
            'tutuTransactions' => $tutuTransactions,
            'totalTutuTxCount' => $totalTutuTxCount,
            'tutuIncomeCents' => $tutuIncomeCents,
            'tutuExpenseCents' => $tutuExpenseCents,
            'webhookUrl' => $webhookUrl,
            'hasFinance' => Yii::$app->hasModule('finance'),
            'hasCrm' => Yii::$app->hasModule('crm'),
        ]);
    }

    public function actionSaveConfig()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }

        $apiUrl = rtrim(trim((string)$this->request->post('api_url', '')), '/');
        if ($apiUrl !== '' && !preg_match('#^https?://#i', $apiUrl)) {
            $apiUrl = 'https://' . $apiUrl;
        }
        if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => 'Informe uma URL válida da API do Tutu (ex.: ' . self::DEFAULT_SUPABASE_API_URL . ').'];
        }

        $adminEndpoint = '/' . ltrim(trim((string)$this->request->post('admin_endpoint', '/ceo/overview')), '/');
        $usersEndpoint = '/' . ltrim(trim((string)$this->request->post('users_endpoint', '/users')), '/');
        $txEndpoint = '/' . ltrim(trim((string)$this->request->post('transactions_endpoint', '/finance')), '/');
        $authMode = (string)$this->request->post('auth_mode', 'x-api-key') === 'bearer' ? 'bearer' : 'x-api-key';
        $verifySsl = (string)$this->request->post('verify_ssl', '1') === '0' ? '0' : '1';
        $plainToken = trim((string)$this->request->post('api_token', ''));

        TutuApiClient::saveSetting('tutu_api_url', $apiUrl);
        TutuApiClient::saveSetting('tutu_admin_metrics_endpoint', $adminEndpoint);
        TutuApiClient::saveSetting('tutu_users_endpoint', $usersEndpoint);
        TutuApiClient::saveSetting('tutu_transactions_endpoint', $txEndpoint);
        TutuApiClient::saveSetting('tutu_auth_mode', $authMode);
        TutuApiClient::saveSetting('tutu_verify_ssl', $verifySsl);
        if ($plainToken !== '') {
            TutuApiClient::saveSetting('tutu_api_token_enc', TutuApiClient::encryptToken($plainToken));
        }

        $portalUrl = trim((string)$this->request->post('portal_url', 'https://tutu.exdevedor.com/admin'));
        if ($portalUrl !== '' && !preg_match('#^https?://#i', $portalUrl)) {
            $portalUrl = 'https://' . $portalUrl;
        }
        if (TutuAdminConfig::tableExists()) {
            $cfg = TutuAdminConfig::loadCurrent();
            $cfg->api_url = $apiUrl;
            if ($portalUrl !== '' && filter_var($portalUrl, FILTER_VALIDATE_URL)) {
                $cfg->admin_url = $portalUrl;
            }
            $cfg->embed_mode = TutuAdminConfig::MODE_LINK;
            $cfg->updated_by = (int)Yii::$app->user->id;
            $cfg->updated_at = time();
            $cfg->save(false);
        }

        return ['ok' => true, 'message' => 'Conexão com a API do Tutu salva com sucesso!'];
    }

    public function actionTestConnection()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }

        $cfg = TutuApiClient::loadConfig();
        $apiUrl = rtrim(trim((string)$this->request->post('api_url', $cfg['api_url'])), '/');
        if ($apiUrl !== '' && !preg_match('#^https?://#i', $apiUrl)) {
            $apiUrl = 'https://' . $apiUrl;
        }
        $endpoint = trim((string)$this->request->post('admin_endpoint', $cfg['admin_endpoint']));
        if ($endpoint === '') {
            $endpoint = '/ceo/overview';
        }
        $authMode = (string)$this->request->post('auth_mode', $cfg['auth_mode']) === 'bearer' ? 'bearer' : 'x-api-key';
        $verifySsl = (string)$this->request->post('verify_ssl', $cfg['verify_ssl'] ? '1' : '0') !== '0';
        $token = trim((string)$this->request->post('api_token', ''));
        if ($token === '') {
            $token = (string)$cfg['token'];
        }

        return TutuApiClient::testConnection($apiUrl, $endpoint, $authMode, $token, $verifySsl);
    }

    public function actionSync()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }

        $scope = (string)$this->request->post('scope', 'all');
        $uid = (int)Yii::$app->user->id;

        if ($scope === 'metrics') {
            return TutuApiClient::syncAdminMetrics();
        }
        if ($scope === 'users') {
            return TutuApiClient::syncUsersToCrm($uid);
        }
        if ($scope === 'transactions') {
            return TutuApiClient::syncNow($uid);
        }

        $mRes = TutuApiClient::syncAdminMetrics();
        $uRes = TutuApiClient::syncUsersToCrm($uid);

        $parts = [
            'Métricas: ' . ($mRes['message'] ?? ($mRes['ok'] ? 'OK' : 'Falhou')),
            'Usuários: ' . ($uRes['message'] ?? ($uRes['ok'] ? 'OK' : 'Falhou')),
        ];

        $cfg = TutuApiClient::loadConfig();
        $tRes = null;
        if (($cfg['endpoint'] ?? '') !== '/finance') {
            $tRes = TutuApiClient::syncNow($uid);
            $parts[] = 'Transações: ' . ($tRes['message'] ?? ($tRes['ok'] ? 'OK' : 'Falhou'));
        }

        $anyOk = !empty($mRes['ok']) || !empty($uRes['ok']) || !empty($tRes['ok']);

        return [
            'ok' => $anyOk,
            'message' => implode(' | ', $parts),
            'metrics' => $mRes,
            'users' => $uRes,
            'transactions' => $tRes,
        ];
    }
}
