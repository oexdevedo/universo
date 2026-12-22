<?php

namespace humhub\modules\chat\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\chat\components\ChatwootClient;
use humhub\modules\chat\models\CallRoom;
use humhub\modules\chat\models\ChatShare;
use humhub\modules\chat\models\ChatwootConfig;
use humhub\modules\chat\models\Message;
use humhub\modules\chat\models\SupportTicket;
use humhub\modules\drive\models\DriveFile;
use humhub\modules\nextcloud\components\NextcloudClient;
use humhub\modules\nextcloud\models\NextcloudConnection;
use humhub\modules\user\models\User;
use humhub\modules\user\services\IsOnlineService;
use Yii;
use yii\db\Query;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * Chat page (internal 1:1 chat + Chatwoot WhatsApp integration) and JSON endpoints.
 */
class DefaultController extends Controller
{
    public $access = ControllerAccess::class;

    private const THREAD_PAGE_SIZE = 100;
    private const RECENT_LIMIT = 10;

    private const IMAGE_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private const AUDIO_MIME_TYPES = [
        'audio/webm' => 'webm',
        'video/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'application/ogg' => 'ogg',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/aac' => 'aac',
    ];

    private const FILE_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
    ];

    private const VIDEO_MIME_TYPES = [
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov',
        'video/ogg' => 'ogv',
        'video/x-m4v' => 'm4v',
    ];

    protected function getAccessRules()
    {
        return [
            [
                'login' => [
                    'index',
                    'send',
                    'messages',
                    'unread',
                    'attachment',
                    'chatwoot-config',
                    'chatwoot-test',
                    'chatwoot-conversations',
                    'chatwoot-messages',
                    'chatwoot-send',
                    'chatwoot-status',
                    'support-resolve',
                    'support-flag',
                    'talk-create',
                    'meet-save',
                    'meet-delete',
                    'call-invite',
                    'share-list',
                    'share-add',
                    'share-remove',
                    'unne-send',
                    'unne-messages',
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if ($action->id === 'chatwoot-webhook') {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    /**
     * Conversation list (Internal + Chatwoot WhatsApp + Human Support) plus the selected thread.
     */
    public function actionIndex($userId = null, $tab = null, $cwId = null, $cwStatus = 'open', $cwInbox = null, $unneJid = null, $supportId = null, $ncId = null, $shareId = null)
    {
        $me = (int)Yii::$app->user->id;
        $identity = Yii::$app->user->identity;
        $isAdmin = $identity !== null && $identity->isSystemAdmin();

        $cwConfig = ChatwootConfig::loadCurrent();
        $cwClient = new ChatwootClient($cwConfig);
        $cwInboxes = $cwConfig->isActive() ? $cwClient->listEnabledInboxes() : [];
        $reqCwInboxId = ($cwInbox !== null && $cwInbox !== '' && (int)$cwInbox > 0) ? (int)$cwInbox : null;

        if ($tab === 'calls') {
            $activeTab = 'calls';
        } elseif ($tab === 'shared' || ($shareId !== null && $shareId !== '')) {
            $activeTab = 'shared';
        } elseif ($tab === 'unne' || ($unneJid !== null && $unneJid !== '')) {
            $activeTab = 'unne';
        } elseif ($tab === 'support' || ($supportId !== null && $supportId !== '')) {
            $activeTab = 'support';
        } elseif (($cwId !== null && $cwId !== '') || $reqCwInboxId !== null) {
            $activeTab = 'whatsapp';
        } elseif ($userId !== null && $userId !== '') {
            $activeTab = 'internal';
        } elseif ($tab === 'whatsapp' || $tab === 'internal') {
            $activeTab = $tab;
        } else {
            $activeTab = 'internal';
        }

        $activeCwInboxId = $reqCwInboxId;
        if ($activeTab === 'whatsapp' && $activeCwInboxId === null && !empty($cwInboxes)) {
            if ($cwConfig->inboxId > 0) {
                foreach ($cwInboxes as $ib) {
                    if ((int)$ib['id'] === (int)$cwConfig->inboxId) {
                        $activeCwInboxId = (int)$ib['id'];
                        break;
                    }
                }
            }
            if ($activeCwInboxId === null) {
                $activeCwInboxId = (int)$cwInboxes[0]['id'];
            }
        }
        $activeCwInbox = null;
        if ($activeCwInboxId !== null) {
            foreach ($cwInboxes as $ib) {
                if ((int)$ib['id'] === $activeCwInboxId) {
                    $activeCwInbox = $ib;
                    break;
                }
            }
        }

        $cwStatus = in_array($cwStatus, ['open', 'pending', 'resolved', 'all'], true) ? $cwStatus : 'open';

        $partner = null;
        $messages = [];
        $lastId = 0;
        $partnerOnline = false;

        if ($activeTab === 'internal' && $userId !== null && $userId !== '') {
            $partner = $this->findPartner((int)$userId);
            $partnerOnline = $this->isOnline($partner);
            Message::markConversationRead($me, (int)$partner->id);

            $rows = Message::findConversation($me, (int)$partner->id)
                ->orderBy(['id' => SORT_DESC])
                ->limit(self::THREAD_PAGE_SIZE)
                ->all();
            $messages = array_reverse($rows);
            $lastId = $messages ? (int)end($messages)->id : 0;
        }

        $conversations = $this->getConversations($me);
        $this->scanInternalSupportRequests($me);

        $peopleQuery = User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->andWhere(['!=', 'id', $me]);

        $partnerIds = array_map(static fn(array $conversation): int => (int)$conversation['user']->id, $conversations);
        if (!empty($partnerIds)) {
            $peopleQuery->andWhere(['not in', 'id', $partnerIds]);
        }

        $people = $peopleQuery
            ->joinWith('profile')
            ->orderBy(['profile.firstname' => SORT_ASC, 'profile.lastname' => SORT_ASC, 'user.id' => SORT_ASC])
            ->limit(100)
            ->all();

        $recent = [];
        $seen = [];
        foreach ($conversations as $conversation) {
            $person = $conversation['user'];
            $recent[] = [
                'user' => $person,
                'unread' => (int)$conversation['unread'],
                'online' => $this->isOnline($person),
            ];
            $seen[(int)$person->id] = true;
        }
        foreach ($people as $person) {
            if (count($recent) >= self::RECENT_LIMIT) {
                break;
            }
            if (isset($seen[(int)$person->id])) {
                continue;
            }
            $recent[] = [
                'user' => $person,
                'unread' => 0,
                'online' => $this->isOnline($person),
            ];
        }

        // Chatwoot WhatsApp data + share permissions + automatic human-support scan
        $waAccess = ChatShare::resolveWhatsappAccess($identity);
        $cwCanAccess = $waAccess['fullAccess'] || !empty($waAccess['sharedThreadMap']);
        $cwCanReply = $waAccess['canReply'];
        $cwAccessDenied = false;

        $cwConversations = [];
        $cwUnreadTotal = 0;
        $cwError = null;
        $cwActive = null;
        $cwMessages = [];
        $cwLastId = 0;

        if ($cwConfig->isActive()) {
            if ($activeTab === 'whatsapp') {
                if (!$cwCanAccess) {
                    $cwAccessDenied = true;
                } else {
                    $listRes = $cwClient->listConversations($cwStatus, 1, $activeCwInboxId);
                    if ($listRes['ok']) {
                        $rawConvs = $listRes['conversations'];
                        if (!$waAccess['fullAccess']) {
                            $allowedIds = array_keys($waAccess['sharedThreadMap']);
                            $rawConvs = array_values(array_filter($rawConvs, static function (array $c) use ($allowedIds): bool {
                                return in_array((int)($c['id'] ?? 0), $allowedIds, true);
                            }));
                        }
                        $cwConversations = $rawConvs;
                        $cwUnreadTotal = $waAccess['fullAccess'] ? (int)$listRes['unread_total'] : count($cwConversations);
                        $this->scanWhatsappSupportRequests($cwConversations);
                    } else {
                        $cwError = $listRes['error'] ?? 'Erro ao carregar conversas do Chatwoot.';
                    }

                    if ($cwId !== null && $cwId !== '') {
                        $reqCwId = (int)$cwId;
                        if (!$waAccess['fullAccess'] && !isset($waAccess['sharedThreadMap'][$reqCwId])) {
                            $cwError = 'Esta conversa do WhatsApp não foi compartilhada com você.';
                        } else {
                            if (!$waAccess['fullAccess']) {
                                $cwCanReply = ($waAccess['sharedThreadMap'][$reqCwId] ?? ChatShare::PERM_VIEW) === ChatShare::PERM_REPLY;
                            }
                            $threadRes = $cwClient->getThread($reqCwId);
                            if ($threadRes['ok']) {
                                $cwActive = $threadRes['conversation'] ?? null;
                                $cwMessages = $threadRes['messages'];
                                $cwLastId = (int)$threadRes['last_id'];
                                if ($cwActive !== null) {
                                    if (!empty($cwActive['inbox_id'])) {
                                        $activeCwInboxId = (int)$cwActive['inbox_id'];
                                        foreach ($cwInboxes as $ib) {
                                            if ((int)$ib['id'] === $activeCwInboxId) {
                                                $activeCwInbox = $ib;
                                                break;
                                            }
                                        }
                                    }
                                    $this->scanWhatsappThreadForSupport($cwActive, $cwMessages);
                                }
                            } else {
                                $cwError = $threadRes['error'] ?? 'Conversa não encontrada no Chatwoot.';
                            }
                        }
                    }
                }
            } else {
                // Lightweight cached Chatwoot probe so the Suporte Humano tab appears automatically
                $this->probeChatwootSupportCached($cwClient);
            }
        }

        // Unne WhatsApp/Telegram native inbox inside /chat
        $unneAccess = ChatShare::resolveUnneAccess($identity);
        $unneAccessDenied = false;
        $unneConfigured = false;
        $unneThreads = [];
        $unneActive = null;
        $unneError = null;
        if ($activeTab === 'unne' && class_exists(\humhub\modules\unne\components\UnneApiClient::class)) {
            if (!$unneAccess['allowed']) {
                $unneAccessDenied = true;
            } else {
                $unneClient = new \humhub\modules\unne\components\UnneApiClient();
                $unneConfigured = $unneClient->isConfigured();
                if ($unneConfigured) {
                    $uRes = $unneClient->getGroupedThreads();
                    if ($uRes['ok']) {
                        $unneThreads = $uRes['threads'];
                        if ($unneJid !== null && $unneJid !== '') {
                            foreach ($unneThreads as $ut) {
                                if ((string)$ut['jid'] === (string)$unneJid) {
                                    $unneActive = $ut;
                                    break;
                                }
                            }
                        }
                        if ($unneActive === null && !empty($unneThreads)) {
                            $unneActive = $unneThreads[0];
                        }
                    } else {
                        $unneError = $uRes['error'] ?? 'Erro ao carregar conversas do Unne.';
                    }
                }
            }
        }

        // Human Support Tickets
        $supportTickets = SupportTicket::findOpen();
        $supportCount = count($supportTickets);
        $activeSupport = null;
        $threadChannel = $activeTab === 'whatsapp' ? 'whatsapp' : ($activeTab === 'unne' ? 'unne' : 'internal');

        if ($activeTab === 'support') {
            if ($supportId !== null && $supportId !== '') {
                $activeSupport = SupportTicket::findOne((int)$supportId);
            } elseif (!empty($supportTickets)) {
                $activeSupport = $supportTickets[0];
            }

            if ($activeSupport !== null) {
                if ($activeSupport->channel === SupportTicket::CHANNEL_WHATSAPP && $cwConfig->isActive()) {
                    $threadChannel = 'whatsapp';
                    $threadRes = $cwClient->getThread((int)$activeSupport->external_id);
                    if ($threadRes['ok']) {
                        $cwActive = $threadRes['conversation'] ?? null;
                        $cwMessages = $threadRes['messages'];
                        $cwLastId = (int)$threadRes['last_id'];
                    } else {
                        $cwError = $threadRes['error'] ?? 'Conversa não encontrada no Chatwoot.';
                    }
                } elseif ($activeSupport->channel === SupportTicket::CHANNEL_INTERNAL) {
                    $threadChannel = 'internal';
                    $targetUserId = (int)$activeSupport->external_id;
                    if ($targetUserId === $me) {
                        // If the current user originated the test/request, open the conversation with the recipient
                        $lastTriggerMsg = Message::find()
                            ->where(['sender_id' => $me])
                            ->orderBy(['id' => SORT_DESC])
                            ->one();
                        if ($lastTriggerMsg !== null && (int)$lastTriggerMsg->recipient_id !== $me) {
                            $targetUserId = (int)$lastTriggerMsg->recipient_id;
                        }
                    }
                    if ($targetUserId !== $me && $targetUserId > 0) {
                        $foundPartner = User::find()->where(['id' => $targetUserId, 'status' => User::STATUS_ENABLED])->one();
                        if ($foundPartner !== null) {
                            $partner = $foundPartner;
                            $partnerOnline = $this->isOnline($partner);
                            Message::markConversationRead($me, (int)$partner->id);
                            $rows = Message::findConversation($me, (int)$partner->id)
                                ->orderBy(['id' => SORT_DESC])
                                ->limit(self::THREAD_PAGE_SIZE)
                                ->all();
                            $messages = array_reverse($rows);
                            $lastId = $messages ? (int)end($messages)->id : 0;
                        }
                    }
                }
            }
        }

        $internalUnreadTotal = Message::getUnreadCount($me);

        // Compute Shared Files & Links stats for the right-hand panel
        $sharedStats = $threadChannel === 'whatsapp'
            ? $this->buildWhatsappSharedStats($cwMessages)
            : $this->buildInternalSharedStats($me, $partner, $messages);

        // Video Calls tab data (Nextcloud Talk + Google Meet)
        $hasNextcloud = Yii::$app->hasModule('nextcloud') && class_exists(NextcloudConnection::class);
        $ncConnections = [];
        $activeNcConn = null;
        $talkRooms = [];
        $talkError = null;
        $meetRooms = [];

        if ($activeTab === 'calls') {
            if ($hasNextcloud) {
                $ncConnections = NextcloudConnection::findVisibleForUser($identity);
                if ($ncId !== null && $ncId !== '' && (int)$ncId > 0) {
                    foreach ($ncConnections as $c) {
                        if ((int)$c->id === (int)$ncId) {
                            $activeNcConn = $c;
                            break;
                        }
                    }
                }
                if ($activeNcConn === null && !empty($ncConnections)) {
                    $activeNcConn = $ncConnections[0];
                }
                if ($activeNcConn !== null) {
                    $tRes = NextcloudClient::fromConnection($activeNcConn)->listTalkRooms();
                    if ($tRes['ok']) {
                        $talkRooms = $tRes['rooms'];
                    } else {
                        $talkError = $tRes['error'] ?? 'Não foi possível carregar salas do Nextcloud Talk.';
                    }
                }
            }
            if (Yii::$app->db->getTableSchema('chat_call_room', true) !== null) {
                $meetRooms = CallRoom::findVisibleForUser($identity);
            }
        }

        // Shared inboxes & conversations data
        $receivedShares = ChatShare::findReceivedByUser($identity);
        $managedShares = ChatShare::findManagedByUser($identity);
        $activeShare = null;
        $sharedThreadMessages = [];
        $sharedThreadUsers = [];
        $allTeamUsers = User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->andWhere(['!=', 'id', $me])
            ->joinWith('profile')
            ->orderBy(['profile.firstname' => SORT_ASC, 'profile.lastname' => SORT_ASC, 'user.id' => SORT_ASC])
            ->limit(150)
            ->all();

        if ($activeTab === 'shared' && $shareId !== null && $shareId !== '') {
            $cand = ChatShare::findOne((int)$shareId);
            if ($cand !== null && ($cand->canManage($identity) || (int)$cand->shared_with_user_id === 0 || (int)$cand->shared_with_user_id === $me)) {
                $activeShare = $cand;
                if ($cand->target_type === ChatShare::TYPE_THREAD_INTERNAL) {
                    $pair = ChatShare::parseInternalPairKey($cand->target_id);
                    if ($pair !== null) {
                        $rows = Message::findConversation($pair[0], $pair[1])
                            ->orderBy(['id' => SORT_DESC])
                            ->limit(self::THREAD_PAGE_SIZE)
                            ->all();
                        $sharedThreadMessages = array_reverse($rows);
                        foreach (User::find()->where(['id' => $pair])->all() as $u) {
                            $sharedThreadUsers[(int)$u->id] = $u;
                        }
                    }
                }
            }
        }

        return $this->render('index', [
            'activeTab' => $activeTab,
            'threadChannel' => $threadChannel,
            'isAdmin' => $isAdmin,
            'partner' => $partner,
            'partnerOnline' => $partnerOnline,
            'messages' => $messages,
            'lastId' => $lastId,
            'conversations' => $conversations,
            'people' => $people,
            'allTeamUsers' => $allTeamUsers,
            'recent' => $recent,
            'internalUnreadTotal' => $internalUnreadTotal,
            'supportTickets' => $supportTickets,
            'supportCount' => $supportCount,
            'activeSupport' => $activeSupport,
            'sharedStats' => $sharedStats,
            'cwConfig' => $cwConfig,
            'cwInboxes' => $cwInboxes,
            'activeCwInboxId' => $activeCwInboxId,
            'activeCwInbox' => $activeCwInbox,
            'cwIsDemo' => $cwClient->isDemo(),
            'cwStatus' => $cwStatus,
            'cwConversations' => $cwConversations,
            'cwUnreadTotal' => $cwUnreadTotal,
            'cwError' => $cwError,
            'cwActive' => $cwActive,
            'cwMessages' => $cwMessages,
            'cwLastId' => $cwLastId,
            'cwCanAccess' => $cwCanAccess,
            'cwCanReply' => $cwCanReply,
            'cwAccessDenied' => $cwAccessDenied,
            'waAccess' => $waAccess,
            'receivedShares' => $receivedShares,
            'managedShares' => $managedShares,
            'activeShare' => $activeShare,
            'sharedThreadMessages' => $sharedThreadMessages,
            'sharedThreadUsers' => $sharedThreadUsers,
            'hasNextcloud' => $hasNextcloud,
            'ncConnections' => $ncConnections,
            'activeNcConn' => $activeNcConn,
            'talkRooms' => $talkRooms,
            'talkError' => $talkError,
            'meetRooms' => $meetRooms,
            'unneConfigured' => $unneConfigured,
            'unneThreads' => $unneThreads,
            'unneActive' => $unneActive,
            'unneError' => $unneError,
            'unneAccess' => $unneAccess,
            'unneAccessDenied' => $unneAccessDenied,
        ]);
    }

    /**
     * Sends a text, image, audio or file message via Unne directly from /chat.
     */
    public function actionUnneSend()
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Método não permitido.');
        }
        $req = Yii::$app->request;
        $to = trim((string)$req->post('to', ''));
        $text = trim((string)$req->post('text', ''));
        $channel = trim((string)$req->post('channel', 'whatsapp')) ?: 'whatsapp';
        $contactName = trim((string)$req->post('contact_name', ''));
        $uploaded = UploadedFile::getInstanceByName('file');

        if ($to === '' || ($text === '' && $uploaded === null)) {
            if ($req->isAjax) {
                return $this->asJson(['ok' => false, 'error' => 'Digite uma mensagem ou anexe uma imagem/áudio/arquivo.']);
            }
            return $this->redirect(['index', 'tab' => 'unne', 'unneJid' => $to]);
        }

        $unneAccess = ChatShare::resolveUnneAccess(Yii::$app->user->identity);
        if (!$unneAccess['allowed'] || !$unneAccess['canReply']) {
            if ($req->isAjax) {
                return $this->asJson(['ok' => false, 'error' => 'Você tem acesso somente leitura (ou sem permissão) na caixa Unne.']);
            }
            Yii::$app->session->setFlash('error', 'Sem permissão para responder na caixa Unne.');
            return $this->redirect(['index', 'tab' => 'unne', 'unneJid' => $to]);
        }

        if (!class_exists(\humhub\modules\unne\components\UnneApiClient::class)) {
            return $this->asJson(['ok' => false, 'error' => 'Módulo Unne não está ativo.']);
        }

        $client = new \humhub\modules\unne\components\UnneApiClient();
        $res = $client->sendMessage(
            $to,
            $text,
            $channel,
            $contactName,
            $uploaded ? $uploaded->tempName : null,
            $uploaded ? $uploaded->name : null,
            $uploaded ? ($uploaded->type ?: 'application/octet-stream') : null
        );

        if ($req->isAjax) {
            $labelText = $text;
            if ($uploaded !== null && $labelText === '') {
                $isAudio = strpos((string)$uploaded->type, 'audio/') === 0;
                $isImage = strpos((string)$uploaded->type, 'image/') === 0;
                $labelText = $isAudio ? '🎤 Áudio enviado' : ($isImage ? '🖼️ Imagem enviada: ' . $uploaded->name : '📎 Arquivo enviado: ' . $uploaded->name);
            }
            return $this->asJson([
                'ok' => $res['ok'],
                'error' => $res['error'] ?? '',
                'message' => [
                    'from_me' => true,
                    'text' => $labelText,
                    'timestamp' => time(),
                    'time_label' => date('H:i'),
                ],
            ]);
        }

        if (!$res['ok']) {
            Yii::$app->session->setFlash('error', 'Erro ao enviar via Unne: ' . ($res['error'] ?: 'Falha desconhecida.'));
        }
        return $this->redirect(['index', 'tab' => 'unne', 'unneJid' => $to]);
    }

    /**
     * Returns latest messages for an active Unne thread inside /chat.
     */
    public function actionUnneMessages($jid = '')
    {
        $unneAccess = ChatShare::resolveUnneAccess(Yii::$app->user->identity);
        if (!$unneAccess['allowed']) {
            return $this->asJson(['ok' => false, 'messages' => [], 'error' => 'Sem permissão na caixa Unne.']);
        }
        if (!class_exists(\humhub\modules\unne\components\UnneApiClient::class)) {
            return $this->asJson(['ok' => false, 'messages' => [], 'error' => 'Módulo Unne não está ativo.']);
        }
        $client = new \humhub\modules\unne\components\UnneApiClient();
        $res = $client->getGroupedThreads();
        if (!$res['ok']) {
            return $this->asJson(['ok' => false, 'messages' => [], 'error' => $res['error'] ?? 'Erro.']);
        }
        foreach ($res['threads'] as $t) {
            if ((string)$t['jid'] === (string)$jid) {
                return $this->asJson(['ok' => true, 'messages' => $t['messages']]);
            }
        }
        return $this->asJson(['ok' => true, 'messages' => []]);
    }

    /**
     * Admin configuration page for Chatwoot (WhatsApp) credentials.
     */
    public function actionChatwootConfig()
    {
        $this->requireAdmin();
        $config = ChatwootConfig::loadCurrent();
        $saved = false;
        $inboxes = [];
        $testMessage = null;
        $testOk = null;

        if (Yii::$app->request->isPost) {
            if (Yii::$app->request->post('clear_token') === '1') {
                $config->clearToken();
                $saved = true;
            } else {
                $existingToken = $config->apiToken;
                $config->load(Yii::$app->request->post());
                if (trim($config->apiToken) === '' && $existingToken !== '') {
                    $config->apiToken = $existingToken;
                }
                if ($config->save()) {
                    $saved = true;
                }
            }
        }

        if ($config->isConfigured()) {
            $cwRefresher = new ChatwootClient($config);
            $cwRefresher->clearInboxCache();
            $res = $cwRefresher->testConnection();
            $testOk = $res['ok'];
            $inboxes = $res['inboxes'];
            $testMessage = $res['ok']
                ? ('Conectado com sucesso! ' . count($inboxes) . ' caixa(s) de entrada encontrada(s).')
                : ($res['error'] ?? 'Não foi possível conectar.');
        }

        $this->view->setPageTitle('Configurar Chatwoot (WhatsApp)');

        return $this->render('chatwoot-config', [
            'config' => $config,
            'saved' => $saved,
            'inboxes' => $inboxes,
            'testOk' => $testOk,
            'testMessage' => $testMessage,
        ]);
    }

    /**
     * AJAX credential test & inbox discovery from the config page.
     */
    public function actionChatwootTest()
    {
        $this->requireAdmin();
        if (!Yii::$app->request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $current = ChatwootConfig::loadCurrent();
        $probe = new ChatwootConfig();
        $probe->load(Yii::$app->request->post());
        if (trim($probe->apiToken) === '' && $current->apiToken !== '') {
            $probe->apiToken = $current->apiToken;
        }

        $res = (new ChatwootClient($probe))->testConnection();
        return $this->asJson($res);
    }

    /**
     * JSON endpoint returning Chatwoot WhatsApp conversations.
     */
    public function actionChatwootConversations($status = 'open', $page = 1, $inboxId = null)
    {
        $client = new ChatwootClient();
        $ib = ($inboxId !== null && (int)$inboxId > 0) ? (int)$inboxId : null;
        return $this->asJson($client->listConversations((string)$status, (int)$page, $ib));
    }

    /**
     * JSON polling endpoint returning newly arrived WhatsApp messages rendered as HTML.
     */
    public function actionChatwootMessages($conversationId, $afterId = 0)
    {
        $conversationId = (int)$conversationId;
        $afterId = max(0, (int)$afterId);

        $client = new ChatwootClient();
        $res = $client->getThread($conversationId, $afterId);
        if (!$res['ok']) {
            return $this->asJson([
                'success' => false,
                'error' => $res['error'] ?? 'Falha ao atualizar conversa.',
            ]);
        }

        $html = '';
        $conv = $res['conversation'] ?? [];
        $contact = $conv['contact'] ?? [];
        $contactName = (string)($contact['name'] ?? ('Contato #' . $conversationId));
        $contactPhone = (string)($contact['phone'] ?? '');
        $contactAvatar = (string)($contact['avatar'] ?? '');
        $convLabels = isset($conv['labels']) && is_array($conv['labels']) ? $conv['labels'] : [];

        foreach ($res['messages'] as $msg) {
            $html .= $this->renderPartial('_chatwoot_message', ['msg' => $msg]);
            if (
                empty($msg['is_outgoing'])
                && empty($msg['is_private'])
                && empty($msg['is_activity'])
                && SupportTicket::matchesHumanSupport((string)($msg['content'] ?? ''), $convLabels)
            ) {
                SupportTicket::registerRequest(
                    SupportTicket::CHANNEL_WHATSAPP,
                    $conversationId,
                    $contactName,
                    (string)($msg['content'] ?? 'Solicitação de suporte humano'),
                    (int)($msg['created_at'] ?? time()),
                    $contactPhone !== '' ? $contactPhone : null,
                    $contactAvatar !== '' ? $contactAvatar : null
                );
            }
        }

        return $this->asJson([
            'success' => true,
            'html' => $html,
            'lastId' => (int)$res['last_id'],
            'status' => $conv['status'] ?? 'open',
            'supportCount' => SupportTicket::getOpenCount(),
        ]);
    }

    /**
     * Sends an outgoing WhatsApp message (or private note) through Chatwoot.
     * Supports local uploads, files picked from Drive (driveFileId), and external URLs (externalUrl).
     */
    public function actionChatwootSend()
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $conversationId = (int)$request->post('conversationId');
        $text = trim((string)$request->post('message', ''));
        $isPrivate = in_array((string)$request->post('private', '0'), ['1', 'true', 'on'], true);
        $file = UploadedFile::getInstanceByName('attachment');
        $driveFileId = (int)$request->post('driveFileId', 0);
        $externalUrl = trim((string)$request->post('externalUrl', ''));
        $externalName = trim((string)$request->post('externalName', ''));
        $localFile = null;

        if ($conversationId <= 0) {
            return $this->asJson(['success' => false, 'errors' => ['message' => 'Conversa inválida.']]);
        }

        $waAccess = ChatShare::resolveWhatsappAccess(Yii::$app->user->identity);
        $allowedReply = $waAccess['canReply']
            || (($waAccess['sharedThreadMap'][$conversationId] ?? null) === ChatShare::PERM_REPLY);
        if (!$allowedReply) {
            return $this->asJson(['success' => false, 'errors' => ['message' => 'Você tem permissão somente leitura nesta conversa compartilhada.']]);
        }

        if ($driveFileId > 0) {
            $driveFile = $this->resolveDriveFileForUser($driveFileId);
            if ($driveFile === null || !is_file($driveFile->getDiskPath())) {
                return $this->asJson(['success' => false, 'errors' => ['message' => 'Arquivo do Drive não encontrado ou sem permissão.']]);
            }
            $localFile = [
                'path' => $driveFile->getDiskPath(),
                'mime' => $driveFile->mime_type ?: 'application/octet-stream',
                'name' => $driveFile->original_name ?: $driveFile->name,
                'public_url' => $driveFile->getPublicUrl(),
                'media_type' => $driveFile->media_type,
            ];
        } elseif ($externalUrl !== '') {
            if (!filter_var($externalUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($externalUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                return $this->asJson(['success' => false, 'errors' => ['message' => 'Informe uma URL externa válida (http:// ou https://).']]);
            }
            $label = $externalName !== '' ? $externalName : (basename((string)parse_url($externalUrl, PHP_URL_PATH)) ?: (string)parse_url($externalUrl, PHP_URL_HOST));
            $linkLine = '📎 ' . $label . ': ' . $externalUrl;
            $text = $text !== '' ? ($text . "\n" . $linkLine) : $linkLine;
        }

        $client = new ChatwootClient();
        $res = $client->sendMessage($conversationId, $text, $isPrivate, $file, $localFile);
        if (!$res['ok'] || empty($res['message'])) {
            $err = $res['error'] ?? 'Não foi possível enviar a mensagem para o WhatsApp.';
            if ($request->isAjax) {
                return $this->asJson(['success' => false, 'errors' => ['message' => $err]]);
            }
            Yii::$app->session->setFlash('error', $err);
            return $this->redirect(['index', 'tab' => 'whatsapp', 'cwId' => $conversationId]);
        }

        $msg = $res['message'];
        if ($request->isAjax) {
            return $this->asJson([
                'success' => true,
                'id' => (int)$msg['id'],
                'html' => $this->renderPartial('_chatwoot_message', ['msg' => $msg]),
                'unread' => Message::getUnreadCount((int)Yii::$app->user->id),
                'supportCount' => SupportTicket::getOpenCount(),
            ]);
        }

        return $this->redirect(['index', 'tab' => 'whatsapp', 'cwId' => $conversationId]);
    }

    /**
     * Toggles Chatwoot conversation status (open <-> resolved).
     */
    public function actionChatwootStatus()
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $conversationId = (int)$request->post('conversationId');
        $status = (string)$request->post('status', 'resolved');

        $client = new ChatwootClient();
        $res = $client->toggleStatus($conversationId, $status);

        if ($request->isAjax) {
            return $this->asJson($res);
        }

        return $this->redirect(['index', 'tab' => 'whatsapp', 'cwId' => $conversationId, 'cwStatus' => $status === 'resolved' ? 'all' : 'open']);
    }

    /**
     * Optional Chatwoot webhook receiver (for real-time push notifications from Chatwoot).
     */
    public function actionChatwootWebhook()
    {
        $config = ChatwootConfig::loadCurrent();
        if ($config->webhookToken !== '') {
            $provided = (string)(Yii::$app->request->get('token') ?: Yii::$app->request->headers->get('X-Chatwoot-Token', ''));
            if (!hash_equals($config->webhookToken, $provided)) {
                throw new HttpException(401, 'Token de webhook inválido.');
            }
        }

        $raw = (string)Yii::$app->request->getRawBody();
        $payload = json_decode($raw, true);
        if (is_array($payload)) {
            Yii::$app->cache->set('chat.chatwoot.last_webhook_at', time(), 3600);
            $this->inspectChatwootWebhookForSupport($payload);
        }

        return $this->asJson(['ok' => true]);
    }

    /**
     * Resolves an open Human Support ticket (removes it from the Suporte Humano queue).
     */
    public function actionSupportResolve()
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $ticketId = (int)$request->post('ticketId', 0);
        $ticket = SupportTicket::findOne($ticketId);
        if ($ticket === null) {
            if ($request->isAjax) {
                return $this->asJson(['ok' => false, 'error' => 'Solicitação de suporte não encontrada.']);
            }
            return $this->redirect(['index', 'tab' => 'support']);
        }

        $ticket->markResolved((int)Yii::$app->user->id);

        if ($request->isAjax) {
            return $this->asJson([
                'ok' => true,
                'supportCount' => SupportTicket::getOpenCount(),
            ]);
        }

        $remaining = SupportTicket::getOpenCount();
        return $this->redirect(['index', 'tab' => $remaining > 0 ? 'support' : 'internal']);
    }

    /**
     * Allows flagging a conversation manually into the Suporte Humano tab.
     */
    public function actionSupportFlag()
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $channel = (string)$request->post('channel', SupportTicket::CHANNEL_WHATSAPP);
        $externalId = (int)$request->post('externalId', 0);
        $contactName = trim((string)$request->post('contactName', ''));
        $contactMeta = trim((string)$request->post('contactMeta', ''));
        $message = trim((string)$request->post('message', 'Solicitação de suporte humano'));

        if (!in_array($channel, [SupportTicket::CHANNEL_WHATSAPP, SupportTicket::CHANNEL_INTERNAL], true) || $externalId <= 0) {
            return $this->asJson(['ok' => false, 'error' => 'Dados inválidos.']);
        }

        $ticket = SupportTicket::registerRequest(
            $channel,
            $externalId,
            $contactName !== '' ? $contactName : ('Usuário #' . $externalId),
            $message,
            time(),
            $contactMeta !== '' ? $contactMeta : null
        );

        if ($request->isAjax) {
            return $this->asJson([
                'ok' => $ticket !== null,
                'ticketId' => $ticket ? (int)$ticket->id : 0,
                'supportCount' => SupportTicket::getOpenCount(),
            ]);
        }

        return $this->redirect(['index', 'tab' => 'support', 'supportId' => $ticket ? (int)$ticket->id : null]);
    }

    /**
     * Stores a new internal message (supports local upload, Drive file, or external URL attachment).
     */
    public function actionSend()
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $message = new Message();
        $message->recipient_id = (int)$request->post('recipientId');
        $message->message = (string)$request->post('message');

        $file = UploadedFile::getInstanceByName('attachment');
        $driveFileId = (int)$request->post('driveFileId', 0);
        $externalUrl = trim((string)$request->post('externalUrl', ''));
        $externalName = trim((string)$request->post('externalName', ''));

        $message->hasPendingAttachment = $file !== null || $driveFileId > 0 || $externalUrl !== '';

        if (!$message->validate()) {
            return $this->sendError($message->getFirstErrors(), $request, (int)$message->recipient_id);
        }

        $storedPath = null;

        if ($driveFileId > 0) {
            $driveFile = $this->resolveDriveFileForUser($driveFileId);
            if ($driveFile === null) {
                return $this->sendError(['message' => 'Arquivo do Drive não encontrado ou sem permissão.'], $request, (int)$message->recipient_id);
            }
            $mappedType = match ($driveFile->media_type) {
                'image' => Message::TYPE_IMAGE,
                'audio' => Message::TYPE_AUDIO,
                'video' => Message::TYPE_VIDEO,
                default => Message::TYPE_FILE,
            };
            $message->attachment_path = $driveFile->getPublicUrl();
            $message->attachment_type = $mappedType;
            $message->attachment_name = mb_substr($driveFile->original_name ?: $driveFile->name, 0, 250);
            $message->attachment_mime = mb_substr($driveFile->mime_type ?: 'application/octet-stream', 0, 100);
            $message->attachment_size = (int)$driveFile->size_bytes;
            $message->attachment_meta = 'drive:' . (int)$driveFile->id;
        } elseif ($externalUrl !== '') {
            if (!filter_var($externalUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($externalUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                return $this->sendError(['message' => 'Informe um link externo válido começando com http:// ou https://.'], $request, (int)$message->recipient_id);
            }
            $ext = strtolower((string)pathinfo((string)parse_url($externalUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $extType = Message::TYPE_IMAGE;
            } elseif (in_array($ext, ['mp4', 'webm', 'mov', 'ogv', 'm4v'], true)) {
                $extType = Message::TYPE_VIDEO;
            } elseif (in_array($ext, ['mp3', 'wav', 'ogg', 'm4a', 'aac'], true)) {
                $extType = Message::TYPE_AUDIO;
            } else {
                $extType = Message::TYPE_FILE;
            }
            $fallbackName = basename((string)parse_url($externalUrl, PHP_URL_PATH));
            if ($fallbackName === '' || $fallbackName === '/') {
                $fallbackName = (string)(parse_url($externalUrl, PHP_URL_HOST) ?: 'Anexo externo');
            }
            $message->attachment_path = mb_substr($externalUrl, 0, 500);
            $message->attachment_type = $extType;
            $message->attachment_name = mb_substr($externalName !== '' ? $externalName : $fallbackName, 0, 250);
            $message->attachment_mime = 'text/uri-list';
            $message->attachment_size = 0;
            $message->attachment_meta = 'external';
        } elseif ($file !== null) {
            try {
                $stored = $this->storeAttachment($file, (int)$request->post('duration'));
            } catch (\RuntimeException $e) {
                return $this->sendError(['message' => $e->getMessage()], $request, (int)$message->recipient_id);
            }

            $message->attachment_path = $stored['path'];
            $message->attachment_type = $stored['type'];
            $message->attachment_name = $stored['name'];
            $message->attachment_mime = $stored['mime'];
            $message->attachment_size = $stored['size'];
            $message->attachment_meta = $stored['meta'];
            $storedPath = $stored['absolute'];
        }

        if ($message->save()) {
            // Automatically trigger human support tab if message requests human support
            if (SupportTicket::matchesHumanSupport((string)$message->message)) {
                $senderUser = Yii::$app->user->identity;
                if ($senderUser !== null) {
                    SupportTicket::registerRequest(
                        SupportTicket::CHANNEL_INTERNAL,
                        (int)$senderUser->id,
                        $senderUser->displayName,
                        (string)$message->message,
                        (int)$message->created_at,
                        '@' . $senderUser->username
                    );
                }
            }

            if ($request->isAjax) {
                return $this->asJson([
                    'success' => true,
                    'id' => (int)$message->id,
                    'html' => $this->renderPartial('_message', ['message' => $message]),
                    'unread' => Message::getUnreadCount((int)Yii::$app->user->id),
                    'supportCount' => SupportTicket::getOpenCount(),
                ]);
            }

            return $this->redirect(['index', 'userId' => (int)$message->recipient_id]);
        }

        if ($storedPath !== null && is_file($storedPath)) {
            @unlink($storedPath);
        }

        return $this->sendError($message->getFirstErrors(), $request, (int)$message->recipient_id);
    }

    protected function sendError(array $errors, $request, int $recipientId)
    {
        if ($request->isAjax) {
            return $this->asJson([
                'success' => false,
                'errors' => $errors,
            ]);
        }

        Yii::$app->session->setFlash('error', $errors ? reset($errors) : 'Não foi possível enviar a mensagem.');

        return $this->redirect(['index', 'userId' => $recipientId ?: null]);
    }

    public function actionMessages($userId, $afterId = 0)
    {
        $me = (int)Yii::$app->user->id;
        $partner = $this->findPartner((int)$userId);
        $afterId = max(0, (int)$afterId);

        $rows = Message::findConversation($me, (int)$partner->id)
            ->andWhere(['>', 'id', $afterId])
            ->orderBy(['id' => SORT_DESC])
            ->limit(self::THREAD_PAGE_SIZE)
            ->all();
        $rows = array_reverse($rows);

        Message::markConversationRead($me, (int)$partner->id);

        $html = '';
        $lastId = $afterId;
        foreach ($rows as $row) {
            $html .= $this->renderPartial('_message', ['message' => $row]);
            $lastId = (int)$row->id;
            if ((int)$row->sender_id !== $me && SupportTicket::matchesHumanSupport((string)$row->message)) {
                SupportTicket::registerRequest(
                    SupportTicket::CHANNEL_INTERNAL,
                    (int)$partner->id,
                    $partner->displayName,
                    (string)$row->message,
                    (int)$row->created_at,
                    '@' . $partner->username
                );
            }
        }

        return $this->asJson([
            'success' => true,
            'html' => $html,
            'lastId' => $lastId,
            'unread' => Message::getUnreadCount($me),
            'supportCount' => SupportTicket::getOpenCount(),
            'partnerOnline' => $this->isOnline($partner),
        ]);
    }

    public function actionUnread()
    {
        $me = (int)Yii::$app->user->id;
        $this->scanInternalSupportRequests($me);

        return $this->asJson([
            'unread' => Message::getUnreadCount($me),
            'supportCount' => SupportTicket::getOpenCount(),
        ]);
    }

    public function actionAttachment($id)
    {
        $me = (int)Yii::$app->user->id;

        $message = Message::find()
            ->where(['id' => (int)$id])
            ->andWhere([
                'or',
                ['sender_id' => $me],
                ['recipient_id' => $me],
            ])
            ->one();

        if ($message === null || !$message->hasAttachment()) {
            throw new NotFoundHttpException('Anexo não encontrado.');
        }

        $path = $message->getAttachmentAbsolutePath();
        $base = realpath(Yii::getAlias('@webroot') . '/uploads/chat');
        $real = $path !== null ? realpath($path) : false;

        if ($real === false || $base === false || strncmp($real, $base . DIRECTORY_SEPARATOR, strlen($base) + 1) !== 0) {
            throw new NotFoundHttpException('Anexo não encontrado.');
        }

        $extension = pathinfo($real, PATHINFO_EXTENSION);

        return Yii::$app->response->sendFile(
            $real,
            $message->attachment_name ?: ('anexo.' . $extension),
            [
                'mimeType' => $message->attachment_mime ?: 'application/octet-stream',
                'inline' => true,
            ],
        );
    }

    protected function storeAttachment(UploadedFile $file, int $duration): array
    {
        if ($file->error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Não foi possível receber o arquivo. Tente novamente.');
        }

        $mime = (string)(new \finfo(FILEINFO_MIME_TYPE))->file($file->tempName);

        if (isset(self::IMAGE_MIME_TYPES[$mime])) {
            $type = Message::TYPE_IMAGE;
            $extension = self::IMAGE_MIME_TYPES[$mime];

            if ($file->size > Message::MAX_IMAGE_BYTES) {
                throw new \RuntimeException('A imagem deve ter no máximo 8 MB.');
            }

            if (@getimagesize($file->tempName) === false) {
                throw new \RuntimeException('A imagem enviada é inválida.');
            }
        } elseif (isset(self::AUDIO_MIME_TYPES[$mime])) {
            $type = Message::TYPE_AUDIO;
            $extension = self::AUDIO_MIME_TYPES[$mime];

            if ($file->size > Message::MAX_AUDIO_BYTES) {
                throw new \RuntimeException('O áudio deve ter no máximo 25 MB.');
            }

            $duration = min(max(0, $duration), Message::MAX_AUDIO_SECONDS);
        } elseif (isset(self::VIDEO_MIME_TYPES[$mime])) {
            $type = Message::TYPE_VIDEO;
            $extension = self::VIDEO_MIME_TYPES[$mime];

            if ($file->size > Message::MAX_FILE_BYTES) {
                throw new \RuntimeException('O vídeo deve ter no máximo 50 MB.');
            }
        } elseif (isset(self::FILE_MIME_TYPES[$mime])) {
            $type = Message::TYPE_FILE;
            $extension = self::FILE_MIME_TYPES[$mime];

            if ($file->size > Message::MAX_FILE_BYTES) {
                throw new \RuntimeException('O arquivo deve ter no máximo 50 MB.');
            }
        } else {
            throw new \RuntimeException('Formato não suportado. Envie imagem, vídeo, áudio, PDF, documento, planilha ou ZIP.');
        }

        $relativeDir = 'uploads/chat/' . date('Y/m');
        $absoluteDir = Yii::getAlias('@webroot') . '/' . $relativeDir;
        FileHelper::createDirectory($absoluteDir, 0775, true);

        $fileName = Yii::$app->security->generateRandomString(24) . '.' . $extension;
        $absolutePath = $absoluteDir . '/' . $fileName;

        if (!$file->saveAs($absolutePath, false)) {
            throw new \RuntimeException('Não foi possível salvar o arquivo. Tente novamente.');
        }

        $originalName = trim((string)$file->name);
        if ($originalName === '') {
            $originalName = $type === Message::TYPE_IMAGE ? 'imagem.' . $extension : 'audio.' . $extension;
        }

        return [
            'path' => $relativeDir . '/' . $fileName,
            'absolute' => $absolutePath,
            'type' => $type,
            'name' => mb_substr($originalName, 0, 250),
            'mime' => $mime,
            'size' => (int)$file->size,
            'meta' => $type === Message::TYPE_AUDIO && $duration > 0 ? (string)$duration : null,
        ];
    }

    protected function isOnline(User $user): bool
    {
        return (new IsOnlineService($user))->getStatus();
    }

    protected function getConversations(int $me): array
    {
        $latest = [];
        $order = [];

        $rows = Message::find()
            ->where([
                'or',
                ['sender_id' => $me],
                ['recipient_id' => $me],
            ])
            ->orderBy(['id' => SORT_DESC])
            ->limit(300)
            ->all();

        foreach ($rows as $row) {
            $partnerId = (int)($row->sender_id === $me ? $row->recipient_id : $row->sender_id);
            if (!isset($latest[$partnerId])) {
                $latest[$partnerId] = $row;
                $order[] = $partnerId;
            }
        }

        if (empty($order)) {
            return [];
        }

        $users = User::find()
            ->where(['id' => $order, 'status' => User::STATUS_ENABLED])
            ->indexBy('id')
            ->all();

        $unreadRows = (new Query())
            ->select(['sender_id', 'cnt' => 'COUNT(*)'])
            ->from('chat_message')
            ->where(['recipient_id' => $me, 'read_at' => null])
            ->groupBy('sender_id')
            ->all();
        $unread = array_column($unreadRows, 'cnt', 'sender_id');

        $conversations = [];
        foreach ($order as $partnerId) {
            if (!isset($users[$partnerId])) {
                continue;
            }

            $conversations[] = [
                'user' => $users[$partnerId],
                'last' => $latest[$partnerId],
                'unread' => (int)($unread[$partnerId] ?? 0),
            ];
        }

        return $conversations;
    }

    protected function findPartner(int $userId): User
    {
        if ($userId === (int)Yii::$app->user->id) {
            throw new NotFoundHttpException('Você não pode conversar consigo mesmo.');
        }

        $partner = User::find()
            ->where(['id' => $userId, 'status' => User::STATUS_ENABLED])
            ->one();

        if ($partner === null) {
            throw new NotFoundHttpException('Pessoa não encontrada.');
        }

        return $partner;
    }

    protected function requireAdmin(): void
    {
        $identity = Yii::$app->user->identity;
        if ($identity === null || !$identity->isSystemAdmin()) {
            throw new ForbiddenHttpException('Apenas administradores podem configurar a integração do Chatwoot.');
        }
    }

    /**
     * Aggregates images, voice notes, other attachments and links shared in an internal chat
     * (either the active 1:1 thread or across all of the user's internal threads when none is selected).
     *
     * @param Message[] $threadMessages
     * @return array<string, mixed>
     */
    protected function buildInternalSharedStats(int $me, ?User $partner, array $threadMessages): array
    {
        $source = $threadMessages;
        if ($partner === null) {
            $source = Message::find()
                ->where(['or', ['sender_id' => $me], ['recipient_id' => $me]])
                ->orderBy(['id' => SORT_DESC])
                ->limit(200)
                ->all();
        }

        $photos = [];
        $audios = [];
        $docs = [];
        $links = [];
        $photoBytes = 0;
        $audioBytes = 0;
        $docBytes = 0;
        $seenLinks = [];

        foreach ($source as $msg) {
            $time = date('d/m H:i', (int)$msg->created_at);
            if ($msg->hasAttachment()) {
                $url = (string)$msg->getAttachmentUrl();
                $size = (int)$msg->attachment_size;
                $name = (string)($msg->attachment_name ?: 'Anexo');

                if ($msg->isImage()) {
                    $photoBytes += $size;
                    $photos[] = ['url' => $url, 'name' => $name, 'size' => $size, 'time' => $time];
                } elseif ($msg->isAudio()) {
                    $audioBytes += $size;
                    $audios[] = ['url' => $url, 'name' => $name, 'size' => $size, 'time' => $time, 'duration' => $msg->getAudioDurationLabel()];
                } else {
                    $docBytes += $size;
                    $docs[] = ['url' => $url, 'name' => $name, 'size' => $size, 'time' => $time];
                }
            }

            $text = (string)$msg->message;
            if ($text !== '' && preg_match_all('#https?://[^\s<>"\')]+#i', $text, $matches)) {
                foreach ($matches[0] as $rawUrl) {
                    $clean = rtrim($rawUrl, '.,;:!?');
                    if (isset($seenLinks[$clean])) {
                        continue;
                    }
                    $seenLinks[$clean] = true;
                    $host = (string)(parse_url($clean, PHP_URL_HOST) ?: $clean);
                    $links[] = ['url' => $clean, 'host' => $host, 'time' => $time];
                }
            }
        }

        return [
            'totalFiles' => count($photos) + count($audios) + count($docs),
            'totalLinks' => count($links),
            'photos' => $photos,
            'photoBytes' => $photoBytes,
            'photoSizeLabel' => $this->formatBytes($photoBytes),
            'audios' => $audios,
            'audioBytes' => $audioBytes,
            'audioSizeLabel' => $this->formatBytes($audioBytes),
            'docs' => $docs,
            'docBytes' => $docBytes,
            'docSizeLabel' => $this->formatBytes($docBytes),
            'links' => $links,
        ];
    }

    /**
     * Aggregates images, audios, videos/docs and links shared in a WhatsApp Chatwoot thread.
     *
     * @param array<int, array<string, mixed>> $cwMessages
     * @return array<string, mixed>
     */
    protected function buildWhatsappSharedStats(array $cwMessages): array
    {
        $photos = [];
        $audios = [];
        $docs = [];
        $links = [];
        $seenLinks = [];

        foreach ($cwMessages as $msg) {
            $time = date('d/m H:i', (int)($msg['created_at'] ?? time()));
            $attachments = is_array($msg['attachments'] ?? null) ? $msg['attachments'] : [];
            foreach ($attachments as $att) {
                $url = (string)($att['data_url'] ?? '');
                if ($url === '') {
                    continue;
                }
                $fType = (string)($att['file_type'] ?? 'file');
                $name = basename((string)parse_url($url, PHP_URL_PATH)) ?: 'Anexo';

                if ($fType === 'image') {
                    $photos[] = ['url' => $url, 'name' => $name, 'size' => 0, 'time' => $time];
                } elseif ($fType === 'audio') {
                    $audios[] = ['url' => $url, 'name' => $name, 'size' => 0, 'time' => $time, 'duration' => null];
                } else {
                    $docs[] = ['url' => $url, 'name' => $name, 'size' => 0, 'time' => $time];
                }
            }

            $content = (string)($msg['content'] ?? '');
            if ($content !== '' && preg_match_all('#https?://[^\s<>"\')]+#i', $content, $matches)) {
                foreach ($matches[0] as $rawUrl) {
                    $clean = rtrim($rawUrl, '.,;:!?');
                    if (isset($seenLinks[$clean])) {
                        continue;
                    }
                    $seenLinks[$clean] = true;
                    $host = (string)(parse_url($clean, PHP_URL_HOST) ?: $clean);
                    $links[] = ['url' => $clean, 'host' => $host, 'time' => $time];
                }
            }
        }

        return [
            'totalFiles' => count($photos) + count($audios) + count($docs),
            'totalLinks' => count($links),
            'photos' => $photos,
            'photoBytes' => 0,
            'photoSizeLabel' => count($photos) . ' mídia(s)',
            'audios' => $audios,
            'audioBytes' => 0,
            'audioSizeLabel' => count($audios) . ' áudio(s)',
            'docs' => $docs,
            'docBytes' => 0,
            'docSizeLabel' => count($docs) . ' arquivo(s)',
            'links' => $links,
        ];
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }

    protected function resolveDriveFileForUser(int $driveFileId): ?DriveFile
    {
        if ($driveFileId <= 0 || !Yii::$app->hasModule('drive') || !class_exists(DriveFile::class)) {
            return null;
        }
        $user = Yii::$app->user->identity;
        $df = DriveFile::findOne(['id' => $driveFileId, 'is_trashed' => 0]);
        if ($df === null || !$df->canView($user)) {
            return null;
        }
        return $df;
    }

    protected function scanInternalSupportRequests(int $me): void
    {
        if (!SupportTicket::tableExists()) {
            return;
        }

        $recentMsgs = Message::find()
            ->with(['sender', 'sender.profile'])
            ->orderBy(['id' => SORT_DESC])
            ->limit(150)
            ->all();

        $seenSenders = [];
        foreach ($recentMsgs as $msg) {
            $senderId = (int)$msg->sender_id;
            if (isset($seenSenders[$senderId])) {
                continue;
            }
            if (SupportTicket::matchesHumanSupport((string)$msg->message)) {
                $seenSenders[$senderId] = true;
                $sender = $msg->sender;
                SupportTicket::registerRequest(
                    SupportTicket::CHANNEL_INTERNAL,
                    $senderId,
                    $sender !== null ? $sender->displayName : ('Usuário #' . $senderId),
                    (string)$msg->message,
                    (int)$msg->created_at,
                    $sender !== null ? ('@' . $sender->username) : null
                );
            }
        }
    }

    /**
     * @param array<int, array<string, mixed>> $conversations
     */
    protected function scanWhatsappSupportRequests(array $conversations): void
    {
        if (!SupportTicket::tableExists()) {
            return;
        }

        foreach ($conversations as $conv) {
            $convId = (int)($conv['id'] ?? 0);
            if ($convId <= 0 || (($conv['status'] ?? 'open') === 'resolved')) {
                continue;
            }

            $contact = is_array($conv['contact'] ?? null) ? $conv['contact'] : [];
            $name = (string)($contact['name'] ?? ('Contato #' . $convId));
            $phone = (string)($contact['phone'] ?? '');
            $avatar = (string)($contact['avatar'] ?? '');
            $labels = is_array($conv['labels'] ?? null) ? $conv['labels'] : [];

            $matchedText = '';
            $matchedAt = (int)($conv['last_activity_at'] ?? time());
            $matched = false;

            if (SupportTicket::matchesHumanSupport('', $labels)) {
                $matched = true;
                $lastMsg = $conv['last_message'] ?? null;
                $matchedText = is_array($lastMsg) && !empty($lastMsg['content'])
                    ? (string)$lastMsg['content']
                    : ('Etiqueta: ' . implode(', ', $labels));
            } else {
                $msgs = is_array($conv['recent_messages'] ?? null) ? $conv['recent_messages'] : [];
                if (empty($msgs) && is_array($conv['last_message'] ?? null)) {
                    $msgs = [$conv['last_message']];
                }
                foreach (array_reverse($msgs) as $m) {
                    if (!empty($m['is_private']) || !empty($m['is_activity'])) {
                        continue;
                    }
                    $txt = (string)($m['content'] ?? '');
                    if (SupportTicket::matchesHumanSupport($txt)) {
                        $matched = true;
                        $matchedText = $txt;
                        $matchedAt = (int)($m['created_at'] ?? $matchedAt);
                        break;
                    }
                }
            }

            if ($matched) {
                SupportTicket::registerRequest(
                    SupportTicket::CHANNEL_WHATSAPP,
                    $convId,
                    $name,
                    $matchedText,
                    $matchedAt,
                    $phone !== '' ? $phone : null,
                    $avatar !== '' ? $avatar : null
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $conversation
     * @param array<int, array<string, mixed>> $messages
     */
    protected function scanWhatsappThreadForSupport(array $conversation, array $messages): void
    {
        if (!SupportTicket::tableExists() || (($conversation['status'] ?? 'open') === 'resolved')) {
            return;
        }
        $convCopy = $conversation;
        $convCopy['recent_messages'] = $messages;
        $this->scanWhatsappSupportRequests([$convCopy]);
    }

    protected function probeChatwootSupportCached(ChatwootClient $client): void
    {
        $cacheKey = 'chat.support.cw_probe.v1';
        if (Yii::$app->cache->get($cacheKey)) {
            return;
        }
        Yii::$app->cache->set($cacheKey, 1, 20);

        $listRes = $client->listConversations('open');
        if (!empty($listRes['ok']) && is_array($listRes['conversations'] ?? null)) {
            $this->scanWhatsappSupportRequests($listRes['conversations']);
        }
    }

    protected function inspectChatwootWebhookForSupport(array $payload): void
    {
        if (!SupportTicket::tableExists()) {
            return;
        }

        $conv = is_array($payload['conversation'] ?? null) ? $payload['conversation'] : [];
        $convId = (int)($conv['id'] ?? ($payload['conversation_id'] ?? 0));
        if ($convId <= 0) {
            return;
        }

        $content = (string)($payload['content'] ?? '');
        $labels = is_array($conv['labels'] ?? null) ? $conv['labels'] : [];
        if (!SupportTicket::matchesHumanSupport($content, $labels)) {
            return;
        }

        $sender = is_array($payload['sender'] ?? null)
            ? $payload['sender']
            : (is_array($conv['meta']['sender'] ?? null) ? $conv['meta']['sender'] : []);

        $name = trim((string)($sender['name'] ?? ($sender['phone_number'] ?? ('Contato #' . $convId))));
        $phone = trim((string)($sender['phone_number'] ?? ''));
        $avatar = trim((string)($sender['thumbnail'] ?? ''));

        SupportTicket::registerRequest(
            SupportTicket::CHANNEL_WHATSAPP,
            $convId,
            $name,
            $content !== '' ? $content : 'Solicitação de suporte humano',
            time(),
            $phone !== '' ? $phone : null,
            $avatar !== '' ? $avatar : null
        );
    }

    /**
     * Creates a new Nextcloud Talk video call room via OCS API v4.
     */
    public function actionTalkCreate()
    {
        if (!Yii::$app->request->isPost) {
            return $this->asJson(['ok' => false, 'error' => 'Método inválido.']);
        }
        if (!Yii::$app->hasModule('nextcloud') || !class_exists(NextcloudConnection::class)) {
            return $this->asJson(['ok' => false, 'error' => 'O módulo Nextcloud não está ativo.']);
        }

        $connId = (int)Yii::$app->request->post('connectionId', 0);
        $conn = NextcloudConnection::findOne($connId);
        if ($conn === null || !$conn->canView()) {
            return $this->asJson(['ok' => false, 'error' => 'Conexão Nextcloud não encontrada ou sem permissão.']);
        }

        $roomName = trim((string)Yii::$app->request->post('roomName', ''));
        $roomType = (int)Yii::$app->request->post('roomType', 3);

        $res = NextcloudClient::fromConnection($conn)->createTalkRoom($roomName, $roomType);
        return $this->asJson($res);
    }

    /**
     * Saves a Google Meet (or pinned Nextcloud Talk) video call room for the team or user.
     */
    public function actionMeetSave()
    {
        if (!Yii::$app->request->isPost) {
            return $this->asJson(['ok' => false, 'error' => 'Método inválido.']);
        }

        $user = Yii::$app->user->identity;
        $room = new CallRoom();
        $room->user_id = (int)$user->id;
        $room->provider = (string)Yii::$app->request->post('provider', CallRoom::PROVIDER_MEET);
        $room->title = trim((string)Yii::$app->request->post('title', ''));
        $room->url = trim((string)Yii::$app->request->post('url', ''));
        $scope = (string)Yii::$app->request->post('scope', CallRoom::SCOPE_TEAM);
        $room->scope = ($scope === CallRoom::SCOPE_PERSONAL) ? CallRoom::SCOPE_PERSONAL : CallRoom::SCOPE_TEAM;

        if (!$room->save()) {
            $firstErr = '';
            foreach ($room->getErrors() as $errs) {
                $firstErr = (string)($errs[0] ?? '');
                break;
            }
            return $this->asJson(['ok' => false, 'error' => $firstErr ?: 'Verifique o nome e o link da sala.']);
        }

        return $this->asJson([
            'ok' => true,
            'room' => [
                'id' => (int)$room->id,
                'provider' => $room->provider,
                'title' => $room->title,
                'url' => $room->url,
                'scope' => $room->scope,
            ],
        ]);
    }

    /**
     * Deletes a saved Google Meet / pinned call room.
     */
    public function actionMeetDelete()
    {
        if (!Yii::$app->request->isPost) {
            return $this->asJson(['ok' => false, 'error' => 'Método inválido.']);
        }
        $id = (int)Yii::$app->request->post('id', 0);
        $room = CallRoom::findOne($id);
        if ($room === null || !$room->canDelete()) {
            return $this->asJson(['ok' => false, 'error' => 'Sala não encontrada ou sem permissão.']);
        }
        $room->delete();
        return $this->asJson(['ok' => true]);
    }

    /**
     * Sends a video call invitation message straight into an internal 1:1 Chat thread.
     */
    public function actionCallInvite()
    {
        if (!Yii::$app->request->isPost) {
            return $this->asJson(['ok' => false, 'error' => 'Método inválido.']);
        }

        $me = (int)Yii::$app->user->id;
        $recipientId = (int)Yii::$app->request->post('recipientId', 0);
        $title = trim((string)Yii::$app->request->post('title', 'Videochamada'));
        $url = trim((string)Yii::$app->request->post('url', ''));
        $provider = (string)Yii::$app->request->post('provider', 'talk');

        if ($recipientId <= 0 || $recipientId === $me) {
            return $this->asJson(['ok' => false, 'error' => 'Selecione um colega da equipe para convidar.']);
        }
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return $this->asJson(['ok' => false, 'error' => 'Link da chamada inválido.']);
        }

        $partner = User::find()->where(['id' => $recipientId, 'status' => User::STATUS_ENABLED])->one();
        if ($partner === null) {
            return $this->asJson(['ok' => false, 'error' => 'Destinatário não encontrado.']);
        }

        $providerLabel = $provider === 'meet' ? 'Google Meet' : 'Nextcloud Talk';
        $msg = new Message();
        $msg->sender_id = $me;
        $msg->recipient_id = (int)$partner->id;
        $msg->message = "🎥 Convite para videochamada ({$providerLabel}) — {$title}\nEntrar na sala: {$url}";
        $msg->created_at = time();
        $msg->save(false);

        return $this->asJson([
            'ok' => true,
            'message' => 'Convite enviado para ' . $partner->displayName . '!',
            'chatUrl' => \yii\helpers\Url::to(['/chat/default/index', 'userId' => (int)$partner->id]),
        ]);
    }

    /**
     * Lists active shares for a specific inbox/conversation target (or all managed shares).
     */
    public function actionShareList($targetType = '', $targetId = '')
    {
        if (!ChatShare::tableExists()) {
            return $this->asJson(['ok' => true, 'shares' => []]);
        }
        $user = Yii::$app->user->identity;
        $q = ChatShare::find()->with(['owner', 'recipient'])->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        if ($targetType !== '') {
            $q->andWhere(['target_type' => (string)$targetType, 'target_id' => (string)$targetId]);
        } elseif (!$user->isSystemAdmin()) {
            $q->andWhere(['owner_id' => (int)$user->id]);
        }

        $items = [];
        foreach ($q->all() as $s) {
            if ($s->canManage($user) || (int)$s->shared_with_user_id === (int)$user->id || (int)$s->shared_with_user_id === 0) {
                $items[] = $s->toArrayPayload();
            }
        }

        return $this->asJson(['ok' => true, 'shares' => $items]);
    }

    /**
     * Shares a Chat inbox (WhatsApp / Suporte) or specific conversation with a user or whole team.
     */
    public function actionShareAdd()
    {
        if (!Yii::$app->request->isPost) {
            return $this->asJson(['ok' => false, 'error' => 'Método inválido.']);
        }
        if (!ChatShare::tableExists()) {
            return $this->asJson(['ok' => false, 'error' => 'Tabela de compartilhamentos ainda não foi migrada.']);
        }

        $user = Yii::$app->user->identity;
        $me = (int)$user->id;
        $targetType = trim((string)Yii::$app->request->post('targetType', ''));
        $targetId = trim((string)Yii::$app->request->post('targetId', ''));
        $targetLabel = trim((string)Yii::$app->request->post('targetLabel', ''));
        $sharedWith = (int)Yii::$app->request->post('sharedWithUserId', -1);
        $permission = (string)Yii::$app->request->post('permission', ChatShare::PERM_VIEW);

        if (!in_array($targetType, [
            ChatShare::TYPE_INBOX_WHATSAPP,
            ChatShare::TYPE_INBOX_SUPPORT,
            ChatShare::TYPE_INBOX_CRM,
            ChatShare::TYPE_INBOX_UNNE,
            ChatShare::TYPE_THREAD_WHATSAPP,
            ChatShare::TYPE_THREAD_INTERNAL,
        ], true)) {
            return $this->asJson(['ok' => false, 'error' => 'Tipo de compartilhamento inválido.']);
        }

        if ($sharedWith < 0) {
            return $this->asJson(['ok' => false, 'error' => 'Selecione com quem compartilhar (um usuário ou Toda a equipe).']);
        }
        if ($sharedWith === $me) {
            return $this->asJson(['ok' => false, 'error' => 'Você não precisa compartilhar consigo mesmo.']);
        }

        // Normalize internal pair key if partnerId was sent
        if ($targetType === ChatShare::TYPE_THREAD_INTERNAL) {
            if (ctype_digit($targetId)) {
                $partnerId = (int)$targetId;
                $targetId = ChatShare::makeInternalPairKey($me, $partnerId);
            } else {
                $pair = ChatShare::parseInternalPairKey($targetId);
                if ($pair === null || (!$user->isSystemAdmin() && !in_array($me, $pair, true))) {
                    return $this->asJson(['ok' => false, 'error' => 'Você só pode compartilhar conversas das quais participa.']);
                }
            }
        } elseif (in_array($targetType, [ChatShare::TYPE_INBOX_WHATSAPP, ChatShare::TYPE_INBOX_SUPPORT, ChatShare::TYPE_INBOX_CRM, ChatShare::TYPE_INBOX_UNNE], true)) {
            $targetId = '';
            $waAccess = ChatShare::resolveWhatsappAccess($user);
            if ($targetType === ChatShare::TYPE_INBOX_WHATSAPP && !$waAccess['fullAccess']) {
                return $this->asJson(['ok' => false, 'error' => 'Você não tem acesso completo à caixa WhatsApp para compartilhá-la.']);
            }
            if ($targetType === ChatShare::TYPE_INBOX_UNNE && !ChatShare::resolveUnneAccess($user)['allowed']) {
                return $this->asJson(['ok' => false, 'error' => 'Você não tem acesso à caixa WhatsApp (Unne) para compartilhá-la.']);
            }
        }

        $permission = $permission === ChatShare::PERM_REPLY ? ChatShare::PERM_REPLY : ChatShare::PERM_VIEW;

        $existing = ChatShare::findOne([
            'target_type' => $targetType,
            'target_id' => $targetId,
            'shared_with_user_id' => $sharedWith,
        ]);

        if ($existing !== null) {
            $existing->permission = $permission;
            if ($targetLabel !== '') {
                $existing->target_label = mb_substr($targetLabel, 0, 180);
            }
            $existing->save(false);
            return $this->asJson([
                'ok' => true,
                'message' => 'Permissão de compartilhamento atualizada!',
                'share' => $existing->toArrayPayload(),
            ]);
        }

        $share = new ChatShare();
        $share->owner_id = $me;
        $share->shared_with_user_id = $sharedWith;
        $share->target_type = $targetType;
        $share->target_id = $targetId;
        $share->target_label = mb_substr($targetLabel !== '' ? $targetLabel : ChatShare::typeLabel($targetType), 0, 180);
        $share->permission = $permission;

        if (!$share->save()) {
            return $this->asJson(['ok' => false, 'error' => 'Não foi possível salvar o compartilhamento.']);
        }

        return $this->asJson([
            'ok' => true,
            'message' => 'Compartilhado com sucesso!',
            'share' => $share->toArrayPayload(),
        ]);
    }

    /**
     * Revokes a previously created Chat inbox or conversation share.
     */
    public function actionShareRemove()
    {
        if (!Yii::$app->request->isPost) {
            return $this->asJson(['ok' => false, 'error' => 'Método inválido.']);
        }
        $id = (int)Yii::$app->request->post('id', 0);
        $share = ChatShare::findOne($id);
        if ($share === null || !$share->canManage()) {
            return $this->asJson(['ok' => false, 'error' => 'Compartilhamento não encontrado ou sem permissão.']);
        }
        $share->delete();
        return $this->asJson(['ok' => true, 'message' => 'Compartilhamento removido.']);
    }
}
