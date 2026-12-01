<?php

use humhub\modules\drive\widgets\DrivePickerModal;
use humhub\modules\nextcloud\models\NextcloudConnection;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var NextcloudConnection[] $connections */
/** @var NextcloudConnection|null $activeConn */
/** @var string $currentPath */
/** @var array $breadcrumbs */
/** @var array $items */
/** @var string|null $listError */
/** @var string $q */
/** @var string $layout */
/** @var bool $isAdmin */
/** @var bool $hasDrive */
/** @var string $flashMsg */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$sessionSuccess = Yii::$app->session->getFlash('success');
$sessionError = Yii::$app->session->getFlash('error');
?>

<div class="nc-page" id="nc-page"
     data-conn-id="<?= $activeConn ? (int)$activeConn->id : 0 ?>"
     data-current-path="<?= Html::encode($currentPath) ?>">

    <div class="nc-topbar">
        <div class="nc-topbar-left">
            <div class="nc-brand-badge"><i class="fa fa-cloud"></i></div>
            <div>
                <h1 class="nc-title">Nextcloud</h1>
                <p class="nc-subtitle">
                    <?php if ($activeConn): ?>
                        Conectado a <strong><?= Html::encode($activeConn->label) ?></strong>
                        (<?= Html::encode($activeConn->username) ?>)
                        <?php if (!empty($activeConn->server_version)): ?>
                            <span class="nc-sep">•</span> Nextcloud v<?= Html::encode($activeConn->server_version) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        Integre seus arquivos do Nextcloud diretamente ao sistema via WebDAV &amp; OCS API.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="nc-topbar-actions">
            <?php if ($hasDrive): ?>
                <a href="<?= Url::to(['/drive/default/index']) ?>" class="nc-btn nc-btn-ghost" title="Voltar para Arquivos (Meu Drive)">
                    <i class="fa fa-hdd-o"></i> Meu Drive
                </a>
            <?php endif; ?>
            <?php if ($activeConn): ?>
                <a href="<?= Html::encode($activeConn->base_url) ?>" target="_blank" rel="noopener noreferrer" class="nc-btn nc-btn-ghost" title="Abrir servidor Nextcloud em nova aba">
                    <i class="fa fa-external-link"></i> Abrir Nextcloud
                </a>
                <button type="button" class="nc-btn nc-btn-ghost" id="nc-btn-mkdir">
                    <i class="fa fa-folder-o"></i> Nova Pasta
                </button>
                <?php if ($hasDrive): ?>
                    <button type="button" class="nc-btn nc-btn-ghost" id="nc-btn-from-drive" data-drive-picker="" data-drive-picker-usage="nextcloud">
                        <i class="fa fa-hdd-o"></i> Enviar do Drive
                    </button>
                <?php endif; ?>
                <label class="nc-btn nc-btn-primary nc-upload-label" for="nc-file-input">
                    <i class="fa fa-cloud-upload"></i> Enviar Arquivo
                </label>
                <input type="file" id="nc-file-input" style="display:none;">
            <?php endif; ?>
            <a href="<?= Url::to(['/nextcloud/default/connections']) ?>" class="nc-btn nc-btn-ghost" title="Gerenciar conexões Nextcloud">
                <i class="fa fa-cog"></i> Conexões
            </a>
        </div>
    </div>

    <?php if ($flashMsg === 'connected'): ?>
        <div class="nc-alert nc-alert-success">
            <i class="fa fa-check-circle"></i>
            <span>Servidor Nextcloud conectado com sucesso!</span>
        </div>
    <?php endif; ?>
    <?php if ($sessionSuccess): ?>
        <div class="nc-alert nc-alert-success">
            <i class="fa fa-check-circle"></i>
            <span><?= Html::encode((string)$sessionSuccess) ?></span>
        </div>
    <?php endif; ?>
    <?php if ($sessionError): ?>
        <div class="nc-alert nc-alert-error">
            <i class="fa fa-exclamation-triangle"></i>
            <span><?= Html::encode((string)$sessionError) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$activeConn): ?>
        <div class="nc-onboarding">
            <div class="nc-onboarding-icon"><i class="fa fa-cloud"></i></div>
            <h2>Conecte seu servidor Nextcloud</h2>
            <p>Acesse pastas e documentos do seu Nextcloud sem sair do sistema — com upload direto do computador ou do Drive, compartilhamento de links públicos e importação em 1 clique.</p>
            <div class="nc-onboarding-features">
                <div class="nc-feature-item">
                    <i class="fa fa-lock"></i>
                    <div>
                        <strong>Credenciais criptografadas</strong>
                        <span>Use Senhas de Aplicativo (App Password) com suporte a 2FA.</span>
                    </div>
                </div>
                <div class="nc-feature-item">
                    <i class="fa fa-exchange"></i>
                    <div>
                        <strong>Integração bidirecional com o Drive</strong>
                        <span>Envie arquivos do Drive ao Nextcloud ou importe do Nextcloud para o Drive.</span>
                    </div>
                </div>
                <div class="nc-feature-item">
                    <i class="fa fa-share-alt"></i>
                    <div>
                        <strong>Links públicos OCS v2</strong>
                        <span>Gere e copie links de compartilhamento diretamente do explorador.</span>
                    </div>
                </div>
            </div>
            <a href="<?= Url::to(['/nextcloud/default/connect']) ?>" class="nc-btn nc-btn-primary nc-btn-lg">
                <i class="fa fa-plug"></i> Conectar servidor Nextcloud
            </a>
        </div>
    <?php else: ?>
        <?php if (count($connections) > 1 || ($activeConn->quota_total !== null && (int)$activeConn->quota_total > 0)): ?>
            <div class="nc-conn-strip">
                <div class="nc-conn-pills">
                    <?php foreach ($connections as $c): ?>
                        <a href="<?= Url::to(['/nextcloud/default/index', 'connectionId' => (int)$c->id, 'layout' => $layout]) ?>"
                           class="nc-conn-pill <?= (int)$c->id === (int)$activeConn->id ? 'is-active' : '' ?>">
                            <span class="nc-status-dot <?= $c->status === NextcloudConnection::STATUS_ACTIVE ? 'is-ok' : 'is-err' ?>"></span>
                            <span><?= Html::encode($c->label) ?></span>
                            <small><?= $c->scope === NextcloudConnection::SCOPE_TEAM ? 'Equipe' : 'Pessoal' ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($activeConn->quota_total !== null && (int)$activeConn->quota_total > 0): ?>
                    <?php $pct = $activeConn->getQuotaPercent(); ?>
                    <div class="nc-strip-quota">
                        <span class="nc-strip-quota-txt">
                            <i class="fa fa-database"></i>
                            <?= Html::encode(NextcloudConnection::formatBytes((int)$activeConn->quota_used)) ?>
                            / <?= Html::encode(NextcloudConnection::formatBytes((int)$activeConn->quota_total)) ?>
                            (<?= (int)$pct ?>%)
                        </span>
                        <div class="nc-quota-bar">
                            <div class="nc-quota-fill" style="width: <?= min(100, max(2, (int)$pct)) ?>%;"></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="nc-toolbar">
            <nav class="nc-breadcrumbs" aria-label="Caminho no Nextcloud">
                <?php foreach ($breadcrumbs as $idx => $bc): ?>
                    <?php if ($idx > 0): ?>
                        <span class="nc-bc-sep"><i class="fa fa-angle-right"></i></span>
                    <?php endif; ?>
                    <a href="<?= Url::to(['/nextcloud/default/index', 'connectionId' => (int)$activeConn->id, 'path' => $bc['path'], 'layout' => $layout]) ?>"
                       class="nc-bc-item <?= $idx === count($breadcrumbs) - 1 ? 'is-current' : '' ?>">
                        <?php if ($idx === 0): ?><i class="fa fa-home"></i><?php endif; ?>
                        <?= Html::encode($bc['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="nc-toolbar-right">
                <form method="get" action="<?= Url::to(['/nextcloud/default/index']) ?>" class="nc-search-form">
                    <input type="hidden" name="connectionId" value="<?= (int)$activeConn->id ?>">
                    <input type="hidden" name="path" value="<?= Html::encode($currentPath) ?>">
                    <input type="hidden" name="layout" value="<?= Html::encode($layout) ?>">
                    <i class="fa fa-search"></i>
                    <input type="search" name="q" value="<?= Html::encode($q) ?>" placeholder="Filtrar nesta pasta...">
                </form>

                <div class="nc-layout-toggle">
                    <a href="<?= Url::to(['/nextcloud/default/index', 'connectionId' => (int)$activeConn->id, 'path' => $currentPath, 'q' => $q, 'layout' => 'grid']) ?>"
                       class="<?= $layout === 'grid' ? 'is-active' : '' ?>" title="Visualização em grade">
                        <i class="fa fa-th-large"></i>
                    </a>
                    <a href="<?= Url::to(['/nextcloud/default/index', 'connectionId' => (int)$activeConn->id, 'path' => $currentPath, 'q' => $q, 'layout' => 'list']) ?>"
                       class="<?= $layout === 'list' ? 'is-active' : '' ?>" title="Visualização em lista">
                        <i class="fa fa-list"></i>
                    </a>
                </div>
            </div>
        </div>

        <div id="nc-dropzone" class="nc-dropzone">
            <?php if ($listError !== null): ?>
                <div class="nc-alert nc-alert-error">
                    <i class="fa fa-exclamation-triangle"></i>
                    <div>
                        <strong>Erro ao comunicar com o Nextcloud:</strong>
                        <span><?= Html::encode($listError) ?></span>
                        <div style="margin-top:8px;">
                            <a href="<?= Url::to(['/nextcloud/default/connections']) ?>" class="nc-btn nc-btn-ghost nc-btn-sm">
                                <i class="fa fa-wrench"></i> Verificar conexão
                            </a>
                        </div>
                    </div>
                </div>
            <?php elseif (empty($items)): ?>
                <div class="nc-empty-folder">
                    <i class="fa fa-folder-open-o"></i>
                    <h3><?= $q !== '' ? 'Nenhum item corresponde ao filtro' : 'Esta pasta está vazia' ?></h3>
                    <p><?= $q !== '' ? 'Tente outro termo de busca ou limpe o filtro.' : 'Arraste arquivos para cá, clique em "Enviar Arquivo" ou crie uma nova pasta.' ?></p>
                </div>
            <?php elseif ($layout === 'grid'): ?>
                <div class="nc-grid">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $isDir = !empty($item['is_dir']);
                        $openUrl = $isDir
                            ? Url::to(['/nextcloud/default/index', 'connectionId' => (int)$activeConn->id, 'path' => $item['path'], 'layout' => $layout])
                            : Url::to(['/nextcloud/default/download', 'connectionId' => (int)$activeConn->id, 'path' => $item['path'], 'inline' => '1']);
                        $downloadUrl = Url::to(['/nextcloud/default/download', 'connectionId' => (int)$activeConn->id, 'path' => $item['path'], 'inline' => '0']);
                        ?>
                        <div class="nc-item-card <?= $isDir ? 'is-dir' : 'is-file' ?>" data-type="<?= Html::encode($item['media_type']) ?>">
                            <a href="<?= $openUrl ?>" <?= $isDir ? '' : 'target="_blank" rel="noopener noreferrer"' ?> class="nc-item-main">
                                <div class="nc-item-icon nc-type-<?= Html::encode($item['media_type']) ?>">
                                    <i class="fa <?= Html::encode($item['icon']) ?>"></i>
                                </div>
                                <div class="nc-item-name" title="<?= Html::encode($item['name']) ?>">
                                    <?= Html::encode($item['name']) ?>
                                </div>
                                <div class="nc-item-meta">
                                    <span><?= $isDir ? 'Pasta' : Html::encode($item['size_label']) ?></span>
                                    <span><?= Html::encode($item['modified_label']) ?></span>
                                </div>
                            </a>
                            <div class="nc-item-actions">
                                <?php if (!$isDir): ?>
                                    <a href="<?= $downloadUrl ?>" class="nc-icon-btn" title="Baixar arquivo">
                                        <i class="fa fa-download"></i>
                                    </a>
                                    <?php if ($hasDrive): ?>
                                        <button type="button" class="nc-icon-btn js-nc-import" data-path="<?= Html::encode($item['path']) ?>" title="Importar para o Drive local">
                                            <i class="fa fa-hdd-o"></i>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <button type="button" class="nc-icon-btn js-nc-share" data-path="<?= Html::encode($item['path']) ?>" title="Gerar link público Nextcloud">
                                    <i class="fa fa-share-alt"></i>
                                </button>
                                <button type="button" class="nc-icon-btn nc-icon-danger js-nc-delete" data-path="<?= Html::encode($item['path']) ?>" data-name="<?= Html::encode($item['name']) ?>" title="Excluir no Nextcloud">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="nc-table-wrap">
                    <table class="nc-table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th style="width:120px;">Tamanho</th>
                                <th style="width:160px;">Modificado</th>
                                <th style="width:170px; text-align:right;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php
                                $isDir = !empty($item['is_dir']);
                                $openUrl = $isDir
                                    ? Url::to(['/nextcloud/default/index', 'connectionId' => (int)$activeConn->id, 'path' => $item['path'], 'layout' => $layout])
                                    : Url::to(['/nextcloud/default/download', 'connectionId' => (int)$activeConn->id, 'path' => $item['path'], 'inline' => '1']);
                                $downloadUrl = Url::to(['/nextcloud/default/download', 'connectionId' => (int)$activeConn->id, 'path' => $item['path'], 'inline' => '0']);
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= $openUrl ?>" <?= $isDir ? '' : 'target="_blank" rel="noopener noreferrer"' ?> class="nc-row-name">
                                            <span class="nc-row-icon nc-type-<?= Html::encode($item['media_type']) ?>">
                                                <i class="fa <?= Html::encode($item['icon']) ?>"></i>
                                            </span>
                                            <span><?= Html::encode($item['name']) ?></span>
                                        </a>
                                    </td>
                                    <td><?= $isDir ? 'Pasta' : Html::encode($item['size_label']) ?></td>
                                    <td><?= Html::encode($item['modified_label']) ?></td>
                                    <td style="text-align:right;">
                                        <div class="nc-row-actions">
                                            <?php if (!$isDir): ?>
                                                <a href="<?= $downloadUrl ?>" class="nc-icon-btn" title="Baixar arquivo">
                                                    <i class="fa fa-download"></i>
                                                </a>
                                                <?php if ($hasDrive): ?>
                                                    <button type="button" class="nc-icon-btn js-nc-import" data-path="<?= Html::encode($item['path']) ?>" title="Importar para o Drive local">
                                                        <i class="fa fa-hdd-o"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <button type="button" class="nc-icon-btn js-nc-share" data-path="<?= Html::encode($item['path']) ?>" title="Gerar link público Nextcloud">
                                                <i class="fa fa-share-alt"></i>
                                            </button>
                                            <button type="button" class="nc-icon-btn nc-icon-danger js-nc-delete" data-path="<?= Html::encode($item['path']) ?>" data-name="<?= Html::encode($item['name']) ?>" title="Excluir no Nextcloud">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($activeConn): ?>
    <!-- Nova Pasta Modal -->
    <div class="nc-modal-backdrop" id="nc-mkdir-modal" style="display:none;">
        <div class="nc-modal">
            <div class="nc-modal-head">
                <h3><i class="fa fa-folder-o"></i> Nova Pasta no Nextcloud</h3>
                <button type="button" class="nc-modal-close" id="nc-mkdir-close">&times;</button>
            </div>
            <form method="post" action="<?= Url::to(['/nextcloud/default/mkdir']) ?>">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <input type="hidden" name="connectionId" value="<?= (int)$activeConn->id ?>">
                <input type="hidden" name="path" value="<?= Html::encode($currentPath) ?>">
                <div class="nc-modal-body">
                    <label for="nc-mkdir-name">Nome da pasta</label>
                    <input type="text" id="nc-mkdir-name" name="name" placeholder="Ex: Relatórios 2026" required>
                </div>
                <div class="nc-modal-foot">
                    <button type="button" class="nc-btn nc-btn-ghost" id="nc-mkdir-cancel">Cancelar</button>
                    <button type="submit" class="nc-btn nc-btn-primary">Criar Pasta</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden delete form -->
    <form method="post" action="<?= Url::to(['/nextcloud/default/delete-item']) ?>" id="nc-delete-form" style="display:none;">
        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
        <input type="hidden" name="connectionId" value="<?= (int)$activeConn->id ?>">
        <input type="hidden" name="returnPath" value="<?= Html::encode($currentPath) ?>">
        <input type="hidden" name="itemPath" id="nc-delete-path" value="">
    </form>

    <!-- Toast -->
    <div class="nc-toast" id="nc-toast" style="display:none;"></div>

    <?php if ($hasDrive && class_exists(DrivePickerModal::class)): ?>
        <?= DrivePickerModal::widget() ?>
    <?php endif; ?>

    <?php
    $csrfParamJson = json_encode($csrfParam);
    $csrfTokenJson = json_encode($csrfToken);
    $uploadUrlJson = json_encode(Url::to(['/nextcloud/default/upload']));
    $shareUrlJson = json_encode(Url::to(['/nextcloud/default/share']));
    $importUrlJson = json_encode(Url::to(['/nextcloud/default/import-drive']));
    $this->registerJs(<<<JS
    (function() {
        var page = document.getElementById('nc-page');
        if (!page || page.dataset.ncInit === '1') return;
        page.dataset.ncInit = '1';

        var connId = page.getAttribute('data-conn-id');
        var currentPath = page.getAttribute('data-current-path') || '/';
        var csrfParam = {$csrfParamJson};
        var csrfToken = {$csrfTokenJson};
        var uploadUrl = {$uploadUrlJson};
        var shareUrl = {$shareUrlJson};
        var importUrl = {$importUrlJson};

        var toastEl = document.getElementById('nc-toast');
        var toastTimer = null;
        function showToast(msg, isError) {
            if (!toastEl) return;
            toastEl.className = 'nc-toast ' + (isError ? 'is-err' : 'is-ok');
            toastEl.innerHTML = msg;
            toastEl.style.display = 'flex';
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function() { toastEl.style.display = 'none'; }, 4800);
        }

        // Modal Nova Pasta
        var mkdirModal = document.getElementById('nc-mkdir-modal');
        var mkdirBtn = document.getElementById('nc-btn-mkdir');
        var mkdirClose = document.getElementById('nc-mkdir-close');
        var mkdirCancel = document.getElementById('nc-mkdir-cancel');
        var mkdirInput = document.getElementById('nc-mkdir-name');
        function closeMkdir() { if (mkdirModal) mkdirModal.style.display = 'none'; }
        if (mkdirBtn && mkdirModal) {
            mkdirBtn.addEventListener('click', function() {
                mkdirModal.style.display = 'flex';
                if (mkdirInput) { mkdirInput.value = ''; mkdirInput.focus(); }
            });
            if (mkdirClose) mkdirClose.addEventListener('click', closeMkdir);
            if (mkdirCancel) mkdirCancel.addEventListener('click', closeMkdir);
            mkdirModal.addEventListener('click', function(e) { if (e.target === mkdirModal) closeMkdir(); });
        }

        // Upload from PC (input + drag & drop)
        function uploadFileObj(file) {
            if (!file) return;
            showToast('<i class="fa fa-spinner fa-spin"></i> Enviando "' + file.name + '" para o Nextcloud...', false);
            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            fd.append('connectionId', connId);
            fd.append('path', currentPath);
            fd.append('file', file);

            fetch(uploadUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    showToast('<i class="fa fa-check-circle"></i> ' + (data.message || 'Upload concluído!'), false);
                    setTimeout(function() { window.location.reload(); }, 700);
                } else {
                    showToast('<i class="fa fa-times-circle"></i> ' + (data.message || 'Erro no upload.'), true);
                }
            })
            .catch(function() {
                showToast('<i class="fa fa-times-circle"></i> Falha ao enviar arquivo.', true);
            });
        }

        var fileInput = document.getElementById('nc-file-input');
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if (fileInput.files && fileInput.files[0]) {
                    uploadFileObj(fileInput.files[0]);
                    fileInput.value = '';
                }
            });
        }

        var dz = document.getElementById('nc-dropzone');
        if (dz) {
            ['dragenter', 'dragover'].forEach(function(ev) {
                dz.addEventListener(ev, function(e) { e.preventDefault(); dz.classList.add('is-dragover'); });
            });
            ['dragleave', 'drop'].forEach(function(ev) {
                dz.addEventListener(ev, function(e) { e.preventDefault(); dz.classList.remove('is-dragover'); });
            });
            dz.addEventListener('drop', function(e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                    uploadFileObj(e.dataTransfer.files[0]);
                }
            });
        }

        // Upload from local Drive via DrivePickerModal
        if (!window.__ncDriveListenerAdded) {
            window.__ncDriveListenerAdded = true;
            document.addEventListener('drive:picked', function(e) {
                var activePage = document.getElementById('nc-page');
                if (!activePage) return;
                var detail = e.detail || {};
                if (detail.usage !== 'nextcloud' || !detail.item || !detail.item.id) return;
                showToast('<i class="fa fa-spinner fa-spin"></i> Enviando "' + (detail.item.name || 'arquivo') + '" do Drive ao Nextcloud...', false);
                var fd = new FormData();
                fd.append(csrfParam, csrfToken);
                fd.append('connectionId', activePage.getAttribute('data-conn-id'));
                fd.append('path', activePage.getAttribute('data-current-path') || '/');
                fd.append('driveFileId', detail.item.id);

                fetch(uploadUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: fd
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.ok) {
                        showToast('<i class="fa fa-check-circle"></i> ' + (data.message || 'Enviado do Drive!'), false);
                        setTimeout(function() { window.location.reload(); }, 700);
                    } else {
                        showToast('<i class="fa fa-times-circle"></i> ' + (data.message || 'Erro ao enviar do Drive.'), true);
                    }
                })
                .catch(function() {
                    showToast('<i class="fa fa-times-circle"></i> Falha ao enviar arquivo do Drive.', true);
                });
            });
        }

        // Public Share Link (OCS v2)
        page.querySelectorAll('.js-nc-share').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var itemPath = btn.getAttribute('data-path');
                btn.disabled = true;
                var fd = new FormData();
                fd.append(csrfParam, csrfToken);
                fd.append('connectionId', connId);
                fd.append('itemPath', itemPath);

                fetch(shareUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: fd
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.ok && data.url) {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(data.url).catch(function() {});
                        }
                        showToast('<i class="fa fa-link"></i> Link público copiado: <a href="' + data.url + '" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline;margin-left:4px;">' + data.url + '</a>', false);
                    } else {
                        showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Não foi possível criar link público.'), true);
                    }
                })
                .catch(function() {
                    showToast('<i class="fa fa-times-circle"></i> Erro ao gerar link público.', true);
                })
                .finally(function() { btn.disabled = false; });
            });
        });

        // Import from Nextcloud to local Drive
        page.querySelectorAll('.js-nc-import').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var itemPath = btn.getAttribute('data-path');
                btn.disabled = true;
                showToast('<i class="fa fa-spinner fa-spin"></i> Importando arquivo para o Drive...', false);
                var fd = new FormData();
                fd.append(csrfParam, csrfToken);
                fd.append('connectionId', connId);
                fd.append('itemPath', itemPath);

                fetch(importUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: fd
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.ok) {
                        showToast('<i class="fa fa-check-circle"></i> ' + data.message + ' <a href="' + (data.driveUrl || '/drive') + '" style="color:inherit;text-decoration:underline;margin-left:6px;">Abrir Drive</a>', false);
                    } else {
                        showToast('<i class="fa fa-times-circle"></i> ' + (data.error || 'Falha ao importar.'), true);
                    }
                })
                .catch(function() {
                    showToast('<i class="fa fa-times-circle"></i> Erro ao importar para o Drive.', true);
                })
                .finally(function() { btn.disabled = false; });
            });
        });

        // Delete item
        var delForm = document.getElementById('nc-delete-form');
        var delPathInput = document.getElementById('nc-delete-path');
        page.querySelectorAll('.js-nc-delete').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var itemPath = btn.getAttribute('data-path');
                var itemName = btn.getAttribute('data-name') || itemPath;
                if (!confirm('Excluir "' + itemName + '" no servidor Nextcloud? Esta ação não pode ser desfeita.')) {
                    return;
                }
                if (delForm && delPathInput) {
                    delPathInput.value = itemPath;
                    delForm.submit();
                }
            });
        });
    })();
    JS);
    ?>
<?php endif; ?>
