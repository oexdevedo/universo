<?php

use humhub\helpers\Html;
use humhub\modules\chat\models\CallRoom;
use humhub\modules\nextcloud\models\NextcloudConnection;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $hasNextcloud bool */
/* @var $ncConnections NextcloudConnection[] */
/* @var $activeNcConn NextcloudConnection|null */
/* @var $talkRooms array<int, array<string, mixed>> */
/* @var $talkError string|null */
/* @var $meetRooms CallRoom[] */
/* @var $people User[] */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$talkCreateUrl = Url::to(['/chat/default/talk-create']);
$meetSaveUrl = Url::to(['/chat/default/meet-save']);
$meetDeleteUrl = Url::to(['/chat/default/meet-delete']);
$inviteUrl = Url::to(['/chat/default/call-invite']);
?>

<section class="chat-calls-workspace" id="chat-calls-root">
    <header class="chat-calls-header">
        <div class="chat-calls-header-left">
            <div class="chat-calls-hero-icon"><i class="fa fa-video-camera" aria-hidden="true"></i></div>
            <div>
                <h2>Videochamadas — Nextcloud Talk &amp; Google Meet</h2>
                <p>Inicie reuniões instantâneas, entre em salas do Nextcloud Talk ou compartilhe links do Google Meet direto com a equipe.</p>
            </div>
        </div>
        <div class="chat-calls-header-actions">
            <a href="https://meet.google.com/new" target="_blank" rel="noopener noreferrer" class="chat-call-btn chat-call-btn--meet">
                <i class="fa fa-video-camera" aria-hidden="true"></i> Novo Google Meet
            </a>
            <?php if ($hasNextcloud): ?>
                <a href="<?= Url::to(['/nextcloud/default/connections']) ?>" class="chat-call-btn chat-call-btn--ghost">
                    <i class="fa fa-cloud" aria-hidden="true"></i> Conexões Nextcloud
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="chat-calls-grid">
        <!-- PANEL 1: NEXTCLOUD TALK -->
        <div class="chat-calls-panel">
            <div class="chat-calls-panel-head">
                <div class="chat-calls-panel-title">
                    <span class="chat-calls-badge chat-calls-badge--talk"><i class="fa fa-cloud"></i></span>
                    <div>
                        <h3>Nextcloud Talk</h3>
                        <small>
                            <?php if ($activeNcConn): ?>
                                Conectado a <strong><?= Html::encode($activeNcConn->label) ?></strong>
                            <?php else: ?>
                                Salas e chamadas via OCS API v4
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
                <?php if ($activeNcConn): ?>
                    <a href="<?= Html::encode(rtrim($activeNcConn->base_url, '/') . '/apps/spreed/') ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="chat-call-btn chat-call-btn--sm chat-call-btn--ghost"
                       title="Abrir Nextcloud Talk completo">
                        <i class="fa fa-external-link"></i> Abrir Talk
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!$hasNextcloud || empty($ncConnections)): ?>
                <div class="chat-calls-empty">
                    <i class="fa fa-cloud"></i>
                    <h4>Conecte seu Nextcloud para usar o Talk</h4>
                    <p>Configure uma conexão Nextcloud (com o app <strong>Nextcloud Talk</strong> instalado) para criar e entrar em videochamadas por aqui.</p>
                    <a href="<?= Url::to(['/nextcloud/default/connect']) ?>" class="chat-call-btn chat-call-btn--talk">
                        <i class="fa fa-plug"></i> Conectar servidor Nextcloud
                    </a>
                </div>
            <?php else: ?>
                <?php if (count($ncConnections) > 1): ?>
                    <div class="chat-calls-conn-pills">
                        <?php foreach ($ncConnections as $c): ?>
                            <a href="<?= Url::to(['/chat/default/index', 'tab' => 'calls', 'ncId' => (int)$c->id]) ?>"
                               class="chat-calls-conn-pill<?= $activeNcConn && (int)$c->id === (int)$activeNcConn->id ? ' is-active' : '' ?>">
                                <i class="fa fa-cloud"></i> <?= Html::encode($c->label) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Create New Nextcloud Talk Room -->
                <form class="chat-calls-inline-form" id="chat-talk-create-form" autocomplete="off">
                    <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                    <input type="hidden" name="connectionId" value="<?= (int)$activeNcConn->id ?>">
                    <input type="text" name="roomName" id="chat-talk-room-name" placeholder="Nome da nova sala (ex.: Daily Equipe)..." maxlength="120" required>
                    <select name="roomType" title="Tipo de sala">
                        <option value="3">Pública (Link)</option>
                        <option value="2">Grupo</option>
                    </select>
                    <button type="submit" class="chat-call-btn chat-call-btn--talk" id="chat-talk-create-btn">
                        <i class="fa fa-plus"></i> Criar Sala
                    </button>
                </form>

                <?php if ($talkError !== null): ?>
                    <div class="chat-calls-alert chat-calls-alert--err">
                        <i class="fa fa-exclamation-triangle"></i>
                        <span><?= Html::encode($talkError) ?></span>
                    </div>
                <?php elseif (empty($talkRooms)): ?>
                    <div class="chat-calls-empty chat-calls-empty--compact">
                        <i class="fa fa-comments-o"></i>
                        <p>Nenhuma sala encontrada ainda no Nextcloud Talk. Crie sua primeira sala acima!</p>
                    </div>
                <?php else: ?>
                    <div class="chat-calls-list" id="chat-talk-list">
                        <?php foreach ($talkRooms as $room): ?>
                            <div class="chat-call-room-card<?= !empty($room['has_call']) ? ' is-live' : '' ?>">
                                <div class="chat-call-room-info">
                                    <div class="chat-call-room-title">
                                        <strong><?= Html::encode($room['name']) ?></strong>
                                        <?php if (!empty($room['has_call'])): ?>
                                            <span class="chat-call-live-pill"><i class="fa fa-circle"></i> Ao vivo</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="chat-call-room-meta">
                                        <span><?= Html::encode($room['type_label']) ?></span>
                                        <span>•</span>
                                        <span><?= Html::encode($room['last_activity_label']) ?></span>
                                        <?php if (!empty($room['unread'])): ?>
                                            <span class="chat-call-unread-pill"><?= (int)$room['unread'] ?> nova(s)</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="chat-call-room-actions">
                                    <a href="<?= Html::encode($room['url']) ?>" target="_blank" rel="noopener noreferrer" class="chat-call-btn chat-call-btn--sm chat-call-btn--talk">
                                        <i class="fa fa-video-camera"></i> Entrar
                                    </a>
                                    <button type="button" class="chat-call-icon-btn js-call-copy" data-url="<?= Html::encode($room['url']) ?>" title="Copiar link da sala">
                                        <i class="fa fa-link"></i>
                                    </button>
                                    <button type="button" class="chat-call-icon-btn js-call-invite"
                                            data-title="<?= Html::encode($room['name']) ?>"
                                            data-url="<?= Html::encode($room['url']) ?>"
                                            data-provider="talk"
                                            title="Enviar convite no Chat Interno">
                                        <i class="fa fa-paper-plane-o"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- PANEL 2: GOOGLE MEET -->
        <div class="chat-calls-panel">
            <div class="chat-calls-panel-head">
                <div class="chat-calls-panel-title">
                    <span class="chat-calls-badge chat-calls-badge--meet"><i class="fa fa-video-camera"></i></span>
                    <div>
                        <h3>Google Meet</h3>
                        <small>Reuniões instantâneas e salas fixas da equipe</small>
                    </div>
                </div>
                <a href="https://meet.google.com/new" target="_blank" rel="noopener noreferrer" class="chat-call-btn chat-call-btn--sm chat-call-btn--meet">
                    <i class="fa fa-bolt"></i> Abrir agora
                </a>
            </div>

            <form class="chat-calls-meet-form" id="chat-meet-save-form" autocomplete="off">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <input type="hidden" name="provider" value="meet">
                <div class="chat-calls-meet-row">
                    <input type="text" name="title" placeholder="Nome da sala (ex.: Reunião Comercial)" maxlength="160" required>
                    <select name="scope" title="Visibilidade">
                        <option value="team">Equipe</option>
                        <option value="personal">Pessoal</option>
                    </select>
                </div>
                <div class="chat-calls-meet-row">
                    <input type="url" name="url" placeholder="https://meet.google.com/abc-defg-hij" maxlength="500" required>
                    <button type="submit" class="chat-call-btn chat-call-btn--meet" id="chat-meet-save-btn">
                        <i class="fa fa-bookmark-o"></i> Salvar Sala
                    </button>
                </div>
            </form>

            <?php if (empty($meetRooms)): ?>
                <div class="chat-calls-empty chat-calls-empty--compact">
                    <i class="fa fa-video-camera"></i>
                    <p>Nenhuma sala do Google Meet salva ainda. Clique em <strong>Abrir agora</strong> para gerar um link no Google Meet ou salve suas salas recorrentes acima.</p>
                </div>
            <?php else: ?>
                <div class="chat-calls-list" id="chat-meet-list">
                    <?php foreach ($meetRooms as $mRoom): ?>
                        <div class="chat-call-room-card" data-room-id="<?= (int)$mRoom->id ?>">
                            <div class="chat-call-room-info">
                                <div class="chat-call-room-title">
                                    <strong><?= Html::encode($mRoom->title) ?></strong>
                                    <span class="chat-call-scope-pill"><?= $mRoom->scope === CallRoom::SCOPE_TEAM ? 'Equipe' : 'Pessoal' ?></span>
                                </div>
                                <div class="chat-call-room-meta">
                                    <span class="chat-call-url-preview"><?= Html::encode($mRoom->url) ?></span>
                                </div>
                            </div>
                            <div class="chat-call-room-actions">
                                <a href="<?= Html::encode($mRoom->url) ?>" target="_blank" rel="noopener noreferrer" class="chat-call-btn chat-call-btn--sm chat-call-btn--meet">
                                    <i class="fa fa-video-camera"></i> Entrar
                                </a>
                                <button type="button" class="chat-call-icon-btn js-call-copy" data-url="<?= Html::encode($mRoom->url) ?>" title="Copiar link">
                                    <i class="fa fa-link"></i>
                                </button>
                                <button type="button" class="chat-call-icon-btn js-call-invite"
                                        data-title="<?= Html::encode($mRoom->title) ?>"
                                        data-url="<?= Html::encode($mRoom->url) ?>"
                                        data-provider="meet"
                                        title="Enviar convite no Chat Interno">
                                    <i class="fa fa-paper-plane-o"></i>
                                </button>
                                <?php if ($mRoom->canDelete()): ?>
                                    <button type="button" class="chat-call-icon-btn chat-call-icon-btn--danger js-meet-delete" data-id="<?= (int)$mRoom->id ?>" title="Remover sala">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Invite Colleague Modal -->
    <div class="chat-call-modal-backdrop" id="chat-call-invite-modal" hidden>
        <div class="chat-call-modal">
            <div class="chat-call-modal-head">
                <h3><i class="fa fa-paper-plane-o"></i> Enviar convite no Chat Interno</h3>
                <button type="button" class="chat-call-modal-close" id="chat-call-invite-close">&times;</button>
            </div>
            <form id="chat-call-invite-form">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <input type="hidden" name="title" id="chat-invite-title" value="">
                <input type="hidden" name="url" id="chat-invite-url" value="">
                <input type="hidden" name="provider" id="chat-invite-provider" value="talk">
                <div class="chat-call-modal-body">
                    <div class="chat-call-invite-preview" id="chat-invite-preview"></div>
                    <label for="chat-invite-recipient">Escolha quem convidar:</label>
                    <select id="chat-invite-recipient" name="recipientId" required>
                        <option value="">Selecione um membro da equipe...</option>
                        <?php foreach ($people as $p): ?>
                            <option value="<?= (int)$p->id ?>"><?= Html::encode($p->displayName) ?> (@<?= Html::encode($p->username) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="chat-call-modal-foot">
                    <button type="button" class="chat-call-btn chat-call-btn--ghost" id="chat-call-invite-cancel">Cancelar</button>
                    <button type="submit" class="chat-call-btn chat-call-btn--talk" id="chat-call-invite-submit">
                        <i class="fa fa-paper-plane"></i> Enviar Convite
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="chat-call-toast" id="chat-call-toast" hidden></div>
</section>

<?php
$csrfParamJson = json_encode($csrfParam);
$csrfTokenJson = json_encode($csrfToken);
$talkCreateJson = json_encode($talkCreateUrl);
$meetSaveJson = json_encode($meetSaveUrl);
$meetDeleteJson = json_encode($meetDeleteUrl);
$inviteJson = json_encode($inviteUrl);

$this->registerJs(<<<JS
(function() {
    var root = document.getElementById('chat-calls-root');
    if (!root || root.dataset.callsInit === '1') return;
    root.dataset.callsInit = '1';

    var csrfParam = {$csrfParamJson};
    var csrfToken = {$csrfTokenJson};
    var talkCreateUrl = {$talkCreateJson};
    var meetSaveUrl = {$meetSaveJson};
    var meetDeleteUrl = {$meetDeleteJson};
    var inviteUrl = {$inviteJson};

    var toast = document.getElementById('chat-call-toast');
    var toastTimer = null;
    function showToast(html, isErr) {
        if (!toast) return;
        toast.hidden = false;
        toast.className = 'chat-call-toast ' + (isErr ? 'is-err' : 'is-ok');
        toast.innerHTML = html;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function() { toast.hidden = true; }, 4500);
    }

    // Create Nextcloud Talk room
    var talkForm = document.getElementById('chat-talk-create-form');
    if (talkForm) {
        talkForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var btn = document.getElementById('chat-talk-create-btn');
            var orig = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Criando...'; }

            fetch(talkCreateUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(talkForm)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok && data.url) {
                    showToast('<i class="fa fa-check-circle"></i> Sala "' + (data.name || 'Nextcloud Talk') + '" criada! Abrindo...', false);
                    window.open(data.url, '_blank', 'noopener,noreferrer');
                    setTimeout(function() { window.location.reload(); }, 600);
                } else {
                    showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Erro ao criar sala no Nextcloud Talk.'), true);
                }
            })
            .catch(function() {
                showToast('<i class="fa fa-times-circle"></i> Falha de comunicação ao criar sala.', true);
            })
            .finally(function() {
                if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            });
        });
    }

    // Save Google Meet room
    var meetForm = document.getElementById('chat-meet-save-form');
    if (meetForm) {
        meetForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var btn = document.getElementById('chat-meet-save-btn');
            var orig = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Salvando...'; }

            fetch(meetSaveUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(meetForm)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    showToast('<i class="fa fa-check-circle"></i> Sala Google Meet salva!', false);
                    setTimeout(function() { window.location.reload(); }, 500);
                } else {
                    showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Erro ao salvar sala.'), true);
                }
            })
            .catch(function() {
                showToast('<i class="fa fa-times-circle"></i> Erro de rede ao salvar sala.', true);
            })
            .finally(function() {
                if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            });
        });
    }

    // Delete saved Meet room
    root.querySelectorAll('.js-meet-delete').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!confirm('Remover esta sala salva?')) return;
            var id = btn.getAttribute('data-id');
            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            fd.append('id', id);

            fetch(meetDeleteUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    var card = btn.closest('.chat-call-room-card');
                    if (card) card.remove();
                    showToast('<i class="fa fa-check-circle"></i> Sala removida.', false);
                } else {
                    showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Erro ao remover.'), true);
                }
            });
        });
    });

    // Copy link
    root.querySelectorAll('.js-call-copy').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var url = btn.getAttribute('data-url') || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function() {
                    showToast('<i class="fa fa-link"></i> Link copiado para a área de transferência!', false);
                });
            } else {
                showToast('<i class="fa fa-link"></i> ' + url, false);
            }
        });
    });

    // Invite modal
    var modal = document.getElementById('chat-call-invite-modal');
    var closeBtn = document.getElementById('chat-call-invite-close');
    var cancelBtn = document.getElementById('chat-call-invite-cancel');
    var inviteForm = document.getElementById('chat-call-invite-form');
    var titleInput = document.getElementById('chat-invite-title');
    var urlInput = document.getElementById('chat-invite-url');
    var provInput = document.getElementById('chat-invite-provider');
    var previewBox = document.getElementById('chat-invite-preview');

    function closeModal() { if (modal) modal.hidden = true; }
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });

    root.querySelectorAll('.js-call-invite').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var t = btn.getAttribute('data-title') || 'Videochamada';
            var u = btn.getAttribute('data-url') || '';
            var p = btn.getAttribute('data-provider') || 'talk';
            if (titleInput) titleInput.value = t;
            if (urlInput) urlInput.value = u;
            if (provInput) provInput.value = p;
            if (previewBox) {
                previewBox.innerHTML = '<strong>' + (p === 'meet' ? 'Google Meet' : 'Nextcloud Talk') + ':</strong> ' + t + '<br><small>' + u + '</small>';
            }
            if (modal) modal.hidden = false;
        });
    });

    if (inviteForm) {
        inviteForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var submitBtn = document.getElementById('chat-call-invite-submit');
            var orig = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Enviando...'; }

            fetch(inviteUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(inviteForm)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    closeModal();
                    showToast('<i class="fa fa-check-circle"></i> ' + data.message + (data.chatUrl ? ' <a href="' + data.chatUrl + '" style="color:inherit;text-decoration:underline;margin-left:6px;">Abrir conversa</a>' : ''), false);
                } else {
                    showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Erro ao enviar convite.'), true);
                }
            })
            .catch(function() {
                showToast('<i class="fa fa-times-circle"></i> Falha ao enviar convite.', true);
            })
            .finally(function() {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = orig; }
            });
        });
    }
})();
JS);
?>
