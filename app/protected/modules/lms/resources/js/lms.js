humhub.module('lms', function (module, require, $) {
    'use strict';

    function parseStartSeconds(raw) {
        if (!raw) {
            return 0;
        }
        var clean = String(raw).trim();
        if (/^\d+$/.test(clean)) {
            return parseInt(clean, 10);
        }
        var m = clean.match(/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$/i);
        if (!m) {
            return 0;
        }
        return (parseInt(m[1] || '0', 10) * 3600)
            + (parseInt(m[2] || '0', 10) * 60)
            + parseInt(m[3] || '0', 10);
    }

    function extractIframeSrc(raw) {
        var match = String(raw || '').match(/<iframe[^>]+src=["']([^"']+)["']/i);
        return match ? match[1].trim() : String(raw || '').trim();
    }

    function videoMime(ext) {
        if (ext === 'mp4' || ext === 'm4v' || ext === 'mov') {
            return 'video/mp4';
        }
        if (ext === 'webm') {
            return 'video/webm';
        }
        if (ext === 'ogg' || ext === 'ogv') {
            return 'video/ogg';
        }
        return '';
    }

    function resolveVideoSpec(rawUrl) {
        var url = extractIframeSrc(rawUrl);
        if (!url) {
            return null;
        }

        if (/^\/uploads\/(?:lms\/videos|drive)\/[A-Za-z0-9._-]+$/.test(url) && url.indexOf('..') === -1) {
            var localExt = (url.split('.').pop() || '').toLowerCase();
            var fromDrive = url.indexOf('/uploads/drive/') === 0;
            return {
                type: 'html5',
                src: url,
                mime: videoMime(localExt),
                providerLabel: fromDrive ? 'Arquivos (Drive)' : 'Vídeo enviado',
                providerIcon: fromDrive ? 'fa-folder-open-o' : 'fa-film'
            };
        }

        var parsed;
        try {
            parsed = new URL(url);
        } catch (e) {
            return null;
        }

        if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
            return null;
        }

        var host = parsed.hostname.toLowerCase();
        var path = parsed.pathname || '';
        var extMatch = path.match(/\.([a-z0-9]+)$/i);
        var ext = extMatch ? extMatch[1].toLowerCase() : '';

        if (['mp4', 'webm', 'ogg', 'ogv', 'mov', 'm4v'].indexOf(ext) !== -1) {
            return {
                type: 'html5',
                src: url,
                mime: videoMime(ext),
                providerLabel: 'Vídeo direto',
                providerIcon: 'fa-play-circle'
            };
        }

        // YouTube
        if (/^(?:www\.|m\.)?(?:youtube\.com|youtube-nocookie\.com|youtu\.be)$/.test(host)) {
            var ytId = null;
            if (host === 'youtu.be' || host.endsWith('.youtu.be')) {
                var shortMatch = path.match(/^\/([A-Za-z0-9_-]{6,20})/);
                if (shortMatch) {
                    ytId = shortMatch[1];
                }
            } else if (parsed.searchParams.get('v') && /^[A-Za-z0-9_-]{6,20}$/.test(parsed.searchParams.get('v'))) {
                ytId = parsed.searchParams.get('v');
            } else {
                var pathMatch = path.match(/^\/(?:embed|shorts|live|v)\/([A-Za-z0-9_-]{6,20})/);
                if (pathMatch) {
                    ytId = pathMatch[1];
                }
            }

            if (ytId) {
                var startSec = parseStartSeconds(parsed.searchParams.get('start') || parsed.searchParams.get('t'));
                var embedSrc = 'https://www.youtube-nocookie.com/embed/' + ytId + '?rel=0' + (startSec > 0 ? '&start=' + startSec : '');
                return {
                    type: 'iframe',
                    src: embedSrc,
                    providerLabel: 'YouTube',
                    providerIcon: 'fa-youtube-play'
                };
            }
        }

        // Vimeo
        if (/^(?:www\.|player\.)?vimeo\.com$/.test(host)) {
            var vmMatch = path.match(/^\/(?:video\/|channels\/[^/]+\/|groups\/[^/]+\/videos\/|album\/\d+\/video\/|manage\/videos\/)?(\d+)(?:\/([A-Za-z0-9]+))?/);
            if (vmMatch) {
                var hash = vmMatch[2] || (parsed.searchParams.get('h') || '').replace(/[^A-Za-z0-9]/g, '');
                return {
                    type: 'iframe',
                    src: 'https://player.vimeo.com/video/' + vmMatch[1] + (hash ? '?h=' + hash : ''),
                    providerLabel: 'Vimeo',
                    providerIcon: 'fa-vimeo'
                };
            }
        }

        // Loom
        if (/^(?:www\.)?loom\.com$/.test(host)) {
            var loomMatch = path.match(/^\/(?:share|embed)\/([A-Za-z0-9]+)/);
            if (loomMatch) {
                return {
                    type: 'iframe',
                    src: 'https://www.loom.com/embed/' + loomMatch[1],
                    providerLabel: 'Loom',
                    providerIcon: 'fa-video-camera'
                };
            }
        }

        // Google Drive
        if (host === 'drive.google.com') {
            var driveId = null;
            var fileMatch = path.match(/^\/file\/d\/([A-Za-z0-9_-]+)/);
            if (fileMatch) {
                driveId = fileMatch[1];
            } else if (parsed.searchParams.get('id') && /^[A-Za-z0-9_-]+$/.test(parsed.searchParams.get('id'))) {
                driveId = parsed.searchParams.get('id');
            }
            if (driveId) {
                return {
                    type: 'iframe',
                    src: 'https://drive.google.com/file/d/' + driveId + '/preview',
                    providerLabel: 'Google Drive',
                    providerIcon: 'fa-play-circle'
                };
            }
        }

        return {
            type: 'iframe',
            src: url,
            providerLabel: 'Vídeo incorporado',
            providerIcon: 'fa-play-circle'
        };
    }

    function initVideoEditors() {
        document.querySelectorAll('[data-lms-video-editor]').forEach(function (editor) {
            if (editor.dataset.lmsVideoBound === '1') {
                return;
            }
            editor.dataset.lmsVideoBound = '1';

            var uploadVideoUrl = editor.getAttribute('data-upload-video-url') || '';
            var uploadPosterUrl = editor.getAttribute('data-upload-poster-url') || '';
            var courseId = editor.getAttribute('data-course-id') || '0';
            var csrfParam = editor.getAttribute('data-csrf-param') || '_csrf';
            var csrfToken = editor.getAttribute('data-csrf-token') || '';

            var urlInput = editor.querySelector('[data-lms-video-input]');
            var posterInput = editor.querySelector('[data-lms-poster-input]');
            var videoFileInput = editor.querySelector('[data-lms-video-file]');
            var posterFileInput = editor.querySelector('[data-lms-poster-file]');
            var dropzone = editor.querySelector('[data-lms-video-dropzone]');
            var clearBtn = editor.querySelector('[data-lms-video-clear]');
            var statusBox = editor.querySelector('[data-lms-upload-status]');
            var statusLabel = editor.querySelector('[data-lms-upload-label]');
            var statusPercent = editor.querySelector('[data-lms-upload-percent]');
            var statusFill = editor.querySelector('[data-lms-upload-fill]');
            var feedbackBox = editor.querySelector('[data-lms-upload-feedback]');
            var previewWrap = editor.querySelector('[data-lms-video-preview-wrap]');
            var previewBox = editor.querySelector('[data-lms-video-preview]');
            var previewProvider = editor.querySelector('[data-lms-preview-provider]');
            var durationHint = editor.querySelector('[data-lms-duration-hint]');
            var durationInput = document.querySelector('[data-lms-duration-input]');

            var debounceTimer = null;
            var lastRenderedKey = '';

            function showFeedback(type, message) {
                if (!feedbackBox) {
                    return;
                }
                if (!message) {
                    feedbackBox.classList.add('is-hidden');
                    feedbackBox.classList.remove('is-error', 'is-success');
                    feedbackBox.textContent = '';
                    return;
                }
                feedbackBox.classList.remove('is-hidden', 'is-error', 'is-success');
                feedbackBox.classList.add(type === 'error' ? 'is-error' : 'is-success');
                feedbackBox.textContent = message;
            }

            function setProgress(active, label, pct) {
                if (!statusBox) {
                    return;
                }
                if (!active) {
                    statusBox.classList.add('is-hidden');
                    return;
                }
                statusBox.classList.remove('is-hidden');
                if (statusLabel) {
                    statusLabel.textContent = label || 'Enviando...';
                }
                var clamped = Math.max(0, Math.min(100, Math.round(pct || 0)));
                if (statusPercent) {
                    statusPercent.textContent = clamped + '%';
                }
                if (statusFill) {
                    statusFill.style.width = clamped + '%';
                }
            }

            function renderPreview() {
                if (!urlInput || !previewWrap || !previewBox) {
                    return;
                }

                var raw = (urlInput.value || '').trim();
                var cleaned = extractIframeSrc(raw);
                if (raw !== cleaned && raw.indexOf('<iframe') !== -1) {
                    urlInput.value = cleaned;
                }

                var poster = posterInput ? (posterInput.value || '').trim() : '';
                var spec = resolveVideoSpec(cleaned);

                if (clearBtn) {
                    clearBtn.classList.toggle('is-hidden', !cleaned);
                }

                if (!spec) {
                    previewWrap.classList.add('is-hidden');
                    previewBox.innerHTML = '';
                    lastRenderedKey = '';
                    if (durationHint) {
                        durationHint.classList.add('is-hidden');
                        durationHint.innerHTML = '';
                    }
                    return;
                }

                var renderKey = spec.type + '|' + spec.src + '|' + poster;
                if (renderKey === lastRenderedKey && previewBox.children.length > 0) {
                    previewWrap.classList.remove('is-hidden');
                    return;
                }
                lastRenderedKey = renderKey;

                if (previewProvider) {
                    previewProvider.innerHTML = '<i class="fa ' + spec.providerIcon + '"></i> ' + spec.providerLabel;
                }

                previewBox.innerHTML = '';

                if (durationHint) {
                    durationHint.classList.add('is-hidden');
                    durationHint.innerHTML = '';
                }

                if (spec.type === 'html5') {
                    var videoEl = document.createElement('video');
                    videoEl.className = 'lms-video-player';
                    videoEl.controls = true;
                    videoEl.playsInline = true;
                    videoEl.preload = 'metadata';
                    if (poster) {
                        videoEl.poster = poster;
                    }

                    var sourceEl = document.createElement('source');
                    sourceEl.src = spec.src;
                    if (spec.mime) {
                        sourceEl.type = spec.mime;
                    }
                    videoEl.appendChild(sourceEl);

                    videoEl.addEventListener('loadedmetadata', function () {
                        if (!durationHint || !isFinite(videoEl.duration) || videoEl.duration <= 0) {
                            return;
                        }
                        var mins = Math.max(1, Math.ceil(videoEl.duration / 60));
                        durationHint.innerHTML = '';
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'lms-duration-apply-btn';
                        btn.textContent = 'Usar duração detectada (' + mins + ' min)';
                        btn.addEventListener('click', function () {
                            if (durationInput) {
                                durationInput.value = String(mins);
                                durationInput.dispatchEvent(new Event('change'));
                            }
                            durationHint.classList.add('is-hidden');
                        });
                        durationHint.appendChild(btn);
                        durationHint.classList.remove('is-hidden');
                    });

                    previewBox.appendChild(videoEl);
                } else {
                    var iframe = document.createElement('iframe');
                    iframe.className = 'lms-video-iframe';
                    iframe.src = spec.src;
                    iframe.title = 'Pré-visualização do vídeo da aula';
                    iframe.loading = 'lazy';
                    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
                    iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen';
                    iframe.allowFullscreen = true;
                    previewBox.appendChild(iframe);
                }

                previewWrap.classList.remove('is-hidden');
            }

            function schedulePreview() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(renderPreview, 250);
            }

            function uploadFile(endpoint, fieldName, file, onSuccess) {
                if (!endpoint || !file) {
                    return;
                }

                var maxBytes = fieldName === 'video' ? (250 * 1024 * 1024) : (8 * 1024 * 1024);
                if (file.size > maxBytes) {
                    showFeedback(
                        'error',
                        fieldName === 'video'
                            ? 'O vídeo excede o limite de 250 MB.'
                            : 'A imagem de capa excede o limite de 8 MB.'
                    );
                    return;
                }

                showFeedback('', '');
                setProgress(true, 'Enviando "' + file.name + '"...', 0);

                var formData = new FormData();
                formData.append(fieldName, file);
                formData.append('course_id', courseId);
                formData.append(csrfParam, csrfToken);

                var xhr = new XMLHttpRequest();
                xhr.open('POST', endpoint, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                xhr.upload.onprogress = function (evt) {
                    if (evt.lengthComputable && evt.total > 0) {
                        var pct = (evt.loaded / evt.total) * 100;
                        setProgress(true, 'Enviando "' + file.name + '"...', pct);
                    }
                };

                xhr.onload = function () {
                    setProgress(false);
                    var data = null;
                    try {
                        data = JSON.parse(xhr.responseText || '{}');
                    } catch (e) {
                        data = null;
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && data && data.ok) {
                        onSuccess(data);
                    } else {
                        var errMsg = (data && data.error) ? data.error : 'Não foi possível concluir o envio. Verifique o tamanho e formato do arquivo.';
                        showFeedback('error', errMsg);
                    }
                };

                xhr.onerror = function () {
                    setProgress(false);
                    showFeedback('error', 'Erro de conexão durante o envio. Tente novamente.');
                };

                xhr.send(formData);
            }

            if (urlInput) {
                urlInput.addEventListener('input', schedulePreview);
                urlInput.addEventListener('change', renderPreview);
                urlInput.addEventListener('paste', function () {
                    setTimeout(renderPreview, 40);
                });
            }

            if (posterInput) {
                posterInput.addEventListener('change', renderPreview);
            }

            if (videoFileInput) {
                videoFileInput.addEventListener('change', function () {
                    var file = videoFileInput.files && videoFileInput.files[0];
                    if (!file) {
                        return;
                    }
                    uploadFile(uploadVideoUrl, 'video', file, function (data) {
                        if (urlInput) {
                            urlInput.value = data.url;
                        }
                        showFeedback('success', 'Vídeo "' + (data.filename || file.name) + '" enviado com sucesso. Clique em Salvar aula para gravar.');
                        renderPreview();
                        videoFileInput.value = '';
                    });
                });
            }

            if (posterFileInput) {
                posterFileInput.addEventListener('change', function () {
                    var file = posterFileInput.files && posterFileInput.files[0];
                    if (!file) {
                        return;
                    }
                    uploadFile(uploadPosterUrl, 'poster', file, function (data) {
                        if (posterInput) {
                            posterInput.value = data.url;
                        }
                        showFeedback('success', 'Capa "' + (data.filename || file.name) + '" enviada com sucesso.');
                        lastRenderedKey = '';
                        renderPreview();
                        posterFileInput.value = '';
                    });
                });
            }

            if (dropzone) {
                ['dragenter', 'dragover'].forEach(function (evtName) {
                    dropzone.addEventListener(evtName, function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.add('is-dragover');
                    });
                });

                ['dragleave', 'drop'].forEach(function (evtName) {
                    dropzone.addEventListener(evtName, function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.remove('is-dragover');
                    });
                });

                dropzone.addEventListener('drop', function (e) {
                    var files = e.dataTransfer && e.dataTransfer.files;
                    if (!files || !files.length) {
                        return;
                    }
                    uploadFile(uploadVideoUrl, 'video', files[0], function (data) {
                        if (urlInput) {
                            urlInput.value = data.url;
                        }
                        showFeedback('success', 'Vídeo "' + (data.filename || files[0].name) + '" enviado com sucesso. Clique em Salvar aula para gravar.');
                        renderPreview();
                    });
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    if (urlInput) {
                        urlInput.value = '';
                    }
                    if (posterInput) {
                        posterInput.value = '';
                    }
                    showFeedback('', '');
                    renderPreview();
                });
            }
        });
    }

    function init() {
        var certificate = document.querySelector('[data-lms-certificate]');

        if (certificate) {
            var printButton = certificate.querySelector('[data-lms-print]');

            if (printButton) {
                printButton.addEventListener('click', function () {
                    window.print();
                });
            }
        }

        /* Keep the quiz submit disabled until an option is selected so the
         * browser-native validation is complemented by a clear affordance. */
        document.querySelectorAll('.lms-quiz').forEach(function (quiz) {
            var button = quiz.querySelector('button[type="submit"]');
            var options = quiz.querySelectorAll('input[name="answer"]');

            if (!button || !options.length) {
                return;
            }

            function refresh() {
                var checked = quiz.querySelector('input[name="answer"]:checked');
                button.disabled = !checked;
            }

            options.forEach(function (option) {
                option.addEventListener('change', refresh);
            });

            refresh();
        });

        initVideoEditors();
        initStudioAccordions();
    }

    function initStudioAccordions() {
        document.querySelectorAll('[data-lms-accordion]').forEach(function (stack) {
            if (stack.dataset.lmsAccBound === '1') {
                return;
            }
            stack.dataset.lmsAccBound = '1';

            stack.addEventListener('click', function (evt) {
                var toggle = evt.target.closest('[data-lms-acc-toggle]');
                if (!toggle) {
                    return;
                }
                var card = toggle.closest('[data-lms-acc-card]');
                if (!card) {
                    return;
                }
                var isOpen = card.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
        });
    }

    module.export({
        init: init,
        initOnPjaxLoad: true
    });
});
