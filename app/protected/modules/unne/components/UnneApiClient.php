<?php

namespace humhub\modules\unne\components;

use humhub\modules\unne\models\UnneConfig;

/**
 * Native PHP cURL client for the Unne VPS backend (WhatsApp Baileys 3 slots,
 * Telegram, Contacts/Lists, Mass Dispatch anti-ban engine, AI Agents).
 */
class UnneApiClient
{
    private ?UnneConfig $config;

    public function __construct(?UnneConfig $config = null)
    {
        $this->config = $config ?? UnneConfig::loadCurrent();
    }

    public function getConfig(): ?UnneConfig
    {
        return $this->config;
    }

    public function isConfigured(): bool
    {
        return $this->config !== null && $this->config->isConfigured();
    }

    /**
     * Authenticates against POST /api/auth/login and caches the JWT token.
     *
     * @return array{ok:bool, token?:string, user?:array, error?:string}
     */
    public function login(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Unne ainda não configurado.'];
        }

        $res = $this->rawRequest('POST', '/api/auth/login', [
            'identifier' => $this->config->identifier,
            'password' => $this->config->getPassword(),
        ], false);

        if (!$res['ok']) {
            $err = (string)($res['json']['error'] ?? $res['error'] ?? 'Falha ao autenticar no Unne.');
            $this->config->status = UnneConfig::STATUS_ERROR;
            $this->config->last_error = mb_substr($err, 0, 480);
            $this->config->save(false);
            return ['ok' => false, 'error' => $err];
        }

        $token = (string)($res['json']['token'] ?? '');
        if ($token === '') {
            return ['ok' => false, 'error' => 'Resposta de login do Unne sem token JWT.'];
        }

        $user = is_array($res['json']['user'] ?? null) ? $res['json']['user'] : [];
        if (!empty($user['workspace_id'])) {
            $this->config->workspace_id = (int)$user['workspace_id'];
        }
        $this->config->setJwtToken($token);
        $this->config->status = UnneConfig::STATUS_CONNECTED;
        $this->config->last_error = null;
        $this->config->save(false);

        return ['ok' => true, 'token' => $token, 'user' => $user];
    }

    /**
     * Executes an authenticated JSON request with automatic JWT re-login on 401.
     */
    public function request(string $method, string $path, ?array $payload = null): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'status' => 0, 'json' => [], 'error' => 'Unne não configurado.'];
        }

        if ($this->config->getJwtToken() === '') {
            $auth = $this->login();
            if (!$auth['ok']) {
                return ['ok' => false, 'status' => 401, 'json' => [], 'error' => $auth['error']];
            }
        }

        $res = $this->rawRequest($method, $path, $payload, true);
        if ($res['status'] === 401) {
            $auth = $this->login();
            if ($auth['ok']) {
                $res = $this->rawRequest($method, $path, $payload, true);
            }
        }
        return $res;
    }

    /**
     * WhatsApp status & QR code for slot 1..3 (or all slots when $slot is null).
     */
    public function getWhatsappStatus(?int $slot = null): array
    {
        $path = '/api/connections/whatsapp' . ($slot !== null ? ('?slot=' . $slot) : '');
        return $this->request('GET', $path);
    }

    public function startWhatsapp(int $slot = 1, bool $forceNew = false): array
    {
        return $this->request('POST', '/api/connections/whatsapp/start', [
            'slot' => max(1, min(3, $slot)),
            'force_new' => $forceNew,
        ]);
    }

    public function disconnectWhatsapp(int $slot = 1): array
    {
        return $this->request('POST', '/api/connections/whatsapp/disconnect', [
            'slot' => max(1, min(3, $slot)),
        ]);
    }

    /**
     * Fetches all WhatsApp/Telegram messages from Unne and groups them into threads.
     *
     * @return array{ok:bool, threads:array<int, array<string, mixed>>, raw_count:int, error?:string}
     */
    public function getGroupedThreads(): array
    {
        $res = $this->request('GET', '/api/messages');
        if (!$res['ok']) {
            return ['ok' => false, 'threads' => [], 'raw_count' => 0, 'error' => $res['error'] ?: 'Erro ao buscar mensagens do Unne.'];
        }

        $rows = is_array($res['json']) ? $res['json'] : [];
        if (isset($rows['messages']) && is_array($rows['messages'])) {
            $rows = $rows['messages'];
        }

        $map = [];
        foreach ($rows as $m) {
            if (!is_array($m)) {
                continue;
            }
            $jid = (string)($m['from'] ?? $m['remote_jid'] ?? $m['jid'] ?? '');
            if ($jid === '') {
                continue;
            }
            $ts = (int)($m['timestamp'] ?? 0);
            if ($ts > 20000000000) {
                $ts = (int)floor($ts / 1000);
            }
            if ($ts <= 0 && !empty($m['created_at'])) {
                $ts = strtotime((string)$m['created_at']) ?: time();
            }

            $name = trim((string)($m['pushName'] ?? $m['push_name'] ?? $m['contact_name'] ?? ''));
            $phone = preg_replace('/@.*$/', '', $jid);
            $channel = stripos($jid, '@telegram') !== false ? 'telegram' : (stripos($jid, '@kapso') !== false ? 'kapso' : 'whatsapp');

            if (!isset($map[$jid])) {
                $map[$jid] = [
                    'jid' => $jid,
                    'name' => $name !== '' ? $name : $phone,
                    'phone' => $phone,
                    'channel' => $channel,
                    'last_at' => $ts,
                    'last_text' => '',
                    'messages' => [],
                ];
            } elseif ($name !== '' && ($map[$jid]['name'] === $phone || $map[$jid]['name'] === '')) {
                $map[$jid]['name'] = $name;
            }

            $mediaUrl = (string)($m['fileUrl'] ?? $m['file_url'] ?? $m['media_url'] ?? '');
            if ($mediaUrl !== '' && strpos($mediaUrl, 'http') !== 0 && $this->config) {
                $mediaUrl = rtrim($this->config->base_url, '/') . '/' . ltrim($mediaUrl, '/');
            }
            $rawType = strtolower((string)($m['type'] ?? ''));
            $mediaType = 'file';
            if ($mediaUrl !== '') {
                if ($rawType === 'image' || preg_match('/\.(jpe?g|png|gif|webp)(\?|$)/i', $mediaUrl)) {
                    $mediaType = 'image';
                } elseif ($rawType === 'audio' || preg_match('/\.(ogg|oga|mp3|wav|m4a|opus|webm)(\?|$)/i', $mediaUrl)) {
                    $mediaType = 'audio';
                } elseif ($rawType === 'video' || preg_match('/\.(mp4|mov|mkv)(\?|$)/i', $mediaUrl)) {
                    $mediaType = 'video';
                }
            }
            $body = (string)($m['text'] ?? $m['content'] ?? $m['message'] ?? $m['body'] ?? '');
            if ($body === '' && $mediaUrl !== '') {
                $body = '';
            }

            $isFromMe = !empty($m['fromMe']) || !empty($m['from_me']) || (int)($m['from_me'] ?? 0) === 1;
            $msgItem = [
                'id' => $m['id'] ?? $m['message_id'] ?? uniqid('u_', true),
                'from_me' => $isFromMe,
                'text' => $body,
                'timestamp' => $ts,
                'sender_name' => $name !== '' ? $name : $phone,
                'media_url' => $mediaUrl,
                'media_type' => $mediaType,
            ];
            $map[$jid]['messages'][] = $msgItem;

            if ($ts >= $map[$jid]['last_at']) {
                $map[$jid]['last_at'] = $ts;
                $map[$jid]['last_text'] = $body !== '' ? $body : ($mediaUrl !== '' ? '[Mídia]' : '');
            }
        }

        $threads = array_values($map);
        usort($threads, static fn(array $a, array $b): int => (int)$b['last_at'] <=> (int)$a['last_at']);
        foreach ($threads as &$t) {
            usort($t['messages'], static fn(array $a, array $b): int => (int)$a['timestamp'] <=> (int)$b['timestamp']);
        }
        unset($t);

        return ['ok' => true, 'threads' => $threads, 'raw_count' => count($rows)];
    }

    public function sendMessage(
        string $to,
        string $text,
        string $channel = 'whatsapp',
        string $contactName = '',
        ?string $filePath = null,
        ?string $fileName = null,
        ?string $mimeType = null
    ): array {
        if ($filePath !== null && is_file($filePath) && is_readable($filePath)) {
            return $this->sendMultipart('/api/messages/send', [
                'workspace_id' => (string)($this->config ? (int)$this->config->workspace_id : 1),
                'to' => $to,
                'text' => $text,
                'channel' => $channel,
                'contact_name' => $contactName,
                'simulate_typing' => 'false',
                'file' => new \CURLFile($filePath, $mimeType ?: 'application/octet-stream', $fileName ?: basename($filePath)),
            ]);
        }

        return $this->request('POST', '/api/messages/send', [
            'workspace_id' => $this->config ? (int)$this->config->workspace_id : 1,
            'to' => $to,
            'text' => $text,
            'channel' => $channel,
            'contact_name' => $contactName,
            'simulate_typing' => false,
        ]);
    }

    private function sendMultipart(string $path, array $fields): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'status' => 0, 'json' => [], 'error' => 'Unne não configurado.'];
        }
        if ($this->config->getJwtToken() === '') {
            $auth = $this->login();
            if (!$auth['ok']) {
                return ['ok' => false, 'status' => 401, 'json' => [], 'error' => $auth['error']];
            }
        }

        $doReq = function () use ($path, $fields): array {
            $url = rtrim($this->config->base_url, '/') . '/' . ltrim($path, '/');
            $headers = ['Accept: application/json'];
            $jwt = $this->config->getJwtToken();
            if ($jwt !== '') {
                $headers[] = 'Authorization: Bearer ' . $jwt;
            }
            if ($this->config->workspace_id > 0) {
                $headers[] = 'X-Workspace-Id: ' . (int)$this->config->workspace_id;
            }

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 12);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            if (!(int)$this->config->verify_ssl) {
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            }
            $body = curl_exec($ch);
            $curlErr = curl_error($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($body === false) {
                return ['ok' => false, 'status' => 0, 'json' => [], 'error' => $curlErr ?: 'Erro de rede ao enviar mídia.'];
            }
            $json = json_decode((string)$body, true);
            if (!is_array($json)) {
                $json = [];
            }
            $ok = $status >= 200 && $status < 300 && (!array_key_exists('success', $json) || $json['success'] !== false);
            $err = $ok ? '' : (string)($json['error'] ?? $json['message'] ?? "Erro HTTP {$status} ao enviar mídia.");
            return ['ok' => $ok, 'status' => $status, 'json' => $json, 'error' => $err];
        };

        $res = $doReq();
        if ($res['status'] === 401) {
            $auth = $this->login();
            if ($auth['ok']) {
                $res = $doReq();
            }
        }
        return $res;
    }

    public function getLists(): array
    {
        $res = $this->request('GET', '/api/lists');
        if (!$res['ok']) {
            return ['ok' => false, 'lists' => [], 'error' => $res['error']];
        }
        $rows = is_array($res['json']) ? $res['json'] : [];
        if (isset($rows['lists']) && is_array($rows['lists'])) {
            $rows = $rows['lists'];
        }
        return ['ok' => true, 'lists' => $rows];
    }

    public function createList(string $name): array
    {
        return $this->request('POST', '/api/lists', ['name' => trim($name)]);
    }

    public function getContacts(?int $listId = null): array
    {
        $path = '/api/contacts' . ($listId !== null && $listId > 0 ? ('?list_id=' . $listId) : '');
        $res = $this->request('GET', $path);
        if (!$res['ok']) {
            return ['ok' => false, 'contacts' => [], 'error' => $res['error']];
        }
        $rows = is_array($res['json']) ? $res['json'] : [];
        if (isset($rows['contacts']) && is_array($rows['contacts'])) {
            $rows = $rows['contacts'];
        }
        return ['ok' => true, 'contacts' => $rows];
    }

    public function pushContactsBulk(int $listId, array $contacts): array
    {
        return $this->request('POST', '/api/contacts/bulk', [
            'list_id' => $listId,
            'contacts' => $contacts,
        ]);
    }

    public function getMassDispatchStatus($listId = ''): array
    {
        $path = '/api/mass-dispatch/status' . ($listId !== '' ? ('?list_id=' . rawurlencode((string)$listId)) : '');
        return $this->request('GET', $path);
    }

    public function startMassDispatch(array $params): array
    {
        return $this->request('POST', '/api/mass-dispatch/start', $params);
    }

    public function controlMassDispatch(string $action, $listId = ''): array
    {
        if (!in_array($action, ['pause', 'stop', 'reset'], true)) {
            return ['ok' => false, 'error' => 'Ação inválida.'];
        }
        return $this->request('POST', '/api/mass-dispatch/' . $action, [
            'list_id' => $listId,
        ]);
    }

    public function getAgents(): array
    {
        $res = $this->request('GET', '/api/agents');
        if (!$res['ok']) {
            return ['ok' => false, 'agents' => [], 'error' => $res['error']];
        }
        $rows = is_array($res['json']) ? $res['json'] : [];
        if (isset($rows['agents']) && is_array($rows['agents'])) {
            $rows = $rows['agents'];
        }
        return ['ok' => true, 'agents' => $rows];
    }

    private function rawRequest(string $method, string $path, ?array $payload = null, bool $withAuth = true): array
    {
        $url = rtrim($this->config->base_url, '/') . '/' . ltrim($path, '/');
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];
        if ($withAuth) {
            $jwt = $this->config->getJwtToken();
            if ($jwt !== '') {
                $headers[] = 'Authorization: Bearer ' . $jwt;
            }
            if ($this->config->workspace_id > 0) {
                $headers[] = 'X-Workspace-Id: ' . (int)$this->config->workspace_id;
            }
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        if (!(int)$this->config->verify_ssl) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        }

        $body = curl_exec($ch);
        $curlErr = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            return ['ok' => false, 'status' => 0, 'json' => [], 'error' => $curlErr ?: 'Não foi possível alcançar o servidor Unne.'];
        }

        $json = json_decode((string)$body, true);
        if (!is_array($json)) {
            $json = [];
        }

        $ok = $status >= 200 && $status < 300;
        if ($ok && array_key_exists('success', $json) && $json['success'] === false) {
            $ok = false;
        }
        $err = '';
        if (!$ok) {
            $err = (string)($json['error'] ?? $json['message'] ?? ("Erro HTTP {$status} do servidor Unne."));
        }

        return [
            'ok' => $ok,
            'status' => $status,
            'json' => $json,
            'error' => $err,
        ];
    }
}
