<?php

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
                    <span class="notes-md-pill"><i class="fa fa-hashtag"></i> Markdown</span>
                </h1>
                <p>
                    <?= $isSpaceMode
                        ? 'Notas colaborativas em Markdown compartilhadas com todos os membros deste Espaço.'
                        : 'Crie notas pessoais ou vinculadas aos seus Espaços, com pré-visualização ao vivo e exportação .md.' ?>
                </p>
            </div>
        </div>
        <div class="notes-header-actions">
            <?php if ($isSpaceMode): ?>
                <a class="btn btn-default" href="<?= \yii\helpers\Url::to(['/notes/default/index']) ?>">
                    <i class="fa fa-th-large"></i> Todas as Notas
                </a>
            <?php endif; ?>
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

        <!-- Right Pane: Markdown Editor + Live Preview -->
        <section class="notes-editor-pane">
            <div class="notes-editor-top">
                <input type="text"
                       id="note-title"
                       class="notes-title-input"
                       value="<?= Html::encode($activePayload['title'] ?? '') ?>"
                       placeholder="Título da nota em Markdown..."
                       maxlength="190">

                <div class="notes-editor-actions">
                    <span class="notes-save-status" id="notes-save-status">Pronto</span>
                    <button type="button" class="btn btn-default btn-sm" id="note-share-btn" title="Compartilhar nota">
                        <i class="fa fa-share-alt"></i> Compartilhar
                    </button>
                    <button type="button" class="btn btn-default btn-sm" id="note-pin-btn" title="Fixar no topo"<?= $activeId ? '' : ' disabled' ?>>
                        <i class="fa fa-thumb-tack"></i>
                    </button>
                    <button type="button" class="btn btn-default btn-sm" id="note-copy-md-btn" title="Copiar Markdown (.md)">
                        <i class="fa fa-copy"></i> Copiar .md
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

            <!-- Markdown Toolbar + View Mode Switcher -->
            <div class="notes-toolbar">
                <div class="notes-md-buttons">
                    <button type="button" data-md="h1" title="Título H1">H1</button>
                    <button type="button" data-md="h2" title="Título H2">H2</button>
                    <button type="button" data-md="h3" title="Título H3">H3</button>
                    <span class="notes-tb-sep"></span>
                    <button type="button" data-md="bold" title="Negrito"><i class="fa fa-bold"></i></button>
                    <button type="button" data-md="italic" title="Itálico"><i class="fa fa-italic"></i></button>
                    <button type="button" data-md="strike" title="Tachado"><i class="fa fa-strikethrough"></i></button>
                    <button type="button" data-md="code" title="Código inline"><i class="fa fa-code"></i></button>
                    <span class="notes-tb-sep"></span>
                    <button type="button" data-md="ul" title="Lista"><i class="fa fa-list-ul"></i></button>
                    <button type="button" data-md="ol" title="Lista numerada"><i class="fa fa-list-ol"></i></button>
                    <button type="button" data-md="check" title="Checklist"><i class="fa fa-check-square-o"></i></button>
                    <button type="button" data-md="quote" title="Citação"><i class="fa fa-quote-left"></i></button>
                    <button type="button" data-md="codeblock" title="Bloco de código">{ }</button>
                    <button type="button" data-md="link" title="Link"><i class="fa fa-link"></i></button>
                    <button type="button" data-md="table" title="Tabela Markdown"><i class="fa fa-table"></i></button>
                    <button type="button" data-md="hr" title="Linha divisória">—</button>
                </div>

                <div class="notes-mode-switch" id="notes-mode-switch" role="tablist">
                    <button type="button" data-mode="edit" title="Somente editor">Editar</button>
                    <button type="button" data-mode="split" class="is-active" title="Editor + Pré-visualização">Dividido</button>
                    <button type="button" data-mode="preview" title="Somente pré-visualização">Visualizar</button>
                </div>
            </div>

            <!-- Split Editor & Live Preview -->
            <div class="notes-split is-split" id="notes-split">
                <div class="notes-editor-col">
                    <textarea id="note-content"
                              class="notes-textarea"
                              placeholder="# Minha nota&#10;&#10;Escreva em **Markdown** aqui...&#10;&#10;- [ ] Item de checklist&#10;- [x] Tarefa concluída"><?= Html::encode($activePayload['content_md'] ?? '') ?></textarea>
                </div>
                <div class="notes-preview-col">
                    <article class="notes-markdown-preview" id="note-preview"></article>
                </div>
            </div>

            <footer class="notes-editor-footer">
                <span id="notes-stats">0 palavras · 0 caracteres</span>
                <span>Dica: pressione <code>Ctrl+S</code> / <code>Cmd+S</code> para salvar</span>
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
    var dirty = false;

    var titleEl = document.getElementById('note-title');
    var folderEl = document.getElementById('note-folder');
    var tagsEl = document.getElementById('note-tags');
    var spaceEl = document.getElementById('note-space-id');
    var contentEl = document.getElementById('note-content');
    var previewEl = document.getElementById('note-preview');
    var statsEl = document.getElementById('notes-stats');
    var statusEl = document.getElementById('notes-save-status');
    var splitEl = document.getElementById('notes-split');
    var shareBtn = document.getElementById('note-share-btn');
    var pinBtn = document.getElementById('note-pin-btn');
    var dlBtn = document.getElementById('note-download-btn');
    var delBtn = document.getElementById('note-delete-btn');
    var saveBtn = document.getElementById('note-save-btn');
    var copyBtn = document.getElementById('note-copy-md-btn');
    var listEl = document.getElementById('notes-list');

    var shareModal = document.getElementById('notes-share-modal');
    var shareNoteName = document.getElementById('notes-share-note-name');
    var shareForm = document.getElementById('notes-share-form');
    var shareFeedback = document.getElementById('notes-share-feedback');
    var shareListEl = document.getElementById('notes-share-list');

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

    function renderInline(line) {
        var s = escapeHtml(line);
        s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
        s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        s = s.replace(/__([^_]+)__/g, '<strong>$1</strong>');
        s = s.replace(/~~([^~]+)~~/g, '<del>$1</del>');
        s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
        return s;
    }

    function renderMarkdown(md) {
        var text = String(md || '').replace(/\r\n/g, '\n');
        if (!text.trim()) {
            return '<div class="notes-preview-placeholder"><i class="fa fa-eye"></i><p>A pré-visualização em Markdown aparece aqui em tempo real.</p></div>';
        }

        // Extract fenced code blocks first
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
        var inTable = false;

        function closeLists() {
            if (inUl) { out.push('</ul>'); inUl = false; }
            if (inOl) { out.push('</ol>'); inOl = false; }
            if (inTable) { out.push('</tbody></table>'); inTable = false; }
        }

        for (var i = 0; i < lines.length; i++) {
            var raw = lines[i];
            var trim = raw.trim();

            if (/^@@CODEBLOCK_(\d+)@@$/.test(trim)) {
                closeLists();
                var bi = parseInt(trim.match(/\d+/)[0], 10);
                out.push(codeBlocks[bi] || '');
                continue;
            }
            if (trim === '') {
                closeLists();
                continue;
            }
            if (/^---+$/.test(trim) || /^\*\*\*+$/.test(trim)) {
                closeLists();
                out.push('<hr>');
                continue;
            }

            // Table
            if (trim.indexOf('|') !== -1 && i + 1 < lines.length && /^\|?[\s:-]+\|[\s|:-]+$/.test(lines[i + 1].trim())) {
                closeLists();
                var headers = trim.replace(/^\||\|$/g, '').split('|').map(function(c) { return '<th>' + renderInline(c.trim()) + '</th>'; }).join('');
                out.push('<table class="notes-md-table"><thead><tr>' + headers + '</tr></thead><tbody>');
                inTable = true;
                i++; // skip separator line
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
                closeLists();
                var lvl = hm[1].length;
                out.push('<h' + lvl + '>' + renderInline(hm[2]) + '</h' + lvl + '>');
                continue;
            }

            if (/^>\s?/.test(raw)) {
                closeLists();
                out.push('<blockquote>' + renderInline(raw.replace(/^>\s?/, '')) + '</blockquote>');
                continue;
            }

            var chk = raw.match(/^\s*[-*]\s+\[( |x|X)\]\s+(.+)$/);
            if (chk) {
                if (inOl) { out.push('</ol>'); inOl = false; }
                if (!inUl) { out.push('<ul class="notes-checklist">'); inUl = true; }
                var checked = chk[1].toLowerCase() === 'x';
                out.push('<li class="' + (checked ? 'is-checked' : '') + '"><span class="notes-chk-box">' + (checked ? '✓' : '') + '</span><span>' + renderInline(chk[2]) + '</span></li>');
                continue;
            }

            var ulm = raw.match(/^\s*[-*+]\s+(.+)$/);
            if (ulm) {
                if (inOl) { out.push('</ol>'); inOl = false; }
                if (!inUl) { out.push('<ul>'); inUl = true; }
                out.push('<li>' + renderInline(ulm[1]) + '</li>');
                continue;
            }

            var olm = raw.match(/^\s*\d+\.\s+(.+)$/);
            if (olm) {
                if (inUl) { out.push('</ul>'); inUl = false; }
                if (!inOl) { out.push('<ol>'); inOl = true; }
                out.push('<li>' + renderInline(olm[1]) + '</li>');
                continue;
            }

            closeLists();
            out.push('<p>' + renderInline(raw) + '</p>');
        }
        closeLists();
        return out.join('\n');
    }

    function updatePreviewAndStats() {
        var md = contentEl.value || '';
        previewEl.innerHTML = renderMarkdown(md);
        var words = md.trim() ? md.trim().split(/\s+/).length : 0;
        statsEl.textContent = words + (words === 1 ? ' palavra' : ' palavras') + ' · ' + md.length + ' caracteres';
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

    function loadNoteIntoEditor(id) {
        var n = notes[id];
        if (!n) return;
        currentId = id;
        titleEl.value = n.title || '';
        folderEl.value = n.folder || 'Geral';
        tagsEl.value = n.tags || '';
        if (spaceEl) {
            spaceEl.value = String(cfg.isSpaceMode ? cfg.fixedSpaceId : (n.space_id || 0));
        }
        contentEl.value = n.content_md || '';
        setColor(n.color || 'blue');
        var canEdit = (n.can_edit !== false);
        titleEl.readOnly = !canEdit;
        folderEl.readOnly = !canEdit;
        tagsEl.readOnly = !canEdit;
        contentEl.readOnly = !canEdit;
        if (spaceEl && spaceEl.tagName === 'SELECT') spaceEl.disabled = !canEdit;
        saveBtn.disabled = !canEdit;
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
        dirty = false;
        setStatus(canEdit ? ('Salvo · ' + (n.updated_at_label || '')) : 'Somente leitura (compartilhada)', canEdit ? 'is-saved' : '');
        document.querySelectorAll('.notes-list-item').forEach(function(item) {
            item.classList.toggle('is-selected', parseInt(item.getAttribute('data-note-id'), 10) === id);
        });
        updatePreviewAndStats();
    }

    function startNewNote() {
        currentId = 0;
        titleEl.value = '';
        folderEl.value = 'Geral';
        tagsEl.value = '';
        if (spaceEl) {
            spaceEl.value = String(cfg.isSpaceMode ? cfg.fixedSpaceId : 0);
        }
        contentEl.value = '';
        titleEl.readOnly = false;
        folderEl.readOnly = false;
        tagsEl.readOnly = false;
        contentEl.readOnly = false;
        if (spaceEl && spaceEl.tagName === 'SELECT') spaceEl.disabled = false;
        saveBtn.disabled = false;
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
        dirty = false;
        setStatus('Nova nota', '');
        document.querySelectorAll('.notes-list-item').forEach(function(item) {
            item.classList.remove('is-selected');
        });
        updatePreviewAndStats();
        titleEl.focus();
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

    function saveNote(onSaved) {
        var origHtml = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Salvando...';
        setStatus('Salvando...', '');

        var csrf = cfg.csrf;
        var metaCsrf = document.querySelector('meta[name="csrf-token"]');
        if (metaCsrf && metaCsrf.getAttribute('content')) {
            csrf = metaCsrf.getAttribute('content');
        }

        var fd = new FormData();
        fd.append('_csrf', csrf);
        fd.append('id', String(currentId));
        fd.append('title', titleEl.value.trim() || 'Nota sem título');
        fd.append('folder', folderEl.value.trim() || 'Geral');
        fd.append('tags', tagsEl.value.trim());
        fd.append('space_id', spaceEl ? spaceEl.value : '0');
        fd.append('color', currentColor);
        fd.append('content_md', contentEl.value);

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
                    currentId = d.note.id;
                    upsertListItem(d.note);
                    loadNoteIntoEditor(d.note.id);
                    setStatus('Salvo agora', 'is-saved');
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
                saveBtn.disabled = false;
                saveBtn.innerHTML = origHtml;
            });
    }

    // Bind list items
    listEl.querySelectorAll('.notes-list-item').forEach(function(btn) {
        btn.addEventListener('click', function() {
            loadNoteIntoEditor(parseInt(btn.getAttribute('data-note-id'), 10));
        });
    });

    // Bind new note buttons
    ['notes-new-btn', 'notes-empty-new-btn'].forEach(function(id) {
        var b = document.getElementById(id);
        if (b) b.addEventListener('click', startNewNote);
    });

    // Bind color picker
    document.querySelectorAll('#note-color-picker .notes-color-dot').forEach(function(b) {
        b.addEventListener('click', function() {
            setColor(b.getAttribute('data-color'));
            dirty = true;
            setStatus('Não salvo', 'is-dirty');
        });
    });

    // Live preview & dirty state
    [titleEl, folderEl, tagsEl, contentEl].forEach(function(el) {
        if (!el) return;
        el.addEventListener('input', function() {
            dirty = true;
            setStatus('Não salvo', 'is-dirty');
            if (el === contentEl) updatePreviewAndStats();
        });
    });
    if (spaceEl && spaceEl.tagName === 'SELECT') {
        spaceEl.addEventListener('change', function() {
            dirty = true;
            setStatus('Não salvo', 'is-dirty');
        });
    }

    // Save button & Ctrl/Cmd+S
    saveBtn.addEventListener('click', saveNote);
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            if (document.getElementById('notes-workspace')) {
                e.preventDefault();
                saveNote();
            }
        }
    });

    // Copy Markdown
    copyBtn.addEventListener('click', function() {
        var title = titleEl.value.trim();
        var body = contentEl.value || '';
        var full = (title && !/^#\s+/.test(body.trim())) ? ('# ' + title + '\n\n' + body) : body;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(full);
        }
        var orig = copyBtn.innerHTML;
        copyBtn.innerHTML = '<i class="fa fa-check"></i> Copiado!';
        setTimeout(function() { copyBtn.innerHTML = orig; }, 1400);
    });

    // Pin toggle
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

    // Delete note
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

    // Mode switch
    document.querySelectorAll('#notes-mode-switch button').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var mode = btn.getAttribute('data-mode');
            document.querySelectorAll('#notes-mode-switch button').forEach(function(b) {
                b.classList.toggle('is-active', b === btn);
            });
            splitEl.className = 'notes-split is-' + mode;
        });
    });

    // Markdown toolbar helper
    function insertMd(before, after, placeholder) {
        var start = contentEl.selectionStart || 0;
        var end = contentEl.selectionEnd || 0;
        var val = contentEl.value;
        var sel = val.substring(start, end) || placeholder || '';
        contentEl.value = val.substring(0, start) + before + sel + after + val.substring(end);
        contentEl.focus();
        contentEl.setSelectionRange(start + before.length, start + before.length + sel.length);
        dirty = true;
        setStatus('Não salvo', 'is-dirty');
        updatePreviewAndStats();
    }

    var mdActions = {
        h1: ['# ', '', 'Título'],
        h2: ['## ', '', 'Subtítulo'],
        h3: ['### ', '', 'Seção'],
        bold: ['**', '**', 'texto em negrito'],
        italic: ['*', '*', 'texto em itálico'],
        strike: ['~~', '~~', 'texto tachado'],
        code: ['`', '`', 'codigo'],
        ul: ['- ', '', 'Item da lista'],
        ol: ['1. ', '', 'Primeiro item'],
        check: ['- [ ] ', '', 'Nova tarefa'],
        quote: ['> ', '', 'Citação'],
        codeblock: ['```\n', '\n```', 'código aqui'],
        link: ['[', '](https://)', 'texto do link'],
        table: ['| Coluna 1 | Coluna 2 |\n| --- | --- |\n| ', ' | Valor |\n', 'Valor'],
        hr: ['\n---\n', '', '']
    };

    document.querySelectorAll('.notes-md-buttons button[data-md]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var spec = mdActions[btn.getAttribute('data-md')];
            if (spec) insertMd(spec[0], spec[1], spec[2]);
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

    updatePreviewAndStats();
})();
JS;
$this->registerJs($js, View::POS_READY, 'notes-markdown-workspace-js');
?>
