<?php

use humhub\helpers\Html;
use humhub\modules\comment\widgets\Comments;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\widgets\ContentObjectLinks;
use humhub\modules\gallery\assets\Assets;
use humhub\modules\gallery\helpers\Url;
use humhub\modules\gallery\models\CustomGallery;
use humhub\modules\gallery\models\Media;
use humhub\modules\gallery\permissions\WriteAccess;
use humhub\modules\gallery\widgets\GalleryList;
use humhub\modules\gallery\widgets\GalleryMenu;

/* @var CustomGallery $gallery */
/* @var Media[] $media */
/* @var boolean $showMore */
/* @var ContentActiveRecord $container */

$bundle = Assets::register($this);
$canWrite = $container->can(WriteAccess::class);
$isAdmin = Yii::$app->user->identity !== null && Yii::$app->user->identity->isSystemAdmin();

$heroCover = '';
$savedCoverId = (int)Yii::$app->getModule('gallery')->settings->get('cover_media_' . $gallery->id, 0);
if ($savedCoverId > 0) {
    foreach ($media as $m) {
        if ($m instanceof Media && (int)$m->id === $savedCoverId) {
            $heroCover = (string)$m->getFileUrl();
            break;
        }
    }
}
if ($heroCover === '') {
    foreach ($media as $m) {
        if ($m instanceof Media) {
            $heroCover = (string)$m->getFileUrl();
            if ($heroCover !== '') {
                break;
            }
        }
    }
}
$menuHtml = GalleryMenu::widget([
    'gallery' => $gallery,
    'canWrite' => $canWrite,
    'contentContainer' => $container,
]);
$batchUploadUrl = $container->createUrl('/gallery/custom-gallery/upload', ['gid' => $gallery->id]);
$downloadZipUrl = $container->createUrl('/gallery/custom-gallery/download-zip', ['gid' => $gallery->id]);
$batchDeleteUrl = $container->createUrl('/gallery/custom-gallery/batch-delete', ['gid' => $gallery->id]);
?>
<div id="gallery-container" class="gal-shell"
     data-gal-upload-url="<?= Html::encode($batchUploadUrl) ?>"
     data-gal-zip-url="<?= Html::encode($downloadZipUrl) ?>"
     data-gal-batch-del-url="<?= Html::encode($batchDeleteUrl) ?>"
     data-gal-csrf="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
    <?= $this->render('/_editorial_hero', [
        'container' => $container,
        'heroTitle' => (string)$gallery->title,
        'heroSubtitle' => $gallery->description ?: 'Álbum de fotos em qualidade original',
        'heroCover' => $heroCover,
        'heroMetaLabel' => count($media) === 1 ? 'foto' : 'fotos',
        'activeNav' => 'custom',
        'itemsCount' => count($media),
        'canWrite' => $canWrite,
        'isAdmin' => $isAdmin,
        'backUrl' => Url::toGalleryOverview($container),
        'extraActionsHtml' => ($canWrite
            ? '<button type="button" class="gal-icon-circle gal-icon-circle--lime" data-gal-pick-files="1" title="Enviar fotos" aria-label="Enviar fotos"><i class="fa fa-cloud-upload" aria-hidden="true"></i></button>'
            : '') . $menuHtml,
    ]) ?>

    <div class="gal-stage" id="gal-drop-zone">
        <?php if (!empty($media)): ?>
            <div class="gal-album-bar" id="gal-album-bar">
                <div class="gal-album-bar-left">
                    <button type="button" class="gal-bar-btn" id="gal-select-toggle">
                        <i class="fa fa-check-square-o" aria-hidden="true"></i> <span>Selecionar fotos</span>
                    </button>
                    <a class="gal-bar-btn gal-bar-btn--lime" href="<?= Html::encode($downloadZipUrl) ?>" data-pjax-prevent>
                        <i class="fa fa-file-archive-o" aria-hidden="true"></i> Baixar álbum (.zip)
                    </a>
                </div>
                <div class="gal-album-bar-select" id="gal-select-actions" hidden>
                    <span class="gal-select-count" id="gal-select-count">0 selecionadas</span>
                    <button type="button" class="gal-bar-btn" id="gal-select-all">Selecionar todas</button>
                    <button type="button" class="gal-bar-btn gal-bar-btn--lime" id="gal-dl-selected" disabled>
                        <i class="fa fa-download" aria-hidden="true"></i> Baixar selecionadas (.zip)
                    </button>
                    <?php if ($canWrite): ?>
                        <button type="button" class="gal-bar-btn gal-bar-btn--danger" id="gal-del-selected" disabled>
                            <i class="fa fa-trash" aria-hidden="true"></i> Excluir selecionadas
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($canWrite): ?>
            <input type="file" id="gal-batch-input" multiple accept="image/*,video/*" hidden>
            <div class="gal-upload-bar" id="gal-upload-bar" hidden>
                <div class="gal-upload-bar-head">
                    <strong id="gal-upload-status">Preparando envio...</strong>
                    <span id="gal-upload-pct">0%</span>
                </div>
                <div class="gal-upload-track">
                    <span id="gal-upload-fill" style="width:0%"></span>
                </div>
                <div class="gal-upload-errors" id="gal-upload-errors" hidden></div>
            </div>
        <?php endif; ?>

        <div id="gallery-upload-progress" style="display:none;"></div>

        <?= GalleryList::widget(['entryList' => $media, 'parentGallery' => $gallery, 'showMore' => $showMore]) ?>

        <div class="gal-social-bar">
            <div class="social-activities-gallery">
                <?= ContentObjectLinks::widget(['object' => $gallery]); ?>
            </div>
            <div class="comments">
                <?= Comments::widget(['content' => $gallery->content]) ?>
            </div>
        </div>
    </div>

    <footer class="gal-footer">
        <span>Publique, descubra e compartilhe fotos em qualidade original com sua equipe e espaços.</span>
        <i class="fa fa-camera-retro" aria-hidden="true"></i>
    </footer>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    var shell = document.getElementById('gallery-container');
    var fileInput = document.getElementById('gal-batch-input');
    var dropZone = document.getElementById('gal-drop-zone');
    var bar = document.getElementById('gal-upload-bar');
    var statusEl = document.getElementById('gal-upload-status');
    var pctEl = document.getElementById('gal-upload-pct');
    var fillEl = document.getElementById('gal-upload-fill');
    var errEl = document.getElementById('gal-upload-errors');

    if (!shell || !fileInput || shell.dataset.galBatchBound === '1') return;
    shell.dataset.galBatchBound = '1';

    var uploadUrl = shell.getAttribute('data-gal-upload-url') || '';
    var isUploading = false;

    function getCsrf() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        return shell.getAttribute('data-gal-csrf') || '';
    }

    shell.addEventListener('click', function (e) {
        var trig = e.target && e.target.closest ? e.target.closest('[data-gal-pick-files]') : null;
        if (trig) {
            e.preventDefault();
            if (!isUploading) fileInput.click();
        }
    });

    fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files.length > 0) {
            uploadFilesInBatches(Array.prototype.slice.call(fileInput.files));
            fileInput.value = '';
        }
    });

    if (dropZone) {
        ['dragenter', 'dragover'].forEach(function (ev) {
            dropZone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            dropZone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('is-dragover');
            });
        });
        dropZone.addEventListener('drop', function (e) {
            var dt = e.dataTransfer;
            if (!isUploading && dt && dt.files && dt.files.length > 0) {
                uploadFilesInBatches(Array.prototype.slice.call(dt.files));
            }
        });
    }

    function uploadFilesInBatches(fileList) {
        if (!uploadUrl || !fileList.length) return;
        var MAX_FILES = 200;
        if (fileList.length > MAX_FILES) {
            fileList = fileList.slice(0, MAX_FILES);
        }
        isUploading = true;
        var total = fileList.length;
        var done = 0;
        var failed = [];
        var BATCH_SIZE = 2; // Safe chunk size for up to 200 high-res photos per batch

        if (bar) bar.hidden = false;
        if (errEl) { errEl.hidden = true; errEl.textContent = ''; }

        function updateProgress(msg) {
            var pct = Math.min(100, Math.round((done / total) * 100));
            if (statusEl) statusEl.textContent = msg;
            if (pctEl) pctEl.textContent = pct + '%';
            if (fillEl) fillEl.style.width = pct + '%';
        }

        updateProgress('Enviando ' + total + ' foto(s) em qualidade original...');

        var idx = 0;
        function nextBatch() {
            if (idx >= total) {
                isUploading = false;
                var okCount = total - failed.length;
                updateProgress('Concluído! ' + okCount + ' de ' + total + ' foto(s) enviadas.');
                if (failed.length && errEl) {
                    errEl.hidden = false;
                    errEl.textContent = 'Não foi possível enviar ' + failed.length + ' arquivo(s): ' + failed.slice(0, 5).join(', ');
                }
                window.setTimeout(function () { window.location.reload(); }, failed.length ? 1800 : 600);
                return;
            }

            var chunk = fileList.slice(idx, idx + BATCH_SIZE);
            idx += chunk.length;

            var fd = new FormData();
            var csrf = getCsrf();
            fd.append('_csrf', csrf);
            chunk.forEach(function (f) { fd.append('files[]', f, f.name); });

            updateProgress('Enviando foto ' + Math.min(done + 1, total) + '–' + Math.min(done + chunk.length, total) + ' de ' + total + '...');

            fetch(uploadUrl, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && Array.isArray(res.files)) {
                    res.files.forEach(function (item) {
                        if (item && item.error) {
                            failed.push((item.name || 'arquivo') + (item.errors ? ' (' + item.errors + ')' : ''));
                        }
                    });
                }
            })
            .catch(function () {
                chunk.forEach(function (f) { failed.push(f.name); });
            })
            .finally(function () {
                done += chunk.length;
                updateProgress('Enviadas ' + done + ' de ' + total + ' foto(s)...');
                nextBatch();
            });
        }

        nextBatch();
    }

    // Multi-select mode (ZIP selected + Batch Delete) & Set Album Cover
    var selectToggle = document.getElementById('gal-select-toggle');
    var selectActions = document.getElementById('gal-select-actions');
    var selectCountEl = document.getElementById('gal-select-count');
    var selectAllBtn = document.getElementById('gal-select-all');
    var dlSelectedBtn = document.getElementById('gal-dl-selected');
    var delSelectedBtn = document.getElementById('gal-del-selected');
    var zipBaseUrl = shell.getAttribute('data-gal-zip-url') || '';
    var batchDelUrl = shell.getAttribute('data-gal-batch-del-url') || '';

    function getSelectedIds() {
        var ids = [];
        shell.querySelectorAll('.gal-select-input:checked').forEach(function (cb) {
            var v = parseInt(cb.value, 10);
            if (v > 0) ids.push(v);
        });
        return ids;
    }

    function syncSelectionUI() {
        var ids = getSelectedIds();
        if (selectCountEl) selectCountEl.textContent = ids.length + (ids.length === 1 ? ' selecionada' : ' selecionadas');
        if (dlSelectedBtn) dlSelectedBtn.disabled = ids.length === 0;
        if (delSelectedBtn) delSelectedBtn.disabled = ids.length === 0;
        shell.querySelectorAll('.gal-card[data-gal-media-id]').forEach(function (card) {
            var cb = card.querySelector('.gal-select-input');
            card.classList.toggle('is-selected', !!(cb && cb.checked));
        });
    }

    if (selectToggle) {
        selectToggle.addEventListener('click', function () {
            var active = shell.classList.toggle('is-select-mode');
            if (selectActions) selectActions.hidden = !active;
            selectToggle.classList.toggle('is-active', active);
            var sp = selectToggle.querySelector('span');
            if (sp) sp.textContent = active ? 'Cancelar seleção' : 'Selecionar fotos';
            if (!active) {
                shell.querySelectorAll('.gal-select-input').forEach(function (cb) { cb.checked = false; });
            }
            syncSelectionUI();
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            var cbs = shell.querySelectorAll('.gal-select-input');
            var allChecked = cbs.length > 0 && getSelectedIds().length === cbs.length;
            cbs.forEach(function (cb) { cb.checked = !allChecked; });
            selectAllBtn.textContent = allChecked ? 'Selecionar todas' : 'Desmarcar todas';
            syncSelectionUI();
        });
    }

    shell.addEventListener('change', function (e) {
        if (e.target && e.target.classList.contains('gal-select-input')) {
            syncSelectionUI();
        }
    });

    shell.addEventListener('click', function (e) {
        if (shell.classList.contains('is-select-mode')) {
            var card = e.target && e.target.closest ? e.target.closest('.gal-card[data-gal-media-id]') : null;
            if (card && !e.target.closest('.gal-card-top-right') && !e.target.closest('.gal-select-check')) {
                e.preventDefault();
                var cb = card.querySelector('.gal-select-input');
                if (cb) {
                    cb.checked = !cb.checked;
                    syncSelectionUI();
                }
                return;
            }
        }
        var coverBtn = e.target && e.target.closest ? e.target.closest('[data-gal-set-cover]') : null;
        if (coverBtn) {
            e.preventDefault();
            var url = coverBtn.getAttribute('data-gal-set-cover');
            var csrf = getCsrf();
            var fd = new FormData();
            fd.append('_csrf', csrf);
            fetch(url, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.ok && d.coverUrl) {
                    var banner = shell.querySelector('.gal-hero-banner');
                    if (banner) {
                        banner.classList.add('has-cover');
                        banner.style.setProperty('--gal-hero-bg', 'url("' + d.coverUrl + '")');
                    }
                }
            })
            .catch(function () {});
        }
    });

    if (dlSelectedBtn) {
        dlSelectedBtn.addEventListener('click', function () {
            var ids = getSelectedIds();
            if (!ids.length || !zipBaseUrl) return;
            var sep = zipBaseUrl.indexOf('?') >= 0 ? '&' : '?';
            window.location.href = zipBaseUrl + sep + 'ids=' + encodeURIComponent(ids.join(','));
        });
    }

    if (delSelectedBtn) {
        delSelectedBtn.addEventListener('click', function () {
            var ids = getSelectedIds();
            if (!ids.length || !batchDelUrl) return;
            if (!window.confirm('Excluir permanentemente as ' + ids.length + ' foto(s) selecionada(s)?')) return;
            delSelectedBtn.disabled = true;
            var csrf = getCsrf();
            var fd = new FormData();
            fd.append('_csrf', csrf);
            fd.append('ids', ids.join(','));
            fetch(batchDelUrl, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.ok) window.location.reload();
            })
            .catch(function () {
                delSelectedBtn.disabled = false;
            });
        });
    }
})();
JS, \humhub\components\View::POS_END);
?>
