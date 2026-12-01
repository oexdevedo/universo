<?php

use humhub\helpers\Html;
use humhub\modules\drive\widgets\DrivePickerModal;
use humhub\modules\webmail\models\EmailAccount;
use humhub\modules\webmail\models\EmailMessage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $accounts EmailAccount[] */
/* @var $activeAccount EmailAccount|null */
/* @var $accountUnread array<int, int> */
/* @var $folder string */
/* @var $filter string */
/* @var $q string */
/* @var $counts array<string, int> */
/* @var $messages EmailMessage[] */
/* @var $activeMessage EmailMessage|null */
/* @var $providers array<string, array<string, mixed>> */
/* @var $flashMsg string */

$hasAccounts = !empty($accounts);
$activeAccId = $activeAccount !== null ? (int)$activeAccount->id : null;
$hasDrive = Yii::$app->hasModule('drive');

$syncUrl = Url::to(['/webmail/default/sync']);
$sendUrl = Url::to(['/webmail/default/send']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$flashLabels = [
    'account_created' => 'Conta de e-mail conectada com sucesso!',
    'synced' => 'Caixa de entrada sincronizada!',
    'sync_error' => 'Ocorreu um aviso ao sincronizar uma das contas. Verifique em Contas.',
    'sent' => 'E-mail enviado com sucesso!',
    'trashed' => 'Mensagem movida para a Lixeira.',
    'restored' => 'Mensagem restaurada para a Caixa de Entrada.',
    'deleted' => 'Mensagem excluída permanentemente.',
];
?>
<div class="wm-page<?= $hasAccounts ? ' has-accounts' : ' is-empty-setup' ?>"
     id="webmail-page"
     data-wm-root
     data-sync-url="<?= Html::encode($syncUrl) ?>"
     data-send-url="<?= Html::encode($sendUrl) ?>"
     data-csrf-param="<?= Html::encode($csrfParam) ?>"
     data-csrf-token="<?= Html::encode($csrfToken) ?>"
     data-active-account="<?= (int)($activeAccId ?: 0) ?>">

    <!-- Top Action & Account Switcher Bar -->
    <div class="wm-topbar">
        <div class="wm-topbar-left">
            <span class="wm-brand-pill">
                <i class="fa fa-envelope-o" aria-hidden="true"></i>
                <span>E-mail</span>
            </span>

            <?php if ($hasAccounts): ?>
                <div class="wm-acc-switcher" role="tablist" aria-label="Filtrar por conta de e-mail">
                    <a class="wm-acc-tab<?= $activeAccount === null ? ' is-active' : '' ?>"
                       href="<?= Url::to(['/webmail/default/index', 'folder' => $folder]) ?>">
                        Todas (<?= count($accounts) ?>)
                    </a>
                    <?php foreach ($accounts as $acc): ?>
                        <?php $uCnt = (int)($accountUnread[(int)$acc->id] ?? 0); ?>
                        <a class="wm-acc-tab<?= $activeAccId === (int)$acc->id ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/webmail/default/index', 'folder' => $folder, 'accountId' => $acc->id]) ?>"
                           title="<?= Html::encode($acc->email) ?>">
                            <span class="wm-acc-dot" style="background: <?= Html::encode($acc->color ?: '#3d5aff') ?>"></span>
                            <span><?= Html::encode($acc->label) ?></span>
                            <?php if ($uCnt > 0): ?>
                                <em class="wm-acc-badge"><?= $uCnt > 99 ? '99+' : $uCnt ?></em>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="wm-topbar-right">
            <?php if ($hasAccounts): ?>
                <button type="button" class="wm-top-btn" data-wm-sync-btn title="Sincronizar novos e-mails via IMAP">
                    <i class="fa fa-refresh" aria-hidden="true"></i>
                    <span>Sincronizar</span>
                </button>
                <a class="wm-top-btn" href="<?= Url::to(['/webmail/default/accounts']) ?>">
                    <i class="fa fa-plug" aria-hidden="true"></i>
                    <span>Contas</span>
                </a>
                <button type="button" class="wm-compose-btn" data-wm-open-compose>
                    <i class="fa fa-pencil-square-o" aria-hidden="true"></i>
                    <span>Escrever</span>
                </button>
            <?php else: ?>
                <a class="wm-compose-btn" href="<?= Url::to(['/webmail/default/account-create', 'provider' => 'hostinger']) ?>">
                    <i class="fa fa-plug" aria-hidden="true"></i>
                    <span>Conectar primeira conta</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="wm-toast" data-wm-toast hidden role="status"></div>

    <?php if ($flashMsg !== '' && isset($flashLabels[$flashMsg])): ?>
        <div class="wm-inline-flash">
            <i class="fa fa-check-circle"></i> <?= Html::encode($flashLabels[$flashMsg]) ?>
        </div>
    <?php endif; ?>

    <?php if (!$hasAccounts): ?>
        <!-- Onboarding: Connect First Email Provider -->
        <div class="wm-onboarding-card">
            <div class="wm-onboarding-head">
                <span class="wm-onboarding-ico"><i class="fa fa-envelope-open-o" aria-hidden="true"></i></span>
                <h1>Conecte suas contas de e-mail</h1>
                <p>Gerencie sua caixa de entrada e envie e-mails diretamente pelo sistema. Escolha abaixo o provedor da sua conta — você pode conectar <strong>múltiplas contas</strong> simultaneamente.</p>
            </div>

            <div class="wm-provider-grid wm-provider-grid--onboard">
                <?php foreach ($providers as $pKey => $p): ?>
                    <a class="wm-provider-card"
                       href="<?= Url::to(['/webmail/default/account-create', 'provider' => $pKey]) ?>"
                       style="--wm-p-color: <?= Html::encode($p['color']) ?>;">
                        <span class="wm-provider-ico">
                            <i class="fa <?= Html::encode($p['icon']) ?>" aria-hidden="true"></i>
                        </span>
                        <div class="wm-provider-copy">
                            <strong><?= Html::encode($p['label']) ?></strong>
                            <small><?= Html::encode($p['subtitle']) ?></small>
                        </div>
                        <i class="fa fa-angle-right wm-provider-arrow" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="wm-onboarding-trust">
                <span><i class="fa fa-lock"></i> Senhas criptografadas</span>
                <span><i class="fa fa-shield"></i> Suporte SSL / TLS &amp; STARTTLS</span>
                <span><i class="fa fa-folder-open-o"></i> Envio de anexos do PC ou Drive</span>
            </div>
        </div>

    <?php else: ?>
        <!-- 3-Column Full-Viewport Webmail Client -->
        <div class="wm-shell<?= $activeMessage !== null ? ' has-message' : '' ?>">

            <!-- Column 1: Folders & Accounts Rail -->
            <aside class="wm-folders">
                <button type="button" class="wm-compose-block" data-wm-open-compose>
                    <i class="fa fa-pencil" aria-hidden="true"></i>
                    <span>Novo E-mail</span>
                </button>

                <nav class="wm-folder-nav" aria-label="Pastas de e-mail">
                    <a class="wm-folder-item<?= $folder === 'INBOX' ? ' is-active' : '' ?>"
                       href="<?= Url::to(['/webmail/default/index', 'folder' => 'INBOX', 'accountId' => $activeAccId]) ?>">
                        <i class="fa fa-inbox" aria-hidden="true"></i>
                        <span>Caixa de Entrada</span>
                        <?php if ($counts['unread'] > 0): ?>
                            <strong class="wm-folder-count is-unread"><?= $counts['unread'] ?></strong>
                        <?php elseif ($counts['inbox'] > 0): ?>
                            <small class="wm-folder-count"><?= $counts['inbox'] ?></small>
                        <?php endif; ?>
                    </a>

                    <a class="wm-folder-item<?= $folder === 'STARRED' ? ' is-active' : '' ?>"
                       href="<?= Url::to(['/webmail/default/index', 'folder' => 'STARRED', 'accountId' => $activeAccId]) ?>">
                        <i class="fa fa-star-o" aria-hidden="true"></i>
                        <span>Com Estrela</span>
                        <?php if ($counts['starred'] > 0): ?>
                            <small class="wm-folder-count"><?= $counts['starred'] ?></small>
                        <?php endif; ?>
                    </a>

                    <a class="wm-folder-item<?= $folder === 'SENT' ? ' is-active' : '' ?>"
                       href="<?= Url::to(['/webmail/default/index', 'folder' => 'SENT', 'accountId' => $activeAccId]) ?>">
                        <i class="fa fa-paper-plane-o" aria-hidden="true"></i>
                        <span>Enviados</span>
                        <?php if ($counts['sent'] > 0): ?>
                            <small class="wm-folder-count"><?= $counts['sent'] ?></small>
                        <?php endif; ?>
                    </a>

                    <a class="wm-folder-item<?= $folder === 'TRASH' ? ' is-active' : '' ?>"
                       href="<?= Url::to(['/webmail/default/index', 'folder' => 'TRASH', 'accountId' => $activeAccId]) ?>">
                        <i class="fa fa-trash-o" aria-hidden="true"></i>
                        <span>Lixeira</span>
                        <?php if ($counts['trash'] > 0): ?>
                            <small class="wm-folder-count"><?= $counts['trash'] ?></small>
                        <?php endif; ?>
                    </a>
                </nav>

                <div class="wm-rail-accounts">
                    <div class="wm-rail-accounts-head">
                        <span>Contas conectadas</span>
                        <a href="<?= Url::to(['/webmail/default/account-create']) ?>" title="Conectar nova conta">
                            <i class="fa fa-plus"></i>
                        </a>
                    </div>
                    <?php foreach ($accounts as $acc): ?>
                        <?php $pMeta = $acc->getProviderMeta(); ?>
                        <div class="wm-rail-acc-row<?= $activeAccId === (int)$acc->id ? ' is-active' : '' ?>">
                            <a class="wm-rail-acc-link"
                               href="<?= Url::to(['/webmail/default/index', 'folder' => $folder, 'accountId' => $acc->id]) ?>">
                                <span class="wm-acc-dot" style="background: <?= Html::encode($acc->color ?: $pMeta['color']) ?>"></span>
                                <span class="wm-rail-acc-copy">
                                    <strong><?= Html::encode($acc->label) ?></strong>
                                    <small><?= Html::encode($acc->email) ?></small>
                                </span>
                            </a>
                            <a class="wm-rail-acc-edit" href="<?= Url::to(['/webmail/default/account-edit', 'id' => $acc->id]) ?>" title="Configurar conta">
                                <i class="fa fa-cog"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </aside>

            <!-- Column 2: Message List -->
            <section class="wm-list-pane" aria-label="Lista de mensagens">
                <div class="wm-list-head">
                    <form method="get" action="<?= Url::to(['/webmail/default/index']) ?>" class="wm-search-form">
                        <input type="hidden" name="folder" value="<?= Html::encode($folder) ?>">
                        <?php if ($activeAccId): ?>
                            <input type="hidden" name="accountId" value="<?= (int)$activeAccId ?>">
                        <?php endif; ?>
                        <label class="wm-search-box">
                            <i class="fa fa-search" aria-hidden="true"></i>
                            <input type="search" name="q" value="<?= Html::encode($q) ?>" placeholder="Buscar por assunto, remetente...">
                        </label>
                    </form>

                    <div class="wm-filter-pills">
                        <a class="wm-filter-pill<?= $filter === 'all' ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/webmail/default/index', 'folder' => $folder, 'accountId' => $activeAccId, 'q' => $q]) ?>">
                            Todas
                        </a>
                        <a class="wm-filter-pill<?= $filter === 'unread' ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/webmail/default/index', 'folder' => $folder, 'accountId' => $activeAccId, 'q' => $q, 'filter' => 'unread']) ?>">
                            Não lidas
                        </a>
                    </div>
                </div>

                <div class="wm-list-scroll">
                    <?php if (empty($messages)): ?>
                        <div class="wm-list-empty">
                            <i class="fa fa-inbox" aria-hidden="true"></i>
                            <strong>Nenhuma mensagem aqui</strong>
                            <p>
                                <?php if ($q !== ''): ?>
                                    Nenhum e-mail encontrado para "<?= Html::encode($q) ?>".
                                <?php elseif ($folder === 'INBOX'): ?>
                                    Clique em <strong>Sincronizar</strong> no topo para buscar novos e-mails da sua conta conectada.
                                <?php else: ?>
                                    Esta pasta está vazia no momento.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <?php
                            $isAct = $activeMessage !== null && (int)$activeMessage->id === (int)$m->id;
                            $accColor = $m->account ? ($m->account->color ?: '#3d5aff') : '#3d5aff';
                            $senderLabel = $folder === 'SENT' ? ('Para: ' . ($m->to_list ?: 'Destinatário')) : $m->getSenderDisplay();
                            ?>
                            <div class="wm-msg-row<?= $isAct ? ' is-active' : '' ?><?= !$m->is_read ? ' is-unread' : '' ?>"
                                 style="--wm-row-color: <?= Html::encode($accColor) ?>;">
                                <a class="wm-msg-row-link"
                                   href="<?= Url::to(['/webmail/default/index', 'folder' => $folder, 'accountId' => $activeAccId, 'id' => $m->id, 'q' => $q, 'filter' => $filter]) ?>">
                                    <span class="wm-msg-avatar"><?= Html::encode($m->getSenderInitials()) ?></span>
                                    <span class="wm-msg-main">
                                        <span class="wm-msg-top">
                                            <strong><?= Html::encode($senderLabel) ?></strong>
                                            <time><?= Html::encode($m->getFormattedShortDate()) ?></time>
                                        </span>
                                        <span class="wm-msg-subject">
                                            <?= Html::encode($m->subject) ?>
                                        </span>
                                        <span class="wm-msg-snippet">
                                            <?php if ($m->has_attachments): ?>
                                                <i class="fa fa-paperclip" aria-hidden="true"></i>
                                            <?php endif; ?>
                                            <?= Html::encode((string)$m->snippet) ?>
                                        </span>
                                    </span>
                                </a>
                                <button type="button"
                                        class="wm-star-btn<?= $m->is_starred ? ' is-starred' : '' ?>"
                                        data-wm-star-url="<?= Html::encode(Url::to(['/webmail/default/toggle-star', 'id' => $m->id])) ?>"
                                        title="Marcar com estrela" aria-label="Estrela">
                                    <i class="fa <?= $m->is_starred ? 'fa-star' : 'fa-star-o' ?>"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Column 3: Message Reading Pane -->
            <main class="wm-reader-pane">
                <?php if ($activeMessage === null): ?>
                    <div class="wm-reader-empty">
                        <span class="wm-reader-empty-ico"><i class="fa fa-envelope-open-o" aria-hidden="true"></i></span>
                        <h2>Selecione um e-mail para ler</h2>
                        <p>Escolha uma mensagem na lista ao lado ou clique em <strong>Escrever</strong> para enviar um novo e-mail usando qualquer uma das suas contas conectadas.</p>
                        <button type="button" class="btn btn-primary" data-wm-open-compose>
                            <i class="fa fa-pencil"></i> Escrever novo e-mail
                        </button>
                    </div>
                <?php else: ?>
                    <?php
                    $msgAcc = $activeMessage->account;
                    $msgAttachments = $activeMessage->getAttachments();
                    $replyToEmail = $activeMessage->folder === EmailMessage::FOLDER_SENT
                        ? ($activeMessage->to_list ?: '')
                        : $activeMessage->from_email;
                    $replySubject = stripos($activeMessage->subject, 'Re:') === 0
                        ? $activeMessage->subject
                        : ('Re: ' . $activeMessage->subject);
                    $fwdSubject = stripos($activeMessage->subject, 'Fwd:') === 0
                        ? $activeMessage->subject
                        : ('Fwd: ' . $activeMessage->subject);
                    $quotedBody = "\n\n---\nEm " . $activeMessage->getFormattedFullDate() . ', ' . $activeMessage->getSenderDisplay() . " escreveu:\n" . (string)$activeMessage->body_text;
                    ?>
                    <header class="wm-reader-head">
                        <div class="wm-reader-head-top">
                            <a class="wm-mobile-back" href="<?= Url::to(['/webmail/default/index', 'folder' => $folder, 'accountId' => $activeAccId]) ?>">
                                <i class="fa fa-chevron-left"></i>
                            </a>
                            <h1 class="wm-reader-subject"><?= Html::encode($activeMessage->subject) ?></h1>
                            <?php if ($msgAcc !== null): ?>
                                <span class="wm-reader-acc-pill" style="--wm-acc-color: <?= Html::encode($msgAcc->color ?: '#3d5aff') ?>;">
                                    <span class="wm-acc-dot" style="background: <?= Html::encode($msgAcc->color ?: '#3d5aff') ?>"></span>
                                    <?= Html::encode($msgAcc->label) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="wm-reader-meta-row">
                            <div class="wm-reader-sender">
                                <span class="wm-reader-avatar"><?= Html::encode($activeMessage->getSenderInitials()) ?></span>
                                <div>
                                    <strong><?= Html::encode($activeMessage->getSenderDisplay()) ?></strong>
                                    <?php if ($activeMessage->from_email): ?>
                                        <span class="wm-reader-addr">&lt;<?= Html::encode($activeMessage->from_email) ?>&gt;</span>
                                    <?php endif; ?>
                                    <div class="wm-reader-recipients">
                                        <span>Para: <?= Html::encode($activeMessage->to_list ?: ($msgAcc ? $msgAcc->email : '')) ?></span>
                                        <?php if ($activeMessage->cc_list): ?>
                                            <span> · CC: <?= Html::encode($activeMessage->cc_list) ?></span>
                                        <?php endif; ?>
                                        <span> · <?= Html::encode($activeMessage->getFormattedFullDate()) ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="wm-reader-actions">
                                <button type="button" class="wm-act-btn is-primary"
                                        data-wm-reply
                                        data-account-id="<?= (int)$activeMessage->account_id ?>"
                                        data-to="<?= Html::encode($replyToEmail) ?>"
                                        data-subject="<?= Html::encode($replySubject) ?>"
                                        data-in-reply-to="<?= Html::encode((string)$activeMessage->message_id_header) ?>"
                                        data-body="<?= Html::encode($quotedBody) ?>">
                                    <i class="fa fa-reply"></i> Responder
                                </button>
                                <button type="button" class="wm-act-btn"
                                        data-wm-reply
                                        data-account-id="<?= (int)$activeMessage->account_id ?>"
                                        data-to=""
                                        data-subject="<?= Html::encode($fwdSubject) ?>"
                                        data-in-reply-to=""
                                        data-body="<?= Html::encode($quotedBody) ?>">
                                    <i class="fa fa-share"></i> Encaminhar
                                </button>

                                <form method="post" action="<?= Url::to(['/webmail/default/toggle-read', 'id' => $activeMessage->id]) ?>" style="display:inline">
                                    <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                                    <button type="submit" class="wm-act-btn" title="Marcar como não lida">
                                        <i class="fa fa-envelope-o"></i>
                                    </button>
                                </form>

                                <?php if ($activeMessage->folder === EmailMessage::FOLDER_TRASH): ?>
                                    <form method="post" action="<?= Url::to(['/webmail/default/restore', 'id' => $activeMessage->id]) ?>" style="display:inline">
                                        <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                                        <button type="submit" class="wm-act-btn" title="Restaurar para Caixa de Entrada">
                                            <i class="fa fa-undo"></i> Restaurar
                                        </button>
                                    </form>
                                    <form method="post" action="<?= Url::to(['/webmail/default/delete', 'id' => $activeMessage->id]) ?>" style="display:inline">
                                        <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                                        <button type="submit" class="wm-act-btn is-danger"
                                                onclick="return confirm('Excluir permanentemente esta mensagem?');" title="Excluir definitivamente">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= Url::to(['/webmail/default/trash', 'id' => $activeMessage->id]) ?>" style="display:inline">
                                        <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                                        <button type="submit" class="wm-act-btn is-danger" title="Mover para Lixeira">
                                            <i class="fa fa-trash-o"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($msgAttachments)): ?>
                            <div class="wm-reader-attachments">
                                <?php foreach ($msgAttachments as $att): ?>
                                    <?php $attUrl = !empty($att['url']) ? $att['url'] : null; ?>
                                    <<?= $attUrl ? 'a href="' . Html::encode($attUrl) . '" target="_blank" rel="noopener"' : 'span' ?> class="wm-att-chip">
                                        <i class="fa fa-paperclip" aria-hidden="true"></i>
                                        <span><?= Html::encode((string)($att['name'] ?? 'Anexo')) ?></span>
                                        <?php if (!empty($att['size'])): ?>
                                            <small>(<?= number_format(((int)$att['size']) / 1024, 0, ',', '.') ?> KB)</small>
                                        <?php endif; ?>
                                    </<?= $attUrl ? 'a' : 'span' ?>>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </header>

                    <div class="wm-reader-body">
                        <?= $activeMessage->getSafeHtml() ?>
                    </div>

                    <footer class="wm-reader-foot">
                        <button type="button" class="wm-quick-reply-btn"
                                data-wm-reply
                                data-account-id="<?= (int)$activeMessage->account_id ?>"
                                data-to="<?= Html::encode($replyToEmail) ?>"
                                data-subject="<?= Html::encode($replySubject) ?>"
                                data-in-reply-to="<?= Html::encode((string)$activeMessage->message_id_header) ?>"
                                data-body="<?= Html::encode($quotedBody) ?>">
                            <i class="fa fa-reply" aria-hidden="true"></i>
                            Responder para <?= Html::encode($activeMessage->getSenderDisplay()) ?>...
                        </button>
                    </footer>
                <?php endif; ?>
            </main>
        </div>
    <?php endif; ?>
</div>

<?php if ($hasAccounts): ?>
    <!-- Compose / Reply / Forward Modal -->
    <div class="wm-modal" id="wm-compose-modal" data-wm-compose-modal hidden aria-hidden="true">
        <div class="wm-modal-backdrop" data-wm-close-compose></div>
        <div class="wm-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="wm-compose-title">
            <header class="wm-modal-head">
                <h2 id="wm-compose-title" data-wm-compose-title><i class="fa fa-paper-plane-o"></i> Novo E-mail</h2>
                <button type="button" class="wm-modal-close" data-wm-close-compose aria-label="Fechar">
                    <i class="fa fa-times"></i>
                </button>
            </header>

            <form class="wm-compose-form" method="post" action="<?= Html::encode($sendUrl) ?>" enctype="multipart/form-data" data-wm-compose-form>
                <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                <input type="hidden" name="inReplyTo" value="" data-wm-in-reply-to>
                <input type="hidden" name="driveFileId" value="" data-wm-drive-file-id>

                <div class="wm-compose-body">
                    <div class="wm-compose-alert" data-wm-compose-err hidden role="alert"></div>

                    <div class="wm-compose-row">
                        <label for="wm-c-from">De</label>
                        <select id="wm-c-from" name="accountId" data-wm-from>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= (int)$acc->id ?>" <?= ($activeAccId ? $activeAccId === (int)$acc->id : (bool)$acc->is_default) ? 'selected' : '' ?>>
                                    <?= Html::encode($acc->label) ?> &lt;<?= Html::encode($acc->email) ?>&gt;
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="wm-compose-row">
                        <label for="wm-c-to">Para *</label>
                        <input id="wm-c-to" type="text" name="to" required placeholder="destinatario@empresa.com.br (separe múltiplos por vírgula)" data-wm-to>
                        <button type="button" class="wm-cc-toggle" data-wm-toggle-cc>CC / CCO</button>
                    </div>

                    <div class="wm-compose-cc-group" data-wm-cc-group hidden>
                        <div class="wm-compose-row">
                            <label for="wm-c-cc">CC</label>
                            <input id="wm-c-cc" type="text" name="cc" placeholder="copia@empresa.com.br" data-wm-cc>
                        </div>
                        <div class="wm-compose-row">
                            <label for="wm-c-bcc">CCO</label>
                            <input id="wm-c-bcc" type="text" name="bcc" placeholder="copia-oculta@empresa.com.br" data-wm-bcc>
                        </div>
                    </div>

                    <div class="wm-compose-row">
                        <label for="wm-c-subject">Assunto</label>
                        <input id="wm-c-subject" type="text" name="subject" placeholder="Assunto da mensagem" data-wm-subject>
                    </div>

                    <textarea class="wm-compose-textarea" name="body" rows="9" placeholder="Escreva sua mensagem..." data-wm-body></textarea>

                    <div class="wm-compose-attach-bar">
                        <label class="wm-attach-chip-btn">
                            <i class="fa fa-paperclip"></i>
                            <span data-wm-file-label>Anexar do computador</span>
                            <input type="file" name="attachment" hidden data-wm-file-input>
                        </label>
                        <?php if ($hasDrive): ?>
                            <button type="button"
                                    class="wm-attach-chip-btn is-drive"
                                    data-drv-picker-trigger="1"
                                    data-drv-picker-usage="all"
                                    data-drv-picker-type="all"
                                    data-drv-picker-target=""
                                    data-drv-picker-title="Anexar arquivo do Drive ao E-mail">
                                <i class="fa fa-folder-open-o"></i>
                                <span data-wm-drive-label>Anexar do Drive</span>
                            </button>
                        <?php endif; ?>
                        <button type="button" class="wm-attach-clear" data-wm-clear-drive hidden title="Remover anexo do Drive">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                </div>

                <footer class="wm-modal-foot">
                    <button type="button" class="btn btn-light" data-wm-close-compose>Cancelar</button>
                    <button type="submit" class="btn btn-primary" data-wm-send-btn>
                        <i class="fa fa-paper-plane"></i> Enviar e-mail
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <?php if ($hasDrive): ?>
        <?= DrivePickerModal::widget() ?>
    <?php endif; ?>
<?php endif; ?>

<?php
$this->registerJs(<<<'JS'
(function () {
    var root = document.querySelector('[data-wm-root]');
    if (!root || root.dataset.wmReady === '1') return;
    root.dataset.wmReady = '1';

    var syncUrl = root.getAttribute('data-sync-url');
    var csrfParam = root.getAttribute('data-csrf-param');
    var csrfToken = root.getAttribute('data-csrf-token');
    var activeAccount = root.getAttribute('data-active-account') || '0';
    var toastEl = root.querySelector('[data-wm-toast]');

    function showToast(msg, isError) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.className = 'wm-toast ' + (isError ? 'is-err' : 'is-ok');
        toastEl.hidden = false;
        window.clearTimeout(toastEl._t);
        toastEl._t = window.setTimeout(function () { toastEl.hidden = true; }, 4500);
    }

    // Live IMAP Sync
    var syncBtn = root.querySelector('[data-wm-sync-btn]');
    if (syncBtn && syncUrl) {
        syncBtn.addEventListener('click', function () {
            if (syncBtn.disabled) return;
            syncBtn.disabled = true;
            var icon = syncBtn.querySelector('i');
            if (icon) icon.classList.add('fa-spin');

            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            if (activeAccount && activeAccount !== '0') {
                fd.append('accountId', activeAccount);
            }

            fetch(syncUrl, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    showToast(json.message || 'Sincronização concluída.', !json.ok);
                    if (json.synced > 0) {
                        window.setTimeout(function () { window.location.reload(); }, 900);
                    }
                })
                .catch(function () {
                    showToast('Erro de rede ao sincronizar e-mails.', true);
                })
                .finally(function () {
                    syncBtn.disabled = false;
                    if (icon) icon.classList.remove('fa-spin');
                });
        });
    }

    // AJAX Star toggle
    root.querySelectorAll('[data-wm-star-url]').forEach(function (btn) {
        btn.addEventListener('click', function (evt) {
            evt.preventDefault();
            evt.stopPropagation();
            var url = btn.getAttribute('data-wm-star-url');
            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            fetch(url, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (json && json.ok) {
                        btn.classList.toggle('is-starred', !!json.starred);
                        var ic = btn.querySelector('i');
                        if (ic) ic.className = json.starred ? 'fa fa-star' : 'fa fa-star-o';
                    }
                })
                .catch(function () {});
        });
    });

    // Compose / Reply / Forward Modal
    var modal = document.querySelector('[data-wm-compose-modal]');
    var cForm = modal ? modal.querySelector('[data-wm-compose-form]') : null;
    var cTitle = modal ? modal.querySelector('[data-wm-compose-title]') : null;
    var cErr = modal ? modal.querySelector('[data-wm-compose-err]') : null;
    var cFrom = modal ? modal.querySelector('[data-wm-from]') : null;
    var cTo = modal ? modal.querySelector('[data-wm-to]') : null;
    var cCc = modal ? modal.querySelector('[data-wm-cc]') : null;
    var cBcc = modal ? modal.querySelector('[data-wm-bcc]') : null;
    var cCcGroup = modal ? modal.querySelector('[data-wm-cc-group]') : null;
    var cSubj = modal ? modal.querySelector('[data-wm-subject]') : null;
    var cBody = modal ? modal.querySelector('[data-wm-body]') : null;
    var cInReply = modal ? modal.querySelector('[data-wm-in-reply-to]') : null;
    var cDriveId = modal ? modal.querySelector('[data-wm-drive-file-id]') : null;
    var cDriveLbl = modal ? modal.querySelector('[data-wm-drive-label]') : null;
    var cClearDrive = modal ? modal.querySelector('[data-wm-clear-drive]') : null;
    var cFileInput = modal ? modal.querySelector('[data-wm-file-input]') : null;
    var cFileLbl = modal ? modal.querySelector('[data-wm-file-label]') : null;
    var cSendBtn = modal ? modal.querySelector('[data-wm-send-btn]') : null;

    function openCompose(preset) {
        if (!modal || !cForm) return;
        cForm.reset();
        if (cErr) cErr.hidden = true;
        if (cDriveId) cDriveId.value = '';
        if (cDriveLbl) cDriveLbl.textContent = 'Anexar do Drive';
        if (cClearDrive) cClearDrive.hidden = true;
        if (cFileLbl) cFileLbl.textContent = 'Anexar do computador';
        if (cCcGroup) cCcGroup.hidden = true;

        preset = preset || {};
        if (cTitle) cTitle.innerHTML = '<i class="fa fa-paper-plane-o"></i> ' + (preset.title || 'Novo E-mail');
        if (cFrom && preset.accountId) cFrom.value = String(preset.accountId);
        if (cTo) cTo.value = preset.to || '';
        if (cSubj) cSubj.value = preset.subject || '';
        if (cBody) cBody.value = preset.body || '';
        if (cInReply) cInReply.value = preset.inReplyTo || '';

        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        if (preset.to && cBody) {
            cBody.focus();
            cBody.setSelectionRange(0, 0);
        } else if (cTo) {
            cTo.focus();
        }
    }

    function closeCompose() {
        if (!modal) return;
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
    }

    root.querySelectorAll('[data-wm-open-compose]').forEach(function (b) {
        b.addEventListener('click', function () { openCompose(); });
    });

    root.querySelectorAll('[data-wm-reply]').forEach(function (b) {
        b.addEventListener('click', function () {
            openCompose({
                title: b.getAttribute('data-to') ? 'Responder E-mail' : 'Encaminhar E-mail',
                accountId: b.getAttribute('data-account-id') || '',
                to: b.getAttribute('data-to') || '',
                subject: b.getAttribute('data-subject') || '',
                inReplyTo: b.getAttribute('data-in-reply-to') || '',
                body: b.getAttribute('data-body') || ''
            });
        });
    });

    if (modal) {
        modal.querySelectorAll('[data-wm-close-compose]').forEach(function (b) {
            b.addEventListener('click', closeCompose);
        });
        var ccToggle = modal.querySelector('[data-wm-toggle-cc]');
        if (ccToggle && cCcGroup) {
            ccToggle.addEventListener('click', function () {
                cCcGroup.hidden = !cCcGroup.hidden;
            });
        }
        if (cFileInput && cFileLbl) {
            cFileInput.addEventListener('change', function () {
                var f = cFileInput.files && cFileInput.files[0];
                cFileLbl.textContent = f ? ('📎 ' + f.name) : 'Anexar do computador';
            });
        }
        if (cClearDrive && cDriveId && cDriveLbl) {
            cClearDrive.addEventListener('click', function () {
                cDriveId.value = '';
                cDriveLbl.textContent = 'Anexar do Drive';
                cClearDrive.hidden = true;
            });
        }
        if (cForm) {
            cForm.addEventListener('submit', function (evt) {
                evt.preventDefault();
                if (cErr) cErr.hidden = true;
                if (cSendBtn) {
                    cSendBtn.disabled = true;
                    cSendBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Enviando...';
                }
                fetch(cForm.action, {
                    method: 'POST',
                    body: new FormData(cForm),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                })
                    .then(function (r) { return r.json(); })
                    .then(function (json) {
                        if (!json || !json.ok) {
                            if (cErr) {
                                cErr.textContent = (json && json.message) || 'Não foi possível enviar o e-mail.';
                                cErr.hidden = false;
                            }
                            return;
                        }
                        closeCompose();
                        showToast(json.message || 'E-mail enviado com sucesso!', false);
                    })
                    .catch(function () {
                        if (cErr) {
                            cErr.textContent = 'Erro de conexão ao enviar e-mail.';
                            cErr.hidden = false;
                        }
                    })
                    .finally(function () {
                        if (cSendBtn) {
                            cSendBtn.disabled = false;
                            cSendBtn.innerHTML = '<i class="fa fa-paper-plane"></i> Enviar e-mail';
                        }
                    });
            });
        }
    }

    // Drive Picker hook for Webmail attachments
    window.__wmOnDrivePicked = function (item) {
        if (!item || !item.id || !cDriveId || !cDriveLbl) return;
        cDriveId.value = String(item.id);
        cDriveLbl.textContent = '📁 ' + (item.name || 'Arquivo do Drive');
        if (cClearDrive) cClearDrive.hidden = false;
    };
    if (!window.__wmDrivePickedBound) {
        window.__wmDrivePickedBound = true;
        document.addEventListener('drive:picked', function (evt) {
            var d = evt && evt.detail ? evt.detail : {};
            if (d.targetSelector || !document.getElementById('webmail-page')) return;
            if (typeof window.__wmOnDrivePicked === 'function' && d.item) {
                window.__wmOnDrivePicked(d.item);
            }
        });
    }
})();
JS);
?>
