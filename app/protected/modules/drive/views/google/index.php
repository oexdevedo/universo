<?php

use humhub\helpers\Html;
use humhub\modules\drive\assets\DriveAsset;
use humhub\modules\drive\components\GoogleDriveClient;
use humhub\modules\drive\models\DriveGoogleConnection;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $user User */
/* @var $connections DriveGoogleConnection[] */
/* @var $activeConn DriveGoogleConnection|null */
/* @var $showSetup bool */
/* @var $hasCredentials bool */
/* @var $hasEnvCredentials bool */
/* @var $currentFolderId string */
/* @var $currentFolderName string */
/* @var $breadcrumbs array */
/* @var $folders array */
/* @var $files array */
/* @var $q string */
/* @var $apiError string|null */
/* @var $redirectUri string */

DriveAsset::register($this);

$flashSuccess = Yii::$app->session->getFlash('success');
$flashError = Yii::$app->session->getFlash('error');
$isConnected = $activeConn !== null && $activeConn->isConnected();
$rootId = $activeConn !== null ? ($activeConn->root_folder_id ?: 'root') : 'root';
?>

<div class="drv-page drv-gd-page" id="drv-gd-root">
    <div class="drv-shell">
        <!-- Left Sidebar -->
        <aside class="drv-sidebar" aria-label="Navegação Google Drive">
            <div class="drv-sidebar-cta">
                <a class="btn btn-light drv-new-folder-btn" href="<?= Url::to(['/drive/default/index']) ?>">
                    <i class="fa fa-arrow-left"></i> Voltar ao Meu Drive
                </a>
                <?php if ($isConnected && !$showSetup): ?>
                    <button type="button" class="btn btn-primary drv-new-btn" data-gd-open-upload="1">
                        <i class="fa fa-cloud-upload"></i> Enviar arquivo
                    </button>
                    <button type="button" class="btn btn-light drv-new-folder-btn"
                            data-gd-open-folder="1"
                            data-gd-parent-id="<?= Html::encode($currentFolderId) ?>"
                            data-gd-parent-name="<?= Html::encode($currentFolderName) ?>">
                        <i class="fa fa-folder-o"></i> <?= $currentFolderId !== $rootId && $currentFolderId !== 'root' ? 'Nova subpasta' : 'Nova pasta' ?>
                    </button>
                <?php endif; ?>
            </div>

            <nav class="drv-nav">
                <div class="drv-nav-group-label">Contas Google Drive</div>
                <?php if (!empty($connections)): ?>
                    <?php foreach ($connections as $c): ?>
                        <a class="drv-nav-item<?= ($activeConn && (int)$activeConn->id === (int)$c->id && !$showSetup) ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/drive/google/index', 'conn' => $c->id]) ?>">
                            <i class="fa fa-google"></i>
                            <span><?= Html::encode($c->label) ?></span>
                            <span class="drv-nav-badge<?= $c->isConnected() ? '' : ' drv-nav-badge--muted' ?>">
                                <?= $c->isConnected() ? ($c->scope === DriveGoogleConnection::SCOPE_TEAM ? 'Equipe' : 'OK') : 'Pendente' ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="drv-gd-empty-nav">Nenhuma conta conectada ainda.</div>
                <?php endif; ?>

                <div class="drv-nav-group-label">Configuração</div>
                <a class="drv-nav-item<?= $showSetup ? ' is-active' : '' ?>"
                   href="<?= Url::to(['/drive/google/index', 'conn' => $activeConn ? $activeConn->id : null, 'setup' => 1]) ?>">
                    <i class="fa fa-plug"></i>
                    <span><?= $activeConn ? 'Configurar / Nova conta' : 'Conectar Google Drive' ?></span>
                </a>
            </nav>
        </aside>

        <!-- Main Workspace -->
        <main class="drv-main">
            <?php if ($flashSuccess): ?>
                <div class="drv-gd-alert drv-gd-alert--success">
                    <i class="fa fa-check-circle"></i> <?= Html::encode($flashSuccess) ?>
                </div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="drv-gd-alert drv-gd-alert--error">
                    <i class="fa fa-exclamation-triangle"></i> <?= Html::encode($flashError) ?>
                </div>
            <?php endif; ?>
            <?php if ($apiError): ?>
                <div class="drv-gd-alert drv-gd-alert--error">
                    <i class="fa fa-exclamation-triangle"></i> <?= Html::encode($apiError) ?>
                    <?php if ($activeConn && $activeConn->canManage($user)): ?>
                        <a href="<?= Url::to(['/drive/google/auth', 'id' => $activeConn->id]) ?>" data-pjax-prevent class="drv-gd-inline-link">Reconectar agora</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <header class="drv-hero">
                <div class="drv-hero-copy">
                    <span class="drv-eyebrow"><i class="fa fa-google"></i> Nuvem Externa · Google Drive</span>
                    <h1><?= $showSetup ? 'Conectar ao Google Drive' : Html::encode($currentFolderName) ?></h1>
                    <p>
                        <?php if ($showSetup): ?>
                            Conecte sua conta Google via OAuth2 para navegar, enviar arquivos e criar pastas e subpastas em qualquer nível.
                        <?php elseif ($activeConn): ?>
                            <?= Html::encode($activeConn->label) ?>
                            <?= $activeConn->google_email ? ' · ' . Html::encode($activeConn->google_email) : '' ?>
                            <?= $activeConn->scope === DriveGoogleConnection::SCOPE_TEAM ? ' · Compartilhado com a equipe' : ' · Conta pessoal' ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="drv-hero-actions">
                    <?php if ($isConnected && !$showSetup): ?>
                        <button type="button" class="btn btn-light"
                                data-gd-open-folder="1"
                                data-gd-parent-id="<?= Html::encode($currentFolderId) ?>"
                                data-gd-parent-name="<?= Html::encode($currentFolderName) ?>">
                            <i class="fa fa-folder-o"></i> <?= $currentFolderId !== $rootId && $currentFolderId !== 'root' ? 'Nova subpasta' : 'Nova pasta' ?>
                        </button>
                        <button type="button" class="btn btn-primary" data-gd-open-upload="1">
                            <i class="fa fa-upload"></i> Enviar arquivo
                        </button>
                        <a class="drv-hero-link" href="<?= Url::to(['/drive/google/index', 'conn' => $activeConn->id, 'setup' => 1]) ?>">
                            <i class="fa fa-cog"></i> Configurações
                        </a>
                    <?php elseif ($isConnected && $showSetup): ?>
                        <a class="btn btn-primary" href="<?= Url::to(['/drive/google/index', 'conn' => $activeConn->id]) ?>">
                            <i class="fa fa-folder-open-o"></i> Abrir arquivos
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <?php if ($showSetup || !$isConnected): ?>
                <section class="drv-gd-setup-grid">
                    <div class="drv-gd-card">
                        <h2><i class="fa fa-shield"></i> Conexão Google Drive (Somente Administradores)</h2>
                        <p class="drv-gd-hint">
                            Acesso restrito exclusivamente a administradores do sistema. As credenciais OAuth2 ficam protegidas no servidor e nunca são exibidas na interface.
                        </p>

                        <?php if ($hasCredentials): ?>
                            <div class="drv-gd-alert drv-gd-alert--success">
                                <i class="fa fa-lock"></i>
                                Credenciais OAuth2 configuradas com segurança (ocultas).
                                <?= $activeConn && $activeConn->google_email ? ' Conta vinculada: ' . Html::encode($activeConn->google_email) : ' Clique abaixo para autorizar sua conta Google.' ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= Url::to(['/drive/google/connect']) ?>" class="drv-gd-form" data-pjax="0">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <?php if ($activeConn && $activeConn->canManage($user)): ?>
                                <input type="hidden" name="conn_id" value="<?= (int)$activeConn->id ?>">
                            <?php endif; ?>

                            <div class="drv-gd-form-row">
                                <div class="drv-field">
                                    <label for="gd-label">Nome da conexão</label>
                                    <input type="text" id="gd-label" name="label" class="form-control"
                                           value="<?= Html::encode($activeConn ? $activeConn->label : 'Google Drive (Admin)') ?>"
                                           placeholder="Ex.: Google Drive Administrativo">
                                </div>
                                <div class="drv-field">
                                    <label for="gd-root-folder">ID da pasta raiz (opcional)</label>
                                    <input type="text" id="gd-root-folder" name="root_folder_id" class="form-control"
                                           value="<?= Html::encode($activeConn ? $activeConn->root_folder_id : 'root') ?>"
                                           placeholder="root (Meu Drive inteiro)">
                                </div>
                            </div>

                            <?php if ($hasCredentials): ?>
                                <details style="margin: 12px 0;">
                                    <summary style="cursor:pointer; font-size:13px; font-weight:600; color:#3d5aff;">
                                        Alterar credenciais OAuth manualmente (opcional)
                                    </summary>
                                    <div style="margin-top:10px;">
                                        <div class="drv-field">
                                            <label for="gd-client-id">Novo Google Client ID (deixe em branco para manter o atual)</label>
                                            <input type="text" id="gd-client-id" name="client_id" class="form-control"
                                                   value="" autocomplete="off" placeholder="Oculto por segurança">
                                        </div>
                                        <div class="drv-field">
                                            <label for="gd-client-secret">Novo Google Client Secret (deixe em branco para manter o atual)</label>
                                            <input type="password" id="gd-client-secret" name="client_secret" class="form-control"
                                                   autocomplete="new-password" readonly data-gd-unlock-secret="1"
                                                   placeholder="Oculto por segurança">
                                        </div>
                                    </div>
                                </details>
                            <?php else: ?>
                                <div class="drv-field">
                                    <label for="gd-client-id">Google Client ID *</label>
                                    <input type="text" id="gd-client-id" name="client_id" class="form-control" required
                                           value="" autocomplete="off"
                                           placeholder="1234567890-abcdefg.apps.googleusercontent.com">
                                </div>
                                <div class="drv-field">
                                    <label for="gd-client-secret">Google Client Secret *</label>
                                    <input type="password" id="gd-client-secret" name="client_secret" class="form-control"
                                           autocomplete="new-password" readonly data-gd-unlock-secret="1" required
                                           placeholder="GOCSPX-...">
                                </div>
                            <?php endif; ?>

                            <div class="drv-gd-form-actions">
                                <button type="submit" class="btn btn-primary drv-gd-connect-btn">
                                    <i class="fa fa-google"></i> <?= $hasCredentials ? 'Autorizar com Google' : 'Salvar e autorizar no Google' ?>
                                </button>
                                <?php if ($activeConn && $activeConn->canManage($user)): ?>
                                    <a href="<?= Url::to(['/drive/google/auth', 'id' => $activeConn->id]) ?>" data-pjax-prevent class="btn btn-light">
                                        <i class="fa fa-refresh"></i> Reautorizar conta
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>

                        <?php if ($activeConn && $activeConn->canManage($user)): ?>
                            <form method="post" action="<?= Url::to(['/drive/google/disconnect']) ?>" class="drv-gd-disconnect-form"
                                  onsubmit="return confirm('Remover esta conexão com o Google Drive? Os arquivos no Google não serão apagados.');">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <input type="hidden" name="conn_id" value="<?= (int)$activeConn->id ?>">
                                <button type="submit" class="btn btn-link drv-gd-danger-link">
                                    <i class="fa fa-unlink"></i> Desconectar e remover credenciais salvas
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="drv-gd-card drv-gd-guide">
                        <h2><i class="fa fa-list-ol"></i> Como obter as credenciais (2 minutos)</h2>
                        <ol class="drv-gd-steps">
                            <li>Acesse <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noopener">Google Cloud Console</a> e ative a <strong>Google Drive API</strong>.</li>
                            <li>Em <strong>Tela de permissão OAuth</strong>, escolha <em>Externo</em> (ou <em>Interno</em> no Google Workspace) e adicione seu e-mail em <em>Usuários de teste</em>.</li>
                            <li>Em <strong>Credenciais → Criar credenciais → ID do cliente OAuth → Aplicativo da Web</strong>, adicione exatamente esta <strong>URI de redirecionamento autorizada</strong>:</li>
                        </ol>

                        <div class="drv-gd-uri-box">
                            <code id="drv-gd-redirect-uri"><?= Html::encode($redirectUri) ?></code>
                            <button type="button" class="btn btn-light btn-sm" id="drv-gd-copy-uri">
                                <i class="fa fa-copy"></i> Copiar URI
                            </button>
                        </div>

                        <p class="drv-gd-hint" style="margin-top:12px;">
                            Depois, cole o <strong>Client ID</strong> e o <strong>Client Secret</strong> no formulário ao lado e clique em <strong>Salvar e autorizar no Google</strong>.
                        </p>
                    </div>
                </section>
            <?php else: ?>
                <!-- Breadcrumbs -->
                <nav class="drv-breadcrumbs" aria-label="Caminho no Google Drive">
                    <a href="<?= Url::to(['/drive/google/index', 'conn' => $activeConn->id, 'folder' => $rootId]) ?>">
                        <i class="fa fa-google"></i> Meu Google Drive
                    </a>
                    <?php foreach ($breadcrumbs as $bIdx => $crumb): ?>
                        <i class="fa fa-angle-right drv-crumb-sep"></i>
                        <?php if ($bIdx === count($breadcrumbs) - 1): ?>
                            <span class="is-current"><?= Html::encode($crumb['name']) ?></span>
                        <?php else: ?>
                            <a href="<?= Url::to(['/drive/google/index', 'conn' => $activeConn->id, 'folder' => $crumb['id']]) ?>">
                                <?= Html::encode($crumb['name']) ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>

                <!-- Search Toolbar -->
                <section class="drv-toolbar">
                    <form class="drv-search-form" method="get" action="<?= Url::to(['/drive/google/index']) ?>">
                        <input type="hidden" name="conn" value="<?= (int)$activeConn->id ?>">
                        <input type="hidden" name="folder" value="<?= Html::encode($currentFolderId) ?>">
                        <div class="drv-search-box">
                            <i class="fa fa-search"></i>
                            <input type="search" name="q" value="<?= Html::encode($q) ?>"
                                   placeholder="Buscar pastas ou arquivos no Google Drive..." aria-label="Buscar no Google Drive">
                            <?php if ($q !== ''): ?>
                                <a class="drv-search-clear" href="<?= Url::to(['/drive/google/index', 'conn' => $activeConn->id, 'folder' => $currentFolderId]) ?>">
                                    <i class="fa fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-light">Buscar</button>
                    </form>
                </section>

                <!-- Folders -->
                <?php if (!empty($folders)): ?>
                    <section class="drv-section">
                        <div class="drv-section-head">
                            <h2><i class="fa fa-folder-open-o"></i> Pastas</h2>
                            <span><?= count($folders) ?> <?= count($folders) === 1 ? 'pasta' : 'pastas' ?></span>
                        </div>
                        <div class="drv-folder-grid">
                            <?php foreach ($folders as $fld): ?>
                                <article class="drv-folder-card">
                                    <a class="drv-folder-main"
                                       href="<?= Url::to(['/drive/google/index', 'conn' => $activeConn->id, 'folder' => $fld['id']]) ?>">
                                        <span class="drv-folder-icon" style="--drv-folder-color: #3d5aff">
                                            <i class="fa fa-folder"></i>
                                        </span>
                                        <div class="drv-folder-copy">
                                            <strong title="<?= Html::encode($fld['name']) ?>"><?= Html::encode($fld['name']) ?></strong>
                                            <div class="drv-folder-meta">
                                                <span>Pasta Google Drive</span>
                                            </div>
                                        </div>
                                    </a>
                                    <div class="drv-folder-actions">
                                        <button type="button" class="drv-icon-btn"
                                                title="Criar subpasta dentro de &quot;<?= Html::encode($fld['name']) ?>&quot;"
                                                data-gd-open-folder="1"
                                                data-gd-parent-id="<?= Html::encode($fld['id']) ?>"
                                                data-gd-parent-name="<?= Html::encode($fld['name']) ?>">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                        <?php if (!empty($fld['webViewLink'])): ?>
                                            <a class="drv-icon-btn" href="<?= Html::encode($fld['webViewLink']) ?>" target="_blank" rel="noopener" title="Abrir no Google Drive">
                                                <i class="fa fa-external-link"></i>
                                            </a>
                                        <?php endif; ?>
                                        <form method="post" action="<?= Url::to(['/drive/google/delete']) ?>" class="drv-inline-form"
                                              onsubmit="return confirm('Mover a pasta para a lixeira do Google Drive?');">
                                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                            <input type="hidden" name="conn_id" value="<?= (int)$activeConn->id ?>">
                                            <input type="hidden" name="file_id" value="<?= Html::encode($fld['id']) ?>">
                                            <input type="hidden" name="return_folder" value="<?= Html::encode($currentFolderId) ?>">
                                            <button type="submit" class="drv-icon-btn drv-icon-btn--danger" title="Mover para lixeira">
                                                <i class="fa fa-trash-o"></i>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Files -->
                <section class="drv-section">
                    <div class="drv-section-head">
                        <h2><i class="fa fa-files-o"></i> Arquivos</h2>
                        <span><?= count($files) ?> <?= count($files) === 1 ? 'arquivo' : 'arquivos' ?></span>
                    </div>

                    <?php if (empty($files) && empty($folders)): ?>
                        <div class="drv-empty">
                            <span class="drv-empty-icon"><i class="fa fa-folder-open-o"></i></span>
                            <h3>Esta pasta está vazia</h3>
                            <p>Crie uma subpasta ou envie arquivos diretamente para o seu Google Drive.</p>
                            <div class="drv-empty-actions">
                                <button type="button" class="btn btn-light"
                                        data-gd-open-folder="1"
                                        data-gd-parent-id="<?= Html::encode($currentFolderId) ?>"
                                        data-gd-parent-name="<?= Html::encode($currentFolderName) ?>">
                                    <i class="fa fa-folder-o"></i> Nova subpasta
                                </button>
                                <button type="button" class="btn btn-primary" data-gd-open-upload="1">
                                    <i class="fa fa-cloud-upload"></i> Enviar arquivo
                                </button>
                            </div>
                        </div>
                    <?php elseif (!empty($files)): ?>
                        <div class="drv-gd-file-list">
                            <?php foreach ($files as $f): ?>
                                <div class="drv-gd-file-row">
                                    <div class="drv-gd-file-main">
                                        <span class="drv-gd-file-ico"><i class="fa fa-file-o"></i></span>
                                        <div class="drv-gd-file-info">
                                            <strong><?= Html::encode($f['name']) ?></strong>
                                            <span>
                                                <?= Html::encode(GoogleDriveClient::formatBytes((int)($f['size'] ?? 0))) ?>
                                                <?php if (!empty($f['modifiedTime'])): ?>
                                                    · <?= Html::encode(date('d/m/Y H:i', strtotime((string)$f['modifiedTime']))) ?>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="drv-gd-file-actions">
                                        <a class="btn btn-light btn-sm" href="<?= Url::to(['/drive/google/download', 'conn' => $activeConn->id, 'id' => $f['id']]) ?>">
                                            <i class="fa fa-download"></i> Baixar
                                        </a>
                                        <?php if (!empty($f['webViewLink'])): ?>
                                            <a class="btn btn-light btn-sm" href="<?= Html::encode($f['webViewLink']) ?>" target="_blank" rel="noopener">
                                                <i class="fa fa-external-link"></i> Abrir
                                            </a>
                                        <?php endif; ?>
                                        <form method="post" action="<?= Url::to(['/drive/google/delete']) ?>" class="drv-inline-form"
                                              onsubmit="return confirm('Mover este arquivo para a lixeira do Google Drive?');">
                                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                            <input type="hidden" name="conn_id" value="<?= (int)$activeConn->id ?>">
                                            <input type="hidden" name="file_id" value="<?= Html::encode($f['id']) ?>">
                                            <input type="hidden" name="return_folder" value="<?= Html::encode($currentFolderId) ?>">
                                            <button type="submit" class="drv-icon-btn drv-icon-btn--danger" title="Mover para lixeira">
                                                <i class="fa fa-trash-o"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>
    </div>

    <?php if ($isConnected): ?>
        <!-- Modal: Nova Pasta / Subpasta no Google Drive -->
        <div class="drv-modal" id="gd-modal-folder" aria-hidden="true">
            <div class="drv-modal-backdrop" data-gd-close-modal="1"></div>
            <div class="drv-modal-dialog drv-modal-dialog--sm" role="dialog" aria-modal="true">
                <form method="post" action="<?= Url::to(['/drive/google/folder-create']) ?>">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <input type="hidden" name="conn_id" value="<?= (int)$activeConn->id ?>">
                    <input type="hidden" name="parent_id" id="gd-folder-parent-id" value="<?= Html::encode($currentFolderId) ?>">
                    <input type="hidden" name="return_folder" value="<?= Html::encode($currentFolderId) ?>">

                    <header class="drv-modal-head">
                        <h2 id="gd-folder-modal-title"><i class="fa fa-folder-o"></i> Nova pasta no Google Drive</h2>
                        <button type="button" class="drv-modal-close" data-gd-close-modal="1"><i class="fa fa-times"></i></button>
                    </header>
                    <div class="drv-modal-body">
                        <div class="drv-field">
                            <label>Destino</label>
                            <div class="drv-gd-dest-pill" id="gd-folder-dest-label">
                                <i class="fa fa-folder-open-o"></i> <span><?= Html::encode($currentFolderName) ?></span>
                            </div>
                        </div>
                        <div class="drv-field">
                            <label for="gd-new-folder-name">Nome da pasta / subpasta *</label>
                            <input type="text" id="gd-new-folder-name" name="name" class="form-control" required maxlength="180"
                                   placeholder="Ex.: Contratos 2026, Módulo 1...">
                        </div>
                    </div>
                    <footer class="drv-modal-foot">
                        <button type="button" class="btn btn-light" data-gd-close-modal="1">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Criar no Google Drive</button>
                    </footer>
                </form>
            </div>
        </div>

        <!-- Modal: Upload para Google Drive -->
        <div class="drv-modal" id="gd-modal-upload" aria-hidden="true">
            <div class="drv-modal-backdrop" data-gd-close-modal="1"></div>
            <div class="drv-modal-dialog drv-modal-dialog--sm" role="dialog" aria-modal="true">
                <form method="post" action="<?= Url::to(['/drive/google/upload']) ?>" enctype="multipart/form-data">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <input type="hidden" name="conn_id" value="<?= (int)$activeConn->id ?>">
                    <input type="hidden" name="parent_id" value="<?= Html::encode($currentFolderId) ?>">

                    <header class="drv-modal-head">
                        <h2><i class="fa fa-cloud-upload"></i> Enviar arquivo ao Google Drive</h2>
                        <button type="button" class="drv-modal-close" data-gd-close-modal="1"><i class="fa fa-times"></i></button>
                    </header>
                    <div class="drv-modal-body">
                        <div class="drv-field">
                            <label>Pasta de destino</label>
                            <div class="drv-gd-dest-pill">
                                <i class="fa fa-folder-open-o"></i> <span><?= Html::encode($currentFolderName) ?></span>
                            </div>
                        </div>
                        <div class="drv-field">
                            <label for="gd-upload-file">Selecione o arquivo *</label>
                            <input type="file" id="gd-upload-file" name="file" class="form-control" required>
                        </div>
                    </div>
                    <footer class="drv-modal-foot">
                        <button type="button" class="btn btn-light" data-gd-close-modal="1">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-upload"></i> Enviar agora</button>
                    </footer>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$js = <<<'JS'
(function () {
    var root = document.getElementById('drv-gd-root');
    if (!root || root.dataset.gdBound === '1') return;
    root.dataset.gdBound = '1';

    function openGdModal(id) {
        var m = document.getElementById(id);
        if (!m) return;
        m.classList.add('is-open');
        m.setAttribute('aria-hidden', 'false');
        document.body.classList.add('drv-modal-open');
    }
    function closeGdModals() {
        root.querySelectorAll('.drv-modal.is-open').forEach(function (m) {
            m.classList.remove('is-open');
            m.setAttribute('aria-hidden', 'true');
        });
        document.body.classList.remove('drv-modal-open');
    }

    // Unlock secret input on user interaction to prevent browser autofill overwrite
    root.querySelectorAll('[data-gd-unlock-secret]').forEach(function (inp) {
        ['focus', 'pointerdown'].forEach(function (ev) {
            inp.addEventListener(ev, function () { inp.removeAttribute('readonly'); }, { once: true });
        });
    });

    // Copy Redirect URI
    var copyBtn = document.getElementById('drv-gd-copy-uri');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var codeEl = document.getElementById('drv-gd-redirect-uri');
            var text = codeEl ? codeEl.textContent.trim() : '';
            if (!text) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    copyBtn.innerHTML = '<i class="fa fa-check"></i> Copiado!';
                    setTimeout(function () { copyBtn.innerHTML = '<i class="fa fa-copy"></i> Copiar URI'; }, 2000);
                });
            }
        });
    }

    root.addEventListener('click', function (evt) {
        if (evt.target.closest('[data-gd-close-modal]')) {
            closeGdModals();
            return;
        }
        var fBtn = evt.target.closest('[data-gd-open-folder]');
        if (fBtn) {
            var pId = fBtn.getAttribute('data-gd-parent-id') || 'root';
            var pName = fBtn.getAttribute('data-gd-parent-name') || 'Meu Google Drive';
            var pInput = document.getElementById('gd-folder-parent-id');
            var destSpan = document.querySelector('#gd-folder-dest-label span');
            var titleEl = document.getElementById('gd-folder-modal-title');
            var nameInp = document.getElementById('gd-new-folder-name');
            if (pInput) pInput.value = pId;
            if (destSpan) destSpan.textContent = pName;
            if (titleEl) titleEl.innerHTML = '<i class="fa fa-folder-o"></i> Nova subpasta';
            if (nameInp) nameInp.value = '';
            openGdModal('gd-modal-folder');
            setTimeout(function () { if (nameInp) nameInp.focus(); }, 60);
            return;
        }
        if (evt.target.closest('[data-gd-open-upload]')) {
            openGdModal('gd-modal-upload');
            return;
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeGdModals();
    });
})();
JS;
$this->registerJs($js);
?>
