<?php

namespace humhub\modules\chat\components;

use humhub\modules\chat\models\ChatwootConfig;
use RuntimeException;
use Yii;
use yii\web\UploadedFile;

/**
 * Chatwoot Application API v1 client for fetching and replying to WhatsApp conversations.
 */
class ChatwootClient
{
    private const TIMEOUT_SECONDS = 12;
    private const DEMO_CACHE_KEY = 'chat.chatwoot.demo_conversations.v2';
    private const INBOX_CACHE_TTL = 120;

    private ChatwootConfig $config;

    public function __construct(?ChatwootConfig $config = null)
    {
        $this->config = $config ?? ChatwootConfig::loadCurrent();
    }

    public function getConfig(): ChatwootConfig
    {
        return $this->config;
    }

    public function isDemo(): bool
    {
        return $this->config->demoMode && !$this->config->isConfigured();
    }

    /**
     * Tests credentials and lists available inboxes in the Chatwoot account.
     *
     * @return array{ok: bool, inboxes: array<int, array{id: int, name: string, channel_type: string, is_whatsapp: bool}>, error?: string}
     */
    public function testConnection(): array
    {
        if (!$this->config->isConfigured()) {
            return [
                'ok' => false,
                'inboxes' => [],
                'error' => 'Preencha a URL do Chatwoot, o ID da Conta e o Token de Acesso da API.',
            ];
        }

        try {
            $data = $this->requestJson('GET', '/api/v1/accounts/' . $this->config->accountId . '/inboxes');
            $raw = $data['payload'] ?? (is_array($data) ? $data : []);
            $inboxes = [];
            foreach ($raw as $row) {
                if (!is_array($row) || !isset($row['id'])) {
                    continue;
                }
                $channelType = (string)($row['channel_type'] ?? '');
                $name = (string)($row['name'] ?? ('Inbox #' . $row['id']));
                $inboxes[] = [
                    'id' => (int)$row['id'],
                    'name' => $name,
                    'channel_type' => $channelType,
                    'is_whatsapp' => self::looksLikeWhatsapp($channelType, $name),
                ];
            }

            return [
                'ok' => true,
                'inboxes' => $inboxes,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'inboxes' => [],
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Maps a Chatwoot channel_type string to a FontAwesome icon class.
     */
    public static function iconForChannel(string $channelType, string $name = ''): string
    {
        $haystack = strtolower($channelType . ' ' . $name);
        if (strpos($haystack, 'whatsapp') !== false || strpos($haystack, 'whatssap') !== false || strpos($haystack, 'whats') !== false || strpos($haystack, 'wpp') !== false) {
            return 'fa-whatsapp';
        }
        if (strpos($haystack, 'instagram') !== false) {
            return 'fa-instagram';
        }
        if (strpos($haystack, 'email') !== false || strpos($haystack, 'mail') !== false) {
            return 'fa-envelope-o';
        }
        if (strpos($haystack, 'telegram') !== false) {
            return 'fa-telegram';
        }
        if (strpos($haystack, 'facebook') !== false || strpos($haystack, 'messenger') !== false) {
            return 'fa-facebook-square';
        }
        if (strpos($haystack, 'webwidget') !== false || strpos($haystack, 'site') !== false || strpos($haystack, 'web') !== false) {
            return 'fa-globe';
        }
        if (strpos($haystack, 'twilio') !== false || strpos($haystack, 'sms') !== false) {
            return 'fa-mobile';
        }
        if (strpos($haystack, 'api') !== false) {
            return 'fa-plug';
        }
        return 'fa-inbox';
    }

    private function inboxCacheKey(): string
    {
        return 'chat.chatwoot.inboxes.' . md5($this->config->baseUrl . '|' . $this->config->accountId);
    }

    public function clearInboxCache(): void
    {
        Yii::$app->cache->delete($this->inboxCacheKey());
    }

    /**
     * Returns all inboxes from the connected Chatwoot account (cached briefly for speed),
     * or 3 realistic demo inboxes when demo mode is active.
     *
     * @return array<int, array{id: int, name: string, channel_type: string, icon: string, is_whatsapp: bool}>
     */
    public function listInboxes(bool $forceRefresh = false): array
    {
        if ($this->isDemo()) {
            return [
                [
                    'id' => 1,
                    'name' => 'WhatsApp Comercial',
                    'channel_type' => 'Channel::Whatsapp',
                    'icon' => 'fa-whatsapp',
                    'is_whatsapp' => true,
                ],
                [
                    'id' => 2,
                    'name' => 'Suporte Site',
                    'channel_type' => 'Channel::WebWidget',
                    'icon' => 'fa-globe',
                    'is_whatsapp' => false,
                ],
                [
                    'id' => 3,
                    'name' => 'Instagram Direct',
                    'channel_type' => 'Channel::Instagram',
                    'icon' => 'fa-instagram',
                    'is_whatsapp' => false,
                ],
            ];
        }

        if (!$this->config->isConfigured()) {
            return [];
        }

        $cacheKey = $this->inboxCacheKey();
        if (!$forceRefresh) {
            $cached = Yii::$app->cache->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $res = $this->testConnection();
        if (!$res['ok']) {
            return [];
        }

        $inboxes = [];
        foreach ($res['inboxes'] as $row) {
            $inboxes[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'channel_type' => (string)$row['channel_type'],
                'icon' => self::iconForChannel((string)$row['channel_type'], (string)$row['name']),
                'is_whatsapp' => (bool)$row['is_whatsapp'],
            ];
        }

        Yii::$app->cache->set($cacheKey, $inboxes, self::INBOX_CACHE_TTL);
        return $inboxes;
    }

    /**
     * Returns only the Chatwoot inboxes selected by the admin in configuration
     * (or all inboxes if none were specifically restricted).
     *
     * @return array<int, array{id: int, name: string, channel_type: string, icon: string, is_whatsapp: bool}>
     */
    public function listEnabledInboxes(bool $forceRefresh = false): array
    {
        $all = $this->listInboxes($forceRefresh);
        $selectedIds = $this->config->getSelectedInboxIds();
        if (empty($selectedIds)) {
            return $all;
        }
        $filtered = array_values(array_filter($all, static function (array $inb) use ($selectedIds): bool {
            return in_array((int)$inb['id'], $selectedIds, true);
        }));
        return !empty($filtered) ? $filtered : $all;
    }

    /**
     * Lists conversations from Chatwoot (optionally filtered to a specific inbox).
     *
     * @return array{ok: bool, demo: bool, conversations: array<int, array<string, mixed>>, unread_total: int, error?: string}
     */
    public function listConversations(string $status = 'open', int $page = 1, ?int $inboxId = null): array
    {
        $allowedStatus = ['open', 'resolved', 'pending', 'all'];
        if (!in_array($status, $allowedStatus, true)) {
            $status = 'open';
        }
        $page = max(1, $page);
        $selectedIds = $this->config->getSelectedInboxIds();
        if ($inboxId !== null && $inboxId > 0) {
            $effectiveInboxId = $inboxId;
        } elseif (count($selectedIds) === 1) {
            $effectiveInboxId = (int)$selectedIds[0];
        } else {
            $effectiveInboxId = 0;
        }

        if ($this->isDemo()) {
            $all = $this->getDemoStore();
            $filtered = [];
            $unreadTotal = 0;
            foreach ($all as $conv) {
                $convInboxId = (int)($conv['inbox_id'] ?? 1);
                if ($effectiveInboxId > 0 && $convInboxId !== $effectiveInboxId) {
                    continue;
                }
                if ($effectiveInboxId === 0 && !empty($selectedIds) && !in_array($convInboxId, $selectedIds, true)) {
                    continue;
                }
                if ($status === 'all' || $conv['status'] === $status) {
                    $filtered[] = $this->formatDemoSummary($conv);
                    $unreadTotal += (int)$conv['unread_count'];
                }
            }
            usort($filtered, static fn(array $a, array $b): int => (int)$b['last_activity_at'] <=> (int)$a['last_activity_at']);
            return [
                'ok' => true,
                'demo' => true,
                'conversations' => $filtered,
                'unread_total' => $unreadTotal,
            ];
        }

        if (!$this->config->isConfigured()) {
            return [
                'ok' => false,
                'demo' => false,
                'conversations' => [],
                'unread_total' => 0,
                'error' => 'Chatwoot ainda não configurado.',
            ];
        }

        try {
            $query = [
                'status' => $status,
                'page' => $page,
            ];
            if ($effectiveInboxId > 0) {
                $query['inbox_id'] = $effectiveInboxId;
            }

            $endpoint = '/api/v1/accounts/' . $this->config->accountId . '/conversations?' . http_build_query($query);
            $resp = $this->requestJson('GET', $endpoint);
            $payload = $resp['data']['payload'] ?? $resp['payload'] ?? [];
            if (!is_array($payload)) {
                $payload = [];
            }

            $conversations = [];
            $unreadTotal = 0;
            foreach ($payload as $row) {
                if (!is_array($row) || !isset($row['id'])) {
                    continue;
                }
                $normalized = $this->normalizeConversation($row);
                if ($effectiveInboxId === 0 && !empty($selectedIds)) {
                    if (!in_array((int)($normalized['inbox_id'] ?? 0), $selectedIds, true)) {
                        continue;
                    }
                } elseif (
                    $effectiveInboxId === 0
                    && $this->config->onlyWhatsapp
                    && !$normalized['is_whatsapp']
                ) {
                    continue;
                }
                $conversations[] = $normalized;
                $unreadTotal += (int)$normalized['unread_count'];
            }

            return [
                'ok' => true,
                'demo' => false,
                'conversations' => $conversations,
                'unread_total' => $unreadTotal,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'demo' => false,
                'conversations' => [],
                'unread_total' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Fetches a single conversation metadata + messages.
     *
     * @return array{ok: bool, conversation?: array<string, mixed>, messages: array<int, array<string, mixed>>, last_id: int, error?: string}
     */
    public function getThread(int $conversationId, int $afterId = 0): array
    {
        if ($this->isDemo()) {
            $store = $this->getDemoStore();
            if (!isset($store[$conversationId])) {
                return ['ok' => false, 'messages' => [], 'last_id' => $afterId, 'error' => 'Conversa não encontrada.'];
            }
            $conv = $store[$conversationId];
            // Mark unread as read when opened
            if ($conv['unread_count'] > 0) {
                $store[$conversationId]['unread_count'] = 0;
                $this->saveDemoStore($store);
                $conv['unread_count'] = 0;
            }
            $msgs = [];
            $lastId = $afterId;
            foreach ($conv['messages'] as $m) {
                if ((int)$m['id'] > $afterId) {
                    $msgs[] = $m;
                    $lastId = max($lastId, (int)$m['id']);
                }
            }
            return [
                'ok' => true,
                'conversation' => $this->formatDemoSummary($conv),
                'messages' => $msgs,
                'last_id' => $lastId,
            ];
        }

        if (!$this->config->isConfigured()) {
            return ['ok' => false, 'messages' => [], 'last_id' => $afterId, 'error' => 'Chatwoot não configurado.'];
        }

        try {
            $convRaw = $this->requestJson('GET', '/api/v1/accounts/' . $this->config->accountId . '/conversations/' . $conversationId);
            $conversation = $this->normalizeConversation(is_array($convRaw) ? $convRaw : ['id' => $conversationId]);

            $msgResp = $this->requestJson('GET', '/api/v1/accounts/' . $this->config->accountId . '/conversations/' . $conversationId . '/messages');
            $rawMessages = $msgResp['payload'] ?? (is_array($msgResp) ? $msgResp : []);
            $messages = [];
            $lastId = $afterId;

            foreach ($rawMessages as $row) {
                if (!is_array($row) || !isset($row['id'])) {
                    continue;
                }
                $id = (int)$row['id'];
                if ($id <= $afterId) {
                    continue;
                }
                $messages[] = $this->normalizeMessage($row);
                $lastId = max($lastId, $id);
            }

            return [
                'ok' => true,
                'conversation' => $conversation,
                'messages' => $messages,
                'last_id' => $lastId,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'messages' => [],
                'last_id' => $afterId,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Sends an outgoing reply (or internal note) to a Chatwoot WhatsApp conversation.
     * Supports either an UploadedFile or a local disk file descriptor (e.g. from Drive).
     *
     * @param array{path:string,mime:string,name:string,public_url?:string,media_type?:string}|null $localFile
     * @return array{ok: bool, message?: array<string, mixed>, error?: string}
     */
    public function sendMessage(
        int $conversationId,
        string $content,
        bool $private = false,
        ?UploadedFile $attachment = null,
        ?array $localFile = null
    ): array {
        $content = trim($content);
        if ($content === '' && $attachment === null && $localFile === null) {
            return ['ok' => false, 'error' => 'Digite uma mensagem ou anexe um arquivo.'];
        }

        if ($this->isDemo()) {
            $store = $this->getDemoStore();
            if (!isset($store[$conversationId])) {
                return ['ok' => false, 'error' => 'Conversa de demonstração não encontrada.'];
            }
            $nextId = 1000;
            foreach ($store[$conversationId]['messages'] as $m) {
                $nextId = max($nextId, (int)$m['id'] + 1);
            }
            $user = Yii::$app->user->identity;
            $demoAttachments = [];
            if ($localFile !== null && !empty($localFile['public_url'])) {
                $demoAttachments[] = [
                    'file_type' => (string)($localFile['media_type'] ?? 'file'),
                    'data_url' => (string)$localFile['public_url'],
                    'thumb_url' => (string)$localFile['public_url'],
                ];
            }
            $attName = $localFile !== null ? (string)$localFile['name'] : ($attachment ? $attachment->name : 'arquivo');
            $newMsg = [
                'id' => $nextId,
                'content' => $content !== '' ? $content : ($demoAttachments ? '' : ('[Anexo: ' . $attName . ']')),
                'message_type' => 1,
                'is_outgoing' => true,
                'is_activity' => false,
                'private' => $private,
                'created_at' => time(),
                'sender_name' => $user ? $user->displayName : 'Equipe',
                'attachments' => $demoAttachments,
            ];
            $store[$conversationId]['messages'][] = $newMsg;
            $store[$conversationId]['last_activity_at'] = $newMsg['created_at'];
            $store[$conversationId]['unread_count'] = 0;
            $this->saveDemoStore($store);

            return ['ok' => true, 'message' => $newMsg];
        }

        if (!$this->config->isConfigured()) {
            return ['ok' => false, 'error' => 'Chatwoot não configurado.'];
        }

        $path = '/api/v1/accounts/' . $this->config->accountId . '/conversations/' . $conversationId . '/messages';

        try {
            if ($attachment !== null) {
                $postFields = [
                    'content' => $content,
                    'message_type' => 'outgoing',
                    'private' => $private ? 'true' : 'false',
                    'attachments[]' => new \CURLFile($attachment->tempName, $attachment->type ?: 'application/octet-stream', $attachment->name),
                ];
                $raw = $this->requestMultipart($path, $postFields);
            } elseif ($localFile !== null && is_file((string)$localFile['path'])) {
                $postFields = [
                    'content' => $content,
                    'message_type' => 'outgoing',
                    'private' => $private ? 'true' : 'false',
                    'attachments[]' => new \CURLFile(
                        (string)$localFile['path'],
                        (string)($localFile['mime'] ?: 'application/octet-stream'),
                        (string)($localFile['name'] ?: basename((string)$localFile['path']))
                    ),
                ];
                $raw = $this->requestMultipart($path, $postFields);
            } else {
                $raw = $this->requestJson('POST', $path, [
                    'content' => $content,
                    'message_type' => 'outgoing',
                    'private' => $private,
                ]);
            }

            return [
                'ok' => true,
                'message' => $this->normalizeMessage(is_array($raw) ? $raw : []),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Toggles conversation status between open / resolved / pending.
     *
     * @return array{ok: bool, status?: string, error?: string}
     */
    public function toggleStatus(int $conversationId, string $status): array
    {
        if (!in_array($status, ['open', 'resolved', 'pending'], true)) {
            return ['ok' => false, 'error' => 'Status inválido.'];
        }

        if ($this->isDemo()) {
            $store = $this->getDemoStore();
            if (!isset($store[$conversationId])) {
                return ['ok' => false, 'error' => 'Conversa não encontrada.'];
            }
            $store[$conversationId]['status'] = $status;
            $this->saveDemoStore($store);
            return ['ok' => true, 'status' => $status];
        }

        if (!$this->config->isConfigured()) {
            return ['ok' => false, 'error' => 'Chatwoot não configurado.'];
        }

        try {
            $resp = $this->requestJson(
                'POST',
                '/api/v1/accounts/' . $this->config->accountId . '/conversations/' . $conversationId . '/toggle_status',
                ['status' => $status],
            );
            $newStatus = (string)($resp['payload']['current_status'] ?? $status);
            return ['ok' => true, 'status' => $newStatus];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function normalizeConversation(array $row): array
    {
        $id = (int)($row['id'] ?? 0);
        $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
        $sender = is_array($meta['sender'] ?? null) ? $meta['sender'] : [];
        $channel = (string)($meta['channel'] ?? ($row['channel'] ?? ''));

        $contactName = trim((string)($sender['name'] ?? ''));
        $phone = trim((string)($sender['phone_number'] ?? ($sender['identifier'] ?? '')));
        if ($contactName === '') {
            $contactName = $phone !== '' ? $phone : ('Contato #' . $id);
        }

        $lastMsg = null;
        $recentMessages = [];
        $rawMsgs = $row['messages'] ?? [];
        if (is_array($rawMsgs) && !empty($rawMsgs)) {
            foreach ($rawMsgs as $rawM) {
                if (is_array($rawM)) {
                    $recentMessages[] = $this->normalizeMessage($rawM);
                }
            }
            if (!empty($recentMessages)) {
                $lastMsg = end($recentMessages);
            }
        }
        if ($lastMsg === null && is_array($row['last_non_activity_message'] ?? null)) {
            $lastMsg = $this->normalizeMessage($row['last_non_activity_message']);
            $recentMessages[] = $lastMsg;
        }

        $labels = [];
        if (is_array($row['labels'] ?? null)) {
            foreach ($row['labels'] as $lbl) {
                if (is_string($lbl) && trim($lbl) !== '') {
                    $labels[] = trim($lbl);
                }
            }
        }

        $lastActivity = (int)($row['last_activity_at'] ?? ($row['timestamp'] ?? ($lastMsg['created_at'] ?? time())));

        return [
            'id' => $id,
            'inbox_id' => (int)($row['inbox_id'] ?? 0),
            'status' => (string)($row['status'] ?? 'open'),
            'channel' => $channel,
            'is_whatsapp' => self::looksLikeWhatsapp($channel, $phone . ' ' . (string)($row['inbox_name'] ?? '')),
            'unread_count' => max(0, (int)($row['unread_count'] ?? 0)),
            'last_activity_at' => $lastActivity,
            'labels' => $labels,
            'recent_messages' => $recentMessages,
            'contact' => [
                'name' => $contactName,
                'phone' => $phone,
                'email' => trim((string)($sender['email'] ?? '')),
                'avatar' => trim((string)($sender['thumbnail'] ?? '')),
            ],
            'last_message' => $lastMsg,
            'chatwoot_url' => $this->config->baseUrl !== ''
                ? $this->config->baseUrl . '/app/accounts/' . $this->config->accountId . '/conversations/' . $id
                : '',
        ];
    }

    private function normalizeMessage(array $row): array
    {
        $type = $row['message_type'] ?? 0;
        if (is_string($type)) {
            $typeInt = match (strtolower($type)) {
                'incoming' => 0,
                'outgoing' => 1,
                'activity' => 2,
                'template' => 3,
                default => (int)$type,
            };
        } else {
            $typeInt = (int)$type;
        }

        $sender = is_array($row['sender'] ?? null) ? $row['sender'] : [];
        $attachments = [];
        if (is_array($row['attachments'] ?? null)) {
            foreach ($row['attachments'] as $att) {
                if (!is_array($att)) {
                    continue;
                }
                $dataUrl = trim((string)($att['data_url'] ?? ''));
                if ($dataUrl === '' || !preg_match('/^https?:\/\//i', $dataUrl)) {
                    continue;
                }
                $attachments[] = [
                    'file_type' => (string)($att['file_type'] ?? 'file'),
                    'data_url' => $dataUrl,
                    'thumb_url' => trim((string)($att['thumb_url'] ?? '')),
                ];
            }
        }

        $createdAt = $row['created_at'] ?? time();
        if (!is_numeric($createdAt)) {
            $createdAt = strtotime((string)$createdAt) ?: time();
        }

        return [
            'id' => (int)($row['id'] ?? 0),
            'content' => (string)($row['content'] ?? ''),
            'message_type' => $typeInt,
            'is_outgoing' => $typeInt === 1 || $typeInt === 3,
            'is_activity' => $typeInt === 2,
            'private' => !empty($row['private']),
            'created_at' => (int)$createdAt,
            'sender_name' => trim((string)($sender['available_name'] ?? ($sender['name'] ?? ''))),
            'attachments' => $attachments,
        ];
    }

    private static function looksLikeWhatsapp(string $channelType, string $extra = ''): bool
    {
        $haystack = strtolower($channelType . ' ' . $extra);
        return str_contains($haystack, 'whatsapp')
            || str_contains($haystack, 'wpp')
            || str_contains($haystack, 'evolution')
            || str_contains($haystack, 'z-api')
            || str_contains($haystack, 'twilio');
    }

    /**
     * @return array<string, mixed>
     */
    private function requestJson(string $method, string $path, ?array $body = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Extensão PHP cURL não disponível.');
        }

        $url = rtrim($this->config->baseUrl, '/') . $path;
        $ch = curl_init($url);
        $headers = [
            'api_access_token: ' . $this->config->apiToken,
            'Accept: application/json',
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, self::TIMEOUT_SECONDS);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Não foi possível conectar ao Chatwoot: ' . ($err ?: 'erro de rede'));
        }

        $decoded = json_decode((string)$raw, true);
        if ($status === 401 || $status === 403) {
            throw new RuntimeException('Token do Chatwoot inválido ou sem permissão (HTTP ' . $status . ').');
        }
        if ($status >= 400) {
            $msg = is_array($decoded) ? (string)($decoded['message'] ?? ($decoded['error'] ?? '')) : '';
            throw new RuntimeException('Chatwoot retornou erro HTTP ' . $status . ($msg !== '' ? ': ' . $msg : '.'));
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function requestMultipart(string $path, array $postFields): array
    {
        $url = rtrim($this->config->baseUrl, '/') . $path;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'api_access_token: ' . $this->config->apiToken,
            'Accept: application/json',
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Falha ao enviar anexo ao Chatwoot: ' . ($err ?: 'erro de rede'));
        }

        $decoded = json_decode((string)$raw, true);
        if ($status >= 400) {
            throw new RuntimeException('Chatwoot recusou o anexo (HTTP ' . $status . ').');
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDemoStore(): array
    {
        $cached = Yii::$app->cache->get(self::DEMO_CACHE_KEY);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $now = time();
        $store = [
            9001 => [
                'id' => 9001,
                'inbox_id' => 1,
                'status' => 'open',
                'channel' => 'Channel::Whatsapp',
                'is_whatsapp' => true,
                'unread_count' => 2,
                'last_activity_at' => $now - 180,
                'contact' => [
                    'name' => 'Fernanda Oliveira',
                    'phone' => '+55 11 98421-3310',
                    'email' => 'fernanda@exemplo.com.br',
                    'avatar' => '',
                ],
                'messages' => [
                    [
                        'id' => 101,
                        'content' => 'Olá! Vi o link do Método Taxa Zero no Instagram e queria saber se dá para pagar via Pix.',
                        'message_type' => 0,
                        'is_outgoing' => false,
                        'is_activity' => false,
                        'private' => false,
                        'created_at' => $now - 600,
                        'sender_name' => 'Fernanda Oliveira',
                        'attachments' => [],
                    ],
                    [
                        'id' => 102,
                        'content' => 'Oi Fernanda! Sim, aceitamos Pix com liberação imediata do acesso. Posso te enviar o link de pagamento agora?',
                        'message_type' => 1,
                        'is_outgoing' => true,
                        'is_activity' => false,
                        'private' => false,
                        'created_at' => $now - 420,
                        'sender_name' => 'Equipe Tutu',
                        'attachments' => [],
                    ],
                    [
                        'id' => 103,
                        'content' => 'Pode sim! Quero o Plano Completo com a comunidade.',
                        'message_type' => 0,
                        'is_outgoing' => false,
                        'is_activity' => false,
                        'private' => false,
                        'created_at' => $now - 180,
                        'sender_name' => 'Fernanda Oliveira',
                        'attachments' => [],
                    ],
                ],
            ],
            9002 => [
                'id' => 9002,
                'inbox_id' => 2,
                'status' => 'open',
                'channel' => 'Channel::WebWidget',
                'is_whatsapp' => false,
                'unread_count' => 1,
                'last_activity_at' => $now - 1900,
                'contact' => [
                    'name' => 'Carlos Eduardo (MEI)',
                    'phone' => '+55 21 97112-8840',
                    'email' => '',
                    'avatar' => '',
                ],
                'messages' => [
                    [
                        'id' => 201,
                        'content' => 'Bom dia! Já tenho conta pessoal no Tutu, como ativo a conta empreendedor para criar minhas páginas de venda?',
                        'message_type' => 0,
                        'is_outgoing' => false,
                        'is_activity' => false,
                        'private' => false,
                        'created_at' => $now - 1900,
                        'sender_name' => 'Carlos Eduardo (MEI)',
                        'attachments' => [],
                    ],
                ],
            ],
            9003 => [
                'id' => 9003,
                'inbox_id' => 3,
                'status' => 'open',
                'channel' => 'Channel::Instagram',
                'is_whatsapp' => false,
                'unread_count' => 0,
                'last_activity_at' => $now - 86400,
                'contact' => [
                    'name' => 'Juliana Mendes',
                    'phone' => '+55 31 99204-1102',
                    'email' => '',
                    'avatar' => '',
                ],
                'messages' => [
                    [
                        'id' => 301,
                        'content' => 'Consegui acessar o curso e emitir o certificado, muito obrigada pelo suporte!',
                        'message_type' => 0,
                        'is_outgoing' => false,
                        'is_activity' => false,
                        'private' => false,
                        'created_at' => $now - 86600,
                        'sender_name' => 'Juliana Mendes',
                        'attachments' => [],
                    ],
                    [
                        'id' => 302,
                        'content' => 'Que ótimo, Juliana! Sempre que precisar estamos por aqui.',
                        'message_type' => 1,
                        'is_outgoing' => true,
                        'is_activity' => false,
                        'private' => false,
                        'created_at' => $now - 86400,
                        'sender_name' => 'Equipe Tutu',
                        'attachments' => [],
                    ],
                ],
            ],
        ];

        $this->saveDemoStore($store);
        return $store;
    }

    private function saveDemoStore(array $store): void
    {
        Yii::$app->cache->set(self::DEMO_CACHE_KEY, $store, 86400 * 7);
    }

    private function formatDemoSummary(array $conv): array
    {
        $msgs = $conv['messages'] ?? [];
        $last = !empty($msgs) ? end($msgs) : null;
        return [
            'id' => $conv['id'],
            'inbox_id' => $conv['inbox_id'],
            'status' => $conv['status'],
            'channel' => $conv['channel'],
            'is_whatsapp' => true,
            'unread_count' => $conv['unread_count'],
            'last_activity_at' => $conv['last_activity_at'],
            'labels' => $conv['labels'] ?? [],
            'recent_messages' => $msgs,
            'contact' => $conv['contact'],
            'last_message' => $last,
            'chatwoot_url' => '',
        ];
    }
}
