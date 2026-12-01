humhub.module('chat', function (module, require, $) {
    'use strict';

    var pollTimer = null;
    var unreadTimer = null;
    var sending = false;

    var EMOJIS = [
        '😀', '😁', '😂', '🤣', '😊', '😍', '😘', '😎',
        '🤔', '😅', '😉', '🙂', '😇', '🥳', '🤩', '😴',
        '😢', '😭', '😡', '🤯', '😬', '🙃', '🤗', '🤝',
        '👍', '👎', '👏', '🙌', '🙏', '💪', '👋', '✌️',
        '❤️', '💙', '💚', '💛', '🧡', '💜', '💯', '🔥',
        '✨', '🎉', '🌟', '🚀', '✅', '☕', '🍕', '📷'
    ];

    function withParams(url, params) {
        var target = new URL(url, window.location.origin);
        Object.keys(params).forEach(function (key) {
            target.searchParams.set(key, params[key]);
        });
        return target.toString();
    }

    function updateBadge(count) {
        var badge = document.querySelector('[data-chat-rail-badge]');
        if (!badge) {
            return;
        }

        count = parseInt(count, 10) || 0;
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.hidden = count <= 0;

        var rail = badge.closest('.modern-rail-chat');
        if (rail) {
            rail.setAttribute('title', count > 0 ? 'Chat (' + count + ')' : 'Chat');
            rail.setAttribute('aria-label', 'Chat' + (count > 0 ? ', ' + count + (count === 1 ? ' mensagem não lida' : ' mensagens não lidas') : ''));
        }
    }

    function updateSupportTab(supportCount) {
        if (typeof supportCount !== 'number' && typeof supportCount !== 'string') {
            return;
        }
        var count = parseInt(supportCount, 10) || 0;
        var page = document.getElementById('chat-page');
        var activeTab = page ? (page.getAttribute('data-chat-tab') || 'internal') : 'internal';
        var show = count > 0 || activeTab === 'support';

        var topTab = document.querySelector('[data-chat-support-tab]');
        if (topTab) {
            topTab.hidden = !show;
        }
        var railBtn = document.querySelector('[data-chat-support-rail]');
        if (railBtn) {
            railBtn.hidden = !show;
        }
        var badge = document.querySelector('[data-chat-support-badge]');
        if (badge) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count <= 0;
        }
    }

    if (!window.__chatDrivePickedBound) {
        window.__chatDrivePickedBound = true;
        document.addEventListener('drive:picked', function (event) {
            var detail = event && event.detail ? event.detail : {};
            if (detail.targetSelector) {
                return;
            }
            if (!document.getElementById('chat-page')) {
                return;
            }
            if (typeof module._onDrivePicked === 'function' && detail.item) {
                module._onDrivePicked(detail.item);
            }
        });
    }

    function removeConversationUnread(userId) {
        var row = document.querySelector('[data-chat-row][data-chat-user-id="' + userId + '"]');
        var pill = row ? row.querySelector('.chat-unread-pill') : null;
        if (pill) {
            pill.parentNode.removeChild(pill);
        }

        var recent = document.querySelector('[data-chat-recent-user="' + userId + '"]');
        var dot = recent ? recent.querySelector('.chat-recent-unread') : null;
        if (dot) {
            dot.parentNode.removeChild(dot);
        }
    }

    function updateConversationCounts() {
        var block = document.querySelector('[data-chat-block="conversations"]');
        var count = block ? block.querySelectorAll('[data-chat-row]').length : 0;
        var sidebarCount = document.querySelector('.chat-sidebar-count');
        if (sidebarCount) {
            sidebarCount.textContent = String(count);
        }
    }

    function syncRecent(partner) {
        var strip = document.querySelector('[data-chat-recent]');
        if (!strip) {
            return;
        }

        var item = strip.querySelector('[data-chat-recent-user="' + partner + '"]');

        if (!item) {
            var row = document.querySelector('[data-chat-row][data-chat-user-id="' + partner + '"]');
            if (!row) {
                return;
            }

            var name = row.getAttribute('data-chat-name') || '';
            item = document.createElement('a');
            item.className = 'chat-recent-item';
            item.href = row.getAttribute('href') || '#';
            item.setAttribute('data-chat-recent-user', partner);
            item.setAttribute('data-chat-name', name);
            item.setAttribute('title', name);
            item.setAttribute('aria-label', name);

            var avatar = row.querySelector('.chat-person-avatar');
            var wrap = document.createElement('span');
            wrap.className = 'chat-recent-avatar';
            if (avatar) {
                wrap.innerHTML = avatar.innerHTML;
            }
            item.appendChild(wrap);

            var label = document.createElement('span');
            label.className = 'chat-recent-name';
            label.textContent = name.split(' ')[0] || name;
            item.appendChild(label);

            strip.insertBefore(item, strip.firstChild);
        }

        strip.querySelectorAll('.chat-recent-item').forEach(function (element) {
            element.classList.remove('is-active');
        });
        item.classList.add('is-active');
        item.classList.remove('chat-row-hidden');

        var dot = item.querySelector('.chat-recent-unread');
        if (dot) {
            dot.parentNode.removeChild(dot);
        }
    }

    function syncSentRow(partner, text, time) {
        var convBlock = document.querySelector('[data-chat-block="conversations"]');
        var row = document.querySelector('[data-chat-row][data-chat-user-id="' + partner + '"]');
        if (!convBlock || !row) {
            return;
        }

        convBlock.querySelectorAll('.chat-list-empty').forEach(function (element) {
            element.parentNode.removeChild(element);
        });

        var snippet = text.replace(/\s+/g, ' ').trim();
        var preview = row.querySelector('.chat-person-preview');
        if (preview) {
            preview.textContent = 'Você: ' + (snippet.length > 56 ? snippet.slice(0, 55) + '…' : snippet);
        }

        var meta = row.querySelector('.chat-person-meta');
        if (meta) {
            meta.innerHTML = '';
            var timeEl = document.createElement('span');
            timeEl.className = 'chat-person-time';
            timeEl.textContent = time || '';
            meta.appendChild(timeEl);
        }

        row.classList.add('is-active');
        row.classList.remove('chat-row-hidden');
        var label = convBlock.querySelector('.chat-list-label');
        convBlock.insertBefore(row, label ? label.nextSibling : convBlock.firstChild);
        updateConversationCounts();

        var peopleBlock = document.querySelector('[data-chat-block="people"]');
        if (peopleBlock && peopleBlock.querySelectorAll('[data-chat-row]').length === 0) {
            peopleBlock.parentNode.removeChild(peopleBlock);
        }

        syncRecent(partner);
    }

    function filterRows() {
        var search = document.querySelector('[data-chat-search]');
        var query = search ? search.value.trim().toLowerCase() : '';
        var noResults = document.querySelector('[data-chat-no-results]');
        var anyVisible = false;

        document.querySelectorAll('[data-chat-block]').forEach(function (block) {
            var visible = 0;
            block.querySelectorAll('[data-chat-row]').forEach(function (row) {
                var match = query === '' || (row.getAttribute('data-chat-name') || '').toLowerCase().indexOf(query) !== -1;
                row.classList.toggle('chat-row-hidden', !match);
                if (match) {
                    visible++;
                }
            });

            block.classList.toggle('chat-block-empty', query !== '' && visible === 0);
            if (visible > 0) {
                anyVisible = true;
            }
        });

        document.querySelectorAll('[data-chat-recent-user]').forEach(function (item) {
            var match = query === '' || (item.getAttribute('data-chat-name') || '').toLowerCase().indexOf(query) !== -1;
            item.classList.toggle('chat-row-hidden', !match);
            if (match) {
                anyVisible = true;
            }
        });

        if (noResults) {
            noResults.hidden = !(query !== '' && !anyVisible);
            noResults.classList.toggle('chat-row-hidden', !(query !== '' && !anyVisible));
        }
    }

    function init() {
        var page = document.getElementById('chat-page');
        if (!page || page.getAttribute('data-chat-ready') === '1') {
            return;
        }
        page.setAttribute('data-chat-ready', '1');

        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
        if (unreadTimer) {
            window.clearInterval(unreadTimer);
            unreadTimer = null;
        }

        var me = parseInt(page.getAttribute('data-chat-me'), 10) || 0;
        var mode = page.getAttribute('data-chat-mode') || 'internal';
        var partner = parseInt(page.getAttribute('data-chat-partner'), 10) || 0;
        var cwId = parseInt(page.getAttribute('data-chat-cw-id'), 10) || 0;
        var messagesUrl = page.getAttribute('data-chat-messages-url');
        var cwMessagesUrl = page.getAttribute('data-chat-cw-messages-url');
        var unreadUrl = page.getAttribute('data-chat-unread-url');
        var privateCheckbox = document.querySelector('[data-cw-private-checkbox]');

        var search = document.querySelector('[data-chat-search]');
        if (search) {
            search.addEventListener('input', filterRows);
        }

        var messagesEl = document.querySelector('[data-chat-messages]');
        var lastId = messagesEl ? parseInt(messagesEl.getAttribute('data-last-id'), 10) || 0 : 0;

        var form = document.querySelector('[data-chat-composer]');
        var input = document.querySelector('[data-chat-input]');
        var sendButton = form ? form.querySelector('button[type="submit"]') : null;
        var attachButton = document.querySelector('[data-chat-attach]');
        var attachMenu = document.querySelector('[data-chat-attach-menu]');
        var attachLocalBtn = document.querySelector('[data-chat-attach-local]');
        var attachDriveBtn = document.querySelector('[data-chat-attach-drive]');
        var attachExtBtn = document.querySelector('[data-chat-attach-external]');
        var extBar = document.querySelector('[data-chat-ext-bar]');
        var extUrlInput = document.querySelector('[data-chat-ext-url]');
        var extNameInput = document.querySelector('[data-chat-ext-name]');
        var extSendBtn = document.querySelector('[data-chat-ext-send]');
        var extCancelBtn = document.querySelector('[data-chat-ext-cancel]');
        var imageInput = document.querySelector('[data-chat-image-input]');
        var voiceButton = document.querySelector('[data-chat-voice]');
        var recordingBar = document.querySelector('[data-chat-recording]');
        var recordingTime = document.querySelector('[data-chat-recording-time]');
        var cancelButton = document.querySelector('[data-chat-voice-cancel]');
        var errorEl = document.querySelector('[data-chat-error]');
        var statusEl = document.querySelector('[data-chat-status]');
        var emojiToggle = document.querySelector('[data-chat-emoji-toggle]');
        var emojiPanel = document.querySelector('[data-chat-emoji-panel]');

        function isNearBottom(element) {
            return element.scrollHeight - element.scrollTop - element.clientHeight < 100;
        }

        function scrollToBottom() {
            if (messagesEl) {
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }
        }

        function appendMessages(html, forceScroll) {
            if (!messagesEl || !html) {
                return;
            }

            var follow = forceScroll || isNearBottom(messagesEl);
            var empty = messagesEl.querySelector('[data-chat-thread-empty]');
            if (empty) {
                empty.parentNode.removeChild(empty);
            }

            messagesEl.insertAdjacentHTML('beforeend', html);
            if (follow) {
                scrollToBottom();
            }
        }

        function refreshUnread() {
            if (!unreadUrl) {
                return;
            }
            fetch(withParams(unreadUrl, {}), {
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin'
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    updateBadge(json.unread);
                    if (typeof json.supportCount === 'number') {
                        updateSupportTab(json.supportCount);
                    }
                })
                .catch(function () {});
        }

        function showError(message) {
            if (errorEl) {
                errorEl.textContent = message;
                errorEl.hidden = false;
            }
        }

        function hideError() {
            if (errorEl) {
                errorEl.hidden = true;
            }
        }

        function showStatus(message) {
            if (!statusEl) {
                return;
            }
            statusEl.textContent = message || '';
            statusEl.hidden = !message;
        }

        function resizeInput() {
            if (!input) {
                return;
            }
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 140) + 'px';
        }

        function setBusy(busy, label) {
            sending = busy;
            if (sendButton) {
                sendButton.disabled = busy;
            }
            if (attachButton) {
                attachButton.disabled = busy;
            }
            if (voiceButton) {
                voiceButton.disabled = busy;
            }
            if (label) {
                showStatus(label);
            } else if (!busy) {
                showStatus('');
            }
        }

        function firstError(json) {
            var errors = json && json.errors ? json.errors : {};
            var keys = Object.keys(errors);
            return keys.length ? errors[keys[0]] : 'Não foi possível enviar a mensagem.';
        }

        function postMessage(data, options) {
            options = options || {};
            if (!form || sending) {
                return;
            }

            if (mode === 'whatsapp' && privateCheckbox && privateCheckbox.checked) {
                data.set('private', '1');
            }

            hideError();
            setBusy(true, options.status || 'Enviando…');

            fetch(form.action, {
                method: 'POST',
                body: data,
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin'
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    if (!json.success) {
                        showError(firstError(json));
                        return;
                    }

                    appendMessages(json.html, true);
                    lastId = Math.max(lastId, parseInt(json.id, 10) || 0);
                    if (typeof json.unread === 'number') {
                        updateBadge(json.unread);
                    }
                    if (typeof json.supportCount === 'number') {
                        updateSupportTab(json.supportCount);
                    }

                    if (mode === 'internal') {
                        removeConversationUnread(partner);
                        var holder = document.createElement('div');
                        holder.innerHTML = json.html;
                        var sentTime = holder.querySelector('.chat-message-time');
                        syncSentRow(partner, options.preview || 'Mensagem', sentTime ? sentTime.textContent : '');
                    } else if (cwId) {
                        var cwRow = document.querySelector('[data-chat-cw-row="' + cwId + '"]');
                        if (cwRow) {
                            var cwPrev = cwRow.querySelector('.chat-person-preview');
                            if (cwPrev) {
                                var sn = (options.preview || 'Mensagem').replace(/\s+/g, ' ').trim();
                                cwPrev.textContent = 'Você: ' + (sn.length > 54 ? sn.slice(0, 53) + '…' : sn);
                            }
                            var cwPill = cwRow.querySelector('.chat-unread-pill');
                            if (cwPill) cwPill.remove();
                        }
                    }

                    if (options.clearInput && input) {
                        input.value = '';
                        resizeInput();
                    }
                    if (emojiPanel) {
                        emojiPanel.hidden = true;
                    }
                })
                .catch(function () {
                    showError('Não foi possível enviar. Tente novamente.');
                })
                .finally(function () {
                    setBusy(false);
                    if (input) {
                        input.focus();
                    }
                });
        }

        if (input) {
            input.addEventListener('input', function () {
                hideError();
                resizeInput();
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                    event.preventDefault();
                    if (form.requestSubmit) {
                        form.requestSubmit();
                    } else {
                        form.dispatchEvent(new Event('submit', {cancelable: true}));
                    }
                }
            });
            resizeInput();
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (sending || !input) {
                    return;
                }

                var text = input.value.trim();
                if (!text) {
                    return;
                }

                var data = new FormData(form);
                data.set('message', text);
                postMessage(data, {preview: text, clearInput: true});
            });
        }

        /* ---------------------------------------------------------------
         *  Emoji picker
         * ------------------------------------------------------------- */
        function insertEmoji(emoji) {
            if (!input) {
                return;
            }

            var start = typeof input.selectionStart === 'number' ? input.selectionStart : input.value.length;
            var end = typeof input.selectionEnd === 'number' ? input.selectionEnd : start;
            input.value = input.value.slice(0, start) + emoji + input.value.slice(end);
            input.selectionStart = input.selectionEnd = start + emoji.length;
            input.focus();
            resizeInput();
            hideError();
        }

        if (emojiPanel && emojiToggle) {
            EMOJIS.forEach(function (emoji) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'chat-emoji-item';
                button.textContent = emoji;
                button.setAttribute('aria-label', 'Emoji ' + emoji);
                button.addEventListener('click', function () {
                    insertEmoji(emoji);
                });
                emojiPanel.appendChild(button);
            });

            emojiToggle.addEventListener('click', function (event) {
                event.stopPropagation();
                var opening = emojiPanel.hidden;
                emojiPanel.hidden = !opening;
                if (opening && attachMenu) {
                    attachMenu.hidden = true;
                    if (attachButton) {
                        attachButton.classList.remove('is-open');
                        attachButton.setAttribute('aria-expanded', 'false');
                    }
                }
            });

            document.addEventListener('click', function (event) {
                if (emojiPanel.hidden) {
                    return;
                }
                if (emojiPanel.contains(event.target) || emojiToggle.contains(event.target)) {
                    return;
                }
                emojiPanel.hidden = true;
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    emojiPanel.hidden = true;
                }
            });
        }

        /* ---------------------------------------------------------------
         *  Attachments (PC upload, Drive Picker, External URL)
         * ------------------------------------------------------------- */
        function closeAttachMenu() {
            if (attachMenu) {
                attachMenu.hidden = true;
            }
            if (attachButton) {
                attachButton.classList.remove('is-open');
                attachButton.setAttribute('aria-expanded', 'false');
            }
        }

        function closeExtBar() {
            if (extBar) {
                extBar.hidden = true;
            }
            if (extUrlInput) {
                extUrlInput.value = '';
            }
            if (extNameInput) {
                extNameInput.value = '';
            }
        }

        module._onDrivePicked = form ? function (item) {
            if (!item || !item.id || sending) {
                return;
            }
            closeAttachMenu();
            closeExtBar();

            var caption = input ? input.value.trim() : '';
            var data = new FormData(form);
            data.set('message', caption);
            data.set('driveFileId', String(item.id));
            postMessage(data, {
                preview: caption || ('📁 ' + (item.name || 'Arquivo do Drive')),
                clearInput: true,
                status: 'Enviando arquivo do Drive…'
            });
        } : null;

        if (attachButton && form) {
            attachButton.addEventListener('click', function (event) {
                event.stopPropagation();
                if (sending) {
                    return;
                }
                if (attachMenu) {
                    var opening = attachMenu.hidden;
                    attachMenu.hidden = !opening;
                    attachButton.classList.toggle('is-open', opening);
                    attachButton.setAttribute('aria-expanded', opening ? 'true' : 'false');
                    if (opening && emojiPanel) {
                        emojiPanel.hidden = true;
                    }
                } else if (imageInput) {
                    imageInput.click();
                }
            });

            if (attachMenu) {
                document.addEventListener('click', function (event) {
                    if (!document.contains(attachMenu) || attachMenu.hidden) {
                        return;
                    }
                    if (attachMenu.contains(event.target) || attachButton.contains(event.target)) {
                        return;
                    }
                    closeAttachMenu();
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        if (document.contains(attachMenu)) {
                            closeAttachMenu();
                        }
                        if (extBar && document.contains(extBar) && !extBar.hidden) {
                            closeExtBar();
                        }
                    }
                });
            }

            if (attachLocalBtn && imageInput) {
                attachLocalBtn.addEventListener('click', function () {
                    closeAttachMenu();
                    if (!sending) {
                        imageInput.click();
                    }
                });
            }

            if (attachDriveBtn) {
                attachDriveBtn.addEventListener('click', function () {
                    closeAttachMenu();
                });
            }

            if (attachExtBtn && extBar) {
                attachExtBtn.addEventListener('click', function () {
                    closeAttachMenu();
                    extBar.hidden = false;
                    hideError();
                    if (extUrlInput) {
                        extUrlInput.focus();
                    }
                });
            }

            if (extCancelBtn) {
                extCancelBtn.addEventListener('click', function () {
                    closeExtBar();
                    hideError();
                });
            }

            function submitExternalAttachment() {
                if (sending || !extUrlInput) {
                    return;
                }
                var url = extUrlInput.value.trim();
                var extName = extNameInput ? extNameInput.value.trim() : '';
                if (!/^https?:\/\/\S+/i.test(url)) {
                    showError('Informe um link externo válido começando com http:// ou https://.');
                    extUrlInput.focus();
                    return;
                }

                var caption = input ? input.value.trim() : '';
                var data = new FormData(form);
                data.set('message', caption);
                data.set('externalUrl', url);
                if (extName) {
                    data.set('externalName', extName);
                }

                closeExtBar();
                postMessage(data, {
                    preview: caption || ('🔗 ' + (extName || url)),
                    clearInput: true,
                    status: 'Enviando anexo externo…'
                });
            }

            if (extSendBtn) {
                extSendBtn.addEventListener('click', submitExternalAttachment);
            }

            [extUrlInput, extNameInput].forEach(function (field) {
                if (!field) {
                    return;
                }
                field.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        submitExternalAttachment();
                    }
                });
            });
        }

        if (imageInput && form) {
            imageInput.addEventListener('change', function () {
                var file = imageInput.files && imageInput.files[0];
                imageInput.value = '';
                if (!file || sending) {
                    return;
                }

                if (file.size > 50 * 1024 * 1024) {
                    showError('O arquivo deve ter no máximo 50 MB.');
                    return;
                }

                var isImage = /^image\//.test(file.type);
                var isVideo = /^video\//.test(file.type);
                var isAudio = /^audio\//.test(file.type);
                var caption = input ? input.value.trim() : '';
                var data = new FormData(form);
                data.set('message', caption);
                data.set('attachment', file, file.name || 'anexo');

                var fallbackPreview = isImage
                    ? ('📷 ' + (file.name || 'Imagem'))
                    : (isVideo
                        ? ('🎬 ' + (file.name || 'Vídeo'))
                        : (isAudio ? ('🎤 ' + (file.name || 'Áudio')) : ('📎 ' + (file.name || 'Arquivo'))));

                var statusLabel = isImage
                    ? 'Enviando imagem…'
                    : (isVideo ? 'Enviando vídeo…' : (isAudio ? 'Enviando áudio…' : 'Enviando arquivo…'));

                postMessage(data, {
                    preview: caption || fallbackPreview,
                    clearInput: true,
                    status: statusLabel
                });
            });
        }

        /* ---------------------------------------------------------------
         *  Voice messages (MediaRecorder)
         * ------------------------------------------------------------- */
        var recorder = null;
        var recChunks = [];
        var recStream = null;
        var recTimer = null;
        var recStartedAt = 0;
        var recCancelled = false;

        var mediaSupported = !!(window.MediaRecorder && navigator.mediaDevices && navigator.mediaDevices.getUserMedia);

        if (!mediaSupported && voiceButton) {
            voiceButton.hidden = true;
        }

        function formatTime(totalSeconds) {
            var seconds = Math.max(0, totalSeconds);
            return String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
        }

        function stopStream() {
            if (recStream) {
                recStream.getTracks().forEach(function (track) { track.stop(); });
                recStream = null;
            }
        }

        function setRecordingUi(active) {
            if (voiceButton) {
                voiceButton.classList.toggle('is-recording', active);
                voiceButton.setAttribute('aria-label', active ? 'Enviar mensagem de voz' : 'Gravar mensagem de voz');
                voiceButton.title = active ? 'Parar e enviar' : 'Gravar mensagem de voz';
            }
            if (recordingBar) {
                recordingBar.hidden = !active;
            }
        }

        function cleanupRecording() {
            if (recTimer) {
                window.clearInterval(recTimer);
                recTimer = null;
            }
            stopStream();
            setRecordingUi(false);
        }

        function pickAudioMime() {
            var candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
            for (var i = 0; i < candidates.length; i++) {
                if (window.MediaRecorder.isTypeSupported && window.MediaRecorder.isTypeSupported(candidates[i])) {
                    return candidates[i];
                }
            }
            return '';
        }

        function onRecorderStop() {
            var mime = (recorder && recorder.mimeType) || 'audio/webm';
            var blob = new Blob(recChunks, {type: mime});
            var duration = Math.max(1, Math.round((Date.now() - recStartedAt) / 1000));
            var cancelled = recCancelled;

            recChunks = [];
            recorder = null;
            recCancelled = false;
            cleanupRecording();

            if (cancelled || !blob.size) {
                return;
            }

            var extension = mime.indexOf('ogg') !== -1 ? 'ogg' : (mime.indexOf('mp4') !== -1 ? 'm4a' : 'webm');
            var caption = input ? input.value.trim() : '';
            var data = new FormData(form);
            data.set('message', caption);
            data.set('attachmentKind', 'audio');
            data.set('duration', String(duration));
            data.set('attachment', blob, 'voz-' + Date.now() + '.' + extension);

            postMessage(data, {
                preview: caption || '🎤 Mensagem de voz',
                clearInput: true,
                status: 'Enviando mensagem de voz…'
            });
        }

        function stopRecording(cancel) {
            if (!recorder || recorder.state === 'inactive') {
                cleanupRecording();
                return;
            }
            recCancelled = !!cancel;
            try {
                recorder.stop();
            } catch (e) {
                cleanupRecording();
            }
        }

        function startRecording() {
            navigator.mediaDevices.getUserMedia({audio: true})
                .then(function (stream) {
                    recStream = stream;
                    recChunks = [];
                    recCancelled = false;

                    var mime = pickAudioMime();
                    try {
                        recorder = mime ? new MediaRecorder(stream, {mimeType: mime}) : new MediaRecorder(stream);
                    } catch (e) {
                        cleanupRecording();
                        showError('Seu navegador não conseguiu iniciar a gravação.');
                        return;
                    }

                    recorder.addEventListener('dataavailable', function (event) {
                        if (event.data && event.data.size > 0) {
                            recChunks.push(event.data);
                        }
                    });
                    recorder.addEventListener('stop', onRecorderStop);

                    recStartedAt = Date.now();
                    recorder.start();
                    setRecordingUi(true);
                    if (recordingTime) {
                        recordingTime.textContent = '00:00';
                    }

                    recTimer = window.setInterval(function () {
                        var elapsed = Math.floor((Date.now() - recStartedAt) / 1000);
                        if (recordingTime) {
                            recordingTime.textContent = formatTime(elapsed);
                        }
                        if (elapsed >= 120) {
                            stopRecording(false);
                        }
                    }, 250);

                    hideError();
                })
                .catch(function () {
                    cleanupRecording();
                    showError('Não foi possível acessar o microfone. Verifique a permissão do navegador.');
                });
        }

        if (voiceButton && form) {
            voiceButton.addEventListener('click', function () {
                if (sending) {
                    return;
                }
                if (recorder && recorder.state !== 'inactive') {
                    stopRecording(false);
                } else {
                    startRecording();
                }
            });
        }

        if (cancelButton) {
            cancelButton.addEventListener('click', function () {
                stopRecording(true);
            });
        }

        /* ---------------------------------------------------------------
         *  Thread polling
         * ------------------------------------------------------------- */
        function poll() {
            if (!partner || !messagesEl || document.hidden) {
                return;
            }

            fetch(withParams(messagesUrl, {userId: partner, afterId: lastId}), {
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin'
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    if (json.html) {
                        appendMessages(json.html, false);
                        removeConversationUnread(partner);
                    }
                    if (typeof json.lastId === 'number') {
                        lastId = Math.max(lastId, json.lastId);
                    }
                    updateBadge(json.unread);
                    if (typeof json.supportCount === 'number') {
                        updateSupportTab(json.supportCount);
                    }

                    if (typeof json.partnerOnline === 'boolean') {
                        var status = document.querySelector('[data-chat-partner-status]');
                        if (status) {
                            status.classList.toggle('is-online', json.partnerOnline);
                            status.classList.toggle('is-offline', !json.partnerOnline);
                            status.innerHTML = '<span class="chat-status-dot" aria-hidden="true"></span> '
                                + (json.partnerOnline ? 'online' : 'offline');
                        }
                    }
                })
                .catch(function () {});
        }

        function pollChatwoot() {
            if (!cwId || !cwMessagesUrl || !messagesEl || document.hidden) {
                return;
            }

            fetch(withParams(cwMessagesUrl, {conversationId: cwId, afterId: lastId}), {
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin'
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    if (json.success && json.html) {
                        appendMessages(json.html, false);
                    }
                    if (typeof json.lastId === 'number') {
                        lastId = Math.max(lastId, json.lastId);
                    }
                    if (typeof json.supportCount === 'number') {
                        updateSupportTab(json.supportCount);
                    }
                })
                .catch(function () {});
        }

        if (messagesEl) {
            scrollToBottom();
        }

        if (mode === 'whatsapp' && cwId) {
            pollTimer = window.setInterval(pollChatwoot, 5000);
            unreadTimer = window.setInterval(refreshUnread, 25000);
        } else if (partner) {
            poll();
            pollTimer = window.setInterval(poll, 4000);
        } else {
            refreshUnread();
            unreadTimer = window.setInterval(refreshUnread, 20000);
        }

        // Center tab switch (Mensagens | Participantes)
        document.querySelectorAll('[data-chat-center-tab]').forEach(function (tabBtn) {
            tabBtn.addEventListener('click', function () {
                var target = tabBtn.getAttribute('data-chat-center-tab');
                document.querySelectorAll('[data-chat-center-tab]').forEach(function (b) {
                    b.classList.toggle('is-active', b === tabBtn);
                });
                document.querySelectorAll('[data-chat-center-panel]').forEach(function (panel) {
                    var isMatch = panel.getAttribute('data-chat-center-panel') === target;
                    panel.classList.toggle('is-active', isMatch);
                    panel.hidden = !isMatch;
                });
                if (target === 'messages' && messagesEl) {
                    scrollToBottom();
                }
            });
        });

        // Right-panel Shared Files type drawer
        var fileTypesBox = document.querySelector('[data-chat-file-types]');
        var sharedDrawer = document.querySelector('[data-chat-shared-drawer]');
        if (fileTypesBox && sharedDrawer) {
            fileTypesBox.addEventListener('click', function (evt) {
                var btn = evt.target.closest('[data-chat-file-filter]');
                if (!btn) {
                    return;
                }
                var group = btn.getAttribute('data-chat-file-filter');
                var wasActive = btn.classList.contains('is-active');

                fileTypesBox.querySelectorAll('[data-chat-file-filter]').forEach(function (b) {
                    b.classList.remove('is-active');
                });

                if (wasActive) {
                    sharedDrawer.hidden = true;
                    return;
                }

                btn.classList.add('is-active');
                sharedDrawer.hidden = false;
                sharedDrawer.querySelectorAll('[data-chat-shared-group]').forEach(function (g) {
                    g.hidden = g.getAttribute('data-chat-shared-group') !== group;
                });
            });
        }

        // Quick "+" button focuses the conversation search input
        var focusSearchBtn = document.querySelector('[data-chat-focus-search]');
        if (focusSearchBtn) {
            focusSearchBtn.addEventListener('click', function () {
                var searchInput = document.querySelector('[data-chat-search]');
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
                var peopleBlock = document.querySelector('[data-chat-block="people"]');
                if (peopleBlock && peopleBlock.scrollIntoView) {
                    peopleBlock.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        }

        // Expose a tiny hook for debugging in the browser console.
        module.me = me;
    }

    module.export({
        init: init,
        initOnPjaxLoad: true
    });
});
