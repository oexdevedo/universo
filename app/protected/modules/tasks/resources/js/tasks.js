humhub.module('tasks', function (module, require, $) {
    'use strict';

    function init() {
        var board = document.querySelector('[data-tasks-board]');

        if (!board) {
            return;
        }

        var moveUrl = board.getAttribute('data-tasks-move-url') || '';
        var respondUrl = board.getAttribute('data-tasks-respond-url') || '';
        var clToggleUrl = board.getAttribute('data-tasks-cl-toggle-url') || '';
        var clDeleteUrl = board.getAttribute('data-tasks-cl-delete-url') || '';
        var clResetUrl = board.getAttribute('data-tasks-cl-reset-url') || '';
        var csrfParam = board.getAttribute('data-tasks-csrf-param') || '_csrf';
        var csrfToken = board.getAttribute('data-tasks-token') || '';
        var me = board.getAttribute('data-tasks-me') || '';
        var dragged = null;

        function endpointWithId(templateUrl, id) {
            var url = new URL(templateUrl, window.location.origin);
            if (/\/0(\/|$)/.test(url.pathname)) {
                url.pathname = url.pathname.replace(/\/0(\/|$)/, '/' + encodeURIComponent(id) + '$1');
            } else if (url.searchParams.has('id')) {
                url.searchParams.set('id', String(id));
            }
            return url.toString();
        }

        function postJson(url, fields) {
            var body = new URLSearchParams();
            body.set(csrfParam, csrfToken);
            if (fields) {
                Object.keys(fields).forEach(function (k) {
                    body.set(k, String(fields[k]));
                });
            }
            return fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: body.toString()
            })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (!json || !json.ok) {
                        throw new Error('request failed');
                    }
                    return json;
                });
        }

        function updateCustomChecklistProgress(card, progress) {
            if (!card || !progress) return;
            var textEl = card.querySelector('[data-cl-progress]');
            var barEl = card.querySelector('[data-cl-bar]');
            if (textEl) {
                textEl.textContent = progress.done + ' de ' + progress.total + ' concluídos · ' + progress.percent + '%';
            }
            if (barEl) {
                barEl.style.width = progress.percent + '%';
            }
        }

        function column(status) {
            return board.querySelector('[data-task-column="' + status + '"]');
        }

        function columnBody(status) {
            return board.querySelector('[data-task-drop="' + status + '"]');
        }

        function cardStatus(card) {
            return card.getAttribute('data-task-status') || '';
        }

        /* Replaces the last path segment of the move URL with the real task
         * id, keeping the pretty route (tasks/move/<id>). */
        function moveEndpoint(id) {
            var url = new URL(moveUrl, window.location.origin);
            var parts = url.pathname.split('/');
            parts[parts.length - 1] = encodeURIComponent(id);
            url.pathname = parts.join('/');
            return url.toString();
        }

        function respondEndpoint(id) {
            var url = new URL(respondUrl, window.location.origin);
            var parts = url.pathname.split('/');
            parts[parts.length - 1] = encodeURIComponent(id);
            url.pathname = parts.join('/');
            return url.toString();
        }

        function postRespond(id, decision) {
            var body = new URLSearchParams();
            body.set('decision', decision);
            body.set(csrfParam, csrfToken);

            return fetch(respondEndpoint(id), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: body.toString()
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    if (!json || !json.ok) {
                        throw new Error('respond failed');
                    }
                    return json;
                });
        }

        function postMove(id, status) {
            var body = new URLSearchParams();
            body.set('status', status);
            body.set(csrfParam, csrfToken);

            return fetch(moveEndpoint(id), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: body.toString()
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    if (!json || !json.ok) {
                        throw new Error('move failed');
                    }

                    return json;
                });
        }

        function updateColumn(status) {
            var col = column(status);

            if (!col) {
                return;
            }

            var count = col.querySelectorAll('[data-task-id]').length;
            var badge = col.querySelector('[data-task-count]');

            if (badge) {
                badge.textContent = String(count);
            }

            var empty = col.querySelector('[data-task-empty]');

            if (empty) {
                empty.hidden = count > 0;
            }
        }

        function setStat(name, value) {
            document.querySelectorAll('[data-task-stat="' + name + '"]').forEach(function (el) {
                el.textContent = String(value);
            });
        }

        function updateBanner(stats) {
            var banner = document.querySelector('[data-task-banner]');

            if (!banner) {
                return;
            }

            var state = stats.overloaded ? 'overloaded' : (stats.warning ? 'warning' : 'ok');
            banner.setAttribute('data-state', state);
            banner.hidden = state === 'ok';

            var title = banner.querySelector('[data-task-banner-title]');
            var text = banner.querySelector('[data-task-banner-text]');

            if (title && text) {
                if (state === 'overloaded') {
                    title.textContent = 'Você está no limite de tarefas.';
                    text.textContent = 'Sua carga é de ' + stats.load + ' de ' + stats.capacity + ' pontos. Priorize, conclua ou delegue antes de assumir mais trabalho.';
                } else if (state === 'warning') {
                    title.textContent = 'Atenção à sua carga de trabalho.';
                    text.textContent = 'Você já usa ' + stats.loadPercent + '% da capacidade (' + stats.load + ' de ' + stats.capacity + ' pontos). Evite assumir novas tarefas urgentes.';
                }
            }
        }

        function updateStats(stats, assigneeId) {
            if (!stats || String(assigneeId) !== String(me)) {
                return;
            }

            setStat('total', stats.total);
            setStat('todo', stats.todo);
            setStat('doing', stats.doing);
            setStat('review', stats.review);
            setStat('done', stats.done);
            setStat('overdue', stats.overdue);
            setStat('active', stats.active);
            setStat('efficiency', stats.efficiency + '%');
            setStat('load', stats.load);
            setStat('loadPercent', stats.loadPercent + '%');

            var ring = document.querySelector('[data-tasks-efficiency-ring]');

            if (ring) {
                ring.style.setProperty('--tasks-value', String(stats.efficiency));
            }

            var bar = document.querySelector('[data-task-load-bar]');

            if (bar) {
                bar.style.width = stats.loadPercent + '%';
            }

            var loadCard = document.querySelector('[data-task-load-card]');

            if (loadCard) {
                loadCard.classList.toggle('is-overloaded', !!stats.overloaded);
                loadCard.classList.toggle('is-warning', !!stats.warning);
            }

            updateBanner(stats);
        }

        /* Moves the card between columns without touching the server. */
        function placeCard(card, status) {
            var target = columnBody(status);

            if (!target) {
                return;
            }

            var previous = cardStatus(card);

            if (previous === status) {
                return;
            }

            target.appendChild(card);
            card.setAttribute('data-task-status', status);
            card.classList.toggle('is-done', status === 'done');

            var select = card.querySelector('[data-task-quick-move]');

            if (select) {
                select.value = status;
            }

            updateColumn(previous);
            updateColumn(status);
        }

        function moveCard(card, status) {
            var previous = cardStatus(card);

            if (previous === status) {
                return;
            }

            placeCard(card, status);
            card.classList.add('is-moving');

            postMove(card.getAttribute('data-task-id'), status)
                .then(function (json) {
                    card.classList.remove('is-moving');
                    updateStats(json.stats, json.assigneeId);
                })
                .catch(function () {
                    placeCard(card, previous);
                    card.classList.remove('is-moving');
                    module.log.error('Não foi possível mover a tarefa. Tente novamente.');
                });
        }

        /* -----------------------------------------------------------
         *  Daily checklist
         * --------------------------------------------------------- */
        function updateChecklistProgress() {
            var checklist = document.querySelector('[data-tasks-checklist]');

            if (!checklist) {
                return;
            }

            var items = checklist.querySelectorAll('[data-checklist-task]');
            var total = items.length;
            var checked = 0;

            items.forEach(function (item) {
                var input = item.querySelector('[data-checklist-toggle]');

                if (input && input.checked) {
                    checked++;
                }
            });

            var pending = total - checked;
            var pendingEl = checklist.querySelector('[data-checklist-pending]');

            if (pendingEl) {
                if (pending === 0 && total > 0) {
                    pendingEl.textContent = 'Tudo concluído!';
                } else {
                    pendingEl.textContent = pending + (pending === 1 ? ' pendente' : ' pendentes');
                }
            }

            var bar = checklist.querySelector('[data-checklist-bar]');

            if (bar) {
                bar.style.width = (total > 0 ? Math.round((checked / total) * 100) : 0) + '%';
            }
        }

        function handleChecklistChange(input) {
            var row = input.closest ? input.closest('[data-checklist-task]') : null;

            if (!row) {
                return;
            }

            var id = row.getAttribute('data-task-id');
            var previous = row.getAttribute('data-task-prev-status') || 'todo';
            var status = input.checked ? 'done' : previous;

            row.classList.toggle('is-checked', input.checked);
            row.classList.add('is-moving');
            row.setAttribute('data-task-status', status);

            postMove(id, status)
                .then(function (json) {
                    var isNowDone = json.status === 'done';
                    board.querySelectorAll('[data-checklist-task][data-task-id="' + id + '"]').forEach(function (match) {
                        match.classList.remove('is-moving');
                        match.classList.toggle('is-checked', isNowDone);
                        match.setAttribute('data-task-status', json.status);
                        var cb = match.querySelector('[data-checklist-toggle]');
                        if (cb) {
                            cb.checked = isNowDone;
                        }
                    });

                    var card = board.querySelector('[data-task-column] [data-task-id="' + id + '"]');

                    if (card) {
                        placeCard(card, json.status);
                    }

                    updateStats(json.stats, json.assigneeId);
                    updateChecklistProgress();
                })
                .catch(function () {
                    input.checked = !input.checked;
                    row.classList.toggle('is-checked', input.checked);
                    row.setAttribute('data-task-status', input.checked ? 'done' : previous);
                    row.classList.remove('is-moving');
                    updateChecklistProgress();
                    module.log.error('Não foi possível atualizar a tarefa. Tente novamente.');
                });
        }

        updateChecklistProgress();

        /* -----------------------------------------------------------
         *  Drag and drop
         * --------------------------------------------------------- */
        board.addEventListener('dragstart', function (event) {
            var card = event.target.closest ? event.target.closest('[data-task-id]') : null;

            if (!card) {
                return;
            }

            dragged = card;
            event.dataTransfer.effectAllowed = 'move';

            try {
                event.dataTransfer.setData('text/plain', card.getAttribute('data-task-id'));
            } catch (error) {
                /* ignore browsers without dataTransfer support */
            }

            card.classList.add('is-dragging');
        });

        board.addEventListener('dragend', function () {
            if (dragged) {
                dragged.classList.remove('is-dragging');
            }

            dragged = null;

            board.querySelectorAll('.is-drop-target').forEach(function (el) {
                el.classList.remove('is-drop-target');
            });
        });

        board.querySelectorAll('[data-task-drop]').forEach(function (dropZone) {
            dropZone.addEventListener('dragover', function (event) {
                if (!dragged) {
                    return;
                }

                event.preventDefault();
                event.dataTransfer.dropEffect = 'move';
                dropZone.classList.add('is-drop-target');
            });

            dropZone.addEventListener('dragleave', function (event) {
                if (!dropZone.contains(event.relatedTarget)) {
                    dropZone.classList.remove('is-drop-target');
                }
            });

            dropZone.addEventListener('drop', function (event) {
                if (!dragged) {
                    return;
                }

                event.preventDefault();
                dropZone.classList.remove('is-drop-target');

                var status = dropZone.getAttribute('data-task-drop');

                if (status && status !== cardStatus(dragged)) {
                    moveCard(dragged, status);
                }
            });
        });

        /* -----------------------------------------------------------
         *  Quick move + checklist toggles
         * --------------------------------------------------------- */
        board.addEventListener('change', function (event) {
            var select = event.target.closest ? event.target.closest('[data-task-quick-move]') : null;

            if (select) {
                var card = select.closest('[data-task-id]');

                if (card) {
                    moveCard(card, select.value);
                }

                return;
            }

            var toggle = event.target.closest ? event.target.closest('[data-checklist-toggle]') : null;

            if (toggle) {
                handleChecklistChange(toggle);
                return;
            }

            var clToggle = event.target.closest ? event.target.closest('[data-cl-item-toggle]') : null;
            if (clToggle && clToggleUrl) {
                var itemId = clToggle.getAttribute('data-item-id');
                var row = clToggle.closest('[data-cl-item]');
                var card = clToggle.closest('[data-custom-checklist]');
                var desired = clToggle.checked;
                if (row) {
                    row.classList.toggle('is-done', desired);
                    row.classList.add('is-moving');
                }
                postJson(endpointWithId(clToggleUrl, itemId), { is_done: desired ? '1' : '0' })
                    .then(function (json) {
                        if (row) row.classList.remove('is-moving');
                        updateCustomChecklistProgress(card, json.progress);
                    })
                    .catch(function () {
                        clToggle.checked = !desired;
                        if (row) {
                            row.classList.toggle('is-done', !desired);
                            row.classList.remove('is-moving');
                        }
                        module.log.error('Não foi possível atualizar o item do checklist.');
                    });
            }
        });

        /* -----------------------------------------------------------
         *  Custom Checklists: add item, delete item, reset checklist
         * --------------------------------------------------------- */
        board.addEventListener('submit', function (event) {
            var addForm = event.target.closest ? event.target.closest('[data-cl-add-form]') : null;
            if (!addForm) {
                return;
            }
            event.preventDefault();
            var input = addForm.querySelector('input[name="title"]');
            if (!input) return;
            var title = input.value.trim();
            if (!title) return;

            var card = addForm.closest('[data-custom-checklist]');
            var list = card ? card.querySelector('[data-cl-list]') : null;
            input.disabled = true;

            postJson(addForm.getAttribute('action'), { title: title })
                .then(function (json) {
                    input.disabled = false;
                    input.value = '';
                    input.focus();
                    if (list && json.item) {
                        var li = document.createElement('li');
                        li.className = 'dt-cl-item';
                        li.setAttribute('data-cl-item', String(json.item.id));

                        var label = document.createElement('label');
                        label.className = 'dt-cl-item-label';

                        var cb = document.createElement('input');
                        cb.type = 'checkbox';
                        cb.setAttribute('data-cl-item-toggle', '');
                        cb.setAttribute('data-item-id', String(json.item.id));

                        var box = document.createElement('span');
                        box.className = 'dt-checklist-box';
                        box.setAttribute('aria-hidden', 'true');
                        box.innerHTML = '<i class="fa fa-check"></i>';

                        var textSpan = document.createElement('span');
                        textSpan.className = 'dt-cl-item-text';
                        textSpan.textContent = json.item.title;

                        label.appendChild(cb);
                        label.appendChild(box);
                        label.appendChild(textSpan);

                        var delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'dt-cl-item-del';
                        delBtn.setAttribute('data-cl-item-delete', '');
                        delBtn.setAttribute('data-item-id', String(json.item.id));
                        delBtn.setAttribute('title', 'Remover item');
                        delBtn.setAttribute('aria-label', 'Remover item');
                        delBtn.innerHTML = '<i class="fa fa-times" aria-hidden="true"></i>';

                        li.appendChild(label);
                        li.appendChild(delBtn);
                        list.appendChild(li);
                    }
                    updateCustomChecklistProgress(card, json.progress);
                })
                .catch(function () {
                    input.disabled = false;
                    module.log.error('Não foi possível adicionar o item.');
                });
        });

        board.addEventListener('click', function (event) {
            var delBtn = event.target.closest ? event.target.closest('[data-cl-item-delete]') : null;
            if (delBtn && clDeleteUrl) {
                event.preventDefault();
                var itemId = delBtn.getAttribute('data-item-id');
                var row = delBtn.closest('[data-cl-item]');
                var card = delBtn.closest('[data-custom-checklist]');
                if (row) row.classList.add('is-moving');
                postJson(endpointWithId(clDeleteUrl, itemId), {})
                    .then(function (json) {
                        if (row && row.parentNode) row.parentNode.removeChild(row);
                        updateCustomChecklistProgress(card, json.progress);
                    })
                    .catch(function () {
                        if (row) row.classList.remove('is-moving');
                        module.log.error('Não foi possível remover o item.');
                    });
                return;
            }

            var resetBtn = event.target.closest ? event.target.closest('[data-cl-reset]') : null;
            if (resetBtn && clResetUrl) {
                event.preventDefault();
                var clId = resetBtn.getAttribute('data-cl-reset');
                var cardEl = resetBtn.closest('[data-custom-checklist]');
                postJson(endpointWithId(clResetUrl, clId), {})
                    .then(function (json) {
                        if (cardEl) {
                            cardEl.querySelectorAll('[data-cl-item]').forEach(function (li) {
                                li.classList.remove('is-done');
                                var cb = li.querySelector('[data-cl-item-toggle]');
                                if (cb) cb.checked = false;
                            });
                            updateCustomChecklistProgress(cardEl, json.progress);
                        }
                    })
                    .catch(function () {
                        module.log.error('Não foi possível reiniciar o checklist.');
                    });
                return;
            }
        });

        /* -----------------------------------------------------------
         *  Task request Accept / Decline actions in sidebar alerts
         * --------------------------------------------------------- */
        board.addEventListener('click', function (event) {
            var btn = event.target.closest ? event.target.closest('[data-request-respond]') : null;
            if (!btn || !respondUrl) {
                return;
            }

            event.preventDefault();
            var decision = btn.getAttribute('data-request-respond');
            var taskId = btn.getAttribute('data-task-id');
            var item = btn.closest('[data-request-item]');
            var box = btn.closest('[data-dt-requests-box]');

            if (!taskId || !decision) {
                return;
            }

            if (item) {
                item.classList.add('is-moving');
            }

            postRespond(taskId, decision)
                .then(function (json) {
                    if (item && item.parentNode) {
                        item.parentNode.removeChild(item);
                    }
                    if (box) {
                        var remaining = box.querySelectorAll('[data-request-item]').length;
                        var countEl = box.querySelector('[data-dt-requests-count]');
                        if (countEl) {
                            countEl.textContent = String(remaining);
                        }
                        if (remaining === 0) {
                            box.classList.remove('has-items');
                            var emptyEl = box.querySelector('[data-dt-requests-empty]');
                            if (emptyEl) {
                                emptyEl.hidden = false;
                            }
                        }
                    }
                })
                .catch(function () {
                    if (item) {
                        item.classList.remove('is-moving');
                    }
                    module.log.error('Não foi possível responder à solicitação. Tente novamente.');
                });
        });
    }

    module.export({
        init: init,
        initOnPjaxLoad: true
    });
});
