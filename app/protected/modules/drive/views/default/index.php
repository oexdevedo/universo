<?php

use humhub\helpers\Html;
use humhub\modules\drive\assets\DriveAsset;
use humhub\modules\drive\Module;
use humhub\modules\drive\models\DriveFile;
use humhub\modules\drive\models\DriveFolder;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $user User */
/* @var $view string */
/* @var $type string */
/* @var $q string */
/* @var $sort string */
/* @var $layout string */
/* @var $currentFolder DriveFolder|null */
/* @var $breadcrumbs DriveFolder[] */
/* @var $folders DriveFolder[] */
/* @var $files DriveFile[] */
/* @var $editableFolders DriveFolder[] */
/* @var $teamUsers User[] */
/* @var $counts array<string, int> */
/* @var $storage array<string, mixed> */

DriveAsset::register($this);

$currentFolderId = $currentFolder !== null ? (int)$currentFolder->id : null;
$canUploadHere = $view !== 'trash' && ($currentFolder === null || $currentFolder->canEdit($user));

$navUrl = static function (array $params) use ($layout, $sort): string {
    return Url::to(array_merge([
        '/drive/default/index',
        'layout' => $layout !== 'grid' ? $layout : null,
        'sort' => $sort !== 'recent' ? $sort : null,
    ], $params));
};

$viewTitles = [
    'my' => 'Meu Drive',
    'shared' => 'Compartilhados',
    'courses' => 'Mídia para Cursos',
    'sites' => 'Mídia para Sites',
    'starred' => 'Favoritos',
    'recent' => 'Recentes',
    'trash' => 'Lixeira',
];
$viewSubtitles = [
    'my' => 'Organize pastas, compartilhe arquivos com a equipe e defina mídias para Cursos e Sites.',
    'shared' => 'Pastas e arquivos compartilhados com você ou liberados para toda a equipe.',
    'courses' => 'Vídeos e imagens marcados para uso direto nas aulas da área de Cursos.',
    'sites' => 'Imagens e vídeos marcados para uso nos Sites da Empresa, Intranet e Landing Pages.',
    'starred' => 'Acesso rápido aos seus arquivos e pastas favoritos.',
    'recent' => 'Arquivos enviados ou modificados mais recentemente.',
    'trash' => 'Itens excluídos. Restaure ou remova permanentemente para liberar espaço.',
];

$pageHeading = $currentFolder !== null ? $currentFolder->name : ($viewTitles[$view] ?? 'Arquivos');
$pageSubtitle = $currentFolder !== null
    ? ($currentFolder->isTeamVisible() ? 'Pasta compartilhada com toda a equipe' : 'Pasta do Drive')
    : ($viewSubtitles[$view] ?? '');

$typeFilters = [
    'all' => ['label' => 'Todos', 'icon' => 'fa-th-large'],
    'video' => ['label' => 'Vídeos', 'icon' => 'fa-play-circle'],
    'image' => ['label' => 'Imagens', 'icon' => 'fa-picture-o'],
    'document' => ['label' => 'Documentos', 'icon' => 'fa-file-text-o'],
    'audio' => ['label' => 'Áudio', 'icon' => 'fa-music'],
    'other' => ['label' => 'Outros', 'icon' => 'fa-archive'],
];

$totalBytes = max(1, (int)$storage['totalBytes']);
$videoPct = (int)$storage['totalBytes'] > 0 ? round(((int)$storage['videoBytes'] / $totalBytes) * 100) : 0;
$imagePct = (int)$storage['totalBytes'] > 0 ? round(((int)$storage['imageBytes'] / $totalBytes) * 100) : 0;
$otherPct = (int)$storage['totalBytes'] > 0 ? max(0, 100 - $videoPct - $imagePct) : 0;

$teamUsersJson = json_encode(array_values(array_map(static function (User $u): array {
    return [
        'id' => (int)$u->id,
        'name' => $u->displayName,
        'username' => $u->username,
    ];
}, $teamUsers)), JSON_UNESCAPED_UNICODE);

$defaultUseCourses = $view === 'courses' || ($currentFolder !== null && stripos($currentFolder->name, 'curso') !== false);
$defaultUseSites = $view === 'sites' || ($currentFolder !== null && stripos($currentFolder->name, 'site') !== false);
$defaultTeam = $currentFolder !== null && $currentFolder->isTeamVisible();

$hasNextcloud = Yii::$app->hasModule('nextcloud');
$ncCount = ($hasNextcloud && class_exists(\humhub\modules\nextcloud\models\NextcloudConnection::class))
    ? count(\humhub\modules\nextcloud\models\NextcloudConnection::findVisibleForUser($user))
    : 0;
$gdCount = ($user->isSystemAdmin()
    && class_exists(\humhub\modules\drive\models\DriveGoogleConnection::class)
    && \humhub\modules\drive\models\DriveGoogleConnection::tableExists())
    ? count(\humhub\modules\drive\models\DriveGoogleConnection::findVisibleForUser($user))
    : 0;
?>

<div class="drv-page"
     data-drv-root="1"
     data-folder-id="<?= $currentFolderId !== null ? $currentFolderId : '' ?>"
     data-current-view="<?= Html::encode($view) ?>"
     data-upload-url="<?= Html::encode(Url::to(['/drive/default/upload'])) ?>"
     data-content-url-template="<?= Html::encode(Url::to(['/drive/default/file-content', 'id' => 0])) ?>"
     data-folder-create-url="<?= Html::encode(Url::to(['/drive/default/folder-create'])) ?>"
     data-share-info-url="<?= Html::encode(Url::to(['/drive/default/share-info'])) ?>"
     data-share-save-url="<?= Html::encode(Url::to(['/drive/default/share-save'])) ?>"
     data-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
     data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>"
     data-team-users="<?= Html::encode($teamUsersJson) ?>">

    <div class="drv-toast" data-drv-toast="1" role="status" aria-live="polite"></div>

    <!-- Drag & Drop Full-Workspace Overlay -->
    <?php if ($canUploadHere): ?>
        <div class="drv-drop-overlay" data-drv-drop-overlay="1" aria-hidden="true">
            <div class="drv-drop-overlay-box">
                <i class="fa fa-cloud-upload"></i>
                <strong>Solte arquivos ou pastas aqui para enviar</strong>
                <span><?= $currentFolder !== null ? 'Destino: ' . Html::encode($currentFolder->name) : 'Destino: Meu Drive' ?> · mantém subpastas automaticamente · até 250 MB por arquivo</span>
            </div>
        </div>
    <?php endif; ?>

    <div class="drv-shell">
        <!-- Left Google Drive Sidebar -->
        <aside class="drv-sidebar" aria-label="Navegação de Arquivos">
            <div class="drv-sidebar-cta">
                <?php if ($canUploadHere): ?>
                    <button type="button" class="btn btn-primary drv-new-btn" data-drv-open-upload="1">
                        <i class="fa fa-cloud-upload"></i> Enviar arquivos
                    </button>
                    <button type="button" class="btn btn-light drv-new-folder-btn" data-drv-open-folder-upload="1">
                        <i class="fa fa-upload"></i> Enviar pasta
                    </button>
                    <button type="button" class="btn btn-light drv-new-folder-btn" data-drv-open-folder="1">
                        <i class="fa fa-folder-o"></i> <?= $currentFolder !== null ? 'Nova subpasta' : 'Nova pasta' ?>
                    </button>
                    <?php if ($user->isSystemAdmin()): ?>
                        <a class="btn btn-light drv-new-folder-btn"
                           href="<?= Url::to(['/drive/google/index']) ?>">
                            <i class="fa fa-google"></i> <?= $gdCount > 0 ? 'Abrir Google Drive' : 'Conectar Google Drive' ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($hasNextcloud): ?>
                        <a class="btn btn-light drv-new-folder-btn"
                           href="<?= Url::to([$ncCount > 0 ? '/nextcloud/default/index' : '/nextcloud/default/connect']) ?>">
                            <i class="fa fa-cloud"></i> <?= $ncCount > 0 ? 'Abrir Nextcloud' : 'Conectar Nextcloud' ?>
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a class="btn btn-primary drv-new-btn" href="<?= $navUrl(['view' => 'my']) ?>">
                        <i class="fa fa-arrow-left"></i> Voltar ao Meu Drive
                    </a>
                <?php endif; ?>
            </div>

            <nav class="drv-nav">
                <a class="drv-nav-item<?= $view === 'my' && $currentFolder === null ? ' is-active' : '' ?>"
                   href="<?= $navUrl(['view' => 'my']) ?>">
                    <i class="fa fa-hdd-o"></i>
                    <span>Meu Drive</span>
                </a>
                <a class="drv-nav-item<?= $view === 'shared' ? ' is-active' : '' ?>"
                   href="<?= $navUrl(['view' => 'shared']) ?>">
                    <i class="fa fa-users"></i>
                    <span>Compartilhados</span>
                    <?php if ($counts['shared'] > 0): ?>
                        <span class="drv-nav-badge"><?= (int)$counts['shared'] ?></span>
                    <?php endif; ?>
                </a>

                <div class="drv-nav-group-label">Mídia integrada</div>

                <a class="drv-nav-item drv-nav-item--courses<?= $view === 'courses' ? ' is-active' : '' ?>"
                   href="<?= $navUrl(['view' => 'courses']) ?>">
                    <i class="fa fa-graduation-cap"></i>
                    <span>Usados em Cursos</span>
                    <span class="drv-nav-badge"><?= (int)$counts['courses'] ?></span>
                </a>
                <a class="drv-nav-item drv-nav-item--sites<?= $view === 'sites' ? ' is-active' : '' ?>"
                   href="<?= $navUrl(['view' => 'sites']) ?>">
                    <i class="fa fa-globe"></i>
                    <span>Usados em Sites</span>
                    <span class="drv-nav-badge"><?= (int)$counts['sites'] ?></span>
                </a>

                <div class="drv-nav-group-label">Organização</div>

                <a class="drv-nav-item<?= $view === 'starred' ? ' is-active' : '' ?>"
                   href="<?= $navUrl(['view' => 'starred']) ?>">
                    <i class="fa fa-star-o"></i>
                    <span>Favoritos</span>
                    <?php if ($counts['starred'] > 0): ?>
                        <span class="drv-nav-badge"><?= (int)$counts['starred'] ?></span>
                    <?php endif; ?>
                </a>
                <a class="drv-nav-item<?= $view === 'recent' ? ' is-active' : '' ?>"
                   href="<?= $navUrl(['view' => 'recent']) ?>">
                    <i class="fa fa-clock-o"></i>
                    <span>Recentes</span>
                </a>
                <a class="drv-nav-item<?= $view === 'trash' ? ' is-active' : '' ?>"
                   href="<?= $navUrl(['view' => 'trash']) ?>">
                    <i class="fa fa-trash-o"></i>
                    <span>Lixeira</span>
                    <?php if ($counts['trash'] > 0): ?>
                        <span class="drv-nav-badge drv-nav-badge--muted"><?= (int)$counts['trash'] ?></span>
                    <?php endif; ?>
                </a>

                <?php if ($user->isSystemAdmin() || Yii::$app->hasModule('nextcloud')): ?>
                    <div class="drv-nav-group-label">Nuvem externa</div>
                    <?php if ($user->isSystemAdmin()): ?>
                        <a class="drv-nav-item drv-nav-item--gdrive"
                           href="<?= Url::to(['/drive/google/index']) ?>">
                            <i class="fa fa-google"></i>
                            <span>Google Drive</span>
                            <?php if ($gdCount > 0): ?>
                                <span class="drv-nav-badge"><?= $gdCount ?></span>
                            <?php else: ?>
                                <span class="drv-nav-badge drv-nav-badge--muted">Admin</span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                    <?php if (Yii::$app->hasModule('nextcloud')): ?>
                        <a class="drv-nav-item drv-nav-item--nextcloud"
                           href="<?= Url::to(['/nextcloud/default/index']) ?>">
                            <i class="fa fa-cloud"></i>
                            <span>Nextcloud</span>
                            <?php if ($ncCount > 0): ?>
                                <span class="drv-nav-badge"><?= $ncCount ?></span>
                            <?php else: ?>
                                <span class="drv-nav-badge drv-nav-badge--muted">Conectar</span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>

            <section class="drv-storage-card">
                <div class="drv-storage-head">
                    <i class="fa fa-database"></i>
                    <strong>Armazenamento</strong>
                </div>
                <div class="drv-storage-total">
                    <strong><?= Html::encode($storage['totalLabel']) ?></strong>
                    <span><?= (int)$counts['totalFiles'] ?> <?= $counts['totalFiles'] === 1 ? 'arquivo' : 'arquivos' ?></span>
                </div>
                <div class="drv-storage-bar" aria-hidden="true">
                    <?php if ($videoPct > 0): ?>
                        <span class="drv-storage-seg drv-storage-seg--video" style="width: <?= $videoPct ?>%"></span>
                    <?php endif; ?>
                    <?php if ($imagePct > 0): ?>
                        <span class="drv-storage-seg drv-storage-seg--image" style="width: <?= $imagePct ?>%"></span>
                    <?php endif; ?>
                    <?php if ($otherPct > 0): ?>
                        <span class="drv-storage-seg drv-storage-seg--other" style="width: <?= $otherPct ?>%"></span>
                    <?php endif; ?>
                </div>
                <ul class="drv-storage-legend">
                    <li><span class="dot dot--video"></span> Vídeos <strong><?= Html::encode($storage['videoLabel']) ?></strong></li>
                    <li><span class="dot dot--image"></span> Imagens <strong><?= Html::encode($storage['imageLabel']) ?></strong></li>
                    <li><span class="dot dot--other"></span> Outros <strong><?= Html::encode($storage['otherLabel']) ?></strong></li>
                </ul>
            </section>
        </aside>

        <!-- Main Workspace -->
        <main class="drv-main">
            <!-- Hero Header -->
            <header class="drv-hero">
                <div class="drv-hero-copy">
                    <span class="drv-eyebrow"><i class="fa fa-folder-open-o"></i> Central de Arquivos</span>
                    <h1><?= Html::encode($pageHeading) ?></h1>
                    <p><?= Html::encode($pageSubtitle) ?></p>
                </div>

                <div class="drv-hero-actions">
                    <?php if ($user->isSystemAdmin()): ?>
                        <a class="drv-hero-link" href="<?= Url::to(['/drive/google/index']) ?>" title="Conectar ou navegar no Google Drive (Somente Admins)">
                            <i class="fa fa-google"></i> <?= $gdCount > 0 ? 'Google Drive (' . (int)$gdCount . ')' : 'Conectar Google Drive' ?>
                        </a>
                    <?php endif; ?>
                    <?php if (Yii::$app->hasModule('nextcloud')): ?>
                        <?php if (!empty($ncCount) && $ncCount > 0): ?>
                            <a class="drv-hero-link" href="<?= Url::to(['/nextcloud/default/index']) ?>" title="Abrir arquivos do Nextcloud">
                                <i class="fa fa-cloud"></i> Nextcloud (<?= (int)$ncCount ?>)
                            </a>
                            <a class="drv-hero-link" href="<?= Url::to(['/nextcloud/default/connect']) ?>" title="Conectar outro servidor Nextcloud">
                                <i class="fa fa-plug"></i> Conectar Nextcloud
                            </a>
                        <?php else: ?>
                            <a class="drv-hero-link" href="<?= Url::to(['/nextcloud/default/connect']) ?>" title="Conectar servidor Nextcloud via WebDAV &amp; OCS">
                                <i class="fa fa-cloud"></i> Conectar ao Nextcloud
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($view === 'courses'): ?>
                        <a class="drv-hero-link" href="<?= Url::to(['/lms/manage/index']) ?>">
                            <i class="fa fa-graduation-cap"></i> Ir para Cursos
                        </a>
                    <?php elseif ($view === 'sites'): ?>
                        <a class="drv-hero-link" href="<?= Url::to(['/sites/default/index']) ?>">
                            <i class="fa fa-globe"></i> Ir para Sites
                        </a>
                    <?php endif; ?>

                    <?php if ($view === 'trash' && $counts['trash'] > 0): ?>
                        <form method="post" action="<?= Url::to(['/drive/default/empty-trash']) ?>" class="drv-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <button type="submit" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Esvaziar a lixeira permanentemente? Esta ação não pode ser desfeita.');">
                                <i class="fa fa-trash"></i> Esvaziar lixeira
                            </button>
                        </form>
                    <?php elseif ($canUploadHere): ?>
                        <button type="button" class="btn btn-light" data-drv-open-folder="1">
                            <i class="fa fa-folder-o"></i> <?= $currentFolder !== null ? 'Nova subpasta' : 'Nova pasta' ?>
                        </button>
                        <button type="button" class="btn btn-primary" data-drv-open-upload="1">
                            <i class="fa fa-upload"></i> Enviar
                        </button>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Breadcrumbs (when inside a folder) -->
            <?php if (!empty($breadcrumbs)): ?>
                <nav class="drv-breadcrumbs" aria-label="Caminho da pasta">
                    <a href="<?= $navUrl(['view' => 'my']) ?>"><i class="fa fa-hdd-o"></i> Meu Drive</a>
                    <?php foreach ($breadcrumbs as $bIdx => $crumb): ?>
                        <i class="fa fa-angle-right drv-crumb-sep"></i>
                        <?php if ($bIdx === count($breadcrumbs) - 1): ?>
                            <span class="is-current"><?= Html::encode($crumb->name) ?></span>
                        <?php else: ?>
                            <a href="<?= $navUrl(['view' => 'my', 'folder' => $crumb->id]) ?>"><?= Html::encode($crumb->name) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <!-- Search, Type Filters, Sort & Grid/List Switch -->
            <section class="drv-toolbar">
                <form class="drv-search-form" method="get" action="<?= Url::to(['/drive/default/index']) ?>">
                    <input type="hidden" name="view" value="<?= Html::encode($view) ?>">
                    <?php if ($currentFolderId !== null): ?>
                        <input type="hidden" name="folder" value="<?= $currentFolderId ?>">
                    <?php endif; ?>
                    <?php if ($type !== 'all'): ?>
                        <input type="hidden" name="type" value="<?= Html::encode($type) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="layout" value="<?= Html::encode($layout) ?>">

                    <div class="drv-search-box">
                        <i class="fa fa-search"></i>
                        <input type="search" name="q" value="<?= Html::encode($q) ?>"
                               placeholder="Buscar arquivos, vídeos, imagens ou notas de uso..."
                               aria-label="Buscar arquivos">
                        <?php if ($q !== ''): ?>
                            <a class="drv-search-clear" href="<?= $navUrl(['view' => $view, 'folder' => $currentFolderId, 'type' => $type !== 'all' ? $type : null]) ?>" title="Limpar busca">
                                <i class="fa fa-times"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <select name="sort" class="drv-sort-select" aria-label="Ordenar por" onchange="this.form.submit()">
                        <option value="recent"<?= $sort === 'recent' ? ' selected' : '' ?>>Mais recentes</option>
                        <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>Nome (A–Z)</option>
                        <option value="size"<?= $sort === 'size' ? ' selected' : '' ?>>Maior tamanho</option>
                    </select>

                    <div class="drv-layout-switch" role="group" aria-label="Modo de visualização">
                        <a class="drv-layout-btn<?= $layout === 'grid' ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/drive/default/index', 'view' => $view, 'folder' => $currentFolderId, 'type' => $type !== 'all' ? $type : null, 'q' => $q ?: null, 'sort' => $sort !== 'recent' ? $sort : null, 'layout' => 'grid']) ?>"
                           title="Visualização em grade">
                            <i class="fa fa-th"></i>
                        </a>
                        <a class="drv-layout-btn<?= $layout === 'list' ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/drive/default/index', 'view' => $view, 'folder' => $currentFolderId, 'type' => $type !== 'all' ? $type : null, 'q' => $q ?: null, 'sort' => $sort !== 'recent' ? $sort : null, 'layout' => 'list']) ?>"
                           title="Visualização em lista">
                            <i class="fa fa-list"></i>
                        </a>
                    </div>
                </form>

                <div class="drv-type-chips" aria-label="Filtrar por tipo de arquivo">
                    <?php foreach ($typeFilters as $tKey => $tMeta): ?>
                        <a class="drv-chip<?= $type === $tKey ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/drive/default/index', 'view' => $view, 'folder' => $currentFolderId, 'type' => $tKey !== 'all' ? $tKey : null, 'q' => $q ?: null, 'sort' => $sort !== 'recent' ? $sort : null, 'layout' => $layout !== 'grid' ? $layout : null]) ?>">
                            <i class="fa <?= Html::encode($tMeta['icon']) ?>"></i>
                            <?= Html::encode($tMeta['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Folders Section -->
            <?php if (!empty($folders) && $type === 'all'): ?>
                <section class="drv-section">
                    <div class="drv-section-head">
                        <h2><i class="fa fa-folder-open-o"></i> Pastas</h2>
                        <span><?= count($folders) ?> <?= count($folders) === 1 ? 'pasta' : 'pastas' ?></span>
                    </div>

                    <div class="drv-folder-grid">
                        <?php foreach ($folders as $fld): ?>
                            <?php
                            $itemCount = $fld->getActiveItemCount();
                            $shareCount = $fld->getShareCount();
                            $canEditFolder = $fld->canEdit($user);
                            $canManageFolder = $fld->canManageShares($user);
                            ?>
                            <article class="drv-folder-card" data-drv-folder-card="<?= (int)$fld->id ?>">
                                <a class="drv-folder-main"
                                   href="<?= $view === 'trash' ? '#' : $navUrl(['view' => 'my', 'folder' => $fld->id]) ?>"
                                   <?= $view === 'trash' ? 'onclick="return false;"' : '' ?>>
                                    <span class="drv-folder-icon" style="--drv-folder-color: <?= Html::encode($fld->color ?: '#3d5aff') ?>">
                                        <i class="fa fa-folder"></i>
                                    </span>
                                    <div class="drv-folder-copy">
                                        <strong title="<?= Html::encode($fld->name) ?>"><?= Html::encode($fld->name) ?></strong>
                                        <div class="drv-folder-meta">
                                            <span><?= $itemCount ?> <?= $itemCount === 1 ? 'item' : 'itens' ?></span>
                                            <?php if ($fld->isTeamVisible()): ?>
                                                <span class="drv-pill drv-pill--team"><i class="fa fa-users"></i> Equipe</span>
                                            <?php elseif ($shareCount > 0): ?>
                                                <span class="drv-pill drv-pill--shared"><i class="fa fa-share-alt"></i> <?= $shareCount ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>

                                <div class="drv-folder-actions">
                                    <?php if ($view === 'trash'): ?>
                                        <button type="button" class="drv-icon-btn" title="Restaurar pasta"
                                                data-drv-post="<?= Html::encode(Url::to(['/drive/default/folder-restore', 'id' => $fld->id])) ?>">
                                            <i class="fa fa-undo"></i>
                                        </button>
                                        <?php if ($canManageFolder): ?>
                                            <button type="button" class="drv-icon-btn drv-icon-btn--danger" title="Excluir permanentemente"
                                                    data-drv-post="<?= Html::encode(Url::to(['/drive/default/folder-delete', 'id' => $fld->id])) ?>"
                                                    data-drv-confirm="Excluir a pasta e todo o conteúdo permanentemente?">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button type="button"
                                                class="drv-icon-btn<?= $fld->isStarred() ? ' is-starred' : '' ?>"
                                                title="<?= $fld->isStarred() ? 'Remover dos favoritos' : 'Favoritar' ?>"
                                                data-drv-star-url="<?= Html::encode(Url::to(['/drive/default/folder-star', 'id' => $fld->id])) ?>">
                                            <i class="fa <?= $fld->isStarred() ? 'fa-star' : 'fa-star-o' ?>"></i>
                                        </button>
                                        <button type="button" class="drv-icon-btn" title="Compartilhar pasta"
                                                data-drv-open-share="1"
                                                data-item-type="folder"
                                                data-item-id="<?= (int)$fld->id ?>">
                                            <i class="fa fa-user-plus"></i>
                                        </button>
                                        <?php if ($canEditFolder): ?>
                                            <button type="button" class="drv-icon-btn" title="Criar subpasta dentro de &quot;<?= Html::encode($fld->name) ?>&quot;"
                                                    data-drv-open-folder="1"
                                                    data-parent-id="<?= (int)$fld->id ?>"
                                                    data-parent-name="<?= Html::encode($fld->name) ?>">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                            <button type="button" class="drv-icon-btn" title="Renomear / cor"
                                                    data-drv-rename-folder="1"
                                                    data-folder-id="<?= (int)$fld->id ?>"
                                                    data-folder-name="<?= Html::encode($fld->name) ?>"
                                                    data-folder-color="<?= Html::encode($fld->color) ?>"
                                                    data-folder-visibility="<?= Html::encode($fld->visibility) ?>"
                                                    data-folder-url="<?= Html::encode(Url::to(['/drive/default/folder-rename', 'id' => $fld->id])) ?>">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="drv-icon-btn drv-icon-btn--danger" title="Mover para lixeira"
                                                    data-drv-post="<?= Html::encode(Url::to(['/drive/default/folder-trash', 'id' => $fld->id])) ?>"
                                                    data-drv-confirm="Mover a pasta &quot;<?= Html::encode($fld->name) ?>&quot; para a lixeira?">
                                                <i class="fa fa-trash-o"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Files Section -->
            <section class="drv-section">
                <div class="drv-section-head">
                    <h2>
                        <i class="fa fa-files-o"></i>
                        <?= $view === 'courses' ? 'Vídeos e imagens para Cursos' : ($view === 'sites' ? 'Imagens e vídeos para Sites' : 'Arquivos') ?>
                    </h2>
                    <span><?= count($files) ?> <?= count($files) === 1 ? 'arquivo' : 'arquivos' ?></span>
                </div>

                <?php if (empty($files) && (empty($folders) || $type !== 'all')): ?>
                    <div class="drv-empty">
                        <span class="drv-empty-icon"><i class="fa fa-cloud-upload"></i></span>
                        <?php if ($view === 'trash'): ?>
                            <h3>A lixeira está vazia</h3>
                            <p>Os arquivos e pastas excluídos aparecem aqui antes da remoção definitiva.</p>
                        <?php elseif ($view === 'courses'): ?>
                            <h3>Nenhuma mídia marcada para Cursos ainda</h3>
                            <p>Envie vídeos ou imagens e marque <strong>Usar em Cursos</strong> para selecioná-los direto nas aulas.</p>
                            <button type="button" class="btn btn-primary" data-drv-open-upload="1">
                                <i class="fa fa-cloud-upload"></i> Enviar mídia para Cursos
                            </button>
                        <?php elseif ($view === 'sites'): ?>
                            <h3>Nenhuma mídia marcada para Sites ainda</h3>
                            <p>Envie logos, banners ou vídeos e marque <strong>Usar em Sites</strong> para usá-los no construtor de Sites e Landing Pages.</p>
                            <button type="button" class="btn btn-primary" data-drv-open-upload="1">
                                <i class="fa fa-cloud-upload"></i> Enviar mídia para Sites
                            </button>
                        <?php else: ?>
                            <h3>Nenhum arquivo aqui ainda</h3>
                            <p>Arraste e solte arquivos em qualquer lugar desta tela ou clique no botão abaixo para enviar.</p>
                            <?php if ($canUploadHere): ?>
                                <button type="button" class="btn btn-primary" data-drv-open-upload="1">
                                    <i class="fa fa-cloud-upload"></i> Enviar primeiro arquivo
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php elseif (empty($files)): ?>
                    <div class="drv-empty drv-empty--compact">
                        <p>Nenhum arquivo solto nesta pasta. Arraste arquivos aqui ou abra uma das pastas acima.</p>
                    </div>
                <?php elseif ($layout === 'list'): ?>
                    <!-- List View -->
                    <div class="drv-table-card">
                        <table class="drv-table">
                            <thead>
                                <tr>
                                    <th>Arquivo</th>
                                    <th>Uso (Cursos / Sites)</th>
                                    <th>Acesso</th>
                                    <th>Proprietário</th>
                                    <th>Tamanho</th>
                                    <th>Atualizado</th>
                                    <th class="drv-col-actions">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($files as $file): ?>
                                    <?php
                                    $api = $file->toApiArray($user);
                                    $apiJson = Html::encode(json_encode($api, JSON_UNESCAPED_UNICODE));
                                    $meta = $file->getMediaMeta();
                                    ?>
                                    <tr data-drv-file-row="<?= (int)$file->id ?>" data-drv-file-json="<?= $apiJson ?>">
                                        <td>
                                            <div class="drv-list-name">
                                                <button type="button" class="drv-list-thumb drv-tone--<?= Html::encode($meta['tone']) ?>" data-drv-open-preview="1" title="Visualizar">
                                                    <?php if ($file->isImage()): ?>
                                                        <img src="<?= Html::encode($file->getPublicUrl()) ?>" alt="" loading="lazy">
                                                    <?php else: ?>
                                                        <i class="fa <?= Html::encode($meta['icon']) ?>"></i>
                                                    <?php endif; ?>
                                                </button>
                                                <div class="drv-list-title-wrap">
                                                    <button type="button" class="drv-list-title" data-drv-open-preview="1">
                                                        <?= Html::encode($file->name) ?>
                                                    </button>
                                                    <small>
                                                        <?= Html::encode(strtoupper($file->extension)) ?>
                                                        <?php if (!empty($file->usage_notes)): ?>
                                                            · <?= Html::encode($file->usage_notes) ?>
                                                        <?php elseif ($file->folder !== null && $currentFolder === null): ?>
                                                            · <?= Html::encode($file->folder->name) ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="drv-usage-toggles">
                                                <button type="button"
                                                        class="drv-usage-pill drv-usage-pill--courses<?= $file->isUsedInCourses() ? ' is-on' : '' ?>"
                                                        title="Alternar uso em Cursos"
                                                        <?= $api['can_edit'] && $view !== 'trash' ? '' : 'disabled' ?>
                                                        data-drv-toggle-usage="courses"
                                                        data-usage-url="<?= Html::encode(Url::to(['/drive/default/file-usage', 'id' => $file->id])) ?>">
                                                    <i class="fa fa-graduation-cap"></i> Cursos
                                                </button>
                                                <button type="button"
                                                        class="drv-usage-pill drv-usage-pill--sites<?= $file->isUsedInSites() ? ' is-on' : '' ?>"
                                                        title="Alternar uso em Sites"
                                                        <?= $api['can_edit'] && $view !== 'trash' ? '' : 'disabled' ?>
                                                        data-drv-toggle-usage="sites"
                                                        data-usage-url="<?= Html::encode(Url::to(['/drive/default/file-usage', 'id' => $file->id])) ?>">
                                                    <i class="fa fa-globe"></i> Sites
                                                </button>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($file->isTeamVisible()): ?>
                                                <span class="drv-pill drv-pill--team"><i class="fa fa-users"></i> Equipe</span>
                                            <?php elseif ($api['share_count'] > 0): ?>
                                                <span class="drv-pill drv-pill--shared"><i class="fa fa-share-alt"></i> <?= (int)$api['share_count'] ?> pessoa(s)</span>
                                            <?php else: ?>
                                                <span class="drv-pill drv-pill--private"><i class="fa fa-lock"></i> Privado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= Html::encode($api['owner_name']) ?></td>
                                        <td><?= Html::encode($file->getSizeLabel()) ?></td>
                                        <td><?= Html::encode($api['updated_label']) ?></td>
                                        <td class="drv-col-actions">
                                            <div class="drv-row-actions">
                                                <?php if ($view === 'trash'): ?>
                                                    <button type="button" class="drv-icon-btn" title="Restaurar"
                                                            data-drv-post="<?= Html::encode(Url::to(['/drive/default/file-restore', 'id' => $file->id])) ?>">
                                                        <i class="fa fa-undo"></i>
                                                    </button>
                                                    <?php if ($api['can_share']): ?>
                                                        <button type="button" class="drv-icon-btn drv-icon-btn--danger" title="Excluir permanentemente"
                                                                data-drv-post="<?= Html::encode(Url::to(['/drive/default/file-delete', 'id' => $file->id])) ?>"
                                                                data-drv-confirm="Excluir &quot;<?= Html::encode($file->name) ?>&quot; permanentemente?">
                                                            <i class="fa fa-times"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <button type="button" class="drv-icon-btn" title="Visualizar" data-drv-open-preview="1">
                                                        <i class="fa fa-eye"></i>
                                                    </button>
                                                    <button type="button" class="drv-icon-btn" title="Compartilhar & Uso"
                                                            data-drv-open-share="1" data-item-type="file" data-item-id="<?= (int)$file->id ?>">
                                                        <i class="fa fa-user-plus"></i>
                                                    </button>
                                                    <button type="button" class="drv-icon-btn" title="Copiar link" data-drv-copy-url="<?= Html::encode($file->getPublicUrl()) ?>">
                                                        <i class="fa fa-link"></i>
                                                    </button>
                                                    <a class="drv-icon-btn" href="<?= Html::encode($file->getDownloadUrl()) ?>" title="Baixar" data-pjax-prevent>
                                                        <i class="fa fa-download"></i>
                                                    </a>
                                                    <?php if ($api['can_edit']): ?>
                                                        <button type="button" class="drv-icon-btn" title="Editar / Mover"
                                                                data-drv-open-edit-file="1"
                                                                data-update-url="<?= Html::encode(Url::to(['/drive/default/file-update', 'id' => $file->id])) ?>"
                                                                data-move-url="<?= Html::encode(Url::to(['/drive/default/file-move', 'id' => $file->id])) ?>">
                                                            <i class="fa fa-pencil"></i>
                                                        </button>
                                                        <button type="button" class="drv-icon-btn drv-icon-btn--danger" title="Mover para lixeira"
                                                                data-drv-post="<?= Html::encode(Url::to(['/drive/default/file-trash', 'id' => $file->id])) ?>"
                                                                data-drv-confirm="Mover &quot;<?= Html::encode($file->name) ?>&quot; para a lixeira?">
                                                            <i class="fa fa-trash-o"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <!-- Grid View -->
                    <div class="drv-file-grid">
                        <?php foreach ($files as $file): ?>
                            <?php
                            $api = $file->toApiArray($user);
                            $apiJson = Html::encode(json_encode($api, JSON_UNESCAPED_UNICODE));
                            $meta = $file->getMediaMeta();
                            ?>
                            <article class="drv-file-card" data-drv-file-card="<?= (int)$file->id ?>" data-drv-file-json="<?= $apiJson ?>">
                                <div class="drv-file-stage drv-tone--<?= Html::encode($meta['tone']) ?>" data-drv-open-preview="1" role="button" tabindex="0" title="Clique para visualizar">
                                    <?php if ($file->isImage()): ?>
                                        <img src="<?= Html::encode($file->getPublicUrl()) ?>" alt="<?= Html::encode($file->name) ?>" loading="lazy">
                                    <?php elseif ($file->isVideo()): ?>
                                        <video class="drv-file-video-thumb" muted playsinline preload="metadata">
                                            <source src="<?= Html::encode($file->getPublicUrl()) ?>#t=0.5">
                                        </video>
                                        <span class="drv-file-play-overlay"><i class="fa fa-play"></i></span>
                                    <?php else: ?>
                                        <span class="drv-file-big-icon">
                                            <i class="fa <?= Html::encode($meta['icon']) ?>"></i>
                                        </span>
                                    <?php endif; ?>

                                    <span class="drv-file-ext-badge"><?= Html::encode(strtoupper($file->extension ?: $meta['label'])) ?></span>

                                    <?php if ($view !== 'trash'): ?>
                                        <button type="button"
                                                class="drv-card-star<?= $file->isStarred() ? ' is-starred' : '' ?>"
                                                title="<?= $file->isStarred() ? 'Remover dos favoritos' : 'Favoritar' ?>"
                                                data-drv-star-url="<?= Html::encode(Url::to(['/drive/default/file-star', 'id' => $file->id])) ?>">
                                            <i class="fa <?= $file->isStarred() ? 'fa-star' : 'fa-star-o' ?>"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <div class="drv-file-body">
                                    <h3 title="<?= Html::encode($file->name) ?>"><?= Html::encode($file->name) ?></h3>

                                    <div class="drv-file-meta">
                                        <span><?= Html::encode($file->getSizeLabel()) ?></span>
                                        <span>·</span>
                                        <span><?= Html::encode($api['owner_name']) ?></span>
                                    </div>

                                    <?php if (!empty($file->usage_notes)): ?>
                                        <p class="drv-file-note" title="<?= Html::encode($file->usage_notes) ?>">
                                            <i class="fa fa-tag"></i> <?= Html::encode($file->usage_notes) ?>
                                        </p>
                                    <?php endif; ?>

                                    <div class="drv-file-pills">
                                        <button type="button"
                                                class="drv-usage-pill drv-usage-pill--courses<?= $file->isUsedInCourses() ? ' is-on' : '' ?>"
                                                title="Marcar/desmarcar para uso em Cursos"
                                                <?= $api['can_edit'] && $view !== 'trash' ? '' : 'disabled' ?>
                                                data-drv-toggle-usage="courses"
                                                data-usage-url="<?= Html::encode(Url::to(['/drive/default/file-usage', 'id' => $file->id])) ?>">
                                            <i class="fa fa-graduation-cap"></i> Cursos
                                        </button>
                                        <button type="button"
                                                class="drv-usage-pill drv-usage-pill--sites<?= $file->isUsedInSites() ? ' is-on' : '' ?>"
                                                title="Marcar/desmarcar para uso em Sites"
                                                <?= $api['can_edit'] && $view !== 'trash' ? '' : 'disabled' ?>
                                                data-drv-toggle-usage="sites"
                                                data-usage-url="<?= Html::encode(Url::to(['/drive/default/file-usage', 'id' => $file->id])) ?>">
                                            <i class="fa fa-globe"></i> Sites
                                        </button>
                                        <?php if ($file->isTeamVisible()): ?>
                                            <span class="drv-pill drv-pill--team" title="Visível para toda a equipe"><i class="fa fa-users"></i> Equipe</span>
                                        <?php elseif ($api['share_count'] > 0): ?>
                                            <span class="drv-pill drv-pill--shared" title="Compartilhado com <?= (int)$api['share_count'] ?> pessoa(s)"><i class="fa fa-share-alt"></i> <?= (int)$api['share_count'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <footer class="drv-file-footer">
                                    <?php if ($view === 'trash'): ?>
                                        <button type="button" class="btn btn-light btn-xs"
                                                data-drv-post="<?= Html::encode(Url::to(['/drive/default/file-restore', 'id' => $file->id])) ?>">
                                            <i class="fa fa-undo"></i> Restaurar
                                        </button>
                                        <?php if ($api['can_share']): ?>
                                            <button type="button" class="drv-icon-btn drv-icon-btn--danger" title="Excluir permanentemente"
                                                    data-drv-post="<?= Html::encode(Url::to(['/drive/default/file-delete', 'id' => $file->id])) ?>"
                                                    data-drv-confirm="Excluir &quot;<?= Html::encode($file->name) ?>&quot; permanentemente?">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button type="button" class="drv-icon-btn" title="Visualizar" data-drv-open-preview="1">
                                            <i class="fa fa-eye"></i>
                                        </button>
                                        <button type="button" class="drv-icon-btn" title="Compartilhar e definir uso"
                                                data-drv-open-share="1" data-item-type="file" data-item-id="<?= (int)$file->id ?>">
                                            <i class="fa fa-user-plus"></i>
                                        </button>
                                        <button type="button" class="drv-icon-btn" title="Copiar link direto"
                                                data-drv-copy-url="<?= Html::encode($file->getPublicUrl()) ?>">
                                            <i class="fa fa-link"></i>
                                        </button>
                                        <a class="drv-icon-btn" href="<?= Html::encode($file->getDownloadUrl()) ?>" title="Baixar arquivo" data-pjax-prevent>
                                            <i class="fa fa-download"></i>
                                        </a>
                                        <?php if ($api['can_edit']): ?>
                                            <button type="button" class="drv-icon-btn" title="Editar / Mover"
                                                    data-drv-open-edit-file="1"
                                                    data-update-url="<?= Html::encode(Url::to(['/drive/default/file-update', 'id' => $file->id])) ?>"
                                                    data-move-url="<?= Html::encode(Url::to(['/drive/default/file-move', 'id' => $file->id])) ?>">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="drv-icon-btn drv-icon-btn--danger" title="Mover para lixeira"
                                                    data-drv-post="<?= Html::encode(Url::to(['/drive/default/file-trash', 'id' => $file->id])) ?>"
                                                    data-drv-confirm="Mover &quot;<?= Html::encode($file->name) ?>&quot; para a lixeira?">
                                                <i class="fa fa-trash-o"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </footer>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- =============================================================== -->
    <!-- MODAL 1: UPLOAD DE ARQUIVOS                                     -->
    <!-- =============================================================== -->
    <div class="drv-modal" id="drv-modal-upload" data-drv-modal="upload" aria-hidden="true">
        <div class="drv-modal-backdrop" data-drv-close-modal="1"></div>
        <div class="drv-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="drv-upload-title">
            <header class="drv-modal-head">
                <div>
                    <h2 id="drv-upload-title"><i class="fa fa-cloud-upload"></i> Enviar arquivos para o Drive</h2>
                    <p>Destino: <strong><?= $currentFolder !== null ? Html::encode($currentFolder->name) : 'Meu Drive (raiz)' ?></strong></p>
                </div>
                <button type="button" class="drv-modal-close" data-drv-close-modal="1" aria-label="Fechar"><i class="fa fa-times"></i></button>
            </header>

            <div class="drv-modal-body">
                <div class="drv-upload-options">
                    <label class="drv-check-card">
                        <input type="checkbox" data-drv-up-courses="1"<?= $defaultUseCourses ? ' checked' : '' ?>>
                        <span>
                            <strong><i class="fa fa-graduation-cap"></i> Usar em Cursos</strong>
                            <small>Disponibiliza vídeos e capas na biblioteca das aulas</small>
                        </span>
                    </label>
                    <label class="drv-check-card">
                        <input type="checkbox" data-drv-up-sites="1"<?= $defaultUseSites ? ' checked' : '' ?>>
                        <span>
                            <strong><i class="fa fa-globe"></i> Usar em Sites</strong>
                            <small>Disponibiliza imagens para Sites da Empresa e Landing Pages</small>
                        </span>
                    </label>
                    <label class="drv-check-card">
                        <input type="checkbox" data-drv-up-team="1"<?= $defaultTeam || $defaultUseCourses || $defaultUseSites ? ' checked' : '' ?>>
                        <span>
                            <strong><i class="fa fa-users"></i> Compartilhar com a equipe</strong>
                            <small>Todos os usuários autenticados podem acessar</small>
                        </span>
                    </label>
                </div>

                <div class="drv-field">
                    <label for="drv-up-notes">Onde será usado / observação (opcional)</label>
                    <input type="text" id="drv-up-notes" class="form-control" data-drv-up-notes="1"
                           placeholder="Ex.: Aula 1 do curso de Atendimento, Banner da Home...">
                </div>

                <div class="drv-modal-dropzone" data-drv-modal-dropzone="1">
                    <input type="file" id="drv-multi-file-input" class="drv-hidden-input" multiple data-drv-file-picker="1">
                    <input type="file" id="drv-folder-input" class="drv-hidden-input" webkitdirectory directory multiple data-drv-folder-picker="1">
                    <i class="fa fa-cloud-upload"></i>
                    <strong>Arraste arquivos ou pastas aqui, ou clique para escolher</strong>
                    <span>Imagens, vídeos, PDFs, Markdown (.md), textos, planilhas e ZIP · subpastas são recriadas automaticamente</span>
                    <div class="drv-upload-btn-row">
                        <label class="btn btn-primary btn-sm" for="drv-multi-file-input">
                            <i class="fa fa-file-o"></i> Selecionar arquivos
                        </label>
                        <label class="btn btn-light btn-sm" for="drv-folder-input">
                            <i class="fa fa-folder-open-o"></i> Selecionar pasta
                        </label>
                    </div>
                </div>

                <div class="drv-upload-queue" data-drv-upload-queue="1"></div>
            </div>

            <footer class="drv-modal-foot">
                <button type="button" class="btn btn-light" data-drv-close-modal="1">Fechar</button>
                <button type="button" class="btn btn-primary is-hidden" data-drv-upload-done="1">
                    <i class="fa fa-check"></i> Concluir e atualizar
                </button>
            </footer>
        </div>
    </div>

    <!-- =============================================================== -->
    <!-- MODAL 2: NOVA PASTA / RENOMEAR PASTA                            -->
    <!-- =============================================================== -->
    <div class="drv-modal" id="drv-modal-folder" data-drv-modal="folder" aria-hidden="true">
        <div class="drv-modal-backdrop" data-drv-close-modal="1"></div>
        <div class="drv-modal-dialog drv-modal-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="drv-folder-modal-title">
            <form method="post" action="<?= Url::to(['/drive/default/folder-create']) ?>" data-drv-folder-form="1">
                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                <header class="drv-modal-head">
                    <h2 id="drv-folder-modal-title" data-drv-folder-heading="1"><i class="fa fa-folder-o"></i> Nova pasta</h2>
                    <button type="button" class="drv-modal-close" data-drv-close-modal="1" aria-label="Fechar"><i class="fa fa-times"></i></button>
                </header>

                <div class="drv-modal-body">
                    <div class="drv-field" data-drv-folder-parent-wrap="1">
                        <label for="drv-folder-parent">Criar dentro da pasta</label>
                        <select id="drv-folder-parent" name="parent_id" class="form-control" data-drv-folder-parent="1">
                            <option value="">Meu Drive (raiz)</option>
                            <?php foreach ($editableFolders as $ef): ?>
                                <?php
                                $efPath = implode(' / ', array_map(static fn(DriveFolder $c) => $c->name, $ef->getBreadcrumbs()));
                                ?>
                                <option value="<?= (int)$ef->id ?>"<?= $currentFolderId === (int)$ef->id ? ' selected' : '' ?>>
                                    <?= Html::encode($efPath) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="drv-field">
                        <label for="drv-folder-name">Nome da pasta *</label>
                        <input type="text" id="drv-folder-name" name="name" class="form-control" required maxlength="180"
                               placeholder="Ex.: Vídeos Módulo 2, Banners Black Friday..." data-drv-folder-name="1">
                    </div>

                    <div class="drv-field">
                        <label>Cor da pasta</label>
                        <div class="drv-color-row">
                            <?php foreach (Module::FOLDER_COLORS as $hex => $cLabel): ?>
                                <label class="drv-color-opt" title="<?= Html::encode($cLabel) ?>">
                                    <input type="radio" name="color" value="<?= Html::encode($hex) ?>"<?= $hex === '#3d5aff' ? ' checked' : '' ?>>
                                    <span style="background: <?= Html::encode($hex) ?>"></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="drv-field">
                        <label for="drv-folder-visibility">Visibilidade</label>
                        <select id="drv-folder-visibility" name="visibility" class="form-control" data-drv-folder-vis="1">
                            <option value="private">Privada (apenas você e pessoas compartilhadas)</option>
                            <option value="team"<?= $defaultTeam ? ' selected' : '' ?>>Toda a equipe (visível para todos os membros)</option>
                        </select>
                    </div>
                </div>

                <footer class="drv-modal-foot">
                    <button type="button" class="btn btn-light" data-drv-close-modal="1">Cancelar</button>
                    <button type="submit" class="btn btn-primary" data-drv-folder-submit="1">
                        <i class="fa fa-check"></i> Criar pasta
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- =============================================================== -->
    <!-- MODAL 3: COMPARTILHAR & USO EM CURSOS / SITES                   -->
    <!-- =============================================================== -->
    <div class="drv-modal" id="drv-modal-share" data-drv-modal="share" aria-hidden="true">
        <div class="drv-modal-backdrop" data-drv-close-modal="1"></div>
        <div class="drv-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="drv-share-title">
            <header class="drv-modal-head">
                <div>
                    <h2 id="drv-share-title"><i class="fa fa-share-alt"></i> Compartilhar e definir uso</h2>
                    <p data-drv-share-item-name="1"></p>
                </div>
                <button type="button" class="drv-modal-close" data-drv-close-modal="1" aria-label="Fechar"><i class="fa fa-times"></i></button>
            </header>

            <div class="drv-modal-body">
                <!-- Usage flags (Files only) -->
                <div class="drv-share-section" data-drv-share-usage-section="1">
                    <h3><i class="fa fa-bullseye"></i> Onde este arquivo será usado</h3>
                    <div class="drv-upload-options drv-upload-options--two">
                        <label class="drv-check-card">
                            <input type="checkbox" data-drv-share-courses="1">
                            <span>
                                <strong><i class="fa fa-graduation-cap"></i> Usar em Cursos</strong>
                                <small>Aparece no seletor de vídeo/capa das aulas</small>
                            </span>
                        </label>
                        <label class="drv-check-card">
                            <input type="checkbox" data-drv-share-sites="1">
                            <span>
                                <strong><i class="fa fa-globe"></i> Usar em Sites</strong>
                                <small>Aparece no seletor de imagens dos Sites e Landing Pages</small>
                            </span>
                        </label>
                    </div>
                    <div class="drv-field" style="margin-top: 0.7rem;">
                        <label for="drv-share-notes">Nota de uso (ex.: nome do curso, aula ou página)</label>
                        <input type="text" id="drv-share-notes" class="form-control" data-drv-share-notes="1"
                               placeholder="Ex.: Curso de Vendas — Aula 3 · Banner principal da Home">
                    </div>
                </div>

                <!-- Team vs Private visibility -->
                <div class="drv-share-section" data-drv-share-access-section="1">
                    <h3><i class="fa fa-users"></i> Acesso geral</h3>
                    <div class="drv-vis-choices">
                        <label class="drv-vis-option">
                            <input type="radio" name="drv_share_visibility" value="private" data-drv-share-vis="private">
                            <span>
                                <strong><i class="fa fa-lock"></i> Restrito</strong>
                                <small>Somente o dono e as pessoas adicionadas abaixo</small>
                            </span>
                        </label>
                        <label class="drv-vis-option">
                            <input type="radio" name="drv_share_visibility" value="team" data-drv-share-vis="team">
                            <span>
                                <strong><i class="fa fa-users"></i> Toda a equipe</strong>
                                <small>Qualquer usuário logado na plataforma pode acessar</small>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Share with specific colleagues -->
                <div class="drv-share-section" data-drv-share-people-section="1">
                    <h3><i class="fa fa-user-plus"></i> Compartilhar com usuários específicos</h3>
                    <div class="drv-share-add-row">
                        <select class="form-control" data-drv-share-user-select="1">
                            <option value="">Escolha um colega da equipe...</option>
                        </select>
                        <select class="form-control drv-share-perm-select" data-drv-share-perm-select="1">
                            <option value="view">Visualizar</option>
                            <option value="edit">Editar</option>
                        </select>
                        <button type="button" class="btn btn-primary btn-sm" data-drv-share-add-btn="1">
                            <i class="fa fa-plus"></i> Adicionar
                        </button>
                    </div>
                    <div class="drv-share-list" data-drv-share-list="1"></div>
                </div>

                <!-- Direct Link (Files only) -->
                <div class="drv-share-section drv-share-link-box" data-drv-share-link-section="1">
                    <label>Link direto do arquivo</label>
                    <div class="drv-copy-row">
                        <input type="text" class="form-control" readonly data-drv-share-url-input="1">
                        <button type="button" class="btn btn-light btn-sm" data-drv-share-copy-btn="1">
                            <i class="fa fa-copy"></i> Copiar
                        </button>
                    </div>
                </div>
            </div>

            <footer class="drv-modal-foot">
                <button type="button" class="btn btn-light" data-drv-close-modal="1">Cancelar</button>
                <button type="button" class="btn btn-primary" data-drv-share-save-btn="1">
                    <i class="fa fa-save"></i> Salvar alterações
                </button>
            </footer>
        </div>
    </div>

    <!-- =============================================================== -->
    <!-- MODAL 4: VISUALIZAÇÃO DE MÍDIA / LIGHTBOX                       -->
    <!-- =============================================================== -->
    <div class="drv-modal" id="drv-modal-preview" data-drv-modal="preview" aria-hidden="true">
        <div class="drv-modal-backdrop" data-drv-close-modal="1"></div>
        <div class="drv-modal-dialog drv-modal-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="drv-preview-title">
            <header class="drv-modal-head">
                <div>
                    <h2 id="drv-preview-title" data-drv-preview-name="1">Visualizar arquivo</h2>
                    <p data-drv-preview-meta="1"></p>
                </div>
                <button type="button" class="drv-modal-close" data-drv-close-modal="1" aria-label="Fechar"><i class="fa fa-times"></i></button>
            </header>

            <div class="drv-modal-body drv-preview-body">
                <div class="drv-preview-stage" data-drv-preview-stage="1"></div>
                <div class="drv-preview-info">
                    <div class="drv-preview-badges" data-drv-preview-badges="1"></div>
                    <p class="drv-preview-desc" data-drv-preview-desc="1"></p>
                </div>
            </div>

            <footer class="drv-modal-foot drv-preview-foot">
                <button type="button" class="btn btn-light" data-drv-preview-copy="1">
                    <i class="fa fa-link"></i> Copiar link
                </button>
                <button type="button" class="btn btn-light" data-drv-preview-share="1">
                    <i class="fa fa-share-alt"></i> Compartilhar / Uso
                </button>
                <a class="btn btn-primary" href="#" data-drv-preview-download="1" data-pjax-prevent>
                    <i class="fa fa-download"></i> Baixar
                </a>
            </footer>
        </div>
    </div>

    <!-- =============================================================== -->
    <!-- MODAL 5: EDITAR / MOVER ARQUIVO                                 -->
    <!-- =============================================================== -->
    <div class="drv-modal" id="drv-modal-edit-file" data-drv-modal="edit-file" aria-hidden="true">
        <div class="drv-modal-backdrop" data-drv-close-modal="1"></div>
        <div class="drv-modal-dialog drv-modal-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="drv-edit-file-title">
            <header class="drv-modal-head">
                <h2 id="drv-edit-file-title"><i class="fa fa-pencil"></i> Editar e mover arquivo</h2>
                <button type="button" class="drv-modal-close" data-drv-close-modal="1" aria-label="Fechar"><i class="fa fa-times"></i></button>
            </header>

            <div class="drv-modal-body">
                <div class="drv-field">
                    <label for="drv-ef-name">Nome de exibição *</label>
                    <input type="text" id="drv-ef-name" class="form-control" maxlength="220" data-drv-ef-name="1">
                </div>
                <div class="drv-field">
                    <label for="drv-ef-desc">Descrição (opcional)</label>
                    <textarea id="drv-ef-desc" class="form-control" rows="2" maxlength="500" data-drv-ef-desc="1"></textarea>
                </div>
                <div class="drv-field">
                    <label for="drv-ef-notes">Nota de uso (Cursos / Sites)</label>
                    <input type="text" id="drv-ef-notes" class="form-control" maxlength="300" data-drv-ef-notes="1"
                           placeholder="Ex.: Vídeo da Aula 2, Banner do site principal">
                </div>
                <div class="drv-field">
                    <label for="drv-ef-folder">Pasta de destino</label>
                    <select id="drv-ef-folder" class="form-control" data-drv-ef-folder="1">
                        <option value="">Meu Drive (raiz)</option>
                        <?php foreach ($editableFolders as $ef): ?>
                            <option value="<?= (int)$ef->id ?>"><?= Html::encode($ef->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <footer class="drv-modal-foot">
                <button type="button" class="btn btn-light" data-drv-close-modal="1">Cancelar</button>
                <button type="button" class="btn btn-primary" data-drv-ef-save="1">
                    <i class="fa fa-save"></i> Salvar
                </button>
            </footer>
        </div>
    </div>
</div>
