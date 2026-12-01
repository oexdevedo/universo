<?php

use humhub\helpers\Html;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $allTeamUsers User[] */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$shareListUrl = Url::to(['/chat/default/share-list']);
$shareAddUrl = Url::to(['/chat/default/share-add']);
$shareRemoveUrl = Url::to(['/chat/default/share-remove']);
?>

<div class="chat-call-modal-backdrop" id="chat-share-modal" hidden>
    <div class="chat-call-modal chat-share-modal">
        <div class="chat-call-modal-head">
            <h3><i class="fa fa-share-alt"></i> Compartilhar</h3>
            <button type="button" class="chat-call-modal-close" id="chat-share-close">&times;</button>
        </div>

        <form id="chat-share-form">
            <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
            <input type="hidden" name="targetType" id="chat-share-type" value="">
            <input type="hidden" name="targetId" id="chat-share-id" value="">
            <input type="hidden" name="targetLabel" id="chat-share-label" value="">

            <div class="chat-call-modal-body">
                <div class="chat-call-invite-preview" id="chat-share-target-preview"></div>

                <label for="chat-share-recipient">Compartilhar com:</label>
                <select id="chat-share-recipient" name="sharedWithUserId" required>
                    <option value="0">👥 Toda a equipe</option>
                    <?php foreach ($allTeamUsers as $u): ?>
                        <option value="<?= (int)$u->id ?>"><?= Html::encode($u->displayName) ?> (@<?= Html::encode($u->username) ?>)</option>
                    <?php endforeach; ?>
                </select>

                <label for="chat-share-perm">Permissão:</label>
                <select id="chat-share-perm" name="permission">
                    <option value="view">Somente leitura (ver conversas)</option>
                    <option value="reply">Ver e responder</option>
                </select>

                <div class="chat-share-existing-wrap">
                    <small class="chat-share-existing-title">Quem já tem acesso:</small>
                    <div class="chat-share-existing-list" id="chat-share-existing-list">
                        <span class="chat-share-muted">Carregando...</span>
                    </div>
                </div>
            </div>

            <div class="chat-call-modal-foot">
                <button type="button" class="chat-call-btn chat-call-btn--ghost" id="chat-share-cancel">Fechar</button>
                <button type="submit" class="chat-call-btn chat-call-btn--talk" id="chat-share-submit">
                    <i class="fa fa-check"></i> Salvar compartilhamento
                </button>
            </div>
        </form>
    </div>
</div>

<div class="chat-call-toast" id="chat-share-toast" hidden></div>

<?php
$csrfParamJson = json_encode($csrfParam);
$csrfTokenJson = json_encode($csrfToken);
$listUrlJson = json_encode($shareListUrl);
$addUrlJson = json_encode($shareAddUrl);
$removeUrlJson = json_encode($shareRemoveUrl);

$this->registerJs(<<<JS
(function() {
    var modal = document.getElementById('chat-share-modal');
    if (!modal || modal.dataset.shareInit === '1') return;
    modal.dataset.shareInit = '1';

    var csrfParam = {$csrfParamJson};
    var csrfToken = {$csrfTokenJson};
    var listUrl = {$listUrlJson};
    var addUrl = {$addUrlJson};
    var removeUrl = {$removeUrlJson};

    var closeBtn = document.getElementById('chat-share-close');
    var cancelBtn = document.getElementById('chat-share-cancel');
    var form = document.getElementById('chat-share-form');
    var typeInput = document.getElementById('chat-share-type');
    var idInput = document.getElementById('chat-share-id');
    var labelInput = document.getElementById('chat-share-label');
    var previewEl = document.getElementById('chat-share-target-preview');
    var listEl = document.getElementById('chat-share-existing-list');
    var toastEl = document.getElementById('chat-share-toast');
    var toastTimer = null;

    function showToast(msg, isErr) {
        if (!toastEl) return;
        toastEl.hidden = false;
        toastEl.className = 'chat-call-toast ' + (isErr ? 'is-err' : 'is-ok');
        toastEl.innerHTML = msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function() { toastEl.hidden = true; }, 4000);
    }

    function esc(str) {
        var d = document.createElement('div');
        d.textContent = str || '';
        return d.innerHTML;
    }

    function closeModal() { modal.hidden = true; }
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });

    function loadExisting(tType, tId) {
        if (!listEl) return;
        listEl.innerHTML = '<span class="chat-share-muted">Carregando...</span>';
        var sep = listUrl.indexOf('?') === -1 ? '?' : '&';
        var url = listUrl + sep + 'targetType=' + encodeURIComponent(tType) + '&targetId=' + encodeURIComponent(tId);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var shares = (data && data.shares) ? data.shares : [];
                if (!shares.length) {
                    listEl.innerHTML = '<span class="chat-share-muted">Ainda não compartilhado com ninguém.</span>';
                    return;
                }
                listEl.innerHTML = shares.map(function(s) {
                    var delBtn = s.can_manage
                        ? '<button type="button" class="chat-share-mini-del" data-del-share="' + s.id + '" title="Revogar">&times;</button>'
                        : '';
                    return '<div class="chat-share-existing-row">'
                        + '<span><strong>' + esc(s.recipient_name) + '</strong> · <small>' + esc(s.permission_label) + '</small></span>'
                        + delBtn
                        + '</div>';
                }).join('');
            })
            .catch(function() {
                listEl.innerHTML = '<span class="chat-share-muted">Não foi possível carregar a lista.</span>';
            });
    }

    function revokeShare(id, rowEl) {
        var fd = new FormData();
        fd.append(csrfParam, csrfToken);
        fd.append('id', id);
        fetch(removeUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.ok) {
                if (rowEl) rowEl.remove();
                showToast('<i class="fa fa-check-circle"></i> Compartilhamento revogado.', false);
                if (!modal.hidden) loadExisting(typeInput.value, idInput.value);
            } else {
                showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Erro ao revogar.'), true);
            }
        });
    }

    if (!window.__chatShareGlobalBound) {
        window.__chatShareGlobalBound = true;
        document.addEventListener('click', function(e) {
            var openBtn = e.target.closest('[data-chat-share-open]');
            if (openBtn) {
                e.preventDefault();
                var m = document.getElementById('chat-share-modal');
                if (!m) return;
                var tType = openBtn.getAttribute('data-share-type') || '';
                var tId = openBtn.getAttribute('data-share-id') || '';
                var tLabel = openBtn.getAttribute('data-share-label') || 'Compartilhamento';
                document.getElementById('chat-share-type').value = tType;
                document.getElementById('chat-share-id').value = tId;
                document.getElementById('chat-share-label').value = tLabel;
                document.getElementById('chat-share-target-preview').innerHTML = '<strong>Item:</strong> ' + esc(tLabel);
                m.hidden = false;
                loadExisting(tType, tId);
                return;
            }

            var delInModal = e.target.closest('[data-del-share]');
            if (delInModal) {
                e.preventDefault();
                revokeShare(delInModal.getAttribute('data-del-share'), delInModal.closest('.chat-share-existing-row'));
                return;
            }

            var delInTab = e.target.closest('.js-chat-share-revoke');
            if (delInTab) {
                e.preventDefault();
                if (!confirm('Revogar este compartilhamento?')) return;
                revokeShare(delInTab.getAttribute('data-share-id'), delInTab.closest('[data-share-row]'));
            }
        });
    }

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var submitBtn = document.getElementById('chat-share-submit');
            var orig = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Salvando...'; }

            fetch(addUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(form)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    showToast('<i class="fa fa-check-circle"></i> ' + (data.message || 'Compartilhado!'), false);
                    loadExisting(typeInput.value, idInput.value);
                } else {
                    showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Erro ao compartilhar.'), true);
                }
            })
            .catch(function() {
                showToast('<i class="fa fa-times-circle"></i> Erro de rede ao compartilhar.', true);
            })
            .finally(function() {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = orig; }
            });
        });
    }
})();
JS);
?>
