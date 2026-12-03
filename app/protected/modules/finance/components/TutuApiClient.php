<?php

namespace humhub\modules\finance\components;

use humhub\modules\finance\models\Transaction;
use Yii;
use yii\db\Query;

/**
 * Pure-PHP cURL client & webhook importer for connecting the Finance module to Tutu API.
 */
class TutuApiClient
{
    private const SETTING_KEYS = [
        'tutu_api_url',
        'tutu_transactions_endpoint',
        'tutu_auth_mode',
        'tutu_api_token_enc',
        'tutu_webhook_secret',
        'tutu_verify_ssl',
        'tutu_last_sync_at',
        'tutu_last_sync_status',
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
            'endpoint' => '/api/transactions',
            'auth_mode' => 'bearer', // bearer | x-api-key
            'has_token' => false,
            'token' => '',
            'webhook_secret' => '',
            'verify_ssl' => true,
            'last_sync_at' => 0,
            'last_sync_status' => '',
            'is_configured' => false,
        ];

        if (Yii::$app->db->getTableSchema('finance_setting', true) === null) {
            return $cfg;
        }

        $rows = (new Query())
            ->select(['key_name', 'value_text'])
            ->from('finance_setting')
            ->where(['in', 'key_name', self::SETTING_KEYS])
            ->indexBy('key_name')
            ->column();

        $cfg['api_url'] = rtrim(trim((string)($rows['tutu_api_url'] ?? '')), '/');
        $cfg['endpoint'] = '/' . ltrim(trim((string)($rows['tutu_transactions_endpoint'] ?? '/api/transactions')), '/');
        $cfg['auth_mode'] = ($rows['tutu_auth_mode'] ?? 'bearer') === 'x-api-key' ? 'x-api-key' : 'bearer';
        $enc = (string)($rows['tutu_api_token_enc'] ?? '');
        $cfg['has_token'] = $enc !== '';
        $cfg['token'] = self::decryptToken($enc);
        $cfg['verify_ssl'] = ($rows['tutu_verify_ssl'] ?? '1') !== '0';
        $cfg['last_sync_at'] = (int)($rows['tutu_last_sync_at'] ?? 0);
        $cfg['last_sync_status'] = (string)($rows['tutu_last_sync_status'] ?? '');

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
            return ['ok' => false, 'message' => 'A API respondeu HTTP ' . $resp['code'] . ', mas o corpo não é JSON válido.'];
        }

        $items = self::extractItems($decoded);
        return [
            'ok' => true,
            'message' => 'Conectado à API do Tutu com sucesso! (' . count($items) . ' lançamento(s) encontrados).',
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
}
