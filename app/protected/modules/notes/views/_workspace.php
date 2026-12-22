<?php

use humhub\modules\drive\widgets\DrivePickerModal;
use humhub\modules\notes\models\NoteEntry;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/**
 * @var \humhub\modules\ui\view\components\View $this
 * @var \humhub\modules\space\models\Space|null $space
 * @var \humhub\modules\notes\models\NoteEntry[] $notes
 * @var \humhub\modules\notes\models\NoteEntry|null $activeNote
 * @var \humhub\modules\space\models\Space[] $spaces
 * @var \humhub\modules\user\models\User[] $shareUsers
 * @var int $sharedCount
 * @var string[] $folders
 * @var string $scope
 * @var string $folder
 * @var string $search
 * @var string $indexUrl
 * @var string $saveUrl
 * @var string $deleteBaseUrl
 * @var string $pinBaseUrl
 * @var string $downloadBaseUrl
 * @var string $shareListUrl
 * @var string $shareAddUrl
 * @var string $shareRemoveUrl
 */

$user = Yii::$app->user->identity;
$csrfToken = Yii::$app->request->getCsrfToken();
$isSpaceMode = ($space !== null);

$notesMap = [];
foreach ($notes as $n) {
    $notesMap[(int)$n->id] = $n->toJsonPayload($user);
}
$activeId = $activeNote ? (int)$activeNote->id : 0;
$activePayload = $activeNote ? $notesMap[$activeId] : null;
$hasDrive = Yii::$app->hasModule('drive') && class_exists(DrivePickerModal::class);
?>

<div class="notes-app<?= $isSpaceMode ? ' notes-app--space' : '' ?>" id="notes-workspace">
    <!-- Top Header -->
    <header class="notes-header">
        <div class="notes-header-left">
            <div class="notes-brand-icon" aria-hidden="true">
                <i class="fa fa-sticky-note-o"></i>
            </div>
            <div>
                <h1>
                    <?= $isSpaceMode ? ('Notas · ' . Html::encode($space->name)) : 'Bloco de Notas' ?>
                </h1>
                <p>
                    <?= $isSpaceMode
                        ? 'Notas colaborativas compartilhadas com todos os membros deste Espaço.'
                        : 'Escreva e organize suas notas pessoais ou dos seus Espaços de forma simples e visual.' ?>
                </p>
            </div>
        </div>
        <div class="notes-header-actions">
            <?php if ($isSpaceMode): ?>
                <a class="btn btn-default" href="<?= \yii\helpers\Url::to(['/notes/default/index']) ?>">
                    <i class="fa fa-th-large"></i> Todas as Notas
                </a>
            <?php endif; ?>
            <div class="notes-tpl-wrap">
                <button type="button" class="btn btn-default" id="notes-tpl-btn" title="Criar a partir de um modelo pronto">
                    <i class="fa fa-magic"></i> Modelos
                </button>
                <div class="notes-tpl-menu" id="notes-tpl-menu" hidden>
                    <button type="button" data-note-tpl="meeting"><i class="fa fa-users"></i> <span><strong>Ata de Reunião</strong><small>Pauta, decisões e próximos passos</small></span></button>
                    <button type="button" data-note-tpl="checklist"><i class="fa fa-check-square-o"></i> <span><strong>Checklist de Entrega</strong><small>Lista de verificação pronta</small></span></button>
                    <button type="button" data-note-tpl="weekly"><i class="fa fa-calendar-check-o"></i> <span><strong>Planejamento Semanal</strong><small>Metas e prioridades da semana</small></span></button>
                    <button type="button" data-note-tpl="client"><i class="fa fa-address-book"></i> <span><strong>Resumo de Cliente</strong><small>Contexto, dores e próximos contatos</small></span></button>
                </div>
            </div>
            <button type="button" class="btn btn-primary notes-btn-new" id="notes-new-btn">
                <i class="fa fa-plus"></i> Nova Nota
            </button>
        </div>
    </header>

    <!-- Main 2-column Workspace -->
    <div class="notes-body">
        <!-- Sidebar: Search, Filters & Note List -->
        <aside class="notes-sidebar">
            <form method="get" action="<?= Html::encode($indexUrl) ?>" class="notes-search-box">
                <?php if (!$isSpaceMode && $scope !== 'all'): ?>
                    <input type="hidden" name="scope" value="<?= Html::encode($scope) ?>">
                <?php endif; ?>
                <?php if ($folder !== ''): ?>
                    <input type="hidden" name="folder" value="<?= Html::encode($folder) ?>">
                <?php endif; ?>
                <i class="fa fa-search"></i>
                <input type="search" name="q" value="<?= Html::encode($search) ?>" placeholder="Buscar notas, #tags ou conteúdo..." aria-label="Buscar notas">
            </form>

            <?php if (!$isSpaceMode): ?>
                <div class="notes-scope-pills" aria-label="Filtrar por origem">
                    <a class="notes-pill<?= $scope === 'all' ? ' is-active' : '' ?>" href="<?= Html::encode($indexUrl . '?scope=all') ?>">Todas</a>
                    <a class="notes-pill<?= $scope === 'personal' ? ' is-active' : '' ?>" href="<?= Html::encode($indexUrl . '?scope=personal') ?>"><i class="fa fa-user"></i> Pessoais</a>
                    <a class="notes-pill<?= $scope === 'shared' ? ' is-active' : '' ?>" href="<?= Html::encode($indexUrl . '?scope=shared') ?>">
                        <i class="fa fa-share-alt"></i> Compartilhadas<?= !empty($sharedCount) ? ' (' . (int)$sharedCount . ')' : '' ?>
                    </a>
                    <?php foreach ($spaces as $sp): ?>
                        <?php $spKey = 'space:' . (int)$sp->id; ?>
                        <a class="notes-pill<?= $scope === $spKey ? ' is-active' : '' ?>" href="<?= Html::encode($indexUrl . '?scope=' . urlencode($spKey)) ?>">
                            <i class="fa fa-cubes"></i> <?= Html::encode($sp->name) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($folders)): ?>
                <div class="notes-folder-row">
                    <a class="notes-folder-chip<?= $folder === '' ? ' is-active' : '' ?>" href="<?= Html::encode($indexUrl . (!$isSpaceMode ? '?scope=' . urlencode($scope) : '')) ?>">Todas pastas</a>
                    <?php foreach ($folders as $f): ?>
                        <?php
                        $fParams = [];
                        if (!$isSpaceMode) {
                            $fParams['scope'] = $scope;
                        }
                        $fParams['folder'] = $f;
                        $fHref = $indexUrl . (str_contains($indexUrl, '?') ? '&' : '?') . http_build_query($fParams);
                        ?>
                        <a class="notes-folder-chip<?= $folder === $f ? ' is-active' : '' ?>" href="<?= Html::encode($fHref) ?>">
                            <i class="fa fa-folder-o"></i> <?= Html::encode($f) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="notes-list" id="notes-list">
                <?php if (empty($notes)): ?>
                    <div class="notes-list-empty" id="notes-list-empty">
                        <i class="fa fa-file-text-o"></i>
                        <p>Nenhuma nota encontrada.</p>
                        <button type="button" class="btn btn-primary btn-sm" id="notes-empty-new-btn">
                            <i class="fa fa-plus"></i> Criar primeira nota
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($notes as $n): ?>
                        <button type="button"
                                class="notes-list-item notes-color-<?= Html::encode($n->color) ?><?= (int)$n->id === $activeId ? ' is-selected' : '' ?>"
                                data-note-id="<?= (int)$n->id ?>">
                            <div class="notes-list-item-top">
                                <span class="notes-item-title">
                                    <?php if ($n->is_pinned): ?><i class="fa fa-thumb-tack notes-pin-icon" title="Fixada"></i><?php endif; ?>
                                    <?= Html::encode($n->title) ?>
                                </span>
                                <span class="notes-item-date"><?= Html::encode(date('d/m', (int)$n->updated_at)) ?></span>
                            </div>
                            <p class="notes-item-excerpt"><?= Html::encode($n->getExcerpt(90)) ?></p>
                            <div class="notes-item-meta">
                                <span class="notes-item-folder"><i class="fa fa-folder-o"></i> <?= Html::encode($n->folder) ?></span>
                                <?php if (!$isSpaceMode && $n->space): ?>
                                    <span class="notes-item-space"><i class="fa fa-cubes"></i> <?= Html::encode($n->space->name) ?></span>
                                <?php elseif ((int)$n->owner_id !== (int)$user->id): ?>
                                    <span class="notes-item-shared"><i class="fa fa-share-alt"></i> Compartilhada</span>
                                <?php endif; ?>
                            </div>
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Right Pane: Clean Single-Surface Visual Notepad (saves to .md automatically) -->
        <section class="notes-editor-pane">
            <div class="notes-editor-top">
                <input type="text"
                       id="note-title"
                       class="notes-title-input"
                       value="<?= Html::encode($activePayload['title'] ?? '') ?>"
                       placeholder="Título da nota..."
                       maxlength="190">

                <div class="notes-editor-actions">
                    <span class="notes-save-status" id="notes-save-status">Pronto</span>
                    <button type="button" class="btn btn-default btn-sm" id="note-focus-btn" title="Modo foco (expandir folha)">
                        <i class="fa fa-expand"></i>
                    </button>
                    <button type="button" class="btn btn-default btn-sm" id="note-print-btn" title="Imprimir ou Salvar em PDF">
                        <i class="fa fa-print"></i> PDF
                    </button>
                    <button type="button" class="btn btn-default btn-sm" id="note-share-btn" title="Compartilhar nota">
                        <i class="fa fa-share-alt"></i> Compartilhar
                    </button>
                    <button type="button" class="btn btn-default btn-sm" id="note-pin-btn" title="Fixar no topo"<?= $activeId ? '' : ' disabled' ?>>
                        <i class="fa fa-thumb-tack"></i>
                    </button>
                    <a class="btn btn-default btn-sm" id="note-download-btn"
                       href="<?= $activeId ? Html::encode(str_replace('0', (string)$activeId, $downloadBaseUrl)) : '#' ?>"
                       data-pjax-prevent
                       title="Baixar arquivo .md"<?= $activeId ? '' : ' style="pointer-events:none;opacity:.45"' ?>>
                        <i class="fa fa-download"></i> .md
                    </a>
                    <button type="button" class="btn btn-default btn-sm notes-btn-danger" id="note-delete-btn" title="Excluir nota"<?= ($activePayload && !empty($activePayload['can_delete'])) ? '' : ' hidden' ?>>
                        <i class="fa fa-trash-o"></i>
                    </button>
                    <button type="button" class="btn btn-primary btn-sm notes-btn-save" id="note-save-btn">
                        <i class="fa fa-check"></i> Salvar
                    </button>
                </div>
            </div>

            <!-- Metadata bar: Folder, Tags, Space, Colors -->
            <div class="notes-meta-bar">
                <div class="notes-meta-field">
                    <i class="fa fa-folder-o"></i>
                    <input type="text" id="note-folder" value="<?= Html::encode($activePayload['folder'] ?? 'Geral') ?>" placeholder="Pasta (ex.: Reuniões)" maxlength="80">
                </div>
                <div class="notes-meta-field notes-meta-field--grow">
                    <i class="fa fa-tags"></i>
                    <input type="text" id="note-tags" value="<?= Html::encode($activePayload['tags'] ?? '') ?>" placeholder="Tags separadas por vírgula (ex.: produto, sprint)">
                </div>
                <?php if (!$isSpaceMode): ?>
                    <div class="notes-meta-field">
                        <i class="fa fa-cubes"></i>
                        <select id="note-space-id" aria-label="Espaço da nota">
                            <option value="0">Nota Pessoal</option>
                            <?php foreach ($spaces as $sp): ?>
                                <option value="<?= (int)$sp->id ?>"<?= ((int)($activePayload['space_id'] ?? 0) === (int)$sp->id) ? ' selected' : '' ?>>
                                    Espaço: <?= Html::encode($sp->name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" id="note-space-id" value="<?= (int)$space->id ?>">
                <?php endif; ?>

                <div class="notes-color-picker" id="note-color-picker" aria-label="Cor da nota">
                    <?php foreach (NoteEntry::COLORS as $c): ?>
                        <button type="button"
                                class="notes-color-dot notes-dot-<?= Html::encode($c) ?><?= ($activePayload['color'] ?? 'blue') === $c ? ' is-active' : '' ?>"
                                data-color="<?= Html::encode($c) ?>"
                                title="Cor <?= Html::encode($c) ?>"></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Clean Visual Formatting Toolbar (Nextcloud Text style) -->
            <div class="notes-toolbar notes-toolbar--clean" id="notes-toolbar">
                <div class="notes-md-buttons">
                    <button type="button" data-cmd="undo" title="Desfazer (Ctrl+Z)"><i class="fa fa-undo"></i></button>
                    <button type="button" data-cmd="redo" title="Refazer (Ctrl+Y)"><i class="fa fa-repeat"></i></button>
                    <span class="notes-tb-sep"></span>
                    <button type="button" data-cmd="h1" title="Título grande">H1</button>
                    <button type="button" data-cmd="h2" title="Subtítulo">H2</button>
                    <button type="button" data-cmd="h3" title="Seção">H3</button>
                    <button type="button" data-cmd="p" title="Texto normal">Tt</button>
                    <span class="notes-tb-sep"></span>
                    <button type="button" data-cmd="bold" title="Negrito (Ctrl+B)"><i class="fa fa-bold"></i></button>
                    <button type="button" data-cmd="italic" title="Itálico (Ctrl+I)"><i class="fa fa-italic"></i></button>
                    <button type="button" data-cmd="underline" title="Sublinhado (Ctrl+U)"><i class="fa fa-underline"></i></button>
                    <button type="button" data-cmd="strike" title="Tachado"><i class="fa fa-strikethrough"></i></button>
                    <span class="notes-tb-sep"></span>
                    <button type="button" data-cmd="ul" title="Lista com marcadores"><i class="fa fa-list-ul"></i></button>
                    <button type="button" data-cmd="ol" title="Lista numerada"><i class="fa fa-list-ol"></i></button>
                    <button type="button" data-cmd="check" title="Checklist de tarefas"><i class="fa fa-check-square-o"></i></button>
                    <span class="notes-tb-sep"></span>
                    <button type="button" data-cmd="quote" title="Citação"><i class="fa fa-quote-left"></i></button>
                    <button type="button" data-cmd="table" title="Inserir tabela"><i class="fa fa-table"></i></button>
                    <button type="button" data-cmd="link" title="Inserir link"><i class="fa fa-link"></i></button>
                    <?php if ($hasDrive): ?>
                        <button type="button"
                                class="notes-drive-insert-btn"
                                data-drv-picker-trigger="1"
                                data-drv-picker-usage="all"
                                data-drv-picker-type="all"
                                data-drv-picker-target="#note-drive-picked-url"
                                data-drv-picker-title="Inserir imagem ou arquivo do Drive"
                                title="Inserir imagem ou arquivo do Drive">
                            <i class="fa fa-paperclip"></i> Drive
                        </button>
                        <input type="hidden" id="note-drive-picked-url" value="">
                    <?php endif; ?>
                    <button type="button" data-cmd="codeblock" title="Bloco de código"><i class="fa fa-code"></i></button>
                    <button type="button" data-cmd="hr" title="Linha divisória">—</button>
                </div>
            </div>

            <!-- Single Clean Visual Editor Surface -->
            <div class="notes-canvas-wrap">
                <div id="note-editor"
                     class="notes-wysiwyg"
                     contenteditable="true"
                     spellcheck="true"
                     data-placeholder="Comece a escrever ou digite '/' para adicionar..."></div>

                <!-- Slash Command Popover -->
                <div class="notes-slash-menu" id="notes-slash-menu" hidden role="menu">
                    <div class="notes-slash-head">Inserir bloco</div>
                    <button type="button" data-slash="h1"><i class="fa fa-header"></i> <span><strong>Título 1</strong><small>Cabeçalho principal</small></span></button>
                    <button type="button" data-slash="h2"><i class="fa fa-header"></i> <span><strong>Título 2</strong><small>Subtítulo de seção</small></span></button>
                    <button type="button" data-slash="ul"><i class="fa fa-list-ul"></i> <span><strong>Lista</strong><small>Lista com marcadores</small></span></button>
                    <button type="button" data-slash="ol"><i class="fa fa-list-ol"></i> <span><strong>Lista numerada</strong><small>Passos em ordem</small></span></button>
                    <button type="button" data-slash="check"><i class="fa fa-check-square-o"></i> <span><strong>Checklist</strong><small>Itens marcáveis</small></span></button>
                    <button type="button" data-slash="quote"><i class="fa fa-quote-left"></i> <span><strong>Citação</strong><small>Bloco em destaque</small></span></button>
                    <button type="button" data-slash="table"><i class="fa fa-table"></i> <span><strong>Tabela</strong><small>Tabela 2x2 editável</small></span></button>
                    <button type="button" data-slash="codeblock"><i class="fa fa-code"></i> <span><strong>Bloco de código</strong><small>Texto monoespaçado</small></span></button>
                    <button type="button" data-slash="hr"><i class="fa fa-minus"></i> <span><strong>Divisor</strong><small>Linha horizontal</small></span></button>
                </div>
            </div>

            <footer class="notes-editor-footer">
                <span id="notes-stats">0 palavras · 0 caracteres</span>
                <span>Dica: digite <code>/</code> para inserir blocos ou pressione <code>Ctrl+S</code> / <code>Cmd+S</code> para salvar</span>
            </footer>
        </section>
    </div>

    <!-- Share Note Modal (solid Light & Dark surface) -->
    <div class="notes-modal-backdrop" id="notes-share-modal" hidden role="dialog" aria-modal="true" aria-labelledby="notes-share-modal-title">
        <div class="notes-modal-card">
            <div class="notes-modal-head">
                <h2 id="notes-share-modal-title"><i class="fa fa-share-alt"></i> Compartilhar Nota</h2>
                <button type="button" class="notes-modal-close" id="notes-share-close" aria-label="Fechar">&times;</button>
            </div>
            <div class="notes-modal-body">
                <p class="notes-modal-subtitle">Nota: <strong id="notes-share-note-name"></strong></p>

                <form id="notes-share-form" class="notes-share-form">
                    <div class="notes-modal-field">
                        <label for="notes-share-target">Compartilhar com</label>
                        <select id="notes-share-target" name="target" class="form-control">
                            <option value="team">👥 Toda a equipe</option>
                            <?php if (!empty($spaces)): ?>
                                <optgroup label="Espaços">
                                    <?php foreach ($spaces as $sp): ?>
                                        <option value="space:<?= (int)$sp->id ?>">Espaço: <?= Html::encode($sp->name) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($shareUsers)): ?>
                                <optgroup label="Colegas">
                                    <?php foreach ($shareUsers as $su): ?>
                                        <option value="user:<?= (int)$su->id ?>"><?= Html::encode($su->displayName) ?> (@<?= Html::encode($su->username) ?>)</option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="notes-modal-field">
                        <label for="notes-share-perm">Permissão</label>
                        <select id="notes-share-perm" name="permission" class="form-control">
                            <option value="view">Somente leitura (ver e baixar .md)</option>
                            <option value="edit">Leitura e edição colaborativa</option>
                        </select>
                    </div>

                    <div class="notes-share-feedback" id="notes-share-feedback" hidden></div>

                    <div class="notes-modal-actions">
                        <button type="button" class="btn btn-default" id="notes-share-cancel">Fechar</button>
                        <button type="submit" class="btn btn-primary" id="notes-share-submit">
                            <i class="fa fa-check"></i> Salvar compartilhamento
                        </button>
                    </div>
                </form>

                <div class="notes-share-list-wrap">
                    <h3>Quem já tem acesso</h3>
                    <div id="notes-share-list" class="notes-share-list">
                        <p class="notes-muted-sm">Carregando...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?= $hasDrive ? DrivePickerModal::widget() : '' ?>
</div>

<?php
$jsConfig = Json::encode([
    'csrf' => $csrfToken,
    'isSpaceMode' => $isSpaceMode,
    'fixedSpaceId' => $isSpaceMode ? (int)$space->id : 0,
    'activeId' => $activeId,
    'notes' => (object)$notesMap,
    'saveUrl' => $saveUrl,
    'deleteBaseUrl' => $deleteBaseUrl,
    'pinBaseUrl' => $pinBaseUrl,
    'downloadBaseUrl' => $downloadBaseUrl,
    'shareListUrl' => $shareListUrl,
    'shareAddUrl' => $shareAddUrl,
    'shareRemoveUrl' => $shareRemoveUrl,
]);

$js = "(function() {\n    var cfg = " . $jsConfig . ";\n" . <<<'JS'
    var notes = cfg.notes || {};
    var currentId = cfg.activeId || 0;
    var currentColor = (currentId && notes[currentId]) ? (notes[currentId].color || 'blue') : 'blue';

    var titleEl = document.getElementById('note-title');
    var folderEl = document.getElementById('note-folder');
    var tagsEl = document.getElementById('note-tags');
    var spaceEl = document.getElementById('note-space-id');
    var editorEl = document.getElementById('note-editor');
    var toolbarEl = document.getElementById('notes-toolbar');
    var slashMenu = document.getElementById('notes-slash-menu');
    var statsEl = document.getElementById('notes-stats');
    var statusEl = document.getElementById('notes-save-status');
    var shareBtn = document.getElementById('note-share-btn');
    var focusBtn = document.getElementById('note-focus-btn');
    var printBtn = document.getElementById('note-print-btn');
    var tplBtn = document.getElementById('notes-tpl-btn');
    var tplMenu = document.getElementById('notes-tpl-menu');
    var drivePickedInput = document.getElementById('note-drive-picked-url');
    var workspaceEl = document.getElementById('notes-workspace');
    var autosaveTimer = null;
    var isSavingNow = false;

    function scheduleAutosave() {
        if (editorEl.contentEditable !== 'true') return;
        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(function() {
            var hasContent = (titleEl.value || '').trim() !== '' || (editorEl.innerText || '').trim() !== '';
            if (hasContent && !isSavingNow) {
                saveNote(null, true);
            }
        }, 2000);
    }
    var pinBtn = document.getElementById('note-pin-btn');
    var dlBtn = document.getElementById('note-download-btn');
    var delBtn = document.getElementById('note-delete-btn');
    var saveBtn = document.getElementById('note-save-btn');
    var listEl = document.getElementById('notes-list');

    var shareModal = document.getElementById('notes-share-modal');
    var shareNoteName = document.getElementById('notes-share-note-name');
    var shareForm = document.getElementById('notes-share-form');
    var shareFeedback = document.getElementById('notes-share-feedback');
    var shareListEl = document.getElementById('notes-share-list');

    if (!editorEl) return;

    function urlWithId(template, id) {
        return template.replace(/([=\/])0($|[&#?])/, '$1' + String(id) + '$2');
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // -----------------------------------------------------------------
    // Markdown -> Visual HTML (for loading saved .md notes into editor)
    // -----------------------------------------------------------------
    function renderInline(line) {
        var s = escapeHtml(line);
        s = s.replace(/!\[([^\]]*)\]\(([^\s)]+)\)/g, '<img src="$2" alt="$1" class="notes-embedded-img">');
        s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
        s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        s = s.replace(/__([^_]+)__/g, '<u>$1</u>');
        s = s.replace(/~~([^~]+)~~/g, '<del>$1</del>');
        s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
        return s;
    }

    function markdownToHtml(md) {
        var text = String(md || '').replace(/\r\n/g, '\n');
        if (!text.trim()) return '';

        var codeBlocks = [];
        text = text.replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, function(_, lang, code) {
            var idx = codeBlocks.length;
            codeBlocks.push('<pre class="notes-code-block"><code>' + escapeHtml(code.replace(/\n$/, '')) + '</code></pre>');
            return '@@CODEBLOCK_' + idx + '@@';
        });

        var lines = text.split('\n');
        var out = [];
        var inUl = false;
        var inOl = false;
        var inCheck = false;
        var inTable = false;

        function closeBlocks() {
            if (inUl) { out.push('</ul>'); inUl = false; }
            if (inOl) { out.push('</ol>'); inOl = false; }
            if (inCheck) { out.push('</ul>'); inCheck = false; }
            if (inTable) { out.push('</tbody></table>'); inTable = false; }
        }

        for (var i = 0; i < lines.length; i++) {
            var raw = lines[i];
            var trim = raw.trim();

            if (/^@@CODEBLOCK_(\d+)@@$/.test(trim)) {
                closeBlocks();
                var bi = parseInt(trim.match(/\d+/)[0], 10);
                out.push(codeBlocks[bi] || '');
                continue;
            }
            if (trim === '') {
                closeBlocks();
                continue;
            }
            if (/^---+$/.test(trim) || /^\*\*\*+$/.test(trim)) {
                closeBlocks();
                out.push('<hr>');
                continue;
            }

            if (trim.indexOf('|') !== -1 && i + 1 < lines.length && /^\|?[\s:-]+\|[\s|:-]+$/.test(lines[i + 1].trim())) {
                closeBlocks();
                var headers = trim.replace(/^\||\|$/g, '').split('|').map(function(c) { return '<th>' + renderInline(c.trim()) + '</th>'; }).join('');
                out.push('<table class="notes-md-table"><thead><tr>' + headers + '</tr></thead><tbody>');
                inTable = true;
                i++;
                continue;
            }
            if (inTable) {
                if (trim.indexOf('|') !== -1) {
                    var cols = trim.replace(/^\||\|$/g, '').split('|').map(function(c) { return '<td>' + renderInline(c.trim()) + '</td>'; }).join('');
                    out.push('<tr>' + cols + '</tr>');
                    continue;
                } else {
                    out.push('</tbody></table>');
                    inTable = false;
                }
            }

            var hm = raw.match(/^(#{1,6})\s+(.+)$/);
            if (hm) {
                closeBlocks();
                var lvl = hm[1].length;
                out.push('<h' + lvl + '>' + renderInline(hm[2]) + '</h' + lvl + '>');
                continue;
            }

            if (/^>\s?/.test(raw)) {
                closeBlocks();
                out.push('<blockquote>' + renderInline(raw.replace(/^>\s?/, '')) + '</blockquote>');
                continue;
            }

            var chk = raw.match(/^\s*[-*]\s+\[( |x|X)\]\s+(.*)$/);
            if (chk) {
                if (inUl || inOl || inTable) closeBlocks();
                if (!inCheck) { out.push('<ul class="notes-checklist">'); inCheck = true; }
                var checked = chk[1].toLowerCase() === 'x';
                out.push('<li class="' + (checked ? 'is-checked' : '') + '"><input type="checkbox" class="notes-chk-input"' + (checked ? ' checked' : '') + '><span class="notes-chk-text">' + renderInline(chk[2]) + '</span></li>');
                continue;
            }

            var ulm = raw.match(/^\s*[-*+]\s+(.+)$/);
            if (ulm) {
                if (inOl || inCheck || inTable) closeBlocks();
                if (!inUl) { out.push('<ul>'); inUl = true; }
                out.push('<li>' + renderInline(ulm[1]) + '</li>');
                continue;
            }

            var olm = raw.match(/^\s*\d+\.\s+(.+)$/);
            if (olm) {
                if (inUl || inCheck || inTable) closeBlocks();
                if (!inOl) { out.push('<ol>'); inOl = true; }
                out.push('<li>' + renderInline(olm[1]) + '</li>');
                continue;
            }

            closeBlocks();
            out.push('<p>' + renderInline(raw) + '</p>');
        }
        closeBlocks();
        return out.join('');
    }

    // -----------------------------------------------------------------
    // Visual HTML -> Clean Markdown (transparently persisted as .md)
    // -----------------------------------------------------------------
    function inlineNodeToMd(node) {
        if (!node) return '';
        if (node.nodeType === 3) {
            return node.nodeValue || '';
        }
        if (node.nodeType !== 1) return '';
        var tag = node.tagName.toLowerCase();
        if (tag === 'input') return '';
        if (tag === 'img') {
            var imgSrc = node.getAttribute('src') || '';
            var imgAlt = node.getAttribute('alt') || 'Imagem';
            return imgSrc ? ('![' + imgAlt + '](' + imgSrc + ')') : '';
        }
        if (tag === 'br') return '\n';

        var inner = '';
        for (var i = 0; i < node.childNodes.length; i++) {
            inner += inlineNodeToMd(node.childNodes[i]);
        }

        if (tag === 'strong' || tag === 'b') return inner.trim() ? ('**' + inner + '**') : '';
        if (tag === 'em' || tag === 'i') return inner.trim() ? ('*' + inner + '*') : '';
        if (tag === 'u') return inner.trim() ? ('__' + inner + '__') : '';
        if (tag === 'del' || tag === 's' || tag === 'strike') return inner.trim() ? ('~~' + inner + '~~') : '';
        if (tag === 'code') return inner ? ('`' + inner + '`') : '';
        if (tag === 'a') {
            var href = node.getAttribute('href') || '';
            return href ? ('[' + (inner || href) + '](' + href + ')') : inner;
        }
        return inner;
    }

    function blockNodeToMd(node) {
        if (!node) return '';
        if (node.nodeType === 3) {
            return (node.nodeValue || '').trim();
        }
        if (node.nodeType !== 1) return '';
        var tag = node.tagName.toLowerCase();

        if (/^h[1-6]$/.test(tag)) {
            var lvl = parseInt(tag.charAt(1), 10);
            var hText = inlineNodeToMd(node).trim();
            return hText ? (new Array(lvl + 1).join('#') + ' ' + hText) : '';
        }
        if (tag === 'hr') return '---';
        if (tag === 'blockquote') {
            var qText = inlineNodeToMd(node).trim();
            return qText ? qText.split('\n').map(function(l) { return '> ' + l; }).join('\n') : '';
        }
        if (tag === 'pre') {
            var codeText = (node.textContent || '').replace(/\n$/, '');
            return '```\n' + codeText + '\n```';
        }
        if (tag === 'ul') {
            var isChkList = node.classList.contains('notes-checklist');
            var uLines = [];
            node.querySelectorAll(':scope > li').forEach(function(li) {
                var cb = li.querySelector('input[type="checkbox"]');
                var txt = inlineNodeToMd(li).trim();
                if (isChkList || cb) {
                    var mark = (cb && cb.checked) || li.classList.contains('is-checked') ? 'x' : ' ';
                    uLines.push('- [' + mark + '] ' + txt);
                } else if (txt) {
                    uLines.push('- ' + txt);
                }
            });
            return uLines.join('\n');
        }
        if (tag === 'ol') {
            var oLines = [];
            var idx = 1;
            node.querySelectorAll(':scope > li').forEach(function(li) {
                var txt = inlineNodeToMd(li).trim();
                if (txt) {
                    oLines.push(idx + '. ' + txt);
                    idx++;
                }
            });
            return oLines.join('\n');
        }
        if (tag === 'table') {
            var tLines = [];
            var rows = node.querySelectorAll('tr');
            rows.forEach(function(tr, rIdx) {
                var cells = [];
                tr.querySelectorAll('th, td').forEach(function(cell) {
                    cells.push(inlineNodeToMd(cell).replace(/\|/g, '\\|').trim());
                });
                if (!cells.length) return;
                tLines.push('| ' + cells.join(' | ') + ' |');
                if (rIdx === 0) {
                    tLines.push('| ' + cells.map(function() { return '---'; }).join(' | ') + ' |');
                }
            });
            return tLines.join('\n');
        }
        if (tag === 'p' || tag === 'div') {
            var pText = inlineNodeToMd(node).replace(/\u00a0/g, ' ').trim();
            return pText;
        }
        return inlineNodeToMd(node).trim();
    }

    function htmlToMarkdown(container) {
        var chunks = [];
        for (var i = 0; i < container.childNodes.length; i++) {
            var md = blockNodeToMd(container.childNodes[i]);
            if (md) chunks.push(md);
        }
        return chunks.join('\n\n').trim();
    }

    function updateStats() {
        var plain = (editorEl.innerText || '').trim();
        var words = plain ? plain.split(/\s+/).length : 0;
        statsEl.textContent = words + (words === 1 ? ' palavra' : ' palavras') + ' · ' + plain.length + ' caracteres';
    }

    function setColor(c) {
        currentColor = c || 'blue';
        document.querySelectorAll('#note-color-picker .notes-color-dot').forEach(function(b) {
            b.classList.toggle('is-active', b.getAttribute('data-color') === currentColor);
        });
    }

    function setStatus(txt, cls) {
        statusEl.textContent = txt;
        statusEl.className = 'notes-save-status' + (cls ? ' ' + cls : '');
    }

    function setEditable(canEdit) {
        titleEl.readOnly = !canEdit;
        folderEl.readOnly = !canEdit;
        tagsEl.readOnly = !canEdit;
        editorEl.contentEditable = canEdit ? 'true' : 'false';
        if (spaceEl && spaceEl.tagName === 'SELECT') spaceEl.disabled = !canEdit;
        saveBtn.disabled = !canEdit;
        if (toolbarEl) toolbarEl.classList.toggle('is-disabled', !canEdit);
    }

    function loadNoteIntoEditor(id) {
        clearTimeout(autosaveTimer);
        var n = notes[id];
        if (!n) return;
        currentId = id;
        titleEl.value = n.title || '';
        folderEl.value = n.folder || 'Geral';
        tagsEl.value = n.tags || '';
        if (spaceEl) {
            spaceEl.value = String(cfg.isSpaceMode ? cfg.fixedSpaceId : (n.space_id || 0));
        }
        editorEl.innerHTML = markdownToHtml(n.content_md || '');
        setColor(n.color || 'blue');
        var canEdit = (n.can_edit !== false);
        setEditable(canEdit);
        if (shareBtn) {
            shareBtn.disabled = !n.can_share;
            shareBtn.innerHTML = '<i class="fa fa-share-alt"></i> Compartilhar' + (n.share_count > 0 ? ' (' + n.share_count + ')' : '');
        }
        pinBtn.disabled = !canEdit;
        pinBtn.classList.toggle('is-pinned', !!n.is_pinned);
        dlBtn.href = urlWithId(cfg.downloadBaseUrl, id);
        dlBtn.style.pointerEvents = '';
        dlBtn.style.opacity = '';
        delBtn.hidden = !n.can_delete;
        setStatus(canEdit ? ('Salvo · ' + (n.updated_at_label || '')) : 'Somente leitura (compartilhada)', canEdit ? 'is-saved' : '');
        document.querySelectorAll('.notes-list-item').forEach(function(item) {
            item.classList.toggle('is-selected', parseInt(item.getAttribute('data-note-id'), 10) === id);
        });
        updateStats();
    }

    function startNewNote() {
        clearTimeout(autosaveTimer);
        currentId = 0;
        titleEl.value = '';
        folderEl.value = 'Geral';
        tagsEl.value = '';
        if (spaceEl) {
            spaceEl.value = String(cfg.isSpaceMode ? cfg.fixedSpaceId : 0);
        }
        editorEl.innerHTML = '';
        setEditable(true);
        setColor('blue');
        if (shareBtn) {
            shareBtn.disabled = false;
            shareBtn.innerHTML = '<i class="fa fa-share-alt"></i> Compartilhar';
        }
        pinBtn.disabled = true;
        pinBtn.classList.remove('is-pinned');
        dlBtn.href = '#';
        dlBtn.style.pointerEvents = 'none';
        dlBtn.style.opacity = '.45';
        delBtn.hidden = true;
        setStatus('Nova nota', '');
        document.querySelectorAll('.notes-list-item').forEach(function(item) {
            item.classList.remove('is-selected');
        });
        updateStats();
        editorEl.focus();
    }

    function upsertListItem(n) {
        var emptyBox = document.getElementById('notes-list-empty');
        if (emptyBox) emptyBox.remove();
        var btn = listEl.querySelector('.notes-list-item[data-note-id="' + n.id + '"]');
        if (!btn) {
            btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('data-note-id', String(n.id));
            btn.addEventListener('click', function() { loadNoteIntoEditor(n.id); });
            listEl.prepend(btn);
        }
        btn.className = 'notes-list-item notes-color-' + (n.color || 'blue') + ' is-selected';
        var pinHtml = n.is_pinned ? '<i class="fa fa-thumb-tack notes-pin-icon" title="Fixada"></i> ' : '';
        var spHtml = (!cfg.isSpaceMode && n.space_name) ? '<span class="notes-item-space"><i class="fa fa-cubes"></i> ' + escapeHtml(n.space_name) + '</span>' : '';
        btn.innerHTML =
            '<div class="notes-list-item-top">' +
                '<span class="notes-item-title">' + pinHtml + escapeHtml(n.title) + '</span>' +
                '<span class="notes-item-date">agora</span>' +
            '</div>' +
            '<p class="notes-item-excerpt">' + escapeHtml(n.excerpt || '') + '</p>' +
            '<div class="notes-item-meta">' +
                '<span class="notes-item-folder"><i class="fa fa-folder-o"></i> ' + escapeHtml(n.folder || 'Geral') + '</span>' +
                spHtml +
            '</div>';
    }

    function saveNote(onSaved, isAuto) {
        clearTimeout(autosaveTimer);
        if (isSavingNow) return;
        isSavingNow = true;
        var origHtml = saveBtn.innerHTML;
        if (!isAuto) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Salvando...';
        }
        setStatus(isAuto ? 'Salvando automaticamente...' : 'Salvando...', '');

        var csrf = cfg.csrf;
        var metaCsrf = document.querySelector('meta[name="csrf-token"]');
        if (metaCsrf && metaCsrf.getAttribute('content')) {
            csrf = metaCsrf.getAttribute('content');
        }

        var mdContent = htmlToMarkdown(editorEl);
        var fd = new FormData();
        fd.append('_csrf', csrf);
        fd.append('id', String(currentId));
        fd.append('title', titleEl.value.trim() || 'Nota sem título');
        fd.append('folder', folderEl.value.trim() || 'Geral');
        fd.append('tags', tagsEl.value.trim());
        fd.append('space_id', spaceEl ? spaceEl.value : '0');
        fd.append('color', currentColor);
        fd.append('content_md', mdContent);

        fetch(cfg.saveUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': csrf }
        })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.ok && d.note) {
                    notes[d.note.id] = d.note;
                    var wasNew = (currentId === 0);
                    currentId = d.note.id;
                    upsertListItem(d.note);
                    if (!isAuto || wasNew) {
                        pinBtn.disabled = false;
                        dlBtn.href = urlWithId(cfg.downloadBaseUrl, currentId);
                        dlBtn.style.pointerEvents = '';
                        dlBtn.style.opacity = '';
                        delBtn.hidden = !d.note.can_delete;
                    }
                    setStatus(isAuto ? 'Salvo automaticamente' : 'Salvo agora', 'is-saved');
                    if (typeof onSaved === 'function') {
                        onSaved(d.note);
                    }
                } else {
                    setStatus(d.error || 'Erro ao salvar', 'is-err');
                }
            })
            .catch(function() {
                setStatus('Erro de rede ao salvar', 'is-err');
            })
            .finally(function() {
                isSavingNow = false;
                if (!isAuto) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = origHtml;
                }
            });
    }

    // -----------------------------------------------------------------
    // Visual Formatting Commands + Slash Menu ('/')
    // -----------------------------------------------------------------
    function insertHtmlAtCaret(html) {
        editorEl.focus();
        document.execCommand('insertHTML', false, html);
        setStatus('Não salvo', 'is-dirty');
        updateStats();
    }

    function makeChecklistLi(text, checked) {
        var li = document.createElement('li');
        if (checked) li.className = 'is-checked';
        var cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.className = 'notes-chk-input';
        cb.checked = !!checked;
        if (checked) cb.setAttribute('checked', 'checked');
        var sp = document.createElement('span');
        sp.className = 'notes-chk-text';
        if (text) {
            sp.textContent = text;
        } else {
            sp.appendChild(document.createElement('br'));
        }
        li.appendChild(cb);
        li.appendChild(sp);
        return li;
    }

    function placeCaretIn(node, atEnd) {
        var sel = window.getSelection();
        if (!sel || !node) return;
        var range = document.createRange();
        if (node.nodeType === 3) {
            var pos = atEnd ? node.nodeValue.length : 0;
            range.setStart(node, pos);
            range.collapse(true);
        } else {
            range.selectNodeContents(node);
            range.collapse(!atEnd);
        }
        sel.removeAllRanges();
        sel.addRange(range);
    }

    function getSelectedBlocks() {
        var sel = window.getSelection();
        if (!sel || !sel.rangeCount) return [];
        var range = sel.getRangeAt(0);
        if (!editorEl.contains(range.commonAncestorContainer)) return [];

        // Collect all leaf block elements (p, div, li, h1-h6, blockquote) intersecting the selection
        var candidates = editorEl.querySelectorAll('li, p, div, h1, h2, h3, h4, h5, h6, blockquote');
        var matched = [];
        candidates.forEach(function(el) {
            if (el === editorEl) return;
            // Skip container divs that wrap other blocks
            if (el.tagName === 'DIV' && el.querySelector('p, div, ul, ol, li, h1, h2, h3')) return;
            try {
                if (range.intersectsNode(el)) {
                    matched.push(el);
                }
            } catch (e) {}
        });
        return matched;
    }

    function convertSelectionToList(kind) {
        editorEl.focus();
        var sel = window.getSelection();
        if (!sel || !sel.rangeCount) {
            var ul0 = document.createElement(kind === 'ol' ? 'ol' : 'ul');
            if (kind === 'check') ul0.className = 'notes-checklist';
            var item0 = kind === 'check' ? makeChecklistLi('Nova tarefa', false) : document.createElement('li');
            if (kind !== 'check') item0.textContent = 'Novo item';
            ul0.appendChild(item0);
            editorEl.appendChild(ul0);
            placeCaretIn(kind === 'check' ? item0.querySelector('.notes-chk-text') : item0, true);
            setStatus('Não salvo', 'is-dirty');
            updateStats();
            return;
        }

        var range = sel.getRangeAt(0);
        var blocks = getSelectedBlocks();
        var lines = [];

        if (blocks.length > 0) {
            blocks.forEach(function(b) {
                var txt = (b.innerText || b.textContent || '').replace(/\u00a0/g, ' ').trim();
                if (txt.indexOf('\n') !== -1) {
                    txt.split('\n').forEach(function(part) {
                        var t = part.trim();
                        if (t) lines.push(t);
                    });
                } else {
                    lines.push(txt);
                }
            });
        } else {
            var selText = range.toString().replace(/\r\n/g, '\n');
            if (selText.trim()) {
                selText.split('\n').forEach(function(part) {
                    var t = part.trim();
                    if (t) lines.push(t);
                });
            }
        }

        if (!lines.length) {
            lines.push('');
        }

        var listElNew = document.createElement(kind === 'ol' ? 'ol' : 'ul');
        if (kind === 'check') {
            listElNew.className = 'notes-checklist';
        }

        var lastFocusTarget = null;
        lines.forEach(function(lineText) {
            if (kind === 'check') {
                var chkLi = makeChecklistLi(lineText, false);
                listElNew.appendChild(chkLi);
                lastFocusTarget = chkLi.querySelector('.notes-chk-text');
            } else {
                var li = document.createElement('li');
                if (lineText) {
                    li.textContent = lineText;
                } else {
                    li.appendChild(document.createElement('br'));
                }
                listElNew.appendChild(li);
                lastFocusTarget = li;
            }
        });

        if (blocks.length > 0) {
            // Find the insertion anchor before removing old blocks
            var firstBlock = blocks[0];
            var parentList = firstBlock.parentElement && (firstBlock.parentElement.tagName === 'UL' || firstBlock.parentElement.tagName === 'OL')
                ? firstBlock.parentElement
                : null;
            var allInSameList = parentList !== null && blocks.every(function(b) { return b.parentElement === parentList; });

            if (allInSameList && blocks.length === parentList.children.length) {
                parentList.parentNode.replaceChild(listElNew, parentList);
            } else if (allInSameList) {
                // Split or replace selected items inside the existing list by inserting the new list after parentList
                parentList.insertBefore(listElNew, firstBlock);
                blocks.forEach(function(b) { if (b.parentNode) b.parentNode.removeChild(b); });
                // Lift nested list out cleanly if parentList is now empty
                if (parentList.children.length === 1 && parentList.firstElementChild === listElNew) {
                    parentList.parentNode.replaceChild(listElNew, parentList);
                } else if (listElNew.parentNode === parentList) {
                    parentList.parentNode.insertBefore(listElNew, parentList.nextSibling);
                }
            } else {
                var anchor = firstBlock;
                while (anchor.parentNode && anchor.parentNode !== editorEl) {
                    anchor = anchor.parentNode;
                }
                editorEl.insertBefore(listElNew, anchor);
                var listsToClean = [];
                blocks.forEach(function(b) {
                    var p = b.parentNode;
                    if (p) {
                        p.removeChild(b);
                        if ((p.tagName === 'UL' || p.tagName === 'OL') && listsToClean.indexOf(p) === -1) {
                            listsToClean.push(p);
                        }
                    }
                });
                listsToClean.forEach(function(l) {
                    if (l.children.length === 0 && l.parentNode) l.parentNode.removeChild(l);
                });
            }
        } else {
            range.deleteContents();
            range.insertNode(listElNew);
        }

        if (lastFocusTarget) {
            placeCaretIn(lastFocusTarget, true);
        }
        setStatus('Não salvo', 'is-dirty');
        updateStats();
    }

    function runFormatCmd(cmd) {
        if (editorEl.contentEditable !== 'true') return;
        editorEl.focus();
        if (cmd === 'undo') { document.execCommand('undo'); }
        else if (cmd === 'redo') { document.execCommand('redo'); }
        else if (cmd === 'h1') { document.execCommand('formatBlock', false, 'H1'); }
        else if (cmd === 'h2') { document.execCommand('formatBlock', false, 'H2'); }
        else if (cmd === 'h3') { document.execCommand('formatBlock', false, 'H3'); }
        else if (cmd === 'p') { document.execCommand('formatBlock', false, 'P'); }
        else if (cmd === 'bold') { document.execCommand('bold'); }
        else if (cmd === 'italic') { document.execCommand('italic'); }
        else if (cmd === 'underline') { document.execCommand('underline'); }
        else if (cmd === 'strike') { document.execCommand('strikeThrough'); }
        else if (cmd === 'ul') { convertSelectionToList('ul'); return; }
        else if (cmd === 'ol') { convertSelectionToList('ol'); return; }
        else if (cmd === 'check') { convertSelectionToList('check'); return; }
        else if (cmd === 'quote') { document.execCommand('formatBlock', false, 'BLOCKQUOTE'); }
        else if (cmd === 'hr') { insertHtmlAtCaret('<hr><p><br></p>'); return; }
        else if (cmd === 'codeblock') {
            insertHtmlAtCaret('<pre class="notes-code-block"><code>// código aqui</code></pre><p><br></p>');
            return;
        }
        else if (cmd === 'table') {
            insertHtmlAtCaret(
                '<table class="notes-md-table"><thead><tr><th>Coluna 1</th><th>Coluna 2</th></tr></thead>' +
                '<tbody><tr><td>Valor 1</td><td>Valor 2</td></tr></tbody></table><p><br></p>'
            );
            return;
        }
        else if (cmd === 'link') {
            var url = window.prompt('Cole o link (https://...):', 'https://');
            if (url && /^https?:\/\//i.test(url.trim())) {
                document.execCommand('createLink', false, url.trim());
            }
        }
        setStatus('Não salvo', 'is-dirty');
        updateStats();
    }

    // Pressing Enter inside a checklist item creates a new checkbox item right below it
    // (or exits the checklist if the current item is empty).
    editorEl.addEventListener('keydown', function(e) {
        if (editorEl.contentEditable !== 'true') return;
        if (e.key === 'Enter' && !e.shiftKey) {
            var sel = window.getSelection();
            if (!sel || !sel.rangeCount) return;
            var node = sel.anchorNode;
            var el = node && node.nodeType === 1 ? node : (node ? node.parentElement : null);
            var chkLi = el ? el.closest('ul.notes-checklist > li') : null;
            if (!chkLi) return;

            e.preventDefault();
            hideSlashMenu();

            var ul = chkLi.parentElement;
            var span = chkLi.querySelector('.notes-chk-text') || chkLi.querySelector('span');
            var currentText = ((span ? span.innerText : chkLi.innerText) || '').replace(/\u00a0/g, ' ').trim();

            if (currentText === '') {
                // Exit checklist on Enter in an empty item
                var p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                if (ul && ul.parentNode) {
                    ul.parentNode.insertBefore(p, ul.nextSibling);
                } else {
                    editorEl.appendChild(p);
                }
                chkLi.remove();
                if (ul && ul.children.length === 0 && ul.parentNode) {
                    ul.parentNode.removeChild(ul);
                }
                placeCaretIn(p, false);
            } else {
                // Split any text after caret into the new checklist item
                var afterText = '';
                try {
                    var r = sel.getRangeAt(0);
                    var tailRange = document.createRange();
                    tailRange.setStart(r.endContainer, r.endOffset);
                    tailRange.setEndAfter(span ? span.lastChild || span : chkLi.lastChild || chkLi);
                    afterText = tailRange.toString().replace(/\u00a0/g, ' ').trim();
                    if (afterText) {
                        tailRange.deleteContents();
                    }
                } catch (err) {}

                var newLi = makeChecklistLi(afterText, false);
                if (chkLi.nextSibling) {
                    ul.insertBefore(newLi, chkLi.nextSibling);
                } else {
                    ul.appendChild(newLi);
                }
                placeCaretIn(newLi.querySelector('.notes-chk-text'), false);
            }
            setStatus('Não salvo', 'is-dirty');
            updateStats();
        }
    });

    document.querySelectorAll('.notes-md-buttons button[data-cmd]').forEach(function(btn) {
        btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
        btn.addEventListener('click', function() {
            runFormatCmd(btn.getAttribute('data-cmd'));
        });
    });

    function hideSlashMenu() {
        if (slashMenu) slashMenu.hidden = true;
    }

    function openSlashMenuAtCaret() {
        if (!slashMenu) return;
        var sel = window.getSelection();
        if (!sel || !sel.rangeCount) return;
        var rect = sel.getRangeAt(0).getBoundingClientRect();
        var wrapRect = editorEl.parentElement.getBoundingClientRect();
        var top = (rect.bottom - wrapRect.top) + 6;
        var left = Math.max(12, Math.min(rect.left - wrapRect.left, wrapRect.width - 240));
        if (top < 12) top = 42;
        slashMenu.style.top = top + 'px';
        slashMenu.style.left = left + 'px';
        slashMenu.hidden = false;
    }

    editorEl.addEventListener('keyup', function(e) {
        if (e.key === '/') {
            var sel = window.getSelection();
            if (sel && sel.rangeCount) {
                var txt = (sel.anchorNode && sel.anchorNode.nodeValue) ? sel.anchorNode.nodeValue : '';
                if (txt.trim() === '/' || /\s\/$/.test(txt.slice(0, sel.anchorOffset))) {
                    openSlashMenuAtCaret();
                }
            }
        } else if (e.key === 'Escape') {
            hideSlashMenu();
        } else if (slashMenu && !slashMenu.hidden && e.key !== 'Shift') {
            hideSlashMenu();
        }
    });

    if (slashMenu) {
        slashMenu.querySelectorAll('button[data-slash]').forEach(function(btn) {
            btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
            btn.addEventListener('click', function() {
                var cmd = btn.getAttribute('data-slash');
                hideSlashMenu();
                // Remove the typed '/' character right before inserting the block
                var sel = window.getSelection();
                if (sel && sel.rangeCount && sel.anchorNode && sel.anchorNode.nodeType === 3) {
                    var n = sel.anchorNode;
                    var off = sel.anchorOffset;
                    if (off > 0 && n.nodeValue.charAt(off - 1) === '/') {
                        n.nodeValue = n.nodeValue.slice(0, off - 1) + n.nodeValue.slice(off);
                        var r = document.createRange();
                        r.setStart(n, off - 1);
                        r.collapse(true);
                        sel.removeAllRanges();
                        sel.addRange(r);
                    }
                }
                runFormatCmd(cmd);
            });
        });
    }

    document.addEventListener('click', function(e) {
        if (slashMenu && !slashMenu.hidden && !slashMenu.contains(e.target)) {
            hideSlashMenu();
        }
    });

    // Interactive checkboxes inside visual editor
    editorEl.addEventListener('change', function(e) {
        if (e.target && e.target.classList.contains('notes-chk-input')) {
            var li = e.target.closest('li');
            if (li) li.classList.toggle('is-checked', e.target.checked);
            setStatus('Não salvo', 'is-dirty');
        }
    });

    // Bind list items
    listEl.querySelectorAll('.notes-list-item').forEach(function(btn) {
        btn.addEventListener('click', function() {
            loadNoteIntoEditor(parseInt(btn.getAttribute('data-note-id'), 10));
        });
    });

    ['notes-new-btn', 'notes-empty-new-btn'].forEach(function(id) {
        var b = document.getElementById(id);
        if (b) b.addEventListener('click', startNewNote);
    });

    document.querySelectorAll('#note-color-picker .notes-color-dot').forEach(function(b) {
        b.addEventListener('click', function() {
            setColor(b.getAttribute('data-color'));
            setStatus('Não salvo', 'is-dirty');
        });
    });

    [titleEl, folderEl, tagsEl].forEach(function(el) {
        if (!el) return;
        el.addEventListener('input', function() {
            setStatus('Não salvo', 'is-dirty');
            scheduleAutosave();
        });
    });
    editorEl.addEventListener('input', function() {
        setStatus('Não salvo', 'is-dirty');
        updateStats();
        scheduleAutosave();
    });

    // Focus mode (expand editor full width)
    if (focusBtn && workspaceEl) {
        focusBtn.addEventListener('click', function() {
            var isFocus = workspaceEl.classList.toggle('is-focus-mode');
            var ic = focusBtn.querySelector('i');
            if (ic) ic.className = isFocus ? 'fa fa-compress' : 'fa fa-expand';
            focusBtn.title = isFocus ? 'Sair do modo foco' : 'Modo foco (expandir folha)';
        });
    }

    // Print / Save as PDF cleanly
    if (printBtn) {
        printBtn.addEventListener('click', function() {
            var win = window.open('', '_blank', 'width=860,height=720');
            if (!win) {
                window.print();
                return;
            }
            var t = escapeHtml(titleEl.value.trim() || 'Nota');
            var bodyHtml = editorEl.innerHTML;
            win.document.write(
                '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><title>' + t + '</title>' +
                '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;max-width:740px;margin:40px auto;padding:0 24px;color:#05001a;line-height:1.7}' +
                'h1.doc-title{font-size:28px;border-bottom:2px solid #3d5aff;padding-bottom:10px;margin-bottom:24px}' +
                'blockquote{border-left:4px solid #3d5aff;padding:8px 16px;background:#f5f7ff;margin:12px 0}' +
                'table{width:100%;border-collapse:collapse;margin:14px 0}th,td{border:1px solid #cbd5e1;padding:8px 10px;text-align:left}' +
                'ul.notes-checklist{list-style:none;padding-left:0}ul.notes-checklist li{display:flex;align-items:center;gap:8px;margin-bottom:6px}' +
                'img{max-width:100%;border-radius:10px;margin:10px 0}pre{background:#0f0a28;color:#e6ebff;padding:12px;border-radius:8px;overflow:auto}</style>' +
                '</head><body><h1 class="doc-title">' + t + '</h1>' + bodyHtml + '</body></html>'
            );
            win.document.close();
            setTimeout(function() { win.focus(); win.print(); }, 250);
        });
    }

    // Templates menu
    var NOTE_TEMPLATES = {
        meeting: {
            title: 'Ata de Reunião — ' + new Date().toLocaleDateString('pt-BR'),
            folder: 'Reuniões',
            md: '## Participantes\n\n- Nome 1\n- Nome 2\n\n## Pauta\n\n1. Alinhamento geral\n2. Pontos pendentes\n\n## Próximos passos\n\n- [ ] Definir responsáveis\n- [ ] Enviar resumo para a equipe'
        },
        checklist: {
            title: 'Checklist de Entrega',
            folder: 'Checklists',
            md: '## Etapas principais\n\n- [ ] Revisar escopo\n- [ ] Validar com a equipe\n- [ ] Testar antes de publicar\n- [ ] Comunicar clientes'
        },
        weekly: {
            title: 'Planejamento Semanal',
            folder: 'Planejamento',
            md: '## Prioridades da Semana\n\n- [ ] Prioridade 1\n- [ ] Prioridade 2\n- [ ] Prioridade 3\n\n## Observações\n\n> Anote bloqueios ou aprendizados importantes aqui.'
        },
        client: {
            title: 'Resumo de Cliente',
            folder: 'Clientes',
            md: '## Contexto do Cliente\n\n**Objetivo principal:** ...\n\n## Pontos levantados\n\n- Ponto 1\n- Ponto 2\n\n## Ações combinadas\n\n- [ ] Enviar proposta\n- [ ] Agendar follow-up'
        }
    };

    if (tplBtn && tplMenu) {
        tplBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            tplMenu.hidden = !tplMenu.hidden;
        });
        tplMenu.querySelectorAll('button[data-note-tpl]').forEach(function(b) {
            b.addEventListener('click', function() {
                var tpl = NOTE_TEMPLATES[b.getAttribute('data-note-tpl')];
                tplMenu.hidden = true;
                if (!tpl) return;
                startNewNote();
                titleEl.value = tpl.title;
                folderEl.value = tpl.folder;
                editorEl.innerHTML = markdownToHtml(tpl.md);
                updateStats();
                setStatus('Modelo aplicado · salvando...', 'is-dirty');
                scheduleAutosave();
            });
        });
        document.addEventListener('click', function(e) {
            if (!tplMenu.hidden && !tplMenu.contains(e.target) && e.target !== tplBtn) {
                tplMenu.hidden = true;
            }
        });
    }

    // Insert file/image picked from Drive
    if (drivePickedInput) {
        drivePickedInput.addEventListener('change', function() {
            var url = (drivePickedInput.value || '').trim();
            if (!url) return;
            drivePickedInput.value = '';
            var isImg = /\.(jpg|jpeg|png|webp|gif|avif)(\?.*)?$/i.test(url);
            if (isImg) {
                insertHtmlAtCaret('<p><img src="' + escapeHtml(url) + '" alt="Imagem do Drive" class="notes-embedded-img"></p><p><br></p>');
            } else {
                var fname = decodeURIComponent(url.split('/').pop() || 'Arquivo do Drive');
                insertHtmlAtCaret('<p><a href="' + escapeHtml(url) + '" target="_blank" rel="noopener noreferrer">📎 ' + escapeHtml(fname) + '</a></p><p><br></p>');
            }
            scheduleAutosave();
        });
    }
    if (spaceEl && spaceEl.tagName === 'SELECT') {
        spaceEl.addEventListener('change', function() {
            setStatus('Não salvo', 'is-dirty');
        });
    }

    saveBtn.addEventListener('click', function() { saveNote(); });
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            if (document.getElementById('notes-workspace')) {
                e.preventDefault();
                saveNote();
            }
        }
    });

    pinBtn.addEventListener('click', function() {
        if (!currentId) return;
        var fd = new FormData();
        fd.append('_csrf', cfg.csrf);
        fetch(urlWithId(cfg.pinBaseUrl, currentId), { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.ok && notes[currentId]) {
                    notes[currentId].is_pinned = !!d.is_pinned;
                    pinBtn.classList.toggle('is-pinned', !!d.is_pinned);
                    upsertListItem(notes[currentId]);
                }
            });
    });

    delBtn.addEventListener('click', function() {
        if (!currentId) return;
        if (!window.confirm('Excluir esta nota permanentemente?')) return;
        var fd = new FormData();
        fd.append('_csrf', cfg.csrf);
        fetch(urlWithId(cfg.deleteBaseUrl, currentId), { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.ok) {
                    var item = listEl.querySelector('.notes-list-item[data-note-id="' + currentId + '"]');
                    if (item) item.remove();
                    delete notes[currentId];
                    var remaining = Object.keys(notes);
                    if (remaining.length > 0) {
                        loadNoteIntoEditor(parseInt(remaining[0], 10));
                    } else {
                        startNewNote();
                    }
                }
            });
    });

    // Share modal logic
    function renderShareList(shares) {
        if (!shares || shares.length === 0) {
            shareListEl.innerHTML = '<p class="notes-muted-sm">Esta nota ainda não foi compartilhada com ninguém.</p>';
            return;
        }
        shareListEl.innerHTML = shares.map(function(s) {
            var rmBtn = s.can_remove
                ? '<button type="button" class="btn btn-default btn-xs notes-share-rm" data-share-id="' + s.id + '"><i class="fa fa-times"></i> Revogar</button>'
                : '';
            return '<div class="notes-share-row">' +
                '<div><strong>' + escapeHtml(s.target_label) + '</strong><small>' + escapeHtml(s.permission_label) + ' · ' + escapeHtml(s.created_at_label) + '</small></div>' +
                rmBtn +
            '</div>';
        }).join('');

        shareListEl.querySelectorAll('.notes-share-rm').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var fd = new FormData();
                fd.append('_csrf', cfg.csrf);
                fd.append('id', btn.getAttribute('data-share-id'));
                fetch(cfg.shareRemoveUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        if (d.ok) loadShares();
                    });
            });
        });
    }

    function loadShares() {
        if (!currentId) return;
        shareListEl.innerHTML = '<p class="notes-muted-sm">Carregando...</p>';
        fetch(cfg.shareListUrl + (cfg.shareListUrl.indexOf('?') === -1 ? '?' : '&') + 'noteId=' + currentId, { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.ok) {
                    renderShareList(d.shares || []);
                    if (notes[currentId]) {
                        notes[currentId].share_count = (d.shares || []).length;
                        if (shareBtn) {
                            shareBtn.innerHTML = '<i class="fa fa-share-alt"></i> Compartilhar' + (notes[currentId].share_count > 0 ? ' (' + notes[currentId].share_count + ')' : '');
                        }
                    }
                } else {
                    shareListEl.innerHTML = '<p class="notes-muted-sm">' + escapeHtml(d.error || 'Erro ao carregar') + '</p>';
                }
            });
    }

    function openShareModal() {
        if (!shareModal) return;
        if (!currentId) {
            saveNote(function() {
                if (currentId) openShareModal();
            });
            return;
        }
        shareNoteName.textContent = titleEl.value.trim() || 'Nota #' + currentId;
        shareFeedback.hidden = true;
        shareModal.hidden = false;
        loadShares();
    }

    function closeShareModal() {
        if (shareModal) shareModal.hidden = true;
    }

    if (shareBtn) shareBtn.addEventListener('click', openShareModal);
    var closeBtn = document.getElementById('notes-share-close');
    var cancelBtn = document.getElementById('notes-share-cancel');
    if (closeBtn) closeBtn.addEventListener('click', closeShareModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeShareModal);
    if (shareModal) {
        shareModal.addEventListener('click', function(e) {
            if (e.target === shareModal) closeShareModal();
        });
    }

    if (shareForm) {
        shareForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (!currentId) return;
            var fd = new FormData(shareForm);
            fd.append('_csrf', cfg.csrf);
            fd.append('noteId', String(currentId));
            fetch(cfg.shareAddUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    shareFeedback.hidden = false;
                    shareFeedback.className = 'notes-share-feedback ' + (d.ok ? 'is-ok' : 'is-err');
                    shareFeedback.textContent = d.ok ? (d.message || 'Compartilhado!') : (d.error || 'Erro ao compartilhar.');
                    if (d.ok) loadShares();
                })
                .catch(function() {
                    shareFeedback.hidden = false;
                    shareFeedback.className = 'notes-share-feedback is-err';
                    shareFeedback.textContent = 'Erro de rede ao compartilhar.';
                });
        });
    }

    if (currentId && notes[currentId]) {
        loadNoteIntoEditor(currentId);
    } else {
        updateStats();
    }
})();
JS;
$this->registerJs($js, View::POS_READY, 'notes-markdown-workspace-js');
?>
