humhub.module('drive', function (module, require, $) {
    'use strict';

    function init() {
        var root = document.querySelector('[data-drv-root]');
        if (!root || root.dataset.drvBound === '1') {
            return;
        }
        root.dataset.drvBound = '1';

        var folderId = root.getAttribute('data-folder-id') || '';
        var uploadUrl = root.getAttribute('data-upload-url') || '';
        var contentUrlTemplate = root.getAttribute('data-content-url-template') || '';
        var folderCreateUrl = root.getAttribute('data-folder-create-url') || '';
        var shareInfoUrl = root.getAttribute('data-share-info-url') || '';
        var shareSaveUrl = root.getAttribute('data-share-save-url') || '';
        var csrfParam = root.getAttribute('data-csrf-param') || '_csrf';
        var csrfToken = root.getAttribute('data-csrf-token') || '';
        var teamUsers = [];
        try {
            teamUsers = JSON.parse(root.getAttribute('data-team-users') || '[]');
        } catch (e) {
            teamUsers = [];
        }

        var toastEl = root.querySelector('[data-drv-toast]');
        var toastTimer = null;

        function showToast(msg, type) {
            if (!toastEl) {
                return;
            }
            toastEl.textContent = msg;
            toastEl.className = 'drv-toast is-visible' + (type === 'error' ? ' is-error' : ' is-success');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () {
                toastEl.classList.remove('is-visible');
            }, 3400);
        }

        function openModal(name) {
            var modal = root.querySelector('[data-drv-modal="' + name + '"]');
            if (!modal) {
                return;
            }
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('drv-modal-open');
        }

        function closeAllModals() {
            root.querySelectorAll('.drv-modal.is-open').forEach(function (m) {
                m.classList.remove('is-open');
                m.setAttribute('aria-hidden', 'true');
                // Pause any playing video/audio in preview modal
                m.querySelectorAll('video, audio').forEach(function (media) {
                    try {
                        media.pause();
                    } catch (e) {}
                });
            });
            document.body.classList.remove('drv-modal-open');
        }

        function postAjax(url, payload) {
            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            Object.keys(payload || {}).forEach(function (k) {
                if (payload[k] !== undefined && payload[k] !== null) {
                    fd.append(k, payload[k]);
                }
            });
            return fetch(url, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) {
                return r.json();
            });
        }

        function copyText(text) {
            var full = text.indexOf('http') === 0 ? text : (window.location.origin + text);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(full).then(function () {
                    showToast('Link copiado para a área de transferência!');
                }).catch(function () {
                    fallbackCopy(full);
                });
            } else {
                fallbackCopy(full);
            }
        }

        function fallbackCopy(val) {
            var ta = document.createElement('textarea');
            ta.value = val;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                showToast('Link copiado!');
            } catch (e) {
                showToast('Copie manualmente: ' + val, 'error');
            }
            document.body.removeChild(ta);
        }

        // Escape key closes modals
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAllModals();
            }
        });

        // -------------------------------------------------------------
        // Upload queue (modal + workspace drag & drop)
        // -------------------------------------------------------------
        var upCourses = root.querySelector('[data-drv-up-courses]');
        var upSites = root.querySelector('[data-drv-up-sites]');
        var upTeam = root.querySelector('[data-drv-up-team]');
        var upNotes = root.querySelector('[data-drv-up-notes]');
        var upQueue = root.querySelector('[data-drv-upload-queue]');
        var upDoneBtn = root.querySelector('[data-drv-upload-done]');
        var filePicker = root.querySelector('[data-drv-file-picker]');
        var folderPicker = root.querySelector('[data-drv-folder-picker]');
        var modalDropzone = root.querySelector('[data-drv-modal-dropzone]');
        var dropOverlay = root.querySelector('[data-drv-drop-overlay]');
        var uploadedCount = 0;

        function extractDroppedFiles(dataTransfer) {
            return new Promise(function (resolve) {
                var items = dataTransfer && dataTransfer.items ? Array.prototype.slice.call(dataTransfer.items) : [];
                var hasEntryApi = items.length > 0 && typeof items[0].webkitGetAsEntry === 'function';
                if (!hasEntryApi) {
                    resolve(Array.prototype.slice.call((dataTransfer && dataTransfer.files) || []));
                    return;
                }
                var collected = [];
                var pending = 0;
                function doneCheck() {
                    if (pending === 0) {
                        resolve(collected);
                    }
                }
                function walkEntry(entry, prefix) {
                    if (!entry) return;
                    if (entry.isFile) {
                        pending++;
                        entry.file(function (file) {
                            file._drvRelativePath = prefix ? (prefix + '/' + file.name) : file.name;
                            collected.push(file);
                            pending--;
                            doneCheck();
                        }, function () {
                            pending--;
                            doneCheck();
                        });
                    } else if (entry.isDirectory) {
                        var dirReader = entry.createReader();
                        var nextPrefix = prefix ? (prefix + '/' + entry.name) : entry.name;
                        pending++;
                        function readBatch() {
                            dirReader.readEntries(function (entries) {
                                if (!entries || !entries.length) {
                                    pending--;
                                    doneCheck();
                                    return;
                                }
                                entries.forEach(function (child) {
                                    walkEntry(child, nextPrefix);
                                });
                                readBatch();
                            }, function () {
                                pending--;
                                doneCheck();
                            });
                        }
                        readBatch();
                    }
                }
                items.forEach(function (item) {
                    var entry = item.webkitGetAsEntry ? item.webkitGetAsEntry() : null;
                    if (entry) {
                        walkEntry(entry, '');
                    }
                });
                doneCheck();
            });
        }

        function uploadFilesList(fileList) {
            var arr = Array.prototype.slice.call(fileList || []).filter(function (f) {
                return f && f.name !== '.DS_Store' && f.name !== 'Thumbs.db';
            });
            if (!arr.length || !uploadUrl) {
                return;
            }
            openModal('upload');

            // Upload sequentially so nested directories are created cleanly without race conditions
            var idx = 0;
            function next() {
                if (idx >= arr.length) {
                    return;
                }
                var file = arr[idx++];
                var relPath = file._drvRelativePath || file.webkitRelativePath || '';
                var row = document.createElement('div');
                row.className = 'drv-queue-item';
                row.innerHTML =
                    '<div class="drv-queue-top"><strong class="drv-queue-name"></strong><span class="drv-queue-pct">0%</span></div>' +
                    '<div class="drv-queue-bar"><span style="width: 0%"></span></div>' +
                    '<div class="drv-queue-msg"></div>';
                row.querySelector('.drv-queue-name').textContent = relPath || file.name;
                var pctEl = row.querySelector('.drv-queue-pct');
                var barEl = row.querySelector('.drv-queue-bar > span');
                var msgEl = row.querySelector('.drv-queue-msg');

                if (upQueue) {
                    upQueue.appendChild(row);
                }

                if (file.size > 250 * 1024 * 1024) {
                    row.classList.add('is-error');
                    pctEl.textContent = 'Erro';
                    msgEl.textContent = 'Arquivo excede o limite de 250 MB.';
                    next();
                    return;
                }

                var fd = new FormData();
                fd.append('file', file);
                fd.append(csrfParam, csrfToken);
                if (folderId) {
                    fd.append('folder_id', folderId);
                }
                if (relPath) {
                    fd.append('relative_path', relPath);
                }
                if (upCourses && upCourses.checked) {
                    fd.append('use_in_courses', '1');
                }
                if (upSites && upSites.checked) {
                    fd.append('use_in_sites', '1');
                }
                fd.append('visibility', (upTeam && upTeam.checked) ? 'team' : 'private');
                if (upNotes && upNotes.value.trim()) {
                    fd.append('usage_notes', upNotes.value.trim());
                }

                var xhr = new XMLHttpRequest();
                xhr.open('POST', uploadUrl, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                xhr.upload.onprogress = function (evt) {
                    if (evt.lengthComputable && evt.total > 0) {
                        var pct = Math.min(100, Math.round((evt.loaded / evt.total) * 100));
                        pctEl.textContent = pct + '%';
                        barEl.style.width = pct + '%';
                    }
                };

                xhr.onload = function () {
                    var res = null;
                    try {
                        res = JSON.parse(xhr.responseText || '{}');
                    } catch (e) {}

                    if (xhr.status >= 200 && xhr.status < 300 && res && res.ok) {
                        uploadedCount++;
                        row.classList.add('is-done');
                        pctEl.textContent = 'Enviado';
                        barEl.style.width = '100%';
                        var destNote = res.folder_path ? (' → ' + res.folder_path) : '';
                        msgEl.textContent = (res.file ? res.file.size_label : 'Concluído') + destNote;
                        if (upDoneBtn) {
                            upDoneBtn.classList.remove('is-hidden');
                        }
                    } else {
                        row.classList.add('is-error');
                        pctEl.textContent = 'Erro';
                        msgEl.textContent = (res && res.error) ? res.error : 'Não foi possível enviar este arquivo.';
                    }
                    next();
                };

                xhr.onerror = function () {
                    row.classList.add('is-error');
                    pctEl.textContent = 'Erro';
                    msgEl.textContent = 'Falha de conexão durante o envio.';
                    next();
                };

                xhr.send(fd);
            }
            next();
        }

        if (filePicker) {
            filePicker.addEventListener('change', function () {
                if (filePicker.files && filePicker.files.length) {
                    uploadFilesList(filePicker.files);
                    filePicker.value = '';
                }
            });
        }

        if (folderPicker) {
            folderPicker.addEventListener('change', function () {
                if (folderPicker.files && folderPicker.files.length) {
                    uploadFilesList(folderPicker.files);
                    folderPicker.value = '';
                }
            });
        }

        if (modalDropzone) {
            ['dragenter', 'dragover'].forEach(function (ev) {
                modalDropzone.addEventListener(ev, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    modalDropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                modalDropzone.addEventListener(ev, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    modalDropzone.classList.remove('is-dragover');
                });
            });
            modalDropzone.addEventListener('drop', function (e) {
                if (e.dataTransfer) {
                    extractDroppedFiles(e.dataTransfer).then(function (files) {
                        if (files && files.length) {
                            uploadFilesList(files);
                        }
                    });
                }
            });
        }

        if (dropOverlay) {
            var dragDepth = 0;
            root.addEventListener('dragenter', function (e) {
                if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') !== -1) {
                    dragDepth++;
                    dropOverlay.classList.add('is-visible');
                }
            });
            root.addEventListener('dragover', function (e) {
                if (dropOverlay.classList.contains('is-visible')) {
                    e.preventDefault();
                }
            });
            root.addEventListener('dragleave', function () {
                dragDepth = Math.max(0, dragDepth - 1);
                if (dragDepth === 0) {
                    dropOverlay.classList.remove('is-visible');
                }
            });
            root.addEventListener('drop', function (e) {
                if (dropOverlay.classList.contains('is-visible')) {
                    e.preventDefault();
                    dragDepth = 0;
                    dropOverlay.classList.remove('is-visible');
                    if (e.dataTransfer) {
                        extractDroppedFiles(e.dataTransfer).then(function (files) {
                            if (files && files.length) {
                                uploadFilesList(files);
                            }
                        });
                    }
                }
            });
        }

        if (upDoneBtn) {
            upDoneBtn.addEventListener('click', function () {
                window.location.reload();
            });
        }

        // -------------------------------------------------------------
        // Folder Modal (Create / Rename)
        // -------------------------------------------------------------
        var folderForm = root.querySelector('[data-drv-folder-form]');
        var folderHeading = root.querySelector('[data-drv-folder-heading]');
        var folderNameInput = root.querySelector('[data-drv-folder-name]');
        var folderVisSelect = root.querySelector('[data-drv-folder-vis]');
        var folderSubmitBtn = root.querySelector('[data-drv-folder-submit]');

        // -------------------------------------------------------------
        // Share & Usage Modal
        // -------------------------------------------------------------
        var shareState = { itemType: 'file', itemId: 0, ownerId: 0, shares: [], canManage: false };
        var shareItemName = root.querySelector('[data-drv-share-item-name]');
        var shareUsageSec = root.querySelector('[data-drv-share-usage-section]');
        var shareAccessSec = root.querySelector('[data-drv-share-access-section]');
        var sharePeopleSec = root.querySelector('[data-drv-share-people-section]');
        var shareLinkSec = root.querySelector('[data-drv-share-link-section]');
        var shareCoursesChk = root.querySelector('[data-drv-share-courses]');
        var shareSitesChk = root.querySelector('[data-drv-share-sites]');
        var shareNotesInp = root.querySelector('[data-drv-share-notes]');
        var shareUserSelect = root.querySelector('[data-drv-share-user-select]');
        var sharePermSelect = root.querySelector('[data-drv-share-perm-select]');
        var shareListEl = root.querySelector('[data-drv-share-list]');
        var shareUrlInp = root.querySelector('[data-drv-share-url-input]');

        function renderShareUsers() {
            if (shareUserSelect) {
                var existingIds = {};
                existingIds[shareState.ownerId] = true;
                shareState.shares.forEach(function (s) { existingIds[s.user_id] = true; });
                shareUserSelect.innerHTML = '<option value="">Escolha um colega da equipe...</option>';
                teamUsers.forEach(function (u) {
                    if (!existingIds[u.id]) {
                        var opt = document.createElement('option');
                        opt.value = String(u.id);
                        opt.textContent = u.name + ' (@' + u.username + ')';
                        shareUserSelect.appendChild(opt);
                    }
                });
            }

            if (!shareListEl) {
                return;
            }
            shareListEl.innerHTML = '';

            if (!shareState.shares.length) {
                shareListEl.innerHTML = '<p class="drv-share-empty">Nenhum usuário individual adicionado.</p>';
                return;
            }

            shareState.shares.forEach(function (entry, idx) {
                var row = document.createElement('div');
                row.className = 'drv-share-person';

                var info = document.createElement('div');
                info.className = 'drv-share-person-info';
                var strong = document.createElement('strong');
                strong.textContent = entry.name;
                var small = document.createElement('small');
                small.textContent = '@' + (entry.username || '');
                info.appendChild(strong);
                info.appendChild(small);

                var controls = document.createElement('div');
                controls.className = 'drv-share-person-controls';

                var sel = document.createElement('select');
                sel.className = 'form-control input-sm';
                sel.disabled = !shareState.canManage;
                sel.innerHTML =
                    '<option value="view">Visualizar</option>' +
                    '<option value="edit">Editar</option>';
                sel.value = entry.permission || 'view';
                sel.addEventListener('change', function () {
                    shareState.shares[idx].permission = sel.value;
                });
                controls.appendChild(sel);

                if (shareState.canManage) {
                    var rm = document.createElement('button');
                    rm.type = 'button';
                    rm.className = 'drv-icon-btn drv-icon-btn--danger';
                    rm.title = 'Remover acesso';
                    rm.innerHTML = '<i class="fa fa-times"></i>';
                    rm.addEventListener('click', function () {
                        shareState.shares.splice(idx, 1);
                        renderShareUsers();
                    });
                    controls.appendChild(rm);
                }

                row.appendChild(info);
                row.appendChild(controls);
                shareListEl.appendChild(row);
            });
        }

        function openShareModal(itemType, itemId) {
            fetch(shareInfoUrl + '?item_type=' + encodeURIComponent(itemType) + '&item_id=' + encodeURIComponent(itemId), {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !data.ok) {
                        showToast((data && data.error) || 'Erro ao carregar compartilhamento.', 'error');
                        return;
                    }
                    shareState = {
                        itemType: data.item_type,
                        itemId: data.item_id,
                        ownerId: data.owner_id,
                        shares: data.shares || [],
                        canManage: !!data.can_manage
                    };

                    if (shareItemName) {
                        shareItemName.textContent = data.name || '';
                    }

                    var isFile = data.item_type === 'file';
                    if (shareUsageSec) {
                        shareUsageSec.classList.toggle('is-hidden', !isFile);
                    }
                    if (shareLinkSec) {
                        shareLinkSec.classList.toggle('is-hidden', !isFile);
                    }
                    if (shareCoursesChk) {
                        shareCoursesChk.checked = !!data.use_in_courses;
                        shareCoursesChk.disabled = !data.can_edit;
                    }
                    if (shareSitesChk) {
                        shareSitesChk.checked = !!data.use_in_sites;
                        shareSitesChk.disabled = !data.can_edit;
                    }
                    if (shareNotesInp) {
                        shareNotesInp.value = data.usage_notes || '';
                        shareNotesInp.disabled = !data.can_edit;
                    }
                    if (shareUrlInp && isFile) {
                        shareUrlInp.value = window.location.origin + (data.url || '');
                    }

                    if (shareAccessSec) {
                        shareAccessSec.classList.toggle('is-hidden', !data.can_manage);
                    }
                    if (sharePeopleSec) {
                        sharePeopleSec.classList.toggle('is-hidden', !data.can_manage && !shareState.shares.length);
                    }

                    root.querySelectorAll('[data-drv-share-vis]').forEach(function (radio) {
                        radio.checked = radio.value === data.visibility;
                        radio.disabled = !data.can_manage;
                    });

                    renderShareUsers();
                    openModal('share');
                })
                .catch(function () {
                    showToast('Erro de rede ao abrir compartilhamento.', 'error');
                });
        }

        // -------------------------------------------------------------
        // Preview Modal
        // -------------------------------------------------------------
        var previewFile = null;
        var previewNameEl = root.querySelector('[data-drv-preview-name]');
        var previewMetaEl = root.querySelector('[data-drv-preview-meta]');
        var previewStageEl = root.querySelector('[data-drv-preview-stage]');
        var previewBadgesEl = root.querySelector('[data-drv-preview-badges]');
        var previewDescEl = root.querySelector('[data-drv-preview-desc]');
        var previewDownloadEl = root.querySelector('[data-drv-preview-download]');

        var TEXT_PREVIEW_EXTS = ['md', 'markdown', 'txt', 'json', 'csv', 'yml', 'yaml', 'xml', 'log', 'ini', 'sql'];

        function isTextPreviewExt(ext) {
            return TEXT_PREVIEW_EXTS.indexOf(String(ext || '').toLowerCase()) !== -1;
        }

        function escHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function mdInline(line) {
            var s = escHtml(line);
            s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
            s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
            s = s.replace(/__([^_]+)__/g, '<strong>$1</strong>');
            s = s.replace(/~~([^~]+)~~/g, '<del>$1</del>');
            s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
            s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
            return s;
        }

        function renderSimpleMarkdown(md) {
            var text = String(md || '').replace(/\r\n/g, '\n');
            var blocks = [];
            text = text.replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, function (_, lang, code) {
                var idx = blocks.length;
                blocks.push('<pre><code>' + escHtml(code.replace(/\n$/, '')) + '</code></pre>');
                return '@@DRV_CODE_' + idx + '@@';
            });
            var lines = text.split('\n');
            var out = [];
            var inUl = false;
            var inOl = false;
            var inTable = false;
            function closeAll() {
                if (inUl) { out.push('</ul>'); inUl = false; }
                if (inOl) { out.push('</ol>'); inOl = false; }
                if (inTable) { out.push('</tbody></table>'); inTable = false; }
            }
            for (var i = 0; i < lines.length; i++) {
                var raw = lines[i];
                var trim = raw.trim();
                if (/^@@DRV_CODE_(\d+)@@$/.test(trim)) {
                    closeAll();
                    out.push(blocks[parseInt(trim.match(/\d+/)[0], 10)] || '');
                    continue;
                }
                if (trim === '') { closeAll(); continue; }
                if (/^---+$/.test(trim) || /^\*\*\*+$/.test(trim)) { closeAll(); out.push('<hr>'); continue; }
                if (trim.indexOf('|') !== -1 && i + 1 < lines.length && /^\|?[\s:-]+\|[\s|:-]+$/.test(lines[i + 1].trim())) {
                    closeAll();
                    var ths = trim.replace(/^\||\|$/g, '').split('|').map(function (c) { return '<th>' + mdInline(c.trim()) + '</th>'; }).join('');
                    out.push('<table><thead><tr>' + ths + '</tr></thead><tbody>');
                    inTable = true;
                    i++;
                    continue;
                }
                if (inTable) {
                    if (trim.indexOf('|') !== -1) {
                        var tds = trim.replace(/^\||\|$/g, '').split('|').map(function (c) { return '<td>' + mdInline(c.trim()) + '</td>'; }).join('');
                        out.push('<tr>' + tds + '</tr>');
                        continue;
                    }
                    out.push('</tbody></table>');
                    inTable = false;
                }
                var hm = raw.match(/^(#{1,6})\s+(.+)$/);
                if (hm) { closeAll(); out.push('<h' + hm[1].length + '>' + mdInline(hm[2]) + '</h' + hm[1].length + '>'); continue; }
                if (/^>\s?/.test(raw)) { closeAll(); out.push('<blockquote>' + mdInline(raw.replace(/^>\s?/, '')) + '</blockquote>'); continue; }
                var ulm = raw.match(/^\s*[-*+]\s+(.+)$/);
                if (ulm) {
                    if (inOl) { out.push('</ol>'); inOl = false; }
                    if (!inUl) { out.push('<ul>'); inUl = true; }
                    out.push('<li>' + mdInline(ulm[1]) + '</li>');
                    continue;
                }
                var olm = raw.match(/^\s*\d+\.\s+(.+)$/);
                if (olm) {
                    if (inUl) { out.push('</ul>'); inUl = false; }
                    if (!inOl) { out.push('<ol>'); inOl = true; }
                    out.push('<li>' + mdInline(olm[1]) + '</li>');
                    continue;
                }
                closeAll();
                out.push('<p>' + mdInline(raw) + '</p>');
            }
            closeAll();
            return out.join('\n');
        }

        function renderTextOrMarkdownPreview(container, fileData) {
            var viewer = document.createElement('div');
            viewer.className = 'drv-md-viewer';
            viewer.innerHTML = '<div class="drv-md-loading"><i class="fa fa-spinner fa-spin"></i> Carregando conteúdo...</div>';
            container.appendChild(viewer);

            var url = contentUrlTemplate.replace(/([=\/])0($|[&#?\/])/, '$1' + String(fileData.id) + '$2');
            fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || !d.ok) {
                        viewer.innerHTML = '<div class="drv-md-loading">' + escHtml((d && d.error) || 'Não foi possível ler o arquivo.') + '</div>';
                        return;
                    }
                    var isMd = !!d.is_markdown;
                    var rawText = String(d.content || '');
                    var bar = document.createElement('div');
                    bar.className = 'drv-md-bar';

                    var left = document.createElement('div');
                    if (isMd) {
                        left.className = 'drv-md-tabs';
                        left.innerHTML = '<button type="button" class="is-active" data-md-tab="rendered">Visualizar Markdown</button><button type="button" data-md-tab="raw">Código .md</button>';
                    } else {
                        left.innerHTML = '<strong style="font-size:12px;">.' + escHtml(d.extension || 'txt').toUpperCase() + '</strong>';
                    }

                    var copyBtn = document.createElement('button');
                    copyBtn.type = 'button';
                    copyBtn.className = 'btn btn-light btn-xs';
                    copyBtn.innerHTML = '<i class="fa fa-copy"></i> Copiar conteúdo';
                    copyBtn.addEventListener('click', function () {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(rawText).then(function () {
                                showToast('Conteúdo copiado!');
                            });
                        }
                    });

                    bar.appendChild(left);
                    bar.appendChild(copyBtn);

                    var renderedEl = document.createElement('div');
                    renderedEl.className = 'drv-md-body';
                    if (isMd) {
                        renderedEl.innerHTML = renderSimpleMarkdown(rawText);
                    }

                    var rawEl = document.createElement('pre');
                    rawEl.className = 'drv-md-raw';
                    rawEl.textContent = rawText;

                    viewer.innerHTML = '';
                    viewer.appendChild(bar);
                    if (isMd) {
                        rawEl.style.display = 'none';
                        viewer.appendChild(renderedEl);
                        viewer.appendChild(rawEl);
                        left.querySelectorAll('[data-md-tab]').forEach(function (tBtn) {
                            tBtn.addEventListener('click', function () {
                                var mode = tBtn.getAttribute('data-md-tab');
                                left.querySelectorAll('[data-md-tab]').forEach(function (b) { b.classList.toggle('is-active', b === tBtn); });
                                renderedEl.style.display = mode === 'rendered' ? '' : 'none';
                                rawEl.style.display = mode === 'raw' ? '' : 'none';
                            });
                        });
                    } else {
                        viewer.appendChild(rawEl);
                    }
                })
                .catch(function () {
                    viewer.innerHTML = '<div class="drv-md-loading">Erro de rede ao carregar o arquivo.</div>';
                });
        }

        function openPreviewModal(fileData) {
            previewFile = fileData;
            if (previewNameEl) {
                previewNameEl.textContent = fileData.name;
            }
            if (previewMetaEl) {
                previewMetaEl.textContent = fileData.media_label + ' · ' + fileData.size_label + ' · Enviado por ' + fileData.owner_name + ' em ' + fileData.updated_label;
            }
            if (previewDownloadEl) {
                previewDownloadEl.href = fileData.download_url;
            }
            if (previewStageEl) {
                previewStageEl.innerHTML = '';
                if (fileData.media_type === 'image') {
                    var img = document.createElement('img');
                    img.src = fileData.url;
                    img.alt = fileData.name;
                    img.className = 'drv-preview-img';
                    previewStageEl.appendChild(img);
                } else if (fileData.media_type === 'video') {
                    var vid = document.createElement('video');
                    vid.controls = true;
                    vid.playsInline = true;
                    vid.className = 'drv-preview-video';
                    var src = document.createElement('source');
                    src.src = fileData.url;
                    if (fileData.mime_type) {
                        src.type = fileData.mime_type;
                    }
                    vid.appendChild(src);
                    previewStageEl.appendChild(vid);
                } else if (fileData.media_type === 'audio') {
                    var wrap = document.createElement('div');
                    wrap.className = 'drv-preview-audio-box';
                    wrap.innerHTML = '<i class="fa fa-music"></i>';
                    var aud = document.createElement('audio');
                    aud.controls = true;
                    aud.src = fileData.url;
                    wrap.appendChild(aud);
                    previewStageEl.appendChild(wrap);
                } else if (fileData.media_type === 'pdf') {
                    var iframe = document.createElement('iframe');
                    iframe.src = fileData.url;
                    iframe.className = 'drv-preview-pdf';
                    iframe.title = fileData.name;
                    previewStageEl.appendChild(iframe);
                } else if (isTextPreviewExt(fileData.extension)) {
                    renderTextOrMarkdownPreview(previewStageEl, fileData);
                } else {
                    var box = document.createElement('div');
                    box.className = 'drv-preview-fallback';
                    var iconEl = document.createElement('i');
                    iconEl.className = 'fa ' + (fileData.media_icon || 'fa-file-o');
                    var titleEl = document.createElement('strong');
                    titleEl.textContent = fileData.original_name || fileData.name || '';
                    var hintEl = document.createElement('span');
                    hintEl.textContent = 'Visualização direta indisponível para este formato. Clique em Baixar abaixo.';
                    box.appendChild(iconEl);
                    box.appendChild(titleEl);
                    box.appendChild(hintEl);
                    previewStageEl.appendChild(box);
                }
            }

            if (previewBadgesEl) {
                var html = '';
                if (fileData.use_in_courses) {
                    html += '<span class="drv-usage-pill drv-usage-pill--courses is-on"><i class="fa fa-graduation-cap"></i> Usado em Cursos</span>';
                }
                if (fileData.use_in_sites) {
                    html += '<span class="drv-usage-pill drv-usage-pill--sites is-on"><i class="fa fa-globe"></i> Usado em Sites</span>';
                }
                if (fileData.is_team) {
                    html += '<span class="drv-pill drv-pill--team"><i class="fa fa-users"></i> Equipe</span>';
                }
                if (fileData.usage_notes) {
                    html += '<span class="drv-pill drv-pill--note"><i class="fa fa-tag"></i> ' + $('<div>').text(fileData.usage_notes).html() + '</span>';
                }
                previewBadgesEl.innerHTML = html;
            }

            if (previewDescEl) {
                previewDescEl.textContent = fileData.description || '';
                previewDescEl.classList.toggle('is-hidden', !fileData.description);
            }

            openModal('preview');
        }

        // -------------------------------------------------------------
        // Edit / Move File Modal
        // -------------------------------------------------------------
        var editFileCtx = { updateUrl: '', moveUrl: '', origFolderId: '' };
        var efName = root.querySelector('[data-drv-ef-name]');
        var efDesc = root.querySelector('[data-drv-ef-desc]');
        var efNotes = root.querySelector('[data-drv-ef-notes]');
        var efFolder = root.querySelector('[data-drv-ef-folder]');

        // -------------------------------------------------------------
        // Delegated Click Handlers
        // -------------------------------------------------------------
        root.addEventListener('click', function (evt) {
            // Close modal
            if (evt.target.closest('[data-drv-close-modal]')) {
                var wasUploadWithFiles = uploadedCount > 0 && evt.target.closest('[data-drv-modal="upload"]');
                closeAllModals();
                if (wasUploadWithFiles) {
                    window.location.reload();
                }
                return;
            }

            // Open Upload modal
            if (evt.target.closest('[data-drv-open-upload]')) {
                if (upQueue) {
                    upQueue.innerHTML = '';
                }
                uploadedCount = 0;
                if (upDoneBtn) {
                    upDoneBtn.classList.add('is-hidden');
                }
                openModal('upload');
                return;
            }

            // Open Folder upload picker directly
            if (evt.target.closest('[data-drv-open-folder-upload]')) {
                if (upQueue) {
                    upQueue.innerHTML = '';
                }
                uploadedCount = 0;
                if (upDoneBtn) {
                    upDoneBtn.classList.add('is-hidden');
                }
                if (folderPicker) {
                    folderPicker.click();
                } else {
                    openModal('upload');
                }
                return;
            }

            // Open New Folder / Subfolder modal
            var openFolderBtn = evt.target.closest('[data-drv-open-folder]');
            if (openFolderBtn) {
                var targetParentId = openFolderBtn.getAttribute('data-parent-id');
                var targetParentName = openFolderBtn.getAttribute('data-parent-name') || '';
                var folderParentWrap = root.querySelector('[data-drv-folder-parent-wrap]');
                var folderParentSelect = root.querySelector('[data-drv-folder-parent]');
                if (folderForm) {
                    folderForm.setAttribute('action', folderCreateUrl);
                }
                if (folderParentWrap) {
                    folderParentWrap.style.display = '';
                }
                if (folderParentSelect) {
                    folderParentSelect.value = (targetParentId !== null && targetParentId !== '') ? targetParentId : (folderId || '');
                }
                if (folderHeading) {
                    if (targetParentName) {
                        folderHeading.innerHTML = '<i class="fa fa-folder-o"></i> Nova subpasta em ' + $('<div>').text(targetParentName).html();
                    } else if (folderId) {
                        folderHeading.innerHTML = '<i class="fa fa-folder-o"></i> Nova subpasta';
                    } else {
                        folderHeading.innerHTML = '<i class="fa fa-folder-o"></i> Nova pasta';
                    }
                }
                if (folderNameInput) {
                    folderNameInput.value = '';
                }
                if (folderSubmitBtn) {
                    folderSubmitBtn.innerHTML = '<i class="fa fa-check"></i> ' + ((targetParentId || folderId) ? 'Criar subpasta' : 'Criar pasta');
                }
                openModal('folder');
                setTimeout(function () { if (folderNameInput) folderNameInput.focus(); }, 60);
                return;
            }

            // Open Rename Folder modal
            var renBtn = evt.target.closest('[data-drv-rename-folder]');
            if (renBtn) {
                var folderParentWrapRen = root.querySelector('[data-drv-folder-parent-wrap]');
                if (folderParentWrapRen) {
                    folderParentWrapRen.style.display = 'none';
                }
                if (folderForm) {
                    folderForm.setAttribute('action', renBtn.getAttribute('data-folder-url'));
                }
                if (folderHeading) {
                    folderHeading.innerHTML = '<i class="fa fa-pencil"></i> Editar pasta';
                }
                if (folderNameInput) {
                    folderNameInput.value = renBtn.getAttribute('data-folder-name') || '';
                }
                var fColor = renBtn.getAttribute('data-folder-color') || '#3d5aff';
                root.querySelectorAll('#drv-modal-folder input[name="color"]').forEach(function (r) {
                    r.checked = r.value.toLowerCase() === fColor.toLowerCase();
                });
                if (folderVisSelect) {
                    folderVisSelect.value = renBtn.getAttribute('data-folder-visibility') || 'private';
                }
                if (folderSubmitBtn) {
                    folderSubmitBtn.innerHTML = '<i class="fa fa-save"></i> Salvar pasta';
                }
                openModal('folder');
                setTimeout(function () { if (folderNameInput) folderNameInput.focus(); }, 60);
                return;
            }

            // Toggle Star (folder or file)
            var starBtn = evt.target.closest('[data-drv-star-url]');
            if (starBtn) {
                evt.preventDefault();
                evt.stopPropagation();
                postAjax(starBtn.getAttribute('data-drv-star-url'), {}).then(function (res) {
                    if (res && res.ok) {
                        starBtn.classList.toggle('is-starred', !!res.is_starred);
                        var ic = starBtn.querySelector('i');
                        if (ic) {
                            ic.className = 'fa ' + (res.is_starred ? 'fa-star' : 'fa-star-o');
                        }
                        showToast(res.is_starred ? 'Adicionado aos favoritos.' : 'Removido dos favoritos.');
                    }
                });
                return;
            }

            // Toggle Usage (Cursos / Sites) directly on card or list row
            var usageBtn = evt.target.closest('[data-drv-toggle-usage]');
            if (usageBtn && !usageBtn.disabled) {
                evt.preventDefault();
                evt.stopPropagation();
                var target = usageBtn.getAttribute('data-drv-toggle-usage');
                var nextVal = usageBtn.classList.contains('is-on') ? 0 : 1;
                var payload = { auto_team: '1' };
                if (target === 'courses') {
                    payload.use_in_courses = nextVal;
                } else {
                    payload.use_in_sites = nextVal;
                }
                postAjax(usageBtn.getAttribute('data-usage-url'), payload).then(function (res) {
                    if (res && res.ok) {
                        usageBtn.classList.toggle('is-on', nextVal === 1);
                        var host = usageBtn.closest('[data-drv-file-json]');
                        if (host && res.file) {
                            host.setAttribute('data-drv-file-json', JSON.stringify(res.file));
                        }
                        var destLabel = target === 'courses' ? 'Cursos' : 'Sites';
                        showToast(nextVal === 1 ? 'Marcado para uso em ' + destLabel + '!' : 'Desmarcado de ' + destLabel + '.');
                    } else {
                        showToast((res && res.error) || 'Não foi possível atualizar.', 'error');
                    }
                });
                return;
            }

            // Copy direct URL
            var copyBtn = evt.target.closest('[data-drv-copy-url]');
            if (copyBtn) {
                evt.preventDefault();
                copyText(copyBtn.getAttribute('data-drv-copy-url') || '');
                return;
            }

            // Open Share modal
            var shareBtn = evt.target.closest('[data-drv-open-share]');
            if (shareBtn) {
                evt.preventDefault();
                evt.stopPropagation();
                openShareModal(shareBtn.getAttribute('data-item-type'), shareBtn.getAttribute('data-item-id'));
                return;
            }

            // Add colleague in Share modal
            if (evt.target.closest('[data-drv-share-add-btn]')) {
                if (!shareUserSelect || !shareUserSelect.value) {
                    return;
                }
                var uid = parseInt(shareUserSelect.value, 10);
                var perm = sharePermSelect ? sharePermSelect.value : 'view';
                var found = teamUsers.filter(function (u) { return u.id === uid; })[0];
                if (found) {
                    shareState.shares.push({
                        user_id: found.id,
                        name: found.name,
                        username: found.username,
                        permission: perm
                    });
                    renderShareUsers();
                }
                return;
            }

            // Copy URL inside Share modal
            if (evt.target.closest('[data-drv-share-copy-btn]')) {
                if (shareUrlInp && shareUrlInp.value) {
                    copyText(shareUrlInp.value);
                }
                return;
            }

            // Save Share & Usage modal
            if (evt.target.closest('[data-drv-share-save-btn]')) {
                var visRadio = root.querySelector('[data-drv-share-vis]:checked');
                var payload = {
                    item_type: shareState.itemType,
                    item_id: shareState.itemId,
                    visibility: visRadio ? visRadio.value : 'private',
                    shares_json: JSON.stringify(shareState.shares.map(function (s) {
                        return { user_id: s.user_id, permission: s.permission };
                    }))
                };
                if (shareState.itemType === 'file') {
                    payload.use_in_courses = (shareCoursesChk && shareCoursesChk.checked) ? 1 : 0;
                    payload.use_in_sites = (shareSitesChk && shareSitesChk.checked) ? 1 : 0;
                    payload.usage_notes = shareNotesInp ? shareNotesInp.value.trim() : '';
                }
                postAjax(shareSaveUrl, payload).then(function (res) {
                    if (res && res.ok) {
                        closeAllModals();
                        showToast('Compartilhamento e uso salvos!');
                        setTimeout(function () { window.location.reload(); }, 450);
                    } else {
                        showToast((res && res.error) || 'Erro ao salvar.', 'error');
                    }
                });
                return;
            }

            // Open Preview modal
            var prevBtn = evt.target.closest('[data-drv-open-preview]');
            if (prevBtn && !evt.target.closest('[data-drv-star-url]')) {
                var holder = prevBtn.closest('[data-drv-file-json]');
                if (holder) {
                    try {
                        openPreviewModal(JSON.parse(holder.getAttribute('data-drv-file-json')));
                    } catch (e) {}
                }
                return;
            }

            // Preview modal actions
            if (evt.target.closest('[data-drv-preview-copy]') && previewFile) {
                copyText(previewFile.url);
                return;
            }
            if (evt.target.closest('[data-drv-preview-share]') && previewFile) {
                var targetId = previewFile.id;
                closeAllModals();
                openShareModal('file', targetId);
                return;
            }

            // Open Edit/Move file modal
            var efBtn = evt.target.closest('[data-drv-open-edit-file]');
            if (efBtn) {
                var card = efBtn.closest('[data-drv-file-json]');
                if (!card) {
                    return;
                }
                var fData = JSON.parse(card.getAttribute('data-drv-file-json'));
                editFileCtx = {
                    updateUrl: efBtn.getAttribute('data-update-url') || '',
                    moveUrl: efBtn.getAttribute('data-move-url') || '',
                    origFolderId: fData.folder_id ? String(fData.folder_id) : ''
                };
                if (efName) efName.value = fData.name || '';
                if (efDesc) efDesc.value = fData.description || '';
                if (efNotes) efNotes.value = fData.usage_notes || '';
                if (efFolder) efFolder.value = editFileCtx.origFolderId;
                openModal('edit-file');
                return;
            }

            // Save Edit/Move file
            if (evt.target.closest('[data-drv-ef-save]')) {
                var newName = efName ? efName.value.trim() : '';
                if (!newName) {
                    showToast('Informe o nome do arquivo.', 'error');
                    return;
                }
                var newFolder = efFolder ? efFolder.value : '';
                postAjax(editFileCtx.updateUrl, {
                    name: newName,
                    description: efDesc ? efDesc.value.trim() : '',
                    usage_notes: efNotes ? efNotes.value.trim() : ''
                }).then(function (res) {
                    if (!res || !res.ok) {
                        showToast((res && res.error) || 'Erro ao salvar.', 'error');
                        return;
                    }
                    if (newFolder !== editFileCtx.origFolderId && editFileCtx.moveUrl) {
                        return postAjax(editFileCtx.moveUrl, { folder_id: newFolder }).then(function () {
                            closeAllModals();
                            window.location.reload();
                        });
                    }
                    closeAllModals();
                    window.location.reload();
                });
                return;
            }

            // Generic POST action (trash / restore / delete)
            var postBtn = evt.target.closest('[data-drv-post]');
            if (postBtn) {
                evt.preventDefault();
                evt.stopPropagation();
                var confirmMsg = postBtn.getAttribute('data-drv-confirm');
                if (confirmMsg && !window.confirm(confirmMsg)) {
                    return;
                }
                postAjax(postBtn.getAttribute('data-drv-post'), {}).then(function (res) {
                    if (res && res.ok) {
                        window.location.reload();
                    } else {
                        showToast((res && res.error) || 'Ação não pôde ser concluída.', 'error');
                    }
                });
            }
        });
    }

    module.export({
        init: init,
        initOnPjaxLoad: true
    });
});
