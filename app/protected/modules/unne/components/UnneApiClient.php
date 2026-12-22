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
        $nameToKey = [];
        foreach ($rows as $m) {
            if (!is_array($m)) {
                continue;
            }
            $jid = (string)($m['from'] ?? $m['remote_jid'] ?? $m['jid'] ?? $m['chat_id'] ?? '');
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

            $name = trim((string)($m['pushName'] ?? $m['push_name'] ?? $m['contact_name'] ?? $m['sender_name'] ?? ''));
            $rawPhone = (string)($m['phone'] ?? preg_replace('/@.*$/', '', $jid));
            $digits = preg_replace('/\D+/', '', $rawPhone);
            $channel = stripos($jid, '@telegram') !== false ? 'telegram' : (stripos($jid, '@kapso') !== false ? 'kapso' : 'whatsapp');

            // Deduplicate conversations across @s.whatsapp.net / @c.us / @lid and BR 9th-digit variants
            $canonicalKey = $jid;
            if ($channel === 'whatsapp') {
                if (stripos($jid, '@g.us') !== false) {
                    $canonicalKey = 'wa-group:' . $jid;
                } elseif (stripos($jid, '@lid') === false && strlen($digits) >= 10) {
                    $normDigits = $digits;
                    // Normalize BR numbers (55 + DDD + 8/9 digits) to 55 + DDD + last 8 digits for dedup
                    if (strpos($normDigits, '55') === 0 && (strlen($normDigits) === 12 || strlen($normDigits) === 13)) {
                        $normDigits = substr($normDigits, 0, 4) . substr($normDigits, -8);
                    }
                    $canonicalKey = 'wa:' . $normDigits;
                } elseif ($name !== '') {
                    $normName = mb_strtolower(preg_replace('/\s+/', ' ', $name));
                    if (isset($nameToKey[$normName])) {
                        $canonicalKey = $nameToKey[$normName];
                    } else {
                        $canonicalKey = 'wa-name:' . $normName;
                    }
                }
            }

            if ($name !== '' && $channel === 'whatsapp' && stripos($jid, '@g.us') === false) {
                $normName = mb_strtolower(preg_replace('/\s+/', ' ', $name));
                if (!isset($nameToKey[$normName])) {
                    $nameToKey[$normName] = $canonicalKey;
                } elseif (strpos($canonicalKey, 'wa:') === 0 && strpos($nameToKey[$normName], 'wa-name:') === 0) {
                    // Merge earlier @lid-only thread into the canonical phone thread
                    $oldKey = $nameToKey[$normName];
                    if (isset($map[$oldKey]) && !isset($map[$canonicalKey])) {
                        $map[$canonicalKey] = $map[$oldKey];
                        $map[$canonicalKey]['jid'] = $jid;
                        $map[$canonicalKey]['phone'] = $digits !== '' ? $digits : $rawPhone;
                        unset($map[$oldKey]);
                    }
                    $nameToKey[$normName] = $canonicalKey;
                } elseif (strpos($canonicalKey, 'wa-name:') === 0 && strpos($nameToKey[$normName], 'wa:') === 0) {
                    $canonicalKey = $nameToKey[$normName];
                }
            }

            if (!isset($map[$canonicalKey])) {
                $map[$canonicalKey] = [
                    'jid' => $jid,
                    'name' => $name !== '' ? $name : ($digits !== '' ? $digits : $rawPhone),
                    'phone' => $digits !== '' ? $digits : $rawPhone,
                    'channel' => $channel,
                    'last_at' => $ts,
                    'last_text' => '',
                    'unread_count' => 0,
                    'handler_mode' => 'human',
                    'messages' => [],
                ];
            } else {
                // Prefer real WhatsApp JID over @lid for replying
                if (stripos($map[$canonicalKey]['jid'], '@lid') !== false && stripos($jid, '@lid') === false) {
                    $map[$canonicalKey]['jid'] = $jid;
                    if ($digits !== '') {
                        $map[$canonicalKey]['phone'] = $digits;
                    }
                }
                if ($name !== '' && ($map[$canonicalKey]['name'] === $map[$canonicalKey]['phone'] || $map[$canonicalKey]['name'] === '')) {
                    $map[$canonicalKey]['name'] = $name;
                }
            }

            $mediaUrl = (string)($m['fileUrl'] ?? $m['file_url'] ?? $m['media_url'] ?? $m['mediaUrl'] ?? $m['attachment_url'] ?? '');
            if ($mediaUrl !== '' && strpos($mediaUrl, 'http') !== 0 && $this->config) {
                $mediaUrl = rtrim($this->config->base_url, '/') . '/' . ltrim($mediaUrl, '/');
            }
            $rawType = strtolower(trim((string)($m['type'] ?? $m['message_type'] ?? $m['media_type'] ?? $m['kind'] ?? '')));
            $mime = strtolower(trim((string)($m['mimetype'] ?? $m['mime_type'] ?? '')));
            $fileName = trim((string)($m['fileName'] ?? $m['file_name'] ?? $m['filename'] ?? ''));

            $mediaType = 'text';
            if ($rawType === 'sticker' || strpos($mime, 'webp') !== false && $rawType === 'sticker') {
                $mediaType = 'sticker';
            } elseif (in_array($rawType, ['audio', 'ptt', 'voice'], true) || strpos($mime, 'audio/') === 0 || ($mediaUrl !== '' && preg_match('/\.(ogg|oga|mp3|wav|m4a|opus|aac)(\?|$)/i', $mediaUrl))) {
                $mediaType = 'audio';
            } elseif ($rawType === 'image' || $rawType === 'photo' || strpos($mime, 'image/') === 0 || ($mediaUrl !== '' && preg_match('/\.(jpe?g|png|gif|webp)(\?|$)/i', $mediaUrl))) {
                $mediaType = 'image';
            } elseif ($rawType === 'video' || strpos($mime, 'video/') === 0 || ($mediaUrl !== '' && preg_match('/\.(mp4|mov|mkv|webm)(\?|$)/i', $mediaUrl))) {
                $mediaType = 'video';
            } elseif (in_array($rawType, ['document', 'file', 'pdf'], true) || strpos($mime, 'pdf') !== false || ($mediaUrl !== '' && preg_match('/\.(pdf|docx?|xlsx?|pptx?|zip|rar|csv|txt)(\?|$)/i', $mediaUrl))) {
                $mediaType = 'document';
            } elseif ($mediaUrl !== '') {
                $mediaType = 'document';
            }

            $body = trim((string)($m['text'] ?? $m['content'] ?? $m['message'] ?? $m['body'] ?? $m['caption'] ?? ''));
            $mediaLabels = [
                'audio' => 'Mensagem de áudio',
                'image' => 'Imagem',
                'video' => 'Vídeo',
                'document' => $fileName !== '' ? $fileName : 'Documento / PDF',
                'sticker' => 'Figurinha',
            ];
            $mediaLabel = $mediaLabels[$mediaType] ?? '';
            if ($body === '' && $mediaLabel === '') {
                $mediaType = $rawType !== '' && $rawType !== 'text' && $rawType !== 'conversation' ? $rawType : 'media';
                $mediaLabel = 'Mídia / Anexo';
            }

            $dir = strtolower(trim((string)($m['direction'] ?? '')));
            $senderKind = strtolower(trim((string)($m['sender'] ?? $m['sender_type'] ?? $m['role'] ?? '')));
            $isBot = !empty($m['is_bot']) || !empty($m['isBot']) || !empty($m['from_bot']) || $senderKind === 'bot' || $senderKind === 'assistant' || $senderKind === 'ai';
            $isFromMe = !empty($m['fromMe'])
                || !empty($m['from_me'])
                || !empty($m['is_from_me'])
                || (int)($m['from_me'] ?? 0) === 1
                || in_array($dir, ['out', 'outbound', 'outgoing', 'sent'], true)
                || in_array($senderKind, ['me', 'agent', 'bot', 'assistant', 'ai', 'outbound'], true);

            if ($isBot || !empty($m['bot_active']) || (!empty($m['agent_id']) && empty($m['ai_paused']))) {
                $map[$canonicalKey]['handler_mode'] = 'bot';
            }
            if (!empty($m['unread']) || (!empty($m['unread_count']) && (int)$m['unread_count'] > 0)) {
                $map[$canonicalKey]['unread_count'] = max($map[$canonicalKey]['unread_count'], (int)($m['unread_count'] ?? 1));
            }

            $msgId = (string)($m['id'] ?? $m['message_id'] ?? ($ts . '_' . md5($body . $mediaUrl . $mediaType . ($isFromMe ? '1' : '0'))));
            $msgItem = [
                'id' => $msgId,
                'from_me' => $isFromMe,
                'is_bot' => $isBot,
                'text' => $body,
                'timestamp' => $ts,
                'sender_name' => $name !== '' ? $name : ($digits !== '' ? $digits : $rawPhone),
                'media_url' => $mediaUrl,
                'media_type' => $mediaType,
                'media_label' => $mediaLabel,
                'file_name' => $fileName,
            ];
            $map[$canonicalKey]['messages'][$msgId] = $msgItem;

            if ($ts >= $map[$canonicalKey]['last_at']) {
                $map[$canonicalKey]['last_at'] = $ts;
                $map[$canonicalKey]['last_text'] = $body !== '' ? $body : ('[' . ($mediaLabel !== '' ? $mediaLabel : 'Mídia') . ']');
            }
        }

        $threads = array_values($map);
        foreach ($threads as &$t) {
            $t['messages'] = array_values($t['messages']);
            usort($t['messages'], static fn(array $a, array $b): int => (int)$a['timestamp'] <=> (int)$b['timestamp']);
            // If last message is incoming and unread_count wasn't explicitly returned, mark as 1 unread indicator
            if ($t['unread_count'] === 0 && !empty($t['messages'])) {
                $lastMsg = end($t['messages']);
                if (empty($lastMsg['from_me'])) {
                    $t['unread_count'] = 1;
                }
            }
        }
        unset($t);
        usort($threads, static fn(array $a, array $b): int => (int)$b['last_at'] <=> (int)$a['last_at']);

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
