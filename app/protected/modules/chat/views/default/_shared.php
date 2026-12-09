<?php

use humhub\helpers\Html;
use humhub\modules\chat\models\ChatShare;
use humhub\modules\chat\models\Message;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $receivedShares ChatShare[] */
/* @var $managedShares ChatShare[] */
/* @var $activeShare ChatShare|null */
/* @var $sharedThreadMessages Message[] */
/* @var $sharedThreadUsers array<int, User> */
/* @var $waAccess array<string, mixed> */
/* @var $isAdmin bool */

$canShareWaInbox = !empty($waAccess['fullAccess']) || $isAdmin;
$openShareUrl = static function (ChatShare $s): string {
    if ($s->target_type === ChatShare::TYPE_INBOX_WHATSAPP) {
        return Url::to(['/chat/default/index', 'tab' => 'whatsapp']);
    }
    if ($s->target_type === ChatShare::TYPE_INBOX_SUPPORT) {
        return Url::to(['/chat/default/index', 'tab' => 'support']);
    }
    if ($s->target_type === ChatShare::TYPE_INBOX_CRM) {
        return Url::to(['/crm/default/index']);
    }
    if ($s->target_type === ChatShare::TYPE_INBOX_UNNE) {
        return Url::to(['/chat/default/index', 'tab' => 'unne']);
    }
    if ($s->target_type === ChatShare::TYPE_THREAD_WHATSAPP && $s->target_id !== '') {
        return Url::to(['/chat/default/index', 'tab' => 'whatsapp', 'cwId' => (int)$s->target_id]);
    }
    return Url::to(['/chat/default/index', 'tab' => 'shared', 'shareId' => (int)$s->id]);
};
?>

<section class="chat-calls-workspace chat-shared-workspace" id="chat-shared-root">
    <header class="chat-calls-header">
        <div class="chat-calls-header-left">
            <div class="chat-calls-hero-icon chat-shared-hero-icon"><i class="fa fa-share-alt" aria-hidden="true"></i></div>
            <div>
                <h2>Caixas &amp; Conversas Compartilhadas</h2>
                <p>Compartilhe a caixa do WhatsApp, Suporte Humano ou conversas específicas com colegas ou toda a equipe.</p>
            </div>
        </div>
        <div class="chat-calls-header-actions">
            <?php if ($canShareWaInbox): ?>
                <button type="button"
                        class="chat-call-btn chat-call-btn--meet"
                        data-chat-share-open="1"
                        data-share-type="<?= ChatShare::TYPE_INBOX_WHATSAPP ?>"
                        data-share-id=""
                        data-share-label="Caixa WhatsApp (todas as conversas)">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i> Compartilhar Caixa WhatsApp
                </button>
            <?php endif; ?>
            <button type="button"
                    class="chat-call-btn chat-call-btn--ghost"
                    data-chat-share-open="1"
                    data-share-type="<?= ChatShare::TYPE_INBOX_SUPPORT ?>"
                    data-share-id=""
                    data-share-label="Caixa Suporte Humano">
                <i class="fa fa-life-ring" aria-hidden="true"></i> Compartilhar Suporte
            </button>
            <?php if (Yii::$app->hasModule('unne') && $isAdmin): ?>
                <button type="button"
                        class="chat-call-btn chat-call-btn--meet"
                        data-chat-share-open="1"
                        data-share-type="<?= ChatShare::TYPE_INBOX_UNNE ?>"
                        data-share-id=""
                        data-share-label="Caixa WhatsApp (Unne)">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i> Compartilhar Caixa Unne
                </button>
            <?php endif; ?>
            <?php if (Yii::$app->hasModule('crm')): ?>
                <button type="button"
                        class="chat-call-btn chat-call-btn--talk"
                        data-chat-share-open="1"
                        data-share-type="<?= ChatShare::TYPE_INBOX_CRM ?>"
                        data-share-id=""
                        data-share-label="Caixa CRM (base de clientes)">
                    <i class="fa fa-address-book-o" aria-hidden="true"></i> Compartilhar Caixa CRM
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="chat-shared-layout<?= $activeShare !== null ? ' has-reader' : '' ?>">
        <div class="chat-shared-lists">
            <!-- Panel 1: Received Shares -->
            <div class="chat-calls-panel">
                <div class="chat-calls-panel-head">
                    <div class="chat-calls-panel-title">
                        <span class="chat-calls-badge chat-calls-badge--talk"><i class="fa fa-inbox"></i></span>
                        <div>
                            <h3>Compartilhados comigo</h3>
                            <small><?= count($receivedShares) ?> item(ns) disponíveis para você</small>
                        </div>
                    </div>
                </div>

                <?php if (empty($receivedShares)): ?>
                    <div class="chat-calls-empty chat-calls-empty--compact">
                        <i class="fa fa-share-alt"></i>
                        <p>Nenhuma caixa ou conversa foi compartilhada com você ainda.</p>
                    </div>
                <?php else: ?>
                    <div class="chat-calls-list">
                        <?php foreach ($receivedShares as $sh): ?>
                            <?php $p = $sh->toArrayPayload(); ?>
                            <div class="chat-call-room-card<?= ($activeShare && (int)$activeShare->id === (int)$sh->id) ? ' is-live' : '' ?>">
                                <div class="chat-call-room-info">
                                    <div class="chat-call-room-title">
                                        <strong><?= Html::encode($p['target_label']) ?></strong>
                                        <span class="chat-call-scope-pill"><?= Html::encode($p['target_type_label']) ?></span>
                                        <span class="chat-share-perm-pill <?= $sh->permission === ChatShare::PERM_REPLY ? 'is-reply' : 'is-view' ?>">
                                            <?= Html::encode($p['permission_label']) ?>
                                        </span>
                                    </div>
                                    <div class="chat-call-room-meta">
                                        <span>Por <?= Html::encode($p['owner_name']) ?></span>
                                        <span>•</span>
                                        <span>Para <?= Html::encode($p['recipient_name']) ?></span>
                                        <span>•</span>
                                        <span><?= Html::encode($p['created_at_label']) ?></span>
                                    </div>
                                </div>
                                <div class="chat-call-room-actions">
                                    <a href="<?= $openShareUrl($sh) ?>" class="chat-call-btn chat-call-btn--sm chat-call-btn--talk">
                                        <i class="fa fa-folder-open-o"></i> Abrir
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Panel 2: Managed Shares -->
            <div class="chat-calls-panel">
                <div class="chat-calls-panel-head">
                    <div class="chat-calls-panel-title">
                        <span class="chat-calls-badge chat-calls-badge--meet"><i class="fa fa-users"></i></span>
                        <div>
                            <h3>Compartilhamentos ativos</h3>
                            <small>Gerencie ou revogue acessos concedidos</small>
                        </div>
                    </div>
                </div>

                <?php if (empty($managedShares)): ?>
                    <div class="chat-calls-empty chat-calls-empty--compact">
                        <i class="fa fa-lock"></i>
                        <p>Você ainda não compartilhou nenhuma caixa ou conversa. Use o botão <strong>Compartilhar</strong> em qualquer conversa ou no topo acima.</p>
                    </div>
                <?php else: ?>
                    <div class="chat-calls-list">
                        <?php foreach ($managedShares as $sh): ?>
                            <?php $p = $sh->toArrayPayload(); ?>
                            <div class="chat-call-room-card" data-share-row="<?= (int)$sh->id ?>">
                                <div class="chat-call-room-info">
                                    <div class="chat-call-room-title">
                                        <strong><?= Html::encode($p['target_label']) ?></strong>
                                        <span class="chat-call-scope-pill"><?= Html::encode($p['recipient_name']) ?></span>
                                        <span class="chat-share-perm-pill <?= $sh->permission === ChatShare::PERM_REPLY ? 'is-reply' : 'is-view' ?>">
                                            <?= Html::encode($p['permission_label']) ?>
                                        </span>
                                    </div>
                                    <div class="chat-call-room-meta">
                                        <span><?= Html::encode($p['target_type_label']) ?></span>
                                        <span>•</span>
                                        <span><?= Html::encode($p['created_at_label']) ?></span>
                                    </div>
                                </div>
                                <div class="chat-call-room-actions">
                                    <button type="button"
                                            class="chat-call-icon-btn chat-call-icon-btn--danger js-chat-share-revoke"
                                            data-share-id="<?= (int)$sh->id ?>"
                                            title="Revogar compartilhamento">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Optional Reader Pane for a shared Internal conversation -->
        <?php if ($activeShare !== null && $activeShare->target_type === ChatShare::TYPE_THREAD_INTERNAL): ?>
            <?php $ap = $activeShare->toArrayPayload(); ?>
            <div class="chat-calls-panel chat-shared-reader">
                <div class="chat-calls-panel-head">
                    <div class="chat-calls-panel-title">
                        <span class="chat-calls-badge chat-calls-badge--talk"><i class="fa fa-comments-o"></i></span>
                        <div>
                            <h3><?= Html::encode($ap['target_label']) ?></h3>
                            <small>Compartilhada por <?= Html::encode($ap['owner_name']) ?> • <?= Html::encode($ap['permission_label']) ?></small>
                        </div>
                    </div>
                    <a href="<?= Url::to(['/chat/default/index', 'tab' => 'shared']) ?>" class="chat-call-btn chat-call-btn--sm chat-call-btn--ghost">
                        <i class="fa fa-times"></i> Fechar
                    </a>
                </div>

                <div class="chat-shared-messages">
                    <?php if (empty($sharedThreadMessages)): ?>
                        <p class="chat-shared-empty-msg">Nenhuma mensagem nesta conversa ainda.</p>
                    <?php else: ?>
                        <?php foreach ($sharedThreadMessages as $m): ?>
                            <?php
                            $sender = $sharedThreadUsers[(int)$m->sender_id] ?? null;
                            $senderName = $sender ? $sender->displayName : ('Usuário #' . $m->sender_id);
                            $isOwnerMsg = (int)$m->sender_id === (int)$activeShare->owner_id;
                            ?>
                            <div class="chat-shared-bubble<?= $isOwnerMsg ? ' is-owner' : '' ?>">
                                <div class="chat-shared-bubble-head">
                                    <strong><?= Html::encode($senderName) ?></strong>
                                    <small><?= Html::encode(date('d/m/Y H:i', (int)$m->created_at)) ?></small>
                                </div>
                                <?php if (trim((string)$m->message) !== ''): ?>
                                    <div class="chat-shared-bubble-body"><?= nl2br(Html::encode($m->message)) ?></div>
                                <?php elseif ($m->getAttachmentPreview() !== ''): ?>
                                    <div class="chat-shared-bubble-body"><em><?= Html::encode($m->getAttachmentPreview()) ?></em></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
