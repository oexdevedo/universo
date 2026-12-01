<?php

use humhub\helpers\Html;
use humhub\modules\chat\assets\ChatAsset;
use humhub\modules\chat\models\ChatShare;
use humhub\modules\chat\models\ChatwootConfig;
use humhub\modules\chat\models\Message;
use humhub\modules\chat\models\SupportTicket;
use humhub\modules\drive\widgets\DrivePickerModal;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $activeTab string internal|whatsapp|support */
/* @var $threadChannel string internal|whatsapp */
/* @var $isAdmin bool */
/* @var $partner User|null */
/* @var $partnerOnline bool */
/* @var $messages Message[] */
/* @var $lastId int */
/* @var $conversations array<int, array{user: User, last: Message, unread: int}> */
/* @var $people User[] */
/* @var $recent array<int, array{user: User, unread: int, online: bool}> */
/* @var $internalUnreadTotal int */
/* @var $supportTickets SupportTicket[] */
/* @var $supportCount int */
/* @var $activeSupport SupportTicket|null */
/* @var $sharedStats array<string, mixed> */
/* @var $cwConfig ChatwootConfig */
/* @var $cwIsDemo bool */
/* @var $cwStatus string */
/* @var $cwConversations array<int, array<string, mixed>> */
/* @var $cwUnreadTotal int */
/* @var $cwError string|null */
/* @var $cwActive array<string, mixed>|null */
/* @var $cwMessages array<int, array<string, mixed>> */
/* @var $cwLastId int */

ChatAsset::register($this);

$me = Yii::$app->user->identity;
$hasDrive = Yii::$app->hasModule('drive');
$threadChannel = $threadChannel ?? ($activeTab === 'whatsapp' ? 'whatsapp' : 'internal');
$internalUnreadTotal = (int)($internalUnreadTotal ?? 0);
$supportTickets = $supportTickets ?? [];
$supportCount = (int)($supportCount ?? count($supportTickets));
$activeSupport = $activeSupport ?? null;
$showSupportTab = $supportCount > 0 || $activeTab === 'support';

$sharedStats = $sharedStats ?? [
    'totalFiles' => 0,
    'totalLinks' => 0,
    'photos' => [],
    'photoSizeLabel' => '0 KB',
    'audios' => [],
    'audioSizeLabel' => '0 KB',
    'docs' => [],
    'docSizeLabel' => '0 KB',
    'links' => [],
];

$chatTime = static function (int $timestamp): string {
    return date('Y-m-d', $timestamp) === date('Y-m-d')
        ? Yii::$app->formatter->asTime($timestamp, 'short')
        : Yii::$app->formatter->asDate($timestamp, 'short');
};
$snippet = static function (Message $message, bool $own): string {
    $text = trim((string)preg_replace('/\s+/', ' ', (string)$message->message));
    if ($text === '') {
        $text = $message->getAttachmentPreview();
    }
    $text = mb_strimwidth($text, 0, 52, '…');
    return ($own ? 'Você: ' : '') . $text;
};
$cwSnippet = static function (?array $lastMsg): string {
    if (!is_array($lastMsg)) {
        return 'Sem mensagens ainda';
    }
    $text = trim((string)preg_replace('/\s+/', ' ', (string)($lastMsg['content'] ?? '')));
    if ($text === '' && !empty($lastMsg['attachments'])) {
        $text = 'Anexo enviado';
    }
    $text = mb_strimwidth($text !== '' ? $text : 'Mensagem', 0, 50, '…');
    return (!empty($lastMsg['is_outgoing']) ? 'Você: ' : '') . $text;
};
$firstName = static function (User $user): string {
    $name = trim((string)$user->displayName);
    return $name === '' ? (string)$user->username : explode(' ', $name)[0];
};

$messagesUrl = Url::to(['/chat/default/messages']);
$unreadUrl = Url::to(['/chat/default/unread']);
$cwMessagesUrl = Url::to(['/chat/default/chatwoot-messages']);
$cwConfigUrl = Url::to(['/chat/default/chatwoot-config']);
$supportResolveUrl = Url::to(['/chat/default/support-resolve']);

$isWhatsappThread = $threadChannel === 'whatsapp' && $cwActive !== null;
$isInternalThread = $threadChannel === 'internal' && $partner !== null;
$hasThread = $isWhatsappThread || $isInternalThread;

$cwStatusLabels = [
    'open' => 'Abertas',
    'pending' => 'Pendentes',
    'resolved' => 'Resolvidas',
    'all' => 'Todas',
];

// Right-panel hero info
$infoTitle = $activeTab === 'support'
    ? 'Suporte Humano'
    : ($activeTab === 'whatsapp' ? 'WhatsApp' : 'Chat Interno');
$infoSubtitle = $activeTab === 'support'
    ? ($supportCount . ' usuário(s) aguardando')
    : ($activeTab === 'whatsapp'
        ? (count($cwConversations) . ' conversa(s) ativa(s)')
        : (count($conversations) . ' conversa(s) · equipe'));

$cwContactName = '';
$cwContactPhone = '';
$cwContactAvatar = '';
$cwContactStatus = 'open';
if ($isWhatsappThread) {
    $cContact = $cwActive['contact'] ?? [];
    $cwContactName = (string)($cContact['name'] ?? ('Contato #' . $cwActive['id']));
    $cwContactPhone = (string)($cContact['phone'] ?? '');
    $cwContactAvatar = (string)($cContact['avatar'] ?? '');
    $cwContactStatus = (string)($cwActive['status'] ?? 'open');
    $infoTitle = $cwContactName;
    $infoSubtitle = $cwContactPhone !== '' ? $cwContactPhone : 'Atendimento WhatsApp';
} elseif ($isInternalThread) {
    $infoTitle = $partner->displayName;
    $infoSubtitle = $partnerOnline ? '2 participantes · online agora' : '2 participantes · @' . $partner->username;
}

$fileAcceptAttr = 'image/*,video/mp4,video/webm,video/quicktime,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip';
?>

<div class="chat-page chat-page--ref"
     id="chat-page"
     data-chat-me="<?= (int)$me->id ?>"
     data-chat-mode="<?= Html::encode($threadChannel) ?>"
     data-chat-tab="<?= Html::encode($activeTab) ?>"
     data-chat-partner="<?= $isInternalThread ? (int)$partner->id : 0 ?>"
     data-chat-cw-id="<?= $isWhatsappThread ? (int)$cwActive['id'] : 0 ?>"
     data-chat-messages-url="<?= Html::encode($messagesUrl) ?>"
     data-chat-cw-messages-url="<?= Html::encode($cwMessagesUrl) ?>"
     data-chat-unread-url="<?= Html::encode($unreadUrl) ?>">

    <!-- Top Channel Switcher Bar (Chat Interno | WhatsApp | Suporte Humano [dinâmica]) -->
    <div class="chat-top-switcher" role="tablist" aria-label="Separador de canais de atendimento">
        <a class="chat-top-tab<?= $activeTab === 'internal' ? ' is-active' : '' ?>"
           href="<?= Url::to(['/chat/default/index', 'tab' => 'internal']) ?>"
           role="tab"
           aria-selected="<?= $activeTab === 'internal' ? 'true' : 'false' ?>">
            <i class="fa fa-comments-o" aria-hidden="true"></i>
            <span>Chat Interno</span>
            <?php if ($internalUnreadTotal > 0): ?>
                <span class="chat-tab-badge"><?= $internalUnreadTotal > 99 ? '99+' : $internalUnreadTotal ?></span>
            <?php endif; ?>
        </a>
        <a class="chat-top-tab chat-top-tab--wa<?= $activeTab === 'whatsapp' ? ' is-active' : '' ?>"
           href="<?= Url::to(['/chat/default/index', 'tab' => 'whatsapp', 'cwStatus' => $cwStatus]) ?>"
           role="tab"
           aria-selected="<?= $activeTab === 'whatsapp' ? 'true' : 'false' ?>">
            <i class="fa fa-whatsapp" aria-hidden="true"></i>
            <span>WhatsApp</span>
            <?php if ($cwUnreadTotal > 0): ?>
                <span class="chat-tab-badge chat-tab-badge--wa"><?= $cwUnreadTotal > 99 ? '99+' : $cwUnreadTotal ?></span>
            <?php endif; ?>
        </a>
        <a class="chat-top-tab chat-top-tab--support<?= $activeTab === 'support' ? ' is-active' : '' ?>"
           href="<?= Url::to(['/chat/default/index', 'tab' => 'support']) ?>"
           role="tab"
           aria-selected="<?= $activeTab === 'support' ? 'true' : 'false' ?>"
           data-chat-support-tab="1"
           <?= $showSupportTab ? '' : 'hidden' ?>>
            <i class="fa fa-life-ring" aria-hidden="true"></i>
            <span>Suporte Humano</span>
            <span class="chat-tab-badge chat-tab-badge--support" data-chat-support-badge="1"><?= $supportCount > 99 ? '99+' : $supportCount ?></span>
        </a>
        <a class="chat-top-tab chat-top-tab--calls<?= $activeTab === 'calls' ? ' is-active' : '' ?>"
           href="<?= Url::to(['/chat/default/index', 'tab' => 'calls']) ?>"
           role="tab"
           aria-selected="<?= $activeTab === 'calls' ? 'true' : 'false' ?>">
            <i class="fa fa-video-camera" aria-hidden="true"></i>
            <span>Chamadas</span>
        </a>
        <?php $receivedShareCount = count($receivedShares ?? []); ?>
        <a class="chat-top-tab chat-top-tab--shared<?= $activeTab === 'shared' ? ' is-active' : '' ?>"
           href="<?= Url::to(['/chat/default/index', 'tab' => 'shared']) ?>"
           role="tab"
           aria-selected="<?= $activeTab === 'shared' ? 'true' : 'false' ?>">
            <i class="fa fa-share-alt" aria-hidden="true"></i>
            <span>Compartilhadas</span>
            <?php if ($receivedShareCount > 0): ?>
                <span class="chat-tab-badge"><?= $receivedShareCount > 99 ? '99+' : $receivedShareCount ?></span>
            <?php endif; ?>
        </a>

        <div class="chat-top-switcher-right">
            <?php if ($activeTab === 'whatsapp' && (!empty($waAccess['fullAccess']) || $isAdmin)): ?>
                <button type="button"
                        class="chat-top-action chat-top-action--share"
                        data-chat-share-open="1"
                        data-share-type="<?= ChatShare::TYPE_INBOX_WHATSAPP ?>"
                        data-share-id=""
                        data-share-label="Caixa WhatsApp (todas as conversas)"
                        title="Compartilhar a caixa do WhatsApp com outros usuários">
                    <i class="fa fa-share-alt" aria-hidden="true"></i>
                    <span>Compartilhar Caixa</span>
                </button>
            <?php elseif ($activeTab === 'support'): ?>
                <button type="button"
                        class="chat-top-action chat-top-action--share"
                        data-chat-share-open="1"
                        data-share-type="<?= ChatShare::TYPE_INBOX_SUPPORT ?>"
                        data-share-id=""
                        data-share-label="Caixa Suporte Humano"
                        title="Compartilhar a fila de Suporte Humano">
                    <i class="fa fa-share-alt" aria-hidden="true"></i>
                    <span>Compartilhar Caixa</span>
                </button>
            <?php endif; ?>
            <?php if ($hasDrive): ?>
                <a class="chat-top-action" href="<?= Url::to(['/drive/default/index']) ?>" title="Abrir Arquivos (Drive)">
                    <i class="fa fa-folder-open-o" aria-hidden="true"></i>
                    <span>Drive</span>
                </a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a class="chat-top-action" href="<?= Html::encode($cwConfigUrl) ?>" title="Configurar integração WhatsApp / Chatwoot">
                    <i class="fa fa-cog" aria-hidden="true"></i>
                    <span>Configurar WhatsApp</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="chat-card chat-card--ref<?= $hasThread ? ' has-thread' : '' ?> is-channel-<?= Html::encode($activeTab) ?> is-thread-<?= Html::encode($threadChannel) ?>">
        <!-- Column 0: Slim Channel Rail inside Card -->
        <nav class="chat-mini-rail" aria-label="Canais do Chat">
            <span class="chat-mini-brand" title="Central de Conversas">
                <i class="fa <?= $activeTab === 'calls' ? 'fa-video-camera' : ($activeTab === 'support' ? 'fa-life-ring' : ($activeTab === 'whatsapp' ? 'fa-whatsapp' : 'fa-comments')) ?>"></i>
            </span>

            <div class="chat-mini-nav">
                <a class="chat-mini-btn<?= $activeTab === 'internal' ? ' is-active' : '' ?>"
                   href="<?= Url::to(['/chat/default/index', 'tab' => 'internal']) ?>"
                   title="Chat Interno"
                   aria-label="Chat Interno">
                    <i class="fa fa-comments-o" aria-hidden="true"></i>
                    <?php if ($internalUnreadTotal > 0): ?>
                        <span class="chat-mini-dot"></span>
                    <?php endif; ?>
                </a>
                <a class="chat-mini-btn chat-mini-btn--wa<?= $activeTab === 'whatsapp' ? ' is-active' : '' ?>"
                   href="<?= Url::to(['/chat/default/index', 'tab' => 'whatsapp', 'cwStatus' => $cwStatus]) ?>"
                   title="WhatsApp"
                   aria-label="WhatsApp">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i>
                    <?php if ($cwUnreadTotal > 0): ?>
                        <span class="chat-mini-dot chat-mini-dot--wa"></span>
                    <?php endif; ?>
                </a>
                <a class="chat-mini-btn chat-mini-btn--support<?= $activeTab === 'support' ? ' is-active' : '' ?>"
                   href="<?= Url::to(['/chat/default/index', 'tab' => 'support']) ?>"
                   title="Suporte Humano"
                   aria-label="Suporte Humano"
                   data-chat-support-rail="1"
                   <?= $showSupportTab ? '' : 'hidden' ?>>
                    <i class="fa fa-life-ring" aria-hidden="true"></i>
                    <span class="chat-mini-dot chat-mini-dot--support"></span>
                </a>
                <a class="chat-mini-btn chat-mini-btn--calls<?= $activeTab === 'calls' ? ' is-active' : '' ?>"
                   href="<?= Url::to(['/chat/default/index', 'tab' => 'calls']) ?>"
                   title="Videochamadas (Nextcloud Talk &amp; Google Meet)"
                   aria-label="Videochamadas">
                    <i class="fa fa-video-camera" aria-hidden="true"></i>
                </a>
                <a class="chat-mini-btn chat-mini-btn--shared<?= $activeTab === 'shared' ? ' is-active' : '' ?>"
                   href="<?= Url::to(['/chat/default/index', 'tab' => 'shared']) ?>"
                   title="Caixas e Conversas Compartilhadas"
                   aria-label="Compartilhadas">
                    <i class="fa fa-share-alt" aria-hidden="true"></i>
                </a>
                <?php if ($hasDrive): ?>
                    <a class="chat-mini-btn"
                       href="<?= Url::to(['/drive/default/index']) ?>"
                       title="Arquivos compartilhados (Drive)"
                       aria-label="Arquivos">
                        <i class="fa fa-folder-open-o" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <a class="chat-mini-btn"
                       href="<?= Html::encode($cwConfigUrl) ?>"
                       title="Configurar WhatsApp / Chatwoot"
                       aria-label="Configurar Chatwoot">
                        <i class="fa fa-cog" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>

            <a class="chat-mini-me" href="<?= $me->getUrl() ?>" data-pjax-prevent title="<?= Html::encode($me->displayName) ?>">
                <?= UserImage::widget([
                    'user' => $me,
                    'width' => 34,
                    'height' => 34,
                    'link' => false,
                    'hideOnlineStatus' => true,
                ]) ?>
            </a>
        </nav>

        <?php if ($activeTab === 'calls'): ?>
            <?= $this->render('_calls', [
                'hasNextcloud' => $hasNextcloud ?? false,
                'ncConnections' => $ncConnections ?? [],
                'activeNcConn' => $activeNcConn ?? null,
                'talkRooms' => $talkRooms ?? [],
                'talkError' => $talkError ?? null,
                'meetRooms' => $meetRooms ?? [],
                'people' => $allTeamUsers ?? ($people ?? []),
            ]) ?>
        <?php elseif ($activeTab === 'shared'): ?>
            <?= $this->render('_shared', [
                'receivedShares' => $receivedShares ?? [],
                'managedShares' => $managedShares ?? [],
                'activeShare' => $activeShare ?? null,
                'sharedThreadMessages' => $sharedThreadMessages ?? [],
                'sharedThreadUsers' => $sharedThreadUsers ?? [],
                'waAccess' => $waAccess ?? [],
                'isAdmin' => $isAdmin,
            ]) ?>
        <?php else: ?>
        <!-- Column 1: Left Sidebar (Profile + Search + Conversations / Support Queue) -->
        <aside class="chat-sidebar chat-sidebar--ref">
            <div class="chat-sidebar-header">
                <div class="chat-sidebar-title-row">
                    <span class="chat-sidebar-title">
                        <i class="fa <?= $activeTab === 'support' ? 'fa-life-ring' : ($activeTab === 'whatsapp' ? 'fa-whatsapp' : 'fa-comments-o') ?>" aria-hidden="true"></i>
                        <?= $activeTab === 'support' ? 'Suporte Humano' : ($activeTab === 'whatsapp' ? 'WhatsApp' : 'Chat Interno') ?>
                    </span>
                    <span class="chat-sidebar-count">
                        <?= $activeTab === 'support' ? $supportCount : ($activeTab === 'whatsapp' ? count($cwConversations) : count($conversations)) ?>
                    </span>
                </div>

                <!-- Centered User Profile Hero -->
                <div class="chat-me-profile">
                    <span class="chat-me-avatar">
                        <?= UserImage::widget([
                            'user' => $me,
                            'width' => 54,
                            'height' => 54,
                            'link' => false,
                            'hideOnlineStatus' => true,
                        ]) ?>
                    </span>
                    <strong class="chat-me-name"><?= Html::encode($me->displayName) ?></strong>
                    <?php if ($activeTab === 'support'): ?>
                        <span class="chat-me-status is-support">
                            <span class="dot"></span>
                            Fila de suporte humano
                        </span>
                    <?php elseif ($activeTab === 'whatsapp'): ?>
                        <span class="chat-me-status<?= $cwConfig->isActive() ? ' is-wa' : ' is-warn' ?>">
                            <span class="dot"></span>
                            <?= $cwIsDemo ? 'WhatsApp · Demo' : ($cwConfig->isActive() ? 'WhatsApp ativo' : 'Não conectado') ?>
                        </span>
                    <?php else: ?>
                        <span class="chat-me-status is-online">
                            <span class="dot"></span>
                            Disponível
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Search input -->
                <label class="chat-search chat-search--ref">
                    <input type="search"
                           placeholder="<?= $activeTab === 'support' ? 'Buscar usuário pedindo suporte...' : ($activeTab === 'whatsapp' ? 'Buscar contato ou telefone...' : 'Buscar conversa ou pessoa...') ?>"
                           aria-label="Buscar conversa"
                           autocomplete="off"
                           data-chat-search>
                    <i class="fa fa-search" aria-hidden="true"></i>
                </label>

                <?php if ($activeTab === 'whatsapp' && $cwConfig->isActive()): ?>
                    <div class="chat-cw-status-pills">
                        <?php foreach ($cwStatusLabels as $stKey => $stLabel): ?>
                            <a class="chat-cw-pill<?= $cwStatus === $stKey ? ' is-active' : '' ?>"
                               href="<?= Url::to(['/chat/default/index', 'tab' => 'whatsapp', 'cwStatus' => $stKey]) ?>">
                                <?= Html::encode($stLabel) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chat-sidebar-scroll">
                <?php if ($activeTab === 'support'): ?>
                    <!-- Human Support Queue -->
                    <div class="chat-list-head chat-list-head--ref">
                        <span class="chat-list-label">Aguardando atendimento humano</span>
                        <span class="chat-list-subcount"><?= $supportCount ?></span>
                    </div>

                    <div class="chat-lists">
                        <div class="chat-list-block" data-chat-block="support">
                            <?php if (empty($supportTickets)): ?>
                                <div class="chat-support-empty">
                                    <i class="fa fa-check-circle"></i>
                                    <p>Nenhum usuário aguardando suporte humano no momento.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($supportTickets as $tk): ?>
                                    <?php
                                    $isActiveTk = $activeSupport !== null && (int)$activeSupport->id === (int)$tk->id;
                                    $isWaTk = $tk->channel === SupportTicket::CHANNEL_WHATSAPP;
                                    $searchKey = trim($tk->contact_name . ' ' . (string)$tk->contact_meta . ' ' . $tk->trigger_message);
                                    ?>
                                    <a class="chat-person-row chat-support-row<?= $isActiveTk ? ' is-active' : '' ?>"
                                       data-chat-row
                                       data-chat-name="<?= Html::encode($searchKey) ?>"
                                       href="<?= Url::to(['/chat/default/index', 'tab' => 'support', 'supportId' => $tk->id]) ?>">
                                        <span class="chat-person-avatar chat-cw-avatar<?= $isWaTk ? '' : ' is-internal-sup' ?>">
                                            <?php if (!empty($tk->contact_avatar)): ?>
                                                <img src="<?= Html::encode($tk->contact_avatar) ?>" alt="<?= Html::encode($tk->contact_name) ?>">
                                            <?php else: ?>
                                                <span><?= Html::encode(mb_strtoupper(mb_substr($tk->contact_name, 0, 1))) ?></span>
                                            <?php endif; ?>
                                            <span class="chat-cw-badge-icon<?= $isWaTk ? '' : ' is-internal' ?>" aria-hidden="true">
                                                <i class="fa <?= $isWaTk ? 'fa-whatsapp' : 'fa-comments-o' ?>"></i>
                                            </span>
                                        </span>
                                        <span class="chat-person-main">
                                            <strong><?= Html::encode($tk->contact_name) ?></strong>
                                            <span class="chat-person-preview chat-support-preview">
                                                <?= Html::encode(mb_strimwidth($tk->trigger_message, 0, 54, '…')) ?>
                                            </span>
                                            <span class="chat-support-channel-tag<?= $isWaTk ? ' is-wa' : ' is-int' ?>">
                                                <i class="fa <?= $isWaTk ? 'fa-whatsapp' : 'fa-comments-o' ?>"></i>
                                                <?= $isWaTk ? 'WhatsApp' : 'Chat Interno' ?>
                                            </span>
                                        </span>
                                        <span class="chat-person-meta">
                                            <span class="chat-person-time"><?= Html::encode($chatTime((int)$tk->trigger_at)) ?></span>
                                            <span class="chat-unread-pill chat-unread-pill--support" title="Pedindo suporte humano">!</span>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <p class="chat-list-empty" data-chat-no-results hidden>Nenhuma solicitação encontrada.</p>
                    </div>

                <?php elseif ($activeTab === 'whatsapp'): ?>
                    <?php if ($cwIsDemo): ?>
                        <div class="chat-cw-demo-banner">
                            <i class="fa fa-flask"></i>
                            <span>Modo demonstração ativo.</span>
                            <?php if ($isAdmin): ?>
                                <a href="<?= Html::encode($cwConfigUrl) ?>">Conectar real</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!$cwConfig->isActive()): ?>
                        <div class="chat-cw-setup-card">
                            <span class="chat-cw-setup-icon"><i class="fa fa-whatsapp"></i></span>
                            <h3>Conectar ao WhatsApp</h3>
                            <p>Conecte sua conta do Chatwoot para receber e responder conversas do WhatsApp nesta aba.</p>
                            <?php if ($isAdmin): ?>
                                <a class="btn btn-primary btn-sm" href="<?= Html::encode($cwConfigUrl) ?>">
                                    <i class="fa fa-plug"></i> Configurar Chatwoot
                                </a>
                            <?php else: ?>
                                <p class="chat-list-empty">Peça ao administrador para ativar a integração.</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php if ($cwError !== null): ?>
                            <div class="chat-cw-error-box">
                                <i class="fa fa-exclamation-triangle"></i>
                                <span><?= Html::encode($cwError) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="chat-list-head chat-list-head--ref">
                            <span class="chat-list-label">Conversas WhatsApp</span>
                            <span class="chat-list-subcount"><?= count($cwConversations) ?></span>
                        </div>

                        <div class="chat-lists">
                            <div class="chat-list-block" data-chat-block="whatsapp">
                                <?php if (empty($cwConversations)): ?>
                                    <p class="chat-list-empty">Nenhuma conversa <?= Html::encode(mb_strtolower($cwStatusLabels[$cwStatus] ?? '')) ?> no WhatsApp.</p>
                                <?php else: ?>
                                    <?php foreach ($cwConversations as $conv): ?>
                                        <?php
                                        $cId = (int)$conv['id'];
                                        $contact = $conv['contact'] ?? [];
                                        $cName = (string)($contact['name'] ?? ('Contato #' . $cId));
                                        $cPhone = (string)($contact['phone'] ?? '');
                                        $cAvatar = (string)($contact['avatar'] ?? '');
                                        $isActiveCw = $cwActive !== null && (int)$cwActive['id'] === $cId;
                                        $searchIndex = trim($cName . ' ' . $cPhone);
                                        ?>
                                        <a class="chat-person-row<?= $isActiveCw ? ' is-active' : '' ?>"
                                           data-chat-row
                                           data-chat-name="<?= Html::encode($searchIndex) ?>"
                                           data-chat-cw-row="<?= $cId ?>"
                                           href="<?= Url::to(['/chat/default/index', 'tab' => 'whatsapp', 'cwId' => $cId, 'cwStatus' => $cwStatus]) ?>">
                                            <span class="chat-person-avatar chat-cw-avatar">
                                                <?php if ($cAvatar !== ''): ?>
                                                    <img src="<?= Html::encode($cAvatar) ?>" alt="<?= Html::encode($cName) ?>">
                                                <?php else: ?>
                                                    <span><?= Html::encode(mb_strtoupper(mb_substr($cName, 0, 1))) ?></span>
                                                <?php endif; ?>
                                                <span class="chat-cw-badge-icon" aria-hidden="true"><i class="fa fa-whatsapp"></i></span>
                                            </span>
                                            <span class="chat-person-main">
                                                <strong><?= Html::encode($cName) ?></strong>
                                                <span class="chat-person-preview">
                                                    <?= Html::encode($cwSnippet($conv['last_message'] ?? null)) ?>
                                                </span>
                                            </span>
                                            <span class="chat-person-meta">
                                                <span class="chat-person-time"><?= Html::encode($chatTime((int)$conv['last_activity_at'])) ?></span>
                                                <?php if ((int)$conv['unread_count'] > 0): ?>
                                                    <span class="chat-unread-pill chat-unread-pill--wa"><?= (int)$conv['unread_count'] > 9 ? '9+' : (int)$conv['unread_count'] ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <p class="chat-list-empty" data-chat-no-results hidden>Nenhuma conversa encontrada.</p>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- Internal Chat Sidebar -->
                    <div class="chat-list-head chat-list-head--ref">
                        <span class="chat-list-label">Últimas conversas</span>
                        <button type="button" class="chat-add-chat-btn" data-chat-focus-search="1" title="Iniciar nova conversa">
                            <i class="fa fa-plus" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="chat-lists">
                        <div class="chat-list-block" data-chat-block="conversations">
                            <?php if (empty($conversations)) : ?>
                                <p class="chat-list-empty">Nenhuma conversa ainda. Escolha alguém da equipe abaixo.</p>
                            <?php else : ?>
                                <?php foreach ($conversations as $conversation) : ?>
                                    <?php
                                    $person = $conversation['user'];
                                    $last = $conversation['last'];
                                    $isActive = $partner !== null && (int)$partner->id === (int)$person->id;
                                    ?>
                                    <a class="chat-person-row<?= $isActive ? ' is-active' : '' ?>"
                                       data-chat-row
                                       data-chat-name="<?= Html::encode($person->displayName) ?>"
                                       data-chat-user-id="<?= (int)$person->id ?>"
                                       href="<?= Url::to(['/chat/default/index', 'tab' => 'internal', 'userId' => $person->id]) ?>">
                                        <span class="chat-person-avatar">
                                            <?= UserImage::widget([
                                                'user' => $person,
                                                'width' => 42,
                                                'height' => 42,
                                                'link' => false,
                                                'hideOnlineStatus' => true,
                                            ]) ?>
                                        </span>
                                        <span class="chat-person-main">
                                            <strong><?= Html::encode($person->displayName) ?></strong>
                                            <span class="chat-person-preview">
                                                <?= Html::encode($snippet($last, (int)$last->sender_id === (int)$me->id)) ?>
                                            </span>
                                        </span>
                                        <span class="chat-person-meta">
                                            <span class="chat-person-time"><?= Html::encode($chatTime((int)$last->created_at)) ?></span>
                                            <?php if ((int)$conversation['unread'] > 0) : ?>
                                                <span class="chat-unread-pill"><?= (int)$conversation['unread'] > 9 ? '9+' : (int)$conversation['unread'] ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($people)) : ?>
                            <div class="chat-list-block" data-chat-block="people">
                                <span class="chat-list-label chat-list-label--section">Equipe</span>

                                <?php foreach ($people as $person) : ?>
                                    <a class="chat-person-row"
                                       data-chat-row
                                       data-chat-name="<?= Html::encode($person->displayName) ?>"
                                       data-chat-user-id="<?= (int)$person->id ?>"
                                       href="<?= Url::to(['/chat/default/index', 'tab' => 'internal', 'userId' => $person->id]) ?>">
                                        <span class="chat-person-avatar">
                                            <?= UserImage::widget([
                                                'user' => $person,
                                                'width' => 42,
                                                'height' => 42,
                                                'link' => false,
                                                'hideOnlineStatus' => true,
                                            ]) ?>
                                        </span>
                                        <span class="chat-person-main">
                                            <strong><?= Html::encode($person->displayName) ?></strong>
                                            <span class="chat-person-preview">@<?= Html::encode($person->username) ?></span>
                                        </span>
                                        <span class="chat-person-meta">
                                            <i class="fa fa-angle-right" aria-hidden="true"></i>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <p class="chat-list-empty" data-chat-no-results hidden>Nenhuma pessoa encontrada.</p>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Column 2: Center Rounded Tinted Chat Pane -->
        <section class="chat-thread chat-thread--ref<?= $hasThread ? ' has-partner' : '' ?>">
            <?php if (!$hasThread): ?>
                <?php if ($activeTab === 'support'): ?>
                    <div class="chat-thread-empty">
                        <span class="chat-thread-empty-icon chat-thread-empty-icon--support"><i class="fa fa-life-ring"></i></span>
                        <?php if ($activeSupport !== null): ?>
                            <h2><?= Html::encode($activeSupport->contact_name) ?></h2>
                            <p><strong>Pedido de suporte humano:</strong> <?= Html::encode($activeSupport->trigger_message) ?></p>
                            <form method="post" action="<?= Html::encode($supportResolveUrl) ?>" style="margin-top:0.5rem">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <?= Html::hiddenInput('ticketId', (int)$activeSupport->id) ?>
                                <button type="submit" class="chat-support-resolve-btn">
                                    <i class="fa fa-check-circle"></i>
                                    <span>Concluir suporte</span>
                                </button>
                            </form>
                        <?php else: ?>
                            <h2>Fila de Suporte Humano</h2>
                            <p>
                                <?php if ($supportCount > 0): ?>
                                    Selecione um usuário na fila à esquerda para assumir o atendimento humano imediatamente.
                                <?php else: ?>
                                    Quando um cliente no WhatsApp ou usuário no Chat enviar uma mensagem pedindo <strong>suporte humano</strong>, ele aparecerá automaticamente nesta aba.
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php elseif ($activeTab === 'whatsapp'): ?>
                    <div class="chat-thread-empty">
                        <span class="chat-thread-empty-icon chat-thread-empty-icon--wa"><i class="fa fa-whatsapp"></i></span>
                        <h2>Atendimento WhatsApp</h2>
                        <?php if (!$cwConfig->isActive()): ?>
                            <p>Conecte sua conta do Chatwoot (URL + Account ID + Token) para receber e responder conversas do WhatsApp aqui.</p>
                            <?php if ($isAdmin): ?>
                                <a class="btn btn-primary" href="<?= Html::encode($cwConfigUrl) ?>">
                                    <i class="fa fa-plug"></i> Configurar Chatwoot
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <p>Selecione uma conversa do WhatsApp na lista à esquerda para visualizar o histórico e responder em tempo real.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="chat-thread-empty">
                        <span class="chat-thread-empty-icon"><i class="fa fa-comments-o"></i></span>
                        <h2>Chat Interno da Equipe</h2>
                        <p>Selecione uma conversa ou colega à esquerda para conversar, ou clique na aba <strong>WhatsApp</strong> no topo para atender clientes.</p>
                    </div>
                <?php endif; ?>

            <?php elseif ($isWhatsappThread): ?>
                <?php $nextStatus = $cwContactStatus === 'resolved' ? 'open' : 'resolved'; ?>
                <header class="chat-thread-head chat-thread-head--ref">
                    <div class="chat-thread-head-left">
                        <a class="chat-back" href="<?= Url::to(['/chat/default/index', 'tab' => $activeTab, 'cwStatus' => $cwStatus]) ?>" aria-label="Voltar">
                            <i class="fa fa-chevron-left"></i>
                        </a>
                        <div class="chat-thread-identity">
                            <span class="chat-thread-name"><?= Html::encode($cwContactName) ?></span>
                            <span class="chat-cw-thread-meta">
                                <?php if ($cwContactPhone !== ''): ?>
                                    <span><?= Html::encode($cwContactPhone) ?></span>
                                    <span>·</span>
                                <?php endif; ?>
                                <span class="chat-cw-state-tag is-<?= Html::encode($cwContactStatus) ?>" data-cw-status-tag>
                                    <?= Html::encode($cwContactStatus === 'resolved' ? 'Resolvida' : ($cwContactStatus === 'pending' ? 'Pendente' : 'Aberta')) ?>
                                </span>
                            </span>
                        </div>
                    </div>

                    <div class="chat-thread-head-right">
                        <div class="chat-view-pills" role="tablist">
                            <button type="button" class="chat-view-pill is-active" data-chat-center-tab="messages">Mensagens</button>
                            <button type="button" class="chat-view-pill" data-chat-center-tab="participants">Participantes</button>
                        </div>

                        <?php if ($activeSupport !== null): ?>
                            <form method="post" action="<?= Html::encode($supportResolveUrl) ?>" style="display:inline">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <?= Html::hiddenInput('ticketId', (int)$activeSupport->id) ?>
                                <button type="submit" class="chat-support-resolve-btn" title="Concluir pedido de suporte humano">
                                    <i class="fa fa-check-circle"></i>
                                    <span>Concluir suporte</span>
                                </button>
                            </form>
                        <?php endif; ?>

                        <button type="button"
                                class="chat-cw-action-btn"
                                data-chat-share-open="1"
                                data-share-type="<?= ChatShare::TYPE_THREAD_WHATSAPP ?>"
                                data-share-id="<?= (int)$cwActive['id'] ?>"
                                data-share-label="WhatsApp — <?= Html::encode($cwContactName) ?>"
                                title="Compartilhar esta conversa do WhatsApp">
                            <i class="fa fa-share-alt"></i>
                            <span>Compartilhar</span>
                        </button>

                        <?php if (!empty($cwCanReply)): ?>
                        <form method="post" action="<?= Url::to(['/chat/default/chatwoot-status']) ?>" style="display:inline">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <?= Html::hiddenInput('conversationId', (int)$cwActive['id']) ?>
                            <?= Html::hiddenInput('status', $nextStatus) ?>
                            <button type="submit" class="chat-cw-action-btn" title="<?= $cwContactStatus === 'resolved' ? 'Reabrir conversa' : 'Marcar como resolvida' ?>">
                                <i class="fa <?= $cwContactStatus === 'resolved' ? 'fa-undo' : 'fa-check' ?>"></i>
                                <span><?= $cwContactStatus === 'resolved' ? 'Reabrir' : 'Resolver' ?></span>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </header>

                <?php if ($activeSupport !== null): ?>
                    <div class="chat-support-banner">
                        <i class="fa fa-life-ring"></i>
                        <span><strong>Pedido de suporte humano:</strong> <?= Html::encode($activeSupport->trigger_message) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Messages View (WhatsApp) -->
                <div class="chat-center-panel is-active" data-chat-center-panel="messages">
                    <div class="chat-thread-messages"
                         data-chat-messages
                         data-last-id="<?= (int)$cwLastId ?>">
                        <?php if (empty($cwMessages)): ?>
                            <p class="chat-thread-empty-text" data-chat-thread-empty>
                                Nenhuma mensagem nesta conversa ainda.
                            </p>
                        <?php else: ?>
                            <?php foreach ($cwMessages as $msg): ?>
                                <?= $this->render('_chatwoot_message', ['msg' => $msg]) ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="chat-composer-shell">
                        <?php if (empty($cwCanReply)): ?>
                            <div class="chat-share-readonly-bar">
                                <i class="fa fa-eye" aria-hidden="true"></i>
                                <span>Conversa compartilhada em modo <strong>somente leitura</strong>.</span>
                            </div>
                        <?php endif; ?>
                        <!-- Inline External Attachment URL Panel -->
                        <div class="chat-ext-attach-bar" data-chat-ext-bar hidden>
                            <div class="chat-ext-attach-head">
                                <span class="chat-ext-attach-title">
                                    <span class="chat-ext-attach-badge"><i class="fa fa-link" aria-hidden="true"></i></span>
                                    <span>
                                        <strong>Anexo externo por link</strong>
                                        <small>Cole a URL de um PDF, imagem, vídeo ou arquivo hospedado fora do Drive</small>
                                    </span>
                                </span>
                                <button type="button" class="chat-ext-close-btn" data-chat-ext-cancel aria-label="Fechar">
                                    <i class="fa fa-times" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="chat-ext-attach-row">
                                <label class="chat-ext-field chat-ext-field--url">
                                    <i class="fa fa-globe" aria-hidden="true"></i>
                                    <input type="url" placeholder="https://exemplo.com/documento.pdf" data-chat-ext-url>
                                </label>
                                <label class="chat-ext-field chat-ext-field--name">
                                    <i class="fa fa-tag" aria-hidden="true"></i>
                                    <input type="text" placeholder="Nome exibido (opcional)" data-chat-ext-name>
                                </label>
                                <button type="button" class="chat-ext-send-btn" data-chat-ext-send>
                                    <i class="fa fa-paper-plane" aria-hidden="true"></i>
                                    <span>Enviar</span>
                                </button>
                            </div>
                        </div>

                        <form class="chat-composer chat-composer--ref" method="post"
                              action="<?= Url::to(['/chat/default/chatwoot-send']) ?>"
                              data-chat-composer>
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <?= Html::hiddenInput('conversationId', (int)$cwActive['id']) ?>
                            <input type="file" accept="<?= Html::encode($fileAcceptAttr) ?>"
                                   hidden data-chat-image-input>

                            <textarea name="message" rows="1" maxlength="<?= Message::MAX_LENGTH ?>"
                                      placeholder="Escreva sua resposta no WhatsApp..."
                                      aria-label="Mensagem WhatsApp"
                                      data-chat-input></textarea>

                            <div class="chat-emoji-panel" data-chat-emoji-panel hidden aria-label="Emojis"></div>

                            <!-- Attach Popover Menu (PC | Drive | External URL) -->
                            <div class="chat-attach-wrap">
                                <div class="chat-attach-menu" data-chat-attach-menu hidden role="menu">
                                    <div class="chat-attach-menu-head">
                                        <span>Anexar na conversa</span>
                                        <small>Até 50 MB</small>
                                    </div>
                                    <button type="button" class="chat-attach-opt chat-attach-opt--local" data-chat-attach-local>
                                        <span class="chat-attach-opt-icon"><i class="fa fa-laptop" aria-hidden="true"></i></span>
                                        <span class="chat-attach-opt-copy">
                                            <strong>Do computador</strong>
                                            <small>Imagem, vídeo, PDF ou documento</small>
                                        </span>
                                        <i class="fa fa-angle-right chat-attach-opt-chevron" aria-hidden="true"></i>
                                    </button>
                                    <?php if ($hasDrive): ?>
                                        <button type="button" class="chat-attach-opt chat-attach-opt--drive"
                                                data-chat-attach-drive
                                                data-drv-picker-trigger="1"
                                                data-drv-picker-usage="all"
                                                data-drv-picker-type="all"
                                                data-drv-picker-target=""
                                                data-drv-picker-title="Anexar arquivo do Drive">
                                            <span class="chat-attach-opt-icon"><i class="fa fa-folder-open-o" aria-hidden="true"></i></span>
                                            <span class="chat-attach-opt-copy">
                                                <strong>Do Drive (Arquivos)</strong>
                                                <small>Escolher mídia ou arquivo salvo</small>
                                            </span>
                                            <i class="fa fa-angle-right chat-attach-opt-chevron" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="chat-attach-opt chat-attach-opt--ext" data-chat-attach-external>
                                        <span class="chat-attach-opt-icon"><i class="fa fa-link" aria-hidden="true"></i></span>
                                        <span class="chat-attach-opt-copy">
                                            <strong>Anexo externo (URL)</strong>
                                            <small>Enviar link de arquivo externo</small>
                                        </span>
                                        <i class="fa fa-angle-right chat-attach-opt-chevron" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <button type="button" class="chat-composer-btn chat-attach" data-chat-attach
                                        title="Anexar (PC, Drive ou Link externo)" aria-label="Anexar arquivo" aria-haspopup="menu" aria-expanded="false">
                                    <i class="fa fa-paperclip"></i>
                                </button>
                            </div>

                            <button type="button" class="chat-composer-btn chat-emoji-toggle" data-chat-emoji-toggle
                                    title="Emoji" aria-label="Inserir emoji">
                                <i class="fa fa-smile-o"></i>
                            </button>

                            <button type="button" class="chat-composer-btn chat-voice" data-chat-voice
                                    title="Gravar mensagem de voz" aria-label="Gravar mensagem de voz">
                                <i class="fa fa-microphone"></i>
                            </button>

                            <button type="submit" class="chat-send chat-send--ref chat-send--wa" aria-label="Enviar para WhatsApp">
                                <i class="fa fa-paper-plane"></i>
                            </button>
                        </form>

                        <div class="chat-cw-composer-bar">
                            <label class="chat-cw-private-toggle">
                                <input type="checkbox" name="private" value="1" form="" data-cw-private-checkbox>
                                <i class="fa fa-lock"></i>
                                <span>Nota interna (não envia ao cliente)</span>
                            </label>
                            <span class="chat-composer-hint">📎 PC, Drive ou Link externo · Enter envia</span>
                        </div>
                    </div>

                    <p class="chat-recording" data-chat-recording hidden>
                        <span class="chat-recording-dot" aria-hidden="true"></span>
                        <span>Gravando <strong data-chat-recording-time>00:00</strong></span>
                        <button type="button" class="chat-recording-cancel" data-chat-voice-cancel>Cancelar</button>
                    </p>
                    <p class="chat-composer-status" data-chat-status hidden></p>
                    <p class="chat-composer-error" data-chat-error hidden></p>
                </div>

                <!-- Participants View (WhatsApp) -->
                <div class="chat-center-panel" data-chat-center-panel="participants" hidden>
                    <div class="chat-participants-view">
                        <h3>Participantes do atendimento</h3>
                        <div class="chat-participant-card">
                            <span class="chat-person-avatar chat-cw-avatar">
                                <?php if ($cwContactAvatar !== ''): ?>
                                    <img src="<?= Html::encode($cwContactAvatar) ?>" alt="<?= Html::encode($cwContactName) ?>">
                                <?php else: ?>
                                    <span><?= Html::encode(mb_strtoupper(mb_substr($cwContactName, 0, 1))) ?></span>
                                <?php endif; ?>
                            </span>
                            <div class="chat-participant-info">
                                <strong><?= Html::encode($cwContactName) ?></strong>
                                <span><?= Html::encode($cwContactPhone ?: 'Cliente WhatsApp') ?></span>
                            </div>
                            <span class="chat-participant-role is-wa">Cliente</span>
                        </div>

                        <div class="chat-participant-card">
                            <span class="chat-person-avatar">
                                <?= UserImage::widget(['user' => $me, 'width' => 42, 'height' => 42, 'link' => false, 'hideOnlineStatus' => true]) ?>
                            </span>
                            <div class="chat-participant-info">
                                <strong><?= Html::encode($me->displayName) ?></strong>
                                <span>Atendente conectado (@<?= Html::encode($me->username) ?>)</span>
                            </div>
                            <span class="chat-participant-role">Você</span>
                        </div>

                        <?php if (!empty($cwActive['chatwoot_url'])): ?>
                            <a class="btn btn-light btn-sm" href="<?= Html::encode($cwActive['chatwoot_url']) ?>" target="_blank" rel="noopener noreferrer" data-pjax-prevent>
                                <i class="fa fa-external-link"></i> Abrir no painel Chatwoot
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- Internal Chat Thread (also used when opening an Internal Support ticket) -->
                <header class="chat-thread-head chat-thread-head--ref">
                    <div class="chat-thread-head-left">
                        <a class="chat-back" href="<?= Url::to(['/chat/default/index', 'tab' => $activeTab]) ?>" aria-label="Voltar">
                            <i class="fa fa-chevron-left"></i>
                        </a>
                        <div class="chat-thread-identity">
                            <a class="chat-thread-name" href="<?= $partner->getUrl() ?>" data-pjax-prevent>
                                <?= Html::encode($partner->displayName) ?>
                            </a>
                            <span class="chat-thread-status <?= $partnerOnline ? 'is-online' : 'is-offline' ?>"
                                  data-chat-partner-status>
                                <span class="chat-status-dot" aria-hidden="true"></span>
                                <?= $partnerOnline ? 'online' : 'offline' ?>
                            </span>
                        </div>
                    </div>

                    <div class="chat-thread-head-right">
                        <div class="chat-view-pills" role="tablist">
                            <button type="button" class="chat-view-pill is-active" data-chat-center-tab="messages">Mensagens</button>
                            <button type="button" class="chat-view-pill" data-chat-center-tab="participants">Participantes</button>
                        </div>

                        <button type="button"
                                class="chat-cw-action-btn"
                                data-chat-share-open="1"
                                data-share-type="<?= ChatShare::TYPE_THREAD_INTERNAL ?>"
                                data-share-id="<?= Html::encode(ChatShare::makeInternalPairKey((int)$me->id, (int)$partner->id)) ?>"
                                data-share-label="Conversa: <?= Html::encode($me->displayName) ?> &amp; <?= Html::encode($partner->displayName) ?>"
                                title="Compartilhar esta conversa interna com outro colega ou equipe">
                            <i class="fa fa-share-alt"></i>
                            <span>Compartilhar</span>
                        </button>

                        <?php if ($activeSupport !== null): ?>
                            <form method="post" action="<?= Html::encode($supportResolveUrl) ?>" style="display:inline">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <?= Html::hiddenInput('ticketId', (int)$activeSupport->id) ?>
                                <button type="submit" class="chat-support-resolve-btn" title="Concluir suporte humano">
                                    <i class="fa fa-check-circle"></i>
                                    <span>Concluir suporte</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </header>

                <?php if ($activeSupport !== null): ?>
                    <div class="chat-support-banner">
                        <i class="fa fa-life-ring"></i>
                        <span><strong>Pedido de suporte humano:</strong> <?= Html::encode($activeSupport->trigger_message) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Messages View (Internal) -->
                <div class="chat-center-panel is-active" data-chat-center-panel="messages">
                    <div class="chat-thread-messages"
                         data-chat-messages
                         data-last-id="<?= (int)$lastId ?>">
                        <?php if (empty($messages)) : ?>
                            <p class="chat-thread-empty-text" data-chat-thread-empty>
                                Diga olá para <?= Html::encode($partner->displayName) ?>.
                            </p>
                        <?php else : ?>
                            <?php foreach ($messages as $message) : ?>
                                <?= $this->render('_message', ['message' => $message]) ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="chat-composer-shell">
                        <!-- Inline External Attachment URL Panel -->
                        <div class="chat-ext-attach-bar" data-chat-ext-bar hidden>
                            <div class="chat-ext-attach-head">
                                <span class="chat-ext-attach-title">
                                    <span class="chat-ext-attach-badge"><i class="fa fa-link" aria-hidden="true"></i></span>
                                    <span>
                                        <strong>Anexo externo por link</strong>
                                        <small>Cole a URL de um PDF, imagem, vídeo ou arquivo hospedado fora do Drive</small>
                                    </span>
                                </span>
                                <button type="button" class="chat-ext-close-btn" data-chat-ext-cancel aria-label="Fechar">
                                    <i class="fa fa-times" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="chat-ext-attach-row">
                                <label class="chat-ext-field chat-ext-field--url">
                                    <i class="fa fa-globe" aria-hidden="true"></i>
                                    <input type="url" placeholder="https://exemplo.com/documento.pdf" data-chat-ext-url>
                                </label>
                                <label class="chat-ext-field chat-ext-field--name">
                                    <i class="fa fa-tag" aria-hidden="true"></i>
                                    <input type="text" placeholder="Nome exibido (opcional)" data-chat-ext-name>
                                </label>
                                <button type="button" class="chat-ext-send-btn" data-chat-ext-send>
                                    <i class="fa fa-paper-plane" aria-hidden="true"></i>
                                    <span>Enviar</span>
                                </button>
                            </div>
                        </div>

                        <form class="chat-composer chat-composer--ref" method="post"
                              action="<?= Url::to(['/chat/default/send']) ?>"
                              data-chat-composer>
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <?= Html::hiddenInput('recipientId', (int)$partner->id) ?>
                            <input type="file" accept="<?= Html::encode($fileAcceptAttr) ?>"
                                   hidden data-chat-image-input>

                            <textarea name="message" rows="1" maxlength="<?= Message::MAX_LENGTH ?>"
                                      placeholder="Escreva sua mensagem para <?= Html::encode($firstName($partner)) ?>..."
                                      aria-label="Mensagem"
                                      data-chat-input></textarea>

                            <div class="chat-emoji-panel" data-chat-emoji-panel hidden aria-label="Emojis"></div>

                            <!-- Attach Popover Menu (PC | Drive | External URL) -->
                            <div class="chat-attach-wrap">
                                <div class="chat-attach-menu" data-chat-attach-menu hidden role="menu">
                                    <div class="chat-attach-menu-head">
                                        <span>Anexar na conversa</span>
                                        <small>Até 50 MB</small>
                                    </div>
                                    <button type="button" class="chat-attach-opt chat-attach-opt--local" data-chat-attach-local>
                                        <span class="chat-attach-opt-icon"><i class="fa fa-laptop" aria-hidden="true"></i></span>
                                        <span class="chat-attach-opt-copy">
                                            <strong>Do computador</strong>
                                            <small>Imagem, vídeo, PDF ou documento</small>
                                        </span>
                                        <i class="fa fa-angle-right chat-attach-opt-chevron" aria-hidden="true"></i>
                                    </button>
                                    <?php if ($hasDrive): ?>
                                        <button type="button" class="chat-attach-opt chat-attach-opt--drive"
                                                data-chat-attach-drive
                                                data-drv-picker-trigger="1"
                                                data-drv-picker-usage="all"
                                                data-drv-picker-type="all"
                                                data-drv-picker-target=""
                                                data-drv-picker-title="Anexar arquivo do Drive">
                                            <span class="chat-attach-opt-icon"><i class="fa fa-folder-open-o" aria-hidden="true"></i></span>
                                            <span class="chat-attach-opt-copy">
                                                <strong>Do Drive (Arquivos)</strong>
                                                <small>Escolher mídia ou arquivo salvo</small>
                                            </span>
                                            <i class="fa fa-angle-right chat-attach-opt-chevron" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="chat-attach-opt chat-attach-opt--ext" data-chat-attach-external>
                                        <span class="chat-attach-opt-icon"><i class="fa fa-link" aria-hidden="true"></i></span>
                                        <span class="chat-attach-opt-copy">
                                            <strong>Anexo externo (URL)</strong>
                                            <small>Enviar link de arquivo externo</small>
                                        </span>
                                        <i class="fa fa-angle-right chat-attach-opt-chevron" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <button type="button" class="chat-composer-btn chat-attach" data-chat-attach
                                        title="Anexar (PC, Drive ou Link externo)" aria-label="Anexar arquivo" aria-haspopup="menu" aria-expanded="false">
                                    <i class="fa fa-paperclip"></i>
                                </button>
                            </div>

                            <button type="button" class="chat-composer-btn chat-emoji-toggle" data-chat-emoji-toggle
                                    title="Emoji" aria-label="Inserir emoji">
                                <i class="fa fa-smile-o"></i>
                            </button>

                            <button type="button" class="chat-composer-btn chat-voice" data-chat-voice
                                    title="Gravar mensagem de voz" aria-label="Gravar mensagem de voz">
                                <i class="fa fa-microphone"></i>
                            </button>

                            <button type="submit" class="chat-send chat-send--ref" aria-label="Enviar mensagem">
                                <i class="fa fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>

                    <p class="chat-recording" data-chat-recording hidden>
                        <span class="chat-recording-dot" aria-hidden="true"></span>
                        <span>Gravando <strong data-chat-recording-time>00:00</strong></span>
                        <button type="button" class="chat-recording-cancel" data-chat-voice-cancel>Cancelar</button>
                    </p>
                    <p class="chat-composer-status" data-chat-status hidden></p>
                    <p class="chat-composer-error" data-chat-error hidden></p>
                </div>

                <!-- Participants View (Internal Chat) -->
                <div class="chat-center-panel" data-chat-center-panel="participants" hidden>
                    <div class="chat-participants-view">
                        <h3>Participantes da conversa (2)</h3>
                        <div class="chat-participant-card">
                            <span class="chat-person-avatar">
                                <?= UserImage::widget(['user' => $partner, 'width' => 44, 'height' => 44, 'link' => false, 'hideOnlineStatus' => true]) ?>
                            </span>
                            <div class="chat-participant-info">
                                <strong><?= Html::encode($partner->displayName) ?></strong>
                                <span>@<?= Html::encode($partner->username) ?> · <?= $partnerOnline ? 'online agora' : 'offline' ?></span>
                            </div>
                            <a class="btn btn-light btn-xs" href="<?= $partner->getUrl() ?>" data-pjax-prevent>
                                Ver perfil
                            </a>
                        </div>

                        <div class="chat-participant-card">
                            <span class="chat-person-avatar">
                                <?= UserImage::widget(['user' => $me, 'width' => 44, 'height' => 44, 'link' => false, 'hideOnlineStatus' => true]) ?>
                            </span>
                            <div class="chat-participant-info">
                                <strong><?= Html::encode($me->displayName) ?></strong>
                                <span>@<?= Html::encode($me->username) ?> · Disponível</span>
                            </div>
                            <span class="chat-participant-role">Você</span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- Column 3: Right Shared Files & Conversation Details Panel -->
        <aside class="chat-info-panel" aria-label="Arquivos compartilhados">
            <header class="chat-info-head">
                <h2>Arquivos compartilhados</h2>
            </header>

            <div class="chat-info-scroll">
                <div class="chat-info-hero">
                    <span class="chat-info-avatar<?= $isWhatsappThread ? ' is-wa' : ($activeTab === 'support' && !$hasThread ? ' is-support' : '') ?>">
                        <?php if ($isInternalThread): ?>
                            <?= UserImage::widget([
                                'user' => $partner,
                                'width' => 76,
                                'height' => 76,
                                'link' => false,
                                'hideOnlineStatus' => true,
                            ]) ?>
                        <?php elseif ($isWhatsappThread && $cwContactAvatar !== ''): ?>
                            <img src="<?= Html::encode($cwContactAvatar) ?>" alt="<?= Html::encode($cwContactName) ?>">
                        <?php elseif ($isWhatsappThread): ?>
                            <span class="chat-info-initial"><?= Html::encode(mb_strtoupper(mb_substr($cwContactName, 0, 1))) ?></span>
                        <?php else: ?>
                            <span class="chat-info-initial"><i class="fa <?= $activeTab === 'support' ? 'fa-life-ring' : ($activeTab === 'whatsapp' ? 'fa-whatsapp' : 'fa-comments-o') ?>"></i></span>
                        <?php endif; ?>
                    </span>

                    <h3><?= Html::encode($infoTitle) ?></h3>
                    <p><?= Html::encode($infoSubtitle) ?></p>
                </div>

                <!-- Two Metric Cards (All files | All links) -->
                <div class="chat-info-stats">
                    <div class="chat-info-stat chat-info-stat--files">
                        <span class="chat-info-stat-icon"><i class="fa fa-folder-open-o" aria-hidden="true"></i></span>
                        <div>
                            <small>Todos arquivos</small>
                            <strong><?= (int)$sharedStats['totalFiles'] ?></strong>
                        </div>
                    </div>
                    <div class="chat-info-stat chat-info-stat--links">
                        <span class="chat-info-stat-icon"><i class="fa fa-link" aria-hidden="true"></i></span>
                        <div>
                            <small>Todos links</small>
                            <strong><?= (int)$sharedStats['totalLinks'] ?></strong>
                        </div>
                    </div>
                </div>

                <!-- File Type Breakdown List -->
                <div class="chat-file-types-head">
                    <span>Tipo de arquivo</span>
                </div>

                <div class="chat-file-types" data-chat-file-types="1">
                    <button type="button" class="chat-file-type-row" data-chat-file-filter="docs">
                        <span class="chat-ft-icon chat-ft-icon--doc"><i class="fa fa-file-text-o"></i></span>
                        <span class="chat-ft-copy">
                            <strong>Documentos</strong>
                            <small><?= count($sharedStats['docs']) ?> arquivo(s) · <?= Html::encode($sharedStats['docSizeLabel']) ?></small>
                        </span>
                        <i class="fa fa-angle-right chat-ft-arrow" aria-hidden="true"></i>
                    </button>

                    <button type="button" class="chat-file-type-row" data-chat-file-filter="photos">
                        <span class="chat-ft-icon chat-ft-icon--photo"><i class="fa fa-picture-o"></i></span>
                        <span class="chat-ft-copy">
                            <strong>Fotos</strong>
                            <small><?= count($sharedStats['photos']) ?> arquivo(s) · <?= Html::encode($sharedStats['photoSizeLabel']) ?></small>
                        </span>
                        <i class="fa fa-angle-right chat-ft-arrow" aria-hidden="true"></i>
                    </button>

                    <button type="button" class="chat-file-type-row" data-chat-file-filter="audios">
                        <span class="chat-ft-icon chat-ft-icon--audio"><i class="fa fa-microphone"></i></span>
                        <span class="chat-ft-copy">
                            <strong>Áudios</strong>
                            <small><?= count($sharedStats['audios']) ?> arquivo(s) · <?= Html::encode($sharedStats['audioSizeLabel']) ?></small>
                        </span>
                        <i class="fa fa-angle-right chat-ft-arrow" aria-hidden="true"></i>
                    </button>

                    <button type="button" class="chat-file-type-row" data-chat-file-filter="links">
                        <span class="chat-ft-icon chat-ft-icon--other"><i class="fa fa-link"></i></span>
                        <span class="chat-ft-copy">
                            <strong>Links</strong>
                            <small><?= count($sharedStats['links']) ?> link(s) na conversa</small>
                        </span>
                        <i class="fa fa-angle-right chat-ft-arrow" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Interactive Drawer showing items for selected type -->
                <div class="chat-shared-drawer" data-chat-shared-drawer="1" hidden>
                    <div class="chat-shared-list" data-chat-shared-group="photos" hidden>
                        <?php if (empty($sharedStats['photos'])): ?>
                            <p class="chat-shared-empty">Nenhuma foto enviada nesta conversa.</p>
                        <?php else: ?>
                            <div class="chat-shared-thumbs">
                                <?php foreach (array_slice($sharedStats['photos'], 0, 12) as $ph): ?>
                                    <a class="chat-shared-thumb" href="<?= Html::encode($ph['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= Html::encode($ph['name']) ?>">
                                        <img src="<?= Html::encode($ph['url']) ?>" alt="<?= Html::encode($ph['name']) ?>" loading="lazy">
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="chat-shared-list" data-chat-shared-group="audios" hidden>
                        <?php if (empty($sharedStats['audios'])): ?>
                            <p class="chat-shared-empty">Nenhum áudio enviado nesta conversa.</p>
                        <?php else: ?>
                            <?php foreach (array_slice($sharedStats['audios'], 0, 8) as $au): ?>
                                <div class="chat-shared-audio-row">
                                    <small><i class="fa fa-microphone"></i> <?= Html::encode($au['time']) ?></small>
                                    <audio controls preload="metadata" src="<?= Html::encode($au['url']) ?>"></audio>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="chat-shared-list" data-chat-shared-group="docs" hidden>
                        <?php if (empty($sharedStats['docs'])): ?>
                            <p class="chat-shared-empty">Nenhum documento anexado nesta conversa.</p>
                        <?php else: ?>
                            <?php foreach (array_slice($sharedStats['docs'], 0, 10) as $dc): ?>
                                <a class="chat-shared-link-item" href="<?= Html::encode($dc['url']) ?>" target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-file-text-o"></i>
                                    <span><?= Html::encode($dc['name']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="chat-shared-list" data-chat-shared-group="links" hidden>
                        <?php if (empty($sharedStats['links'])): ?>
                            <p class="chat-shared-empty">Nenhum link compartilhado nesta conversa.</p>
                        <?php else: ?>
                            <?php foreach (array_slice($sharedStats['links'], 0, 10) as $lk): ?>
                                <a class="chat-shared-link-item" href="<?= Html::encode($lk['url']) ?>" target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-external-link"></i>
                                    <span><?= Html::encode($lk['host']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($hasDrive): ?>
                    <a class="chat-info-drive-link" href="<?= Url::to(['/drive/default/index']) ?>">
                        <i class="fa fa-folder-open-o"></i> Abrir central de Arquivos (Drive)
                    </a>
                <?php endif; ?>
            </div>
        </aside>
        <?php endif; ?>
    </div>
</div>

<?php if ($hasDrive): ?>
    <?= DrivePickerModal::widget() ?>
<?php endif; ?>

<?= $this->render('_share_modal', [
    'allTeamUsers' => $allTeamUsers ?? ($people ?? []),
]) ?>
