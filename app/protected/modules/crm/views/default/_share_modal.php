<?php

use humhub\helpers\Html;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */

$me = (int)Yii::$app->user->id;
$teamUsers = User::find()
    ->where(['status' => User::STATUS_ENABLED])
    ->andWhere(['!=', 'id', $me])
    ->joinWith('profile')
    ->orderBy(['profile.firstname' => SORT_ASC, 'profile.lastname' => SORT_ASC, 'user.id' => SORT_ASC])
    ->limit(150)
    ->all();

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$listUrl = Url::to(['/crm/default/share-list']);
$addUrl = Url::to(['/crm/default/share-add']);
$removeUrl = Url::to(['/crm/default/share-remove']);
?>

<div id="crm-share-modal" hidden style="position:fixed;inset:0;background:rgba(5,0,26,.58);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;z-index:2400;padding:16px;">
    <div style="width:100%;max-width:480px;background:var(--modern-surface,#ffffff);color:var(--modern-ink,#05001a);border:1px solid var(--modern-border,rgba(5,0,26,.12));border-radius:18px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.3);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--modern-border,rgba(5,0,26,.1));">
            <h3 style="margin:0;font-size:15.5px;font-weight:800;"><i class="fa fa-share-alt"></i> Compartilhar CRM</h3>
            <button type="button" id="crm-share-close" style="border:none;background:transparent;font-size:22px;cursor:pointer;color:inherit;line-height:1;">&times;</button>
        </div>

        <form id="crm-share-form">
            <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
            <input type="hidden" name="customerId" id="crm-share-customer-id" value="">

            <div style="padding:18px;display:flex;flex-direction:column;gap:12px;">
                <div id="crm-share-preview" style="padding:10px 12px;border-radius:10px;background:rgba(61,90,255,.1);font-size:13px;font-weight:700;"></div>

                <div>
                    <label for="crm-share-user" style="display:block;font-size:12px;font-weight:700;margin-bottom:4px;">Compartilhar com:</label>
                    <select name="sharedWithUserId" id="crm-share-user" class="form-control" required>
                        <option value="0">👥 Toda a equipe</option>
                        <?php foreach ($teamUsers as $u): ?>
                            <option value="<?= (int)$u->id ?>"><?= Html::encode($u->displayName) ?> (@<?= Html::encode($u->username) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="crm-share-perm" style="display:block;font-size:12px;font-weight:700;margin-bottom:4px;">Permissão:</label>
                    <select name="permission" id="crm-share-perm" class="form-control">
                        <option value="view">Somente leitura (visualizar base)</option>
                        <option value="edit">Ver e editar clientes</option>
                    </select>
                </div>

                <div id="crm-share-feedback" hidden style="font-size:12.5px;font-weight:700;"></div>

                <div style="border-top:1px solid var(--modern-border,rgba(5,0,26,.1));padding-top:10px;">
                    <small style="display:block;font-weight:700;opacity:.75;margin-bottom:6px;">Compartilhamentos ativos:</small>
                    <div id="crm-share-list" style="display:flex;flex-direction:column;gap:6px;max-height:160px;overflow-y:auto;"></div>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;padding:12px 18px;border-top:1px solid var(--modern-border,rgba(5,0,26,.1));">
                <button type="button" class="btn btn-light btn-sm" id="crm-share-cancel">Fechar</button>
                <button type="submit" class="btn btn-primary btn-sm" id="crm-share-submit">
                    <i class="fa fa-check"></i> Salvar compartilhamento
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$csrfParamJson = json_encode($csrfParam);
$csrfTokenJson = json_encode($csrfToken);
$listUrlJson = json_encode($listUrl);
$addUrlJson = json_encode($addUrl);
$removeUrlJson = json_encode($removeUrl);

$this->registerJs(<<<JS
(function() {
    var modal = document.getElementById('crm-share-modal');
    if (!modal || modal.dataset.crmShareInit === '1') return;
    modal.dataset.crmShareInit = '1';

    var csrfParam = {$csrfParamJson};
    var csrfToken = {$csrfTokenJson};
    var listUrl = {$listUrlJson};
    var addUrl = {$addUrlJson};
    var removeUrl = {$removeUrlJson};

    var listEl = document.getElementById('crm-share-list');
    var fbEl = document.getElementById('crm-share-feedback');
    var form = document.getElementById('crm-share-form');

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }

    function loadShares(customerId) {
        fbEl.hidden = true;
        listEl.innerHTML = '<span style="font-size:12px;opacity:.7;">Carregando...</span>';
        var sep = listUrl.indexOf('?') === -1 ? '?' : '&';
        fetch(listUrl + sep + 'customerId=' + encodeURIComponent(customerId || ''), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            var shares = d.shares || [];
            if (!shares.length) {
                listEl.innerHTML = '<span style="font-size:12px;opacity:.7;">Nenhum compartilhamento ativo.</span>';
                return;
            }
            listEl.innerHTML = shares.map(function(s) {
                var delBtn = s.can_manage
                    ? '<button type="button" data-crm-unshare="' + s.id + '" style="border:none;background:rgba(220,38,38,.12);color:#dc2626;border-radius:6px;width:22px;height:22px;cursor:pointer;font-weight:700;">&times;</button>'
                    : '';
                return '<div style="display:flex;align-items:center;justify-content:space-between;padding:6px 10px;border-radius:8px;background:rgba(61,90,255,.07);font-size:12.5px;">'
                    + '<span><strong>' + esc(s.recipient_name) + '</strong> · <small>' + esc(s.permission_label) + '</small></span>'
                    + delBtn
                    + '</div>';
            }).join('');
        });
    }

    document.getElementById('crm-share-close').addEventListener('click', function() { modal.hidden = true; });
    document.getElementById('crm-share-cancel').addEventListener('click', function() { modal.hidden = true; });
    modal.addEventListener('click', function(e) { if (e.target === modal) modal.hidden = true; });

    if (!window.__crmShareGlobalBound) {
        window.__crmShareGlobalBound = true;
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-crm-share-open]');
            if (btn) {
                e.preventDefault();
                var m = document.getElementById('crm-share-modal');
                if (!m) return;
                var cid = btn.getAttribute('data-customer-id') || '';
                var lbl = btn.getAttribute('data-share-label') || 'Toda a base de clientes';
                document.getElementById('crm-share-customer-id').value = cid;
                document.getElementById('crm-share-preview').textContent = '📋 ' + lbl;
                m.hidden = false;
                loadShares(cid);
                return;
            }
            var del = e.target.closest('[data-crm-unshare]');
            if (del) {
                e.preventDefault();
                var fd = new FormData();
                fd.append(csrfParam, csrfToken);
                fd.append('id', del.getAttribute('data-crm-unshare'));
                fetch(removeUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: fd
                })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    if (d.ok) loadShares(document.getElementById('crm-share-customer-id').value);
                });
            }
        });
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = document.getElementById('crm-share-submit');
        btn.disabled = true;
        fetch(addUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: new FormData(form)
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            fbEl.hidden = false;
            fbEl.style.color = d.ok ? '#15803d' : '#dc2626';
            fbEl.textContent = d.message || d.error || 'Salvo.';
            if (d.ok) loadShares(document.getElementById('crm-share-customer-id').value);
        })
        .finally(function() { btn.disabled = false; });
    });
})();
JS);
?>
