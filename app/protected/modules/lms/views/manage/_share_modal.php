<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $this \humhub\components\View */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$listUrl = Url::to(['/lms/manage/share-list']);
$addUrl = Url::to(['/lms/manage/share-add']);
$removeUrl = Url::to(['/lms/manage/share-remove']);
?>

<div id="lms-share-modal" hidden style="position:fixed;inset:0;background:rgba(5,0,26,.55);display:flex;align-items:center;justify-content:center;z-index:2400;padding:16px;">
    <div style="width:100%;max-width:500px;background:var(--modern-surface,#fff);color:var(--modern-ink,#05001a);border:1px solid var(--modern-border,rgba(5,0,26,.12));border-radius:18px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.3);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--modern-border,rgba(5,0,26,.1));">
            <h3 style="margin:0;font-size:15.5px;font-weight:800;"><i class="fa fa-share-alt"></i> Compartilhar Curso</h3>
            <button type="button" id="lms-share-close" style="border:none;background:transparent;font-size:22px;cursor:pointer;color:inherit;line-height:1;">&times;</button>
        </div>

        <form id="lms-share-form">
            <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
            <input type="hidden" name="courseId" id="lms-share-course-id" value="0">

            <div style="padding:18px;display:flex;flex-direction:column;gap:12px;">
                <div id="lms-share-course-label" style="padding:10px 12px;border-radius:10px;background:rgba(61,90,255,.1);font-size:13px;font-weight:700;"></div>

                <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:10px;">
                    <div>
                        <label for="lms-share-type" style="display:block;font-size:12px;font-weight:700;margin-bottom:4px;">Destino</label>
                        <select name="targetType" id="lms-share-type" class="form-control">
                            <option value="space">Espaço</option>
                            <option value="group">Grupo</option>
                        </select>
                    </div>
                    <div>
                        <label for="lms-share-target" style="display:block;font-size:12px;font-weight:700;margin-bottom:4px;">Selecionar</label>
                        <select name="targetId" id="lms-share-target" class="form-control" required>
                            <option value="">Carregando...</option>
                        </select>
                    </div>
                </div>

                <label id="lms-opt-space" style="display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:600;cursor:pointer;">
                    <input type="checkbox" name="postToSpace" value="1" checked>
                    <span>Publicar aviso com link do curso no mural do Espaço</span>
                </label>

                <label id="lms-opt-group" hidden style="display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:600;cursor:pointer;">
                    <input type="checkbox" name="enrollGroup" value="1" checked>
                    <span>Matricular automaticamente os membros ativos deste Grupo</span>
                </label>

                <div id="lms-share-feedback" hidden style="font-size:12.5px;font-weight:700;"></div>

                <div style="border-top:1px solid var(--modern-border,rgba(5,0,26,.1));padding-top:10px;">
                    <small style="display:block;font-weight:700;opacity:.75;margin-bottom:6px;">Compartilhado atualmente com:</small>
                    <div id="lms-share-list" style="display:flex;flex-direction:column;gap:6px;max-height:150px;overflow-y:auto;"></div>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;padding:12px 18px;border-top:1px solid var(--modern-border,rgba(5,0,26,.1));">
                <button type="button" class="btn btn-light btn-sm" id="lms-share-cancel">Fechar</button>
                <button type="submit" class="btn btn-primary btn-sm" id="lms-share-submit">
                    <i class="fa fa-share-alt"></i> Compartilhar agora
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
    var modal = document.getElementById('lms-share-modal');
    if (!modal || modal.dataset.lmsShareInit === '1') return;
    modal.dataset.lmsShareInit = '1';

    var csrfParam = {$csrfParamJson};
    var csrfToken = {$csrfTokenJson};
    var listUrl = {$listUrlJson};
    var addUrl = {$addUrlJson};
    var removeUrl = {$removeUrlJson};

    var typeSel = document.getElementById('lms-share-type');
    var targetSel = document.getElementById('lms-share-target');
    var optSpace = document.getElementById('lms-opt-space');
    var optGroup = document.getElementById('lms-opt-group');
    var listEl = document.getElementById('lms-share-list');
    var fbEl = document.getElementById('lms-share-feedback');
    var form = document.getElementById('lms-share-form');
    var cacheData = { spaces: [], groups: [] };

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }

    function fillTargets() {
        var isSpace = typeSel.value === 'space';
        optSpace.hidden = !isSpace;
        optSpace.style.display = isSpace ? 'flex' : 'none';
        optGroup.hidden = isSpace;
        optGroup.style.display = isSpace ? 'none' : 'flex';
        var arr = isSpace ? cacheData.spaces : cacheData.groups;
        if (!arr.length) {
            targetSel.innerHTML = '<option value="">Nenhum ' + (isSpace ? 'espaço' : 'grupo') + ' encontrado</option>';
            return;
        }
        targetSel.innerHTML = arr.map(function(x) {
            return '<option value="' + x.id + '">' + esc(x.name) + '</option>';
        }).join('');
    }

    function renderShares(shares) {
        if (!shares || !shares.length) {
            listEl.innerHTML = '<span style="font-size:12px;opacity:.7;">Ainda não compartilhado com nenhum espaço ou grupo.</span>';
            return;
        }
        listEl.innerHTML = shares.map(function(s) {
            return '<div style="display:flex;align-items:center;justify-content:space-between;padding:6px 10px;border-radius:8px;background:rgba(61,90,255,.07);font-size:12.5px;">'
                + '<span><strong>' + esc(s.target_type_label) + ':</strong> ' + esc(s.target_name) + '</span>'
                + '<button type="button" data-lms-unshare="' + s.id + '" style="border:none;background:rgba(220,38,38,.12);color:#dc2626;border-radius:6px;width:22px;height:22px;cursor:pointer;font-weight:700;">&times;</button>'
                + '</div>';
        }).join('');
    }

    function loadData(courseId) {
        fbEl.hidden = true;
        listEl.innerHTML = '<span style="font-size:12px;opacity:.7;">Carregando...</span>';
        var sep = listUrl.indexOf('?') === -1 ? '?' : '&';
        fetch(listUrl + sep + 'courseId=' + encodeURIComponent(courseId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            cacheData.spaces = d.spaces || [];
            cacheData.groups = d.groups || [];
            fillTargets();
            renderShares(d.shares || []);
        });
    }

    typeSel.addEventListener('change', fillTargets);
    document.getElementById('lms-share-close').addEventListener('click', function() { modal.hidden = true; });
    document.getElementById('lms-share-cancel').addEventListener('click', function() { modal.hidden = true; });
    modal.addEventListener('click', function(e) { if (e.target === modal) modal.hidden = true; });

    if (!window.__lmsShareGlobalBound) {
        window.__lmsShareGlobalBound = true;
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-lms-share-open]');
            if (btn) {
                e.preventDefault();
                var m = document.getElementById('lms-share-modal');
                if (!m) return;
                var cid = btn.getAttribute('data-course-id');
                var title = btn.getAttribute('data-course-title') || 'Curso';
                document.getElementById('lms-share-course-id').value = cid;
                document.getElementById('lms-share-course-label').textContent = '📚 ' + title;
                m.hidden = false;
                loadData(cid);
                return;
            }
            var del = e.target.closest('[data-lms-unshare]');
            if (del) {
                e.preventDefault();
                var fd = new FormData();
                fd.append(csrfParam, csrfToken);
                fd.append('id', del.getAttribute('data-lms-unshare'));
                fetch(removeUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: fd
                })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    if (d.ok) loadData(document.getElementById('lms-share-course-id').value);
                });
            }
        });
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = document.getElementById('lms-share-submit');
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
            fbEl.textContent = d.message || d.error || 'Concluído.';
            if (d.ok) loadData(document.getElementById('lms-share-course-id').value);
        })
        .finally(function() { btn.disabled = false; });
    });
})();
JS);
?>
