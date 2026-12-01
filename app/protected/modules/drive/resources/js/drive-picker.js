(function () {
    'use strict';

    if (window.__drvPickerBound) {
        return;
    }
    window.__drvPickerBound = true;

    var state = {
        usage: 'all',
        type: 'all',
        targetSelector: '',
        includeAll: false,
        q: ''
    };
    var searchTimer = null;

    function getModal() {
        return document.querySelector('[data-drv-picker-modal]');
    }

    function closePicker() {
        var modal = getModal();
        if (!modal) {
            return;
        }
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('drv-modal-open');
    }

    function loadItems() {
        var modal = getModal();
        if (!modal) {
            return;
        }
        var libraryUrl = modal.getAttribute('data-library-url') || '/drive/api/library';
        var grid = modal.querySelector('[data-drv-picker-grid]');
        if (!grid) {
            return;
        }

        grid.innerHTML = '<div class="drv-picker-loading"><i class="fa fa-spinner fa-spin"></i> Carregando arquivos do Drive...</div>';

        var qs = '?usage=' + encodeURIComponent(state.usage)
            + '&type=' + encodeURIComponent(state.type)
            + '&q=' + encodeURIComponent(state.q)
            + '&includeAll=' + (state.includeAll ? '1' : '0');

        fetch(libraryUrl + qs, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.ok) {
                    grid.innerHTML = '<div class="drv-picker-empty">Não foi possível carregar os arquivos do Drive.</div>';
                    return;
                }

                var items = res.items || [];
                grid.innerHTML = '';

                if (!items.length) {
                    var empty = document.createElement('div');
                    empty.className = 'drv-picker-empty';

                    var p = document.createElement('p');
                    if (!state.includeAll && res.total_unfiltered > 0) {
                        var destName = state.usage === 'courses' ? 'Cursos' : (state.usage === 'sites' ? 'Sites' : 'esta área');
                        p.textContent = 'Nenhum arquivo marcado para ' + destName + ' ainda, mas há ' + res.total_unfiltered + ' arquivo(s) compatível(is) no Drive.';
                        empty.appendChild(p);

                        var showAllBtn = document.createElement('button');
                        showAllBtn.type = 'button';
                        showAllBtn.className = 'btn btn-primary btn-sm';
                        showAllBtn.textContent = 'Mostrar todos do Drive (' + res.total_unfiltered + ')';
                        showAllBtn.addEventListener('click', function () {
                            state.includeAll = true;
                            syncScopeButtons(modal);
                            loadItems();
                        });
                        empty.appendChild(showAllBtn);
                    } else {
                        var typeLabel = state.type === 'video' ? 'vídeo' : (state.type === 'image' ? 'imagem' : 'arquivo');
                        p.textContent = 'Nenhum ' + typeLabel + ' encontrado no Drive. Envie arquivos na aba Arquivos e marque para Cursos ou Sites.';
                        empty.appendChild(p);
                    }

                    grid.appendChild(empty);
                    return;
                }

                items.forEach(function (item) {
                    var card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'drv-picker-card';

                    var thumb = document.createElement('div');
                    thumb.className = 'drv-picker-thumb';
                    if (item.media_type === 'image') {
                        var img = document.createElement('img');
                        img.src = item.url;
                        img.alt = item.name;
                        img.loading = 'lazy';
                        thumb.appendChild(img);
                    } else if (item.media_type === 'video') {
                        var vid = document.createElement('video');
                        vid.muted = true;
                        vid.playsInline = true;
                        vid.preload = 'metadata';
                        var s = document.createElement('source');
                        s.src = item.url + '#t=0.5';
                        vid.appendChild(s);
                        thumb.appendChild(vid);
                        var play = document.createElement('span');
                        play.className = 'drv-file-play-overlay';
                        play.innerHTML = '<i class="fa fa-play"></i>';
                        thumb.appendChild(play);
                    } else {
                        var ic = document.createElement('i');
                        ic.className = 'fa ' + (item.media_icon || 'fa-file-o');
                        thumb.appendChild(ic);
                    }

                    var body = document.createElement('div');
                    body.className = 'drv-picker-card-body';

                    var title = document.createElement('strong');
                    title.textContent = item.name;
                    body.appendChild(title);

                    var meta = document.createElement('small');
                    meta.textContent = item.size_label + ' · ' + item.folder_name;
                    body.appendChild(meta);

                    if (item.usage_notes) {
                        var note = document.createElement('span');
                        note.className = 'drv-picker-note';
                        note.textContent = item.usage_notes;
                        body.appendChild(note);
                    }

                    var tags = document.createElement('div');
                    tags.className = 'drv-picker-tags';
                    if (item.use_in_courses) {
                        var tc = document.createElement('span');
                        tc.className = 'drv-usage-pill drv-usage-pill--courses is-on';
                        tc.innerHTML = '<i class="fa fa-graduation-cap"></i> Cursos';
                        tags.appendChild(tc);
                    }
                    if (item.use_in_sites) {
                        var ts = document.createElement('span');
                        ts.className = 'drv-usage-pill drv-usage-pill--sites is-on';
                        ts.innerHTML = '<i class="fa fa-globe"></i> Sites';
                        tags.appendChild(ts);
                    }
                    if (tags.children.length) {
                        body.appendChild(tags);
                    }

                    card.appendChild(thumb);
                    card.appendChild(body);

                    card.addEventListener('click', function () {
                        var targetEl = state.targetSelector ? document.querySelector(state.targetSelector) : null;
                        if (targetEl) {
                            targetEl.value = item.url;
                            targetEl.dispatchEvent(new Event('input', { bubbles: true }));
                            targetEl.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        document.dispatchEvent(new CustomEvent('drive:picked', {
                            detail: {
                                item: item,
                                targetSelector: state.targetSelector,
                                usage: state.usage,
                                type: state.type
                            }
                        }));
                        closePicker();
                    });

                    grid.appendChild(card);
                });
            })
            .catch(function () {
                grid.innerHTML = '<div class="drv-picker-empty">Erro de rede ao consultar o Drive.</div>';
            });
    }

    function syncScopeButtons(modal) {
        modal.querySelectorAll('[data-drv-picker-scope]').forEach(function (btn) {
            var isAll = btn.getAttribute('data-drv-picker-scope') === 'all';
            btn.classList.toggle('is-active', isAll === state.includeAll);
        });
    }

    document.addEventListener('click', function (evt) {
        var trigger = evt.target.closest('[data-drv-picker-trigger]');
        if (trigger) {
            evt.preventDefault();
            var modal = getModal();
            if (!modal) {
                return;
            }

            state.usage = trigger.getAttribute('data-drv-picker-usage') || 'all';
            state.type = trigger.getAttribute('data-drv-picker-type') || 'all';
            state.targetSelector = trigger.getAttribute('data-drv-picker-target') || '';
            state.includeAll = state.usage === 'all';
            state.q = '';

            var titleEl = modal.querySelector('[data-drv-picker-title]');
            var subEl = modal.querySelector('[data-drv-picker-subtitle]');
            var scopeLbl = modal.querySelector('[data-drv-picker-scope-label]');
            var searchEl = modal.querySelector('[data-drv-picker-search]');
            var openDriveLink = modal.querySelector('[data-drv-picker-open-drive]');
            var driveBase = modal.getAttribute('data-drive-url') || '/drive';

            if (titleEl) {
                var customTitle = trigger.getAttribute('data-drv-picker-title');
                titleEl.innerHTML = '<i class="fa fa-folder-open-o"></i> ' + (customTitle || 'Escolher mídia do Drive');
            }
            if (subEl) {
                subEl.textContent = state.usage === 'courses'
                    ? 'Exibindo arquivos marcados para Cursos. Você também pode alternar para ver todos do Drive.'
                    : (state.usage === 'sites'
                        ? 'Exibindo imagens marcadas para Sites. Você também pode alternar para ver todos do Drive.'
                        : 'Selecione um arquivo do Drive.');
            }
            if (scopeLbl) {
                scopeLbl.textContent = state.usage === 'courses'
                    ? 'Marcados para Cursos'
                    : (state.usage === 'sites' ? 'Marcados para Sites' : 'Marcados');
            }
            if (searchEl) {
                searchEl.value = '';
            }
            if (openDriveLink) {
                openDriveLink.href = state.usage === 'courses' || state.usage === 'sites'
                    ? (driveBase + '?view=' + state.usage)
                    : driveBase;
            }

            syncScopeButtons(modal);
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('drv-modal-open');
            loadItems();
            return;
        }

        if (evt.target.closest('[data-drv-picker-close]')) {
            closePicker();
            return;
        }

        var scopeBtn = evt.target.closest('[data-drv-picker-scope]');
        if (scopeBtn) {
            var modal = getModal();
            state.includeAll = scopeBtn.getAttribute('data-drv-picker-scope') === 'all';
            if (modal) {
                syncScopeButtons(modal);
            }
            loadItems();
        }
    });

    document.addEventListener('input', function (evt) {
        if (evt.target && evt.target.matches('[data-drv-picker-search]')) {
            state.q = evt.target.value.trim();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(loadItems, 240);
        }
    });

    document.addEventListener('keydown', function (evt) {
        if (evt.key === 'Escape') {
            closePicker();
        }
    });
})();
