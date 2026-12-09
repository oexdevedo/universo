<?php

namespace humhub\modules\finance\components;

use humhub\modules\crm\models\Customer;
use humhub\modules\crm\models\Interaction;
use humhub\modules\crm\Module as CrmModule;
use humhub\modules\finance\models\Transaction;
use Yii;
use yii\db\Query;

/**
 * Pure-PHP cURL client & webhook importer for connecting Universo (Finance, CRM & Executive)
 * to the Tutu API (transactions, users -> CRM, and admin strategic metrics).
 */
class TutuApiClient
{
    private const SETTING_KEYS = [
        'tutu_api_url',
        'tutu_transactions_endpoint',
        'tutu_users_endpoint',
        'tutu_admin_metrics_endpoint',
        'tutu_auth_mode',
        'tutu_api_token_enc',
        'tutu_webhook_secret',
        'tutu_verify_ssl',
        'tutu_last_sync_at',
        'tutu_last_sync_status',
        'tutu_users_sync_at',
        'tutu_users_sync_status',
        'tutu_admin_sync_at',
        'tutu_admin_snapshot_json',
    ];

    public static function getEncryptionSecret(): string
    {
        $key = (string)(Yii::$app->request->cookieValidationKey ?? '');
        if ($key === '') {
            $key = 'tutu-finance-fallback-key-2026';
        }
        return 'tutu-api-v1|' . $key;
    }

    public static function encryptToken(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        return base64_encode(Yii::$app->security->encryptByKey($plain, self::getEncryptionSecret()));
    }

    public static function decryptToken(string $enc): string
    {
        if ($enc === '') {
            return '';
        }
        $raw = base64_decode($enc, true);
        if ($raw === false) {
            return '';
        }
        $plain = Yii::$app->security->decryptByKey($raw, self::getEncryptionSecret());
        return is_string($plain) ? $plain : '';
    }

    /**
     * @return array<string, mixed>
     */
    public static function loadConfig(): array
    {
        $cfg = [
            'api_url' => '',
            'endpoint' => '/finance',
            'users_endpoint' => '/users',
            'admin_endpoint' => '/ceo/overview',
            'auth_mode' => 'x-api-key', // bearer | x-api-key
            'has_token' => false,
            'token' => '',
            'webhook_secret' => '',
            'verify_ssl' => true,
            'last_sync_at' => 0,
            'last_sync_status' => '',
            'users_sync_at' => 0,
            'users_sync_status' => '',
            'admin_sync_at' => 0,
            'admin_snapshot' => [],
            'is_configured' => false,
        ];

        if (Yii::$app->db->getTableSchema('finance_setting', true) === null) {
            return $cfg;
        }

        $rows = (new Query())
            ->select(['value_text', 'key_name'])
            ->from('finance_setting')
            ->where(['in', 'key_name', self::SETTING_KEYS])
            ->indexBy('key_name')
            ->column();

        $cfg['api_url'] = rtrim(trim((string)($rows['tutu_api_url'] ?? '')), '/');
        $cfg['endpoint'] = '/' . ltrim(trim((string)($rows['tutu_transactions_endpoint'] ?? '/finance')), '/');
        $cfg['users_endpoint'] = '/' . ltrim(trim((string)($rows['tutu_users_endpoint'] ?? '/users')), '/');
        $cfg['admin_endpoint'] = '/' . ltrim(trim((string)($rows['tutu_admin_metrics_endpoint'] ?? '/ceo/overview')), '/');
        $cfg['auth_mode'] = ($rows['tutu_auth_mode'] ?? 'x-api-key') === 'bearer' ? 'bearer' : 'x-api-key';
        $enc = (string)($rows['tutu_api_token_enc'] ?? '');
        $cfg['has_token'] = $enc !== '';
        $cfg['token'] = self::decryptToken($enc);
        $cfg['verify_ssl'] = ($rows['tutu_verify_ssl'] ?? '1') !== '0';
        $cfg['last_sync_at'] = (int)($rows['tutu_last_sync_at'] ?? 0);
        $cfg['last_sync_status'] = (string)($rows['tutu_last_sync_status'] ?? '');
        $cfg['users_sync_at'] = (int)($rows['tutu_users_sync_at'] ?? 0);
        $cfg['users_sync_status'] = (string)($rows['tutu_users_sync_status'] ?? '');
        $cfg['admin_sync_at'] = (int)($rows['tutu_admin_sync_at'] ?? 0);
        $cfg['admin_snapshot'] = self::loadAdminSnapshot();

        $secret = trim((string)($rows['tutu_webhook_secret'] ?? ''));
        if ($secret === '') {
            $secret = 'tutu_wh_' . bin2hex(random_bytes(12));
            self::saveSetting('tutu_webhook_secret', $secret);
        }
        $cfg['webhook_secret'] = $secret;
        $cfg['is_configured'] = $cfg['api_url'] !== '';

        return $cfg;
    }

    public static function saveSetting(string $key, string $val): void
    {
        if (Yii::$app->db->getTableSchema('finance_setting', true) === null) {
            return;
        }
        $exists = (new Query())->from('finance_setting')->where(['key_name' => $key])->exists();
        if ($exists) {
            Yii::$app->db->createCommand()->update('finance_setting', [
                'value_text' => $val,
                'updated_at' => time(),
            ], ['key_name' => $key])->execute();
        } else {
            Yii::$app->db->createCommand()->insert('finance_setting', [
                'key_name' => $key,
                'value_text' => $val,
                'updated_at' => time(),
            ])->execute();
        }
    }

    /**
     * Tests connectivity against the configured Tutu API endpoint.
     *
     * @return array{ok: bool, message: string, count?: int}
     */
    public static function testConnection(string $apiUrl, string $endpoint, string $authMode, string $token, bool $verifySsl = true): array
    {
        $apiUrl = rtrim(trim($apiUrl), '/');
        if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'message' => 'Informe uma URL válida da API do Tutu (ex.: https://api.tutu.com.br).'];
        }
        $endpoint = '/' . ltrim(trim($endpoint ?: '/api/transactions'), '/');
        $url = $apiUrl . $endpoint;

        $resp = self::httpGet($url, $authMode, $token, $verifySsl);
        if ($resp['error'] !== '') {
            return ['ok' => false, 'message' => 'Erro de rede ao conectar no Tutu: ' . $resp['error']];
        }
        if ($resp['code'] === 401 || $resp['code'] === 403) {
            return ['ok' => false, 'message' => 'Autenticação recusada pela API do Tutu (HTTP ' . $resp['code'] . '). Verifique o Token / API Key.'];
        }
        if ($resp['code'] < 200 || $resp['code'] >= 300) {
            return ['ok' => false, 'message' => 'API do Tutu respondeu HTTP ' . $resp['code'] . '. Verifique o endpoint configurado.'];
        }

        $decoded = json_decode($resp['body'], true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'message' => 'A API respondeu HTTP ' . $resp['code'] . ', mas o corpo não é JSON válido. Verifique se a URL aponta para a Edge Function do Supabase (.../functions/v1/admin-ceo-api).'];
        }

        if (isset($decoded['receita']) && isset($decoded['usuarios'])) {
            $mrr = (float)($decoded['receita']['mrr_brl'] ?? 0);
            $tot = (int)($decoded['usuarios']['total_clientes'] ?? 0);
            return [
                'ok' => true,
                'message' => sprintf('Conectado ao Tutu Admin CEO API! (%d cliente(s) · MRR R$ %s).', $tot, number_format($mrr, 2, ',', '.')),
                'count' => $tot,
            ];
        }
        if (($decoded['service'] ?? '') === 'tutu-admin-ceo-api' && !empty($decoded['ok'])) {
            return [
                'ok' => true,
                'message' => 'Conectado ao Tutu Admin CEO API (health OK, modo: ' . ($decoded['auth_mode'] ?? 'api_key') . ').',
                'count' => 1,
            ];
        }

        $items = self::extractItems($decoded);
        return [
            'ok' => true,
            'message' => 'Conectado à API do Tutu com sucesso! (' . count($items) . ' registro(s) encontrados).',
            'count' => count($items),
        ];
    }

    /**
     * Pulls transactions from the configured Tutu API and upserts them idempotently.
     *
     * @return array{ok: bool, message: string, imported?: int, updated?: int}
     */
    public static function syncNow(int $userId, ?string $monthYm = null): array
    {
        $cfg = self::loadConfig();
        if (!$cfg['is_configured']) {
            return ['ok' => false, 'message' => 'Configure primeiro a URL e o Token da API do Tutu.'];
        }

        $url = $cfg['api_url'] . $cfg['endpoint'];
        if ($monthYm !== null && preg_match('/^\d{4}-\d{2}$/', $monthYm)) {
            $sep = str_contains($url, '?') ? '&' : '?';
            $url .= $sep . 'month=' . urlencode($monthYm);
        }

        $resp = self::httpGet($url, $cfg['auth_mode'], $cfg['token'], (bool)$cfg['verify_ssl']);
        if ($resp['error'] !== '' || $resp['code'] < 200 || $resp['code'] >= 300) {
            $msg = $resp['error'] !== ''
                ? ('Erro de conexão: ' . $resp['error'])
                : ('API Tutu respondeu HTTP ' . $resp['code']);
            self::saveSetting('tutu_last_sync_at', (string)time());
            self::saveSetting('tutu_last_sync_status', 'Erro: ' . mb_substr($msg, 0, 200));
            return ['ok' => false, 'message' => $msg];
        }

        $decoded = json_decode($resp['body'], true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'message' => 'Resposta inválida (não JSON) da API do Tutu.'];
        }

        $items = self::extractItems($decoded);
        $res = self::upsertItems($items, $userId);

        $summary = sprintf('Sincronizado: %d novo(s), %d atualizado(s).', $res['imported'], $res['updated']);
        self::saveSetting('tutu_last_sync_at', (string)time());
        self::saveSetting('tutu_last_sync_status', $summary);

        return [
            'ok' => true,
            'message' => $summary,
            'imported' => $res['imported'],
            'updated' => $res['updated'],
        ];
    }

    /**
     * Upserts normalized items coming from either Tutu API pull or Tutu Webhook push.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array{imported: int, updated: int}
     */
    public static function upsertItems(array $items, int $userId): array
    {
        $imported = 0;
        $updated = 0;

        foreach ($items as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $norm = self::normalizeItem($raw);
            if ($norm === null) {
                continue;
            }

            $tx = null;
            if ($norm['external_id'] !== '') {
                $tx = Transaction::findOne([
                    'source' => 'tutu',
                    'external_id' => $norm['external_id'],
                ]);
            }

            $isNew = ($tx === null);
            if ($isNew) {
                $tx = new Transaction();
                $tx->source = 'tutu';
                $tx->external_id = $norm['external_id'] !== '' ? $norm['external_id'] : null;
                $tx->created_by = $userId > 0 ? $userId : 1;
            }

            $tx->type = $norm['type'];
            $tx->title = $norm['title'];
            $tx->category = $norm['category'];
            $tx->amount_cents = $norm['amount_cents'];
            $tx->status = $norm['status'];
            $tx->due_date = $norm['due_date'];
            $tx->is_recurring = $norm['is_recurring'];
            $tx->notes = $norm['notes'];

            if ($tx->save()) {
                if ($isNew) {
                    $imported++;
                } else {
                    $updated++;
                }
            }
        }

        return ['imported' => $imported, 'updated' => $updated];
    }

    /**
     * Extracts a list of transaction objects from flexible JSON payload shapes.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function extractItems(array $payload): array
    {
        foreach (['transactions', 'data', 'items', 'lancamentos', 'results'] as $key) {
            if (isset($payload[$key]) && is_array($payload[$key])) {
                $val = $payload[$key];
                if (array_is_list($val)) {
                    return $val;
                }
                if (isset($val['items']) && is_array($val['items'])) {
                    return $val['items'];
                }
            }
        }
        if (array_is_list($payload)) {
            return $payload;
        }
        // Single transaction object pushed by webhook
        if (isset($payload['title']) || isset($payload['description']) || isset($payload['amount']) || isset($payload['amount_cents'])) {
            return [$payload];
        }
        return [];
    }

    /**
     * Normalizes a single Tutu JSON item into Transaction fields.
     *
     * @return array<string, mixed>|null
     */
    public static function normalizeItem(array $raw): ?array
    {
        $title = trim((string)($raw['title'] ?? $raw['description'] ?? $raw['descricao'] ?? $raw['name'] ?? ''));
        if ($title === '') {
            $title = 'Lançamento Tutu';
        }

        // Amount (supports amount_cents integer OR float/string BRL/USD in amount/value/valor)
        if (isset($raw['amount_cents']) && is_numeric($raw['amount_cents'])) {
            $cents = abs((int)$raw['amount_cents']);
        } else {
            $rawAmt = $raw['amount'] ?? $raw['value'] ?? $raw['valor'] ?? 0;
            if (is_int($rawAmt) || is_float($rawAmt)) {
                $cents = abs((int)round(((float)$rawAmt) * 100));
            } else {
                $cents = Transaction::parseBrlToCents((string)$rawAmt);
            }
        }
        if ($cents <= 0) {
            return null;
        }

        // Type detection
        $rawType = strtolower(trim((string)($raw['type'] ?? $raw['tipo'] ?? '')));
        $isExpense = in_array($rawType, ['expense', 'despesa', 'saida', 'saída', 'debit', 'debito', 'out', 'outflow'], true);
        if (!$isExpense && isset($raw['amount']) && is_numeric($raw['amount']) && (float)$raw['amount'] < 0) {
            $isExpense = true;
        }
        $type = $isExpense ? Transaction::TYPE_EXPENSE : Transaction::TYPE_INCOME;

        // Status detection
        $rawStatus = strtolower(trim((string)($raw['status'] ?? $raw['situacao'] ?? 'paid')));
        $status = in_array($rawStatus, ['pending', 'pendente', 'open', 'aberto', 'scheduled', 'agendado'], true)
            ? Transaction::STATUS_PENDING
            : Transaction::STATUS_PAID;

        // Date normalization
        $rawDate = trim((string)($raw['due_date'] ?? $raw['date'] ?? $raw['data'] ?? $raw['vencimento'] ?? ''));
        $ts = $rawDate !== '' ? strtotime($rawDate) : false;
        $dueDate = $ts !== false ? date('Y-m-d', $ts) : date('Y-m-d');

        $category = trim((string)($raw['category'] ?? $raw['categoria'] ?? ($type === Transaction::TYPE_INCOME ? 'Assinatura / MRR' : 'Outras Despesas')));
        $isRecurring = !empty($raw['is_recurring']) || !empty($raw['recurring']) || !empty($raw['recorrente']) ? 1 : 0;
        $extId = trim((string)($raw['external_id'] ?? $raw['id'] ?? $raw['uuid'] ?? ''));
        $notes = trim((string)($raw['notes'] ?? $raw['observacoes'] ?? 'Sincronizado via API Tutu'));

        return [
            'external_id' => mb_substr($extId, 0, 120),
            'type' => $type,
            'title' => mb_substr($title, 0, 190),
            'category' => mb_substr($category, 0, 64),
            'amount_cents' => $cents,
            'status' => $status,
            'due_date' => $dueDate,
            'is_recurring' => $isRecurring,
            'notes' => $notes !== '' ? $notes : null,
        ];
    }

    /**
     * @return array{code: int, body: string, error: string}
     */
    private static function httpGet(string $url, string $authMode, string $token, bool $verifySsl): array
    {
        $headers = ['Accept: application/json'];
        if ($token !== '') {
            if ($authMode === 'x-api-key') {
                $headers[] = 'X-API-Key: ' . $token;
            } else {
                $headers[] = 'Authorization: Bearer ' . $token;
            }
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifySsl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifySsl ? 2 : 0);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Universo-Finance-TutuBridge/1.0');
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = (string)curl_error($ch);
        curl_close($ch);

        return [
            'code' => $code,
            'body' => is_string($body) ? $body : '',
            'error' => $err,
        ];
    }

    /**
     * Pulls users from Tutu API and upserts them into the CRM (crm_customer) table.
     *
     * @return array{ok: bool, message: string, imported?: int, updated?: int}
     */
    public static function syncUsersToCrm(int $actorUserId): array
    {
        $cfg = self::loadConfig();
        if (!$cfg['is_configured']) {
            return ['ok' => false, 'message' => 'Configure a URL e o Token da API do Tutu antes de sincronizar usuários.'];
        }
        if (!class_exists(Customer::class)) {
            return ['ok' => false, 'message' => 'O módulo CRM não está ativo.'];
        }

        $url = $cfg['api_url'] . $cfg['users_endpoint'];
        if (!str_contains($url, 'limit=')) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'limit=200';
        }
        $resp = self::httpGet($url, $cfg['auth_mode'], $cfg['token'], (bool)$cfg['verify_ssl']);
        if ($resp['error'] !== '' || $resp['code'] < 200 || $resp['code'] >= 300) {
            $msg = $resp['error'] !== ''
                ? ('Erro ao conectar na API de usuários do Tutu: ' . $resp['error'])
                : ('API de usuários do Tutu respondeu HTTP ' . $resp['code']);
            self::saveSetting('tutu_users_sync_at', (string)time());
            self::saveSetting('tutu_users_sync_status', 'Erro: ' . mb_substr($msg, 0, 200));
            return ['ok' => false, 'message' => $msg];
        }

        $decoded = json_decode($resp['body'], true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'message' => 'Resposta inválida (não JSON) da API de usuários do Tutu.'];
        }

        $users = self::extractUsers($decoded);
        // Save full rich users payload snapshot for /tutu admin view
        @file_put_contents(
            Yii::getAlias('@runtime/tutu_users_snapshot.json'),
            json_encode([
                'synced_at' => time(),
                'resumo' => $decoded['resumo'] ?? null,
                'paginacao' => $decoded['paginacao'] ?? null,
                'items' => $users,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
        $res = self::upsertUsersToCrm($users, $actorUserId);
        $summary = sprintf('Usuários Tutu → CRM: %d novo(s), %d atualizado(s).', $res['imported'], $res['updated']);
        self::saveSetting('tutu_users_sync_at', (string)time());
        self::saveSetting('tutu_users_sync_status', $summary);

        return [
            'ok' => true,
            'message' => $summary,
            'imported' => $res['imported'],
            'updated' => $res['updated'],
        ];
    }

    /**
     * Upserts normalized Tutu user objects into crm_customer (deduplicated by email or phone).
     *
     * @param array<int, array<string, mixed>> $users
     * @return array{imported: int, updated: int}
     */
    public static function upsertUsersToCrm(array $users, int $actorUserId): array
    {
        if (!class_exists(Customer::class)) {
            return ['imported' => 0, 'updated' => 0];
        }

        $imported = 0;
        $updated = 0;
        $uid = $actorUserId > 0 ? $actorUserId : 1;

        foreach ($users as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $name = trim((string)($raw['name'] ?? $raw['full_name'] ?? $raw['nome'] ?? $raw['username'] ?? ''));
            $email = strtolower(trim((string)($raw['email'] ?? $raw['mail'] ?? '')));
            $phone = trim((string)($raw['whatsapp'] ?? $raw['phone'] ?? $raw['telefone'] ?? $raw['celular'] ?? ''));
            if ($name === '' && $email !== '') {
                $name = explode('@', $email)[0];
            }
            if ($name === '') {
                continue;
            }

            $customer = null;
            if ($email !== '') {
                $customer = Customer::find()->where(['email' => $email])->one();
            }
            if ($customer === null && $phone !== '') {
                $customer = Customer::find()->where(['or', ['whatsapp' => $phone], ['phone' => $phone]])->one();
            }

            $isNew = ($customer === null);
            if ($isNew) {
                $customer = new Customer();
                $customer->source = 'tutu';
                $customer->owner_id = $uid;
                $customer->created_by = $uid;
            }

            $customer->name = mb_substr($name, 0, 180);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $customer->email = mb_substr($email, 0, 180);
            }
            if ($phone !== '') {
                $customer->phone = mb_substr($phone, 0, 40);
                $customer->whatsapp = mb_substr($phone, 0, 40);
            }

            $company = trim((string)($raw['company'] ?? $raw['empresa'] ?? ''));
            if ($company !== '') {
                $customer->company = mb_substr($company, 0, 180);
            }

            $doc = trim((string)($raw['document'] ?? $raw['cpf'] ?? $raw['cnpj'] ?? ''));
            if ($doc !== '') {
                $customer->document = mb_substr($doc, 0, 40);
                $digits = preg_replace('/\D+/', '', $doc);
                if (strlen((string)$digits) >= 14) {
                    $customer->account_type = 'business';
                }
            }

            $rawAccType = strtolower(trim((string)($raw['account_type'] ?? $raw['tipo_conta'] ?? '')));
            if (in_array($rawAccType, ['business', 'pj', 'mei', 'empresa'], true)) {
                $customer->account_type = 'business';
            }

            $plan = trim((string)($raw['plan'] ?? $raw['plano'] ?? ''));
            $rawStatus = strtolower(trim((string)($raw['status'] ?? '')));
            $rawCat = strtolower(trim((string)($raw['categoria'] ?? '')));
            $isPaying = !empty($raw['is_paying'])
                || !empty($raw['paying'])
                || $rawStatus === 'pago'
                || $rawCat === 'paying'
                || in_array(strtolower($plan), ['monthly', 'semiannually', 'annually', 'pro', 'premium', 'business', 'enterprise', 'pago', 'assinante'], true);
            if ($isNew) {
                $customer->stage = $isPaying ? CrmModule::STAGE_WON : CrmModule::STAGE_LEAD;
            } elseif ($isPaying && $customer->stage === CrmModule::STAGE_LEAD) {
                $customer->stage = CrmModule::STAGE_WON;
            }

            if (isset($raw['mrr']) && is_numeric($raw['mrr'])) {
                $customer->deal_value = (float)$raw['mrr'];
            } elseif (isset($raw['deal_value']) && is_numeric($raw['deal_value'])) {
                $customer->deal_value = (float)$raw['deal_value'];
            } elseif (isset($raw['ltv']) && is_numeric($raw['ltv'])) {
                $customer->deal_value = (float)$raw['ltv'];
            }

            $tags = ['tutu'];
            if ($plan !== '') {
                $tags[] = mb_strtolower($plan);
            }
            if (!empty($raw['status'])) {
                $tags[] = mb_strtolower((string)$raw['status']);
            }
            $existingTags = array_filter(array_map('trim', explode(',', (string)$customer->tags)));
            $mergedTags = array_unique(array_merge($existingTags, $tags));
            $customer->tags = mb_substr(implode(', ', $mergedTags), 0, 255);
            $customer->updated_by = $uid;

            if ($customer->save()) {
                if ($isNew) {
                    $imported++;
                    if (class_exists(Interaction::class)) {
                        $inter = new Interaction();
                        $inter->customer_id = (int)$customer->id;
                        $inter->type = 'note';
                        $inter->summary = 'Usuário importado automaticamente via API do Tutu' . ($plan !== '' ? " (Plano: {$plan})" : '') . '.';
                        $inter->created_by = $uid;
                        $inter->save(false);
                    }
                } else {
                    $updated++;
                }
            }
        }

        return ['imported' => $imported, 'updated' => $updated];
    }

    /**
     * Pulls strategic Admin KPIs from the Tutu Admin API and saves a local snapshot.
     *
     * @return array{ok: bool, message: string, snapshot?: array<string, mixed>}
     */
    public static function syncAdminMetrics(): array
    {
        $cfg = self::loadConfig();
        if (!$cfg['is_configured']) {
            return ['ok' => false, 'message' => 'Configure a URL e o Token da API do Tutu primeiro.'];
        }

        $url = $cfg['api_url'] . $cfg['admin_endpoint'];
        $resp = self::httpGet($url, $cfg['auth_mode'], $cfg['token'], (bool)$cfg['verify_ssl']);
        if ($resp['error'] !== '' || $resp['code'] < 200 || $resp['code'] >= 300) {
            $msg = $resp['error'] !== ''
                ? ('Erro ao conectar nas métricas Admin do Tutu: ' . $resp['error'])
                : ('API Admin do Tutu respondeu HTTP ' . $resp['code']);
            return ['ok' => false, 'message' => $msg];
        }

        $decoded = json_decode($resp['body'], true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'message' => 'Resposta inválida (não JSON) da API Admin do Tutu.'];
        }

        $snap = self::normalizeAdminMetrics($decoded);
        self::saveAdminSnapshot($snap);
        self::saveSetting('tutu_admin_sync_at', (string)time());

        return [
            'ok' => true,
            'message' => 'Métricas do Admin do Tutu sincronizadas com sucesso!',
            'snapshot' => $snap,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function normalizeAdminMetrics(array $payload): array
    {
        // Support native Tutu 2.0 Supabase Edge Function (admin-ceo-api /ceo/overview)
        if (isset($payload['receita']) && is_array($payload['receita']) && isset($payload['usuarios']) && is_array($payload['usuarios'])) {
            $rec = $payload['receita'];
            $usr = $payload['usuarios'];
            $abd = is_array($payload['abandono'] ?? null) ? $payload['abandono'] : [];
            $eng = is_array($payload['engajamento'] ?? null) ? $payload['engajamento'] : [];
            $err = is_array($payload['erros'] ?? null) ? $payload['erros'] : [];
            $prd = is_array($payload['produto'] ?? null) ? $payload['produto'] : [];
            $mnt = is_array($payload['mentorias'] ?? null) ? $payload['mentorias'] : [];

            return [
                'total_users' => (int)($usr['total_clientes'] ?? 0),
                'active_users' => (int)($eng['mau'] ?? 0),
                'new_users_month' => (int)($usr['novos_periodo'] ?? $usr['novos_7d'] ?? 0),
                'paying_users' => (int)($usr['pagantes'] ?? 0),
                'conversion_rate' => (float)($abd['taxa_conversao_trial_pct'] ?? 0),
                'churn_rate' => (float)($abd['taxa_abandono_uso_30d_pct'] ?? 0),
                'mrr' => (float)($rec['mrr_brl'] ?? 0),
                'arr' => (float)($rec['arr_projetado_brl'] ?? 0),
                'arpu' => (float)($rec['arpu_brl'] ?? 0),
                'ltv' => 0.0,
                'cac' => 0.0,
                'nps' => null,
                'periodo_dias' => (int)($payload['periodo_dias'] ?? 30),
                'gerado_em' => (string)($payload['gerado_em'] ?? ''),
                'receita' => $rec,
                'usuarios' => $usr,
                'abandono' => $abd,
                'engajamento' => $eng,
                'erros' => $err,
                'produto' => $prd,
                'mentorias' => $mnt,
                'top_usuarios_em_risco' => is_array($payload['top_usuarios_em_risco'] ?? null) ? $payload['top_usuarios_em_risco'] : [],
                'synced_at' => time(),
            ];
        }

        $src = isset($payload['data']) && is_array($payload['data'])
            ? $payload['data']
            : (isset($payload['metrics']) && is_array($payload['metrics']) ? $payload['metrics'] : $payload);

        $pick = static function (array $keys, $default = null) use ($src) {
            foreach ($keys as $k) {
                if (array_key_exists($k, $src) && $src[$k] !== null && $src[$k] !== '') {
                    return $src[$k];
                }
            }
            return $default;
        };

        return [
            'total_users' => (int)$pick(['total_users', 'users_total', 'usuarios_totais', 'totalUsers'], 0),
            'active_users' => (int)$pick(['active_users', 'mau', 'usuarios_ativos', 'activeUsers'], 0),
            'new_users_month' => (int)$pick(['new_users_month', 'new_users', 'novos_usuarios', 'newUsersMonth'], 0),
            'paying_users' => (int)$pick(['paying_users', 'subscribers', 'assinantes', 'pagantes', 'payingUsers'], 0),
            'conversion_rate' => (float)$pick(['conversion_rate', 'taxa_conversao', 'conversionRate'], 0),
            'churn_rate' => (float)$pick(['churn_rate', 'churn', 'taxa_churn', 'churnRate'], 0),
            'mrr' => (float)$pick(['mrr', 'receita_recorrente'], 0),
            'arr' => (float)$pick(['arr'], 0),
            'arpu' => (float)$pick(['arpu', 'ticket_medio'], 0),
            'ltv' => (float)$pick(['ltv'], 0),
            'cac' => (float)$pick(['cac'], 0),
            'nps' => $pick(['nps'], null),
            'synced_at' => time(),
        ];
    }

    public static function saveAdminSnapshot(array $snapshot): void
    {
        $path = Yii::getAlias('@runtime/tutu_admin_snapshot.json');
        @file_put_contents($path, json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    /**
     * @return array<string, mixed>
     */
    public static function loadAdminSnapshot(): array
    {
        $path = Yii::getAlias('@runtime/tutu_admin_snapshot.json');
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function loadUsersSnapshot(): array
    {
        $path = Yii::getAlias('@runtime/tutu_users_snapshot.json');
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function extractUsers(array $payload): array
    {
        foreach (['users', 'usuarios', 'customers', 'clientes', 'data', 'items', 'results'] as $key) {
            if (isset($payload[$key]) && is_array($payload[$key])) {
                $val = $payload[$key];
                if (array_is_list($val)) {
                    return $val;
                }
                if (isset($val['items']) && is_array($val['items'])) {
                    return $val['items'];
                }
            }
        }
        if (array_is_list($payload)) {
            return $payload;
        }
        if (isset($payload['email']) || isset($payload['name']) || isset($payload['nome'])) {
            return [$payload];
        }
        return [];
    }
}
