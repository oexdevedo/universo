<?php

use humhub\assets\AppAsset;
use humhub\components\View;
use humhub\helpers\DeviceDetectorHelper;
use humhub\helpers\Html;
use humhub\modules\chat\models\Message as ChatMessage;
use humhub\modules\notification\models\Notification;
use humhub\modules\user\widgets\Image as UserImage;
use humhub\modules\webmail\models\EmailMessage as WebmailMessage;
use yii\helpers\Url;

/* @var $this View */
/* @var $content string */

AppAsset::register($this);

$isGuest = Yii::$app->user->isGuest;
$currentUrl = Yii::$app->request->url;
$isActive = static fn(string $prefix): bool => str_starts_with($currentUrl, $prefix);
$identity = $isGuest ? null : Yii::$app->user->identity;

$siteName = trim((string) Yii::$app->settings->get('name', 'HumHub')) ?: 'HumHub';
$brandInitial = mb_strtoupper(mb_substr($siteName, 0, 1));

if (!$isGuest) {
    $this->registerJs(<<<'JS'
(function () {
    // 1. Composer placeholder hint
    var hint = 'No que você está pensando?';

    function needsHint(field) {
        return !field.getAttribute('placeholder') && !field.value;
    }

    function applyHints() {
        document.querySelectorAll('#contentFormBody .ProseMirror-editor-source, #contentFormBodyModal .ProseMirror-editor-source, #contentForm_message_input').forEach(function (field) {
            if (needsHint(field)) {
                field.setAttribute('placeholder', hint);
            }
        });
    }

    // 2. Sync active state on the floating side rail across PJAX navigations
    function syncRailActive(targetPath) {
        var path = (targetPath || window.location.pathname || '/').replace(/\/+$/, '') || '/';
        var items = document.querySelectorAll('.modern-rail-item[data-rail-prefixes]');
        var matched = null;

        items.forEach(function (item) {
            item.classList.remove('is-active');
            var raw = item.getAttribute('data-rail-prefixes') || '';
            var prefixes = raw.split(',').map(function (p) { return p.trim(); }).filter(Boolean);
            for (var i = 0; i < prefixes.length; i++) {
                var prefix = prefixes[i];
                if (prefix === '/') {
                    if (path === '/') {
                        matched = item;
                        break;
                    }
                } else if (path === prefix || path.indexOf(prefix + '/') === 0 || (prefix.slice(-1) === '/' && path.indexOf(prefix) === 0)) {
                    matched = item;
                    break;
                }
            }
        });

        if (matched) {
            matched.classList.add('is-active');
        }
    }

    // 3. Light / Dark theme toggle (Branco Paz de Espírito <-> Azul Zero Dívidas)
    function updateThemeToggleUI() {
        var isDark = document.documentElement.getAttribute('data-modern-theme') === 'dark';
        var btn = document.getElementById('modern-rail-theme-toggle');
        var meta = document.getElementById('modern-theme-color-meta');
        if (meta) {
            meta.setAttribute('content', isDark ? '#3248c7' : '#a9bffc');
        }
        if (btn) {
            var icon = btn.querySelector('i');
            if (icon) {
                icon.className = isDark ? 'fa fa-sun-o' : 'fa fa-moon-o';
            }
            var label = isDark ? 'Tema Claro' : 'Tema Escuro';
            btn.setAttribute('data-rail-label', label);
            btn.removeAttribute('title');
            btn.setAttribute('aria-label', label);
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }
    }

    if (!window.__modernRailInitialized) {
        window.__modernRailInitialized = true;

        document.addEventListener('click', function (evt) {
            var toggleBtn = evt.target.closest('#modern-rail-theme-toggle');
            if (toggleBtn) {
                evt.preventDefault();
                var isDark = document.documentElement.getAttribute('data-modern-theme') === 'dark';
                var next = isDark ? 'light' : 'dark';
                if (next === 'dark') {
                    document.documentElement.setAttribute('data-modern-theme', 'dark');
                } else {
                    document.documentElement.removeAttribute('data-modern-theme');
                }
                try {
                    localStorage.setItem('modern-theme', next);
                } catch (e) {}
                updateThemeToggleUI();
                return;
            }

            var mobileToggle = evt.target.closest('#modern-rail-mobile-toggle');
            if (mobileToggle) {
                evt.preventDefault();
                var isOpen = document.body.classList.toggle('modern-rail-open');
                mobileToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                mobileToggle.setAttribute('aria-label', isOpen ? 'Recolher menu' : 'Expandir menu');
                var ico = mobileToggle.querySelector('i');
                if (ico) ico.className = isOpen ? 'fa fa-times' : 'fa fa-bars';
                var bd = document.getElementById('modern-rail-backdrop');
                if (bd) bd.hidden = !isOpen;
                return;
            }

            if (evt.target.closest('#modern-rail-backdrop')) {
                document.body.classList.remove('modern-rail-open');
                var mt = document.getElementById('modern-rail-mobile-toggle');
                if (mt) {
                    mt.setAttribute('aria-expanded', 'false');
                    mt.setAttribute('aria-label', 'Expandir menu');
                    var ic = mt.querySelector('i');
                    if (ic) ic.className = 'fa fa-bars';
                }
                var bd2 = document.getElementById('modern-rail-backdrop');
                if (bd2) bd2.hidden = true;
                return;
            }

            var railLink = evt.target.closest('.modern-rail-item[data-rail-prefixes]');
            if (railLink && railLink.getAttribute('href')) {
                try {
                    var url = new URL(railLink.href, window.location.origin);
                    syncRailActive(url.pathname);
                } catch (e) {}
                if (window.innerWidth <= 768 && document.body.classList.contains('modern-rail-open')) {
                    document.body.classList.remove('modern-rail-open');
                    var mt2 = document.getElementById('modern-rail-mobile-toggle');
                    if (mt2) {
                        mt2.setAttribute('aria-expanded', 'false');
                        var ic2 = mt2.querySelector('i');
                        if (ic2) ic2.className = 'fa fa-bars';
                    }
                    var bd3 = document.getElementById('modern-rail-backdrop');
                    if (bd3) bd3.hidden = true;
                }
            }
        });

        window.addEventListener('popstate', function () {
            syncRailActive();
        });

        if (window.jQuery) {
            window.jQuery(document).on('pjax:end pjax:success humhub:ready', function () {
                syncRailActive();
                applyHints();
                updateThemeToggleUI();
            });
        }

        new MutationObserver(function () {
            applyHints();
        }).observe(document.body, { childList: true, subtree: true });

        document.addEventListener('humhub:content:afterInit', applyHints);

        // Sync floating corner Notifications & Chat buttons when unread badges change
        function syncFloatingDock() {
            var railChat = document.querySelector('[data-chat-rail-badge]');
            var fabChatBtn = document.getElementById('modern-fab-chat');
            var fabChatBadge = document.querySelector('[data-fab-chat-badge]');
            if (railChat && fabChatBtn && fabChatBadge) {
                var raw = (railChat.textContent || '').trim();
                var n = railChat.hidden ? 0 : (parseInt(raw, 10) || (raw === '99+' ? 99 : 0));
                fabChatBtn.classList.toggle('is-alert', n > 0);
                fabChatBadge.hidden = n <= 0;
                fabChatBadge.textContent = n > 99 ? '99+' : String(n);
            }
            var coreNotif = document.getElementById('badge-notifications');
            var fabNotifBtn = document.getElementById('modern-fab-notif');
            var fabNotifBadge = document.querySelector('[data-fab-notif-badge]');
            if (coreNotif && fabNotifBtn && fabNotifBadge) {
                var nRaw = (coreNotif.textContent || '').trim();
                var nn = parseInt(nRaw, 10) || 0;
                fabNotifBtn.classList.toggle('is-alert', nn > 0);
                fabNotifBadge.hidden = nn <= 0;
                fabNotifBadge.textContent = nn > 99 ? '99+' : String(nn);
            }
        }
        window.setInterval(syncFloatingDock, 4000);
        if (window.jQuery) {
            window.jQuery(document).on('pjax:end pjax:success humhub:ready', syncFloatingDock);
        }

        // Instant speech-bubble tooltip balloon on hover/focus (unclipped even when capsule scrolls)
        var tipEl = null;
        function ensureTipEl() {
            if (!tipEl) {
                tipEl = document.getElementById('modern-rail-tooltip');
                if (!tipEl) {
                    tipEl = document.createElement('div');
                    tipEl.id = 'modern-rail-tooltip';
                    tipEl.className = 'modern-rail-tooltip';
                    tipEl.setAttribute('role', 'tooltip');
                    tipEl.hidden = true;
                    document.body.appendChild(tipEl);
                }
            }
            return tipEl;
        }
        function showRailTip(target) {
            if (!target || window.innerWidth < 768) return;
            var label = target.getAttribute('data-rail-label');
            if (!label) return;
            var el = ensureTipEl();
            el.textContent = label;
            var side = target.getAttribute('data-rail-tip-side') || 'right';
            el.className = 'modern-rail-tooltip is-' + side;
            el.hidden = false;
            var r = target.getBoundingClientRect();
            var tr = el.getBoundingClientRect();
            var top = r.top + (r.height - tr.height) / 2;
            top = Math.max(8, Math.min(top, window.innerHeight - tr.height - 8));
            if (side === 'left') {
                el.style.left = Math.max(8, r.left - tr.width - 12) + 'px';
            } else {
                el.style.left = (r.right + 12) + 'px';
            }
            el.style.top = top + 'px';
        }
        function hideRailTip() {
            if (tipEl) tipEl.hidden = true;
        }
        document.addEventListener('mouseover', function (e) {
            var t = e.target && e.target.closest ? e.target.closest('[data-rail-label]') : null;
            if (t) showRailTip(t); else hideRailTip();
        });
        document.addEventListener('mouseout', function (e) {
            var t = e.target && e.target.closest ? e.target.closest('[data-rail-label]') : null;
            if (t && (!e.relatedTarget || !t.contains(e.relatedTarget))) hideRailTip();
        });
        document.addEventListener('focusin', function (e) {
            var t = e.target && e.target.closest ? e.target.closest('[data-rail-label]') : null;
            if (t) showRailTip(t);
        });
        document.addEventListener('focusout', hideRailTip);
        document.addEventListener('scroll', hideRailTip, true);
        document.addEventListener('click', hideRailTip);

        // Universal CSP-safe confirmation, auto-submit, and print/close delegators
        document.addEventListener('click', function (e) {
            var cEl = e.target && e.target.closest ? e.target.closest('[data-modern-confirm]:not(form)') : null;
            if (cEl) {
                var cMsg = cEl.getAttribute('data-modern-confirm') || 'Confirmar ação?';
                if (!window.confirm(cMsg)) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
                return;
            }
            var actEl = e.target && e.target.closest ? e.target.closest('[data-modern-action]') : null;
            if (actEl) {
                var act = actEl.getAttribute('data-modern-action');
                if (act === 'print') { e.preventDefault(); window.print(); }
                else if (act === 'close') { e.preventDefault(); window.close(); }
            }
        });
        document.addEventListener('submit', function (e) {
            var fEl = e.target && e.target.closest ? e.target.closest('form[data-modern-confirm]') : null;
            if (fEl) {
                var fMsg = fEl.getAttribute('data-modern-confirm') || 'Confirmar ação?';
                if (!window.confirm(fMsg)) {
                    e.preventDefault();
                }
            }
        });
        document.addEventListener('change', function (e) {
            var sEl = e.target && e.target.closest ? e.target.closest('[data-modern-autosubmit]') : null;
            if (sEl && sEl.form) {
                sEl.form.submit();
            }
        });

        // Global Spotlight / Command Palette (Cmd+K / Ctrl+K)
        var cmdTimer = null;
        function openCmdModal() {
            var modal = document.getElementById('modern-cmd-modal');
            var input = document.getElementById('modern-cmd-input');
            if (!modal || !input) return;
            hideRailTip();
            modal.hidden = false;
            input.value = '';
            renderCmdResults([], '');
            window.setTimeout(function () { input.focus(); }, 20);
        }
        function closeCmdModal() {
            var modal = document.getElementById('modern-cmd-modal');
            if (modal) modal.hidden = true;
        }
        function escCmd(s) {
            return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
        function renderCmdResults(items, q) {
            var box = document.getElementById('modern-cmd-results');
            if (!box) return;
            if (!q || q.length < 2) {
                box.innerHTML = '<div class="modern-cmd-hint">Digite pelo menos 2 letras para buscar em Notas, Espaços, CRM, Tarefas, Arquivos e Cursos.</div>';
                return;
            }
            if (!items || !items.length) {
                box.innerHTML = '<div class="modern-cmd-empty"><i class="fa fa-search"></i> Nenhum resultado para "' + escCmd(q) + '".</div>';
                return;
            }
            var html = '';
            items.forEach(function (it) {
                html += '<a class="modern-cmd-item" href="' + escCmd(it.url) + '">' +
                    '<span class="modern-cmd-item-icon"><i class="fa ' + escCmd(it.icon || 'fa-circle-o') + '"></i></span>' +
                    '<span class="modern-cmd-item-text"><strong>' + escCmd(it.title) + '</strong>' +
                    (it.sub ? '<small>' + escCmd(it.sub) + '</small>' : '') +
                    '</span>' +
                    '<span class="modern-cmd-item-type">' + escCmd(it.group || it.type || '') + '</span>' +
                    '</a>';
            });
            box.innerHTML = html;
        }
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && String(e.key || '').toLowerCase() === 'k') {
                var modal = document.getElementById('modern-cmd-modal');
                if (modal) {
                    e.preventDefault();
                    if (modal.hidden) openCmdModal(); else closeCmdModal();
                }
            } else if (e.key === 'Escape') {
                var modal2 = document.getElementById('modern-cmd-modal');
                if (modal2 && !modal2.hidden) closeCmdModal();
            }
        });
        document.addEventListener('click', function (e) {
            if (e.target && e.target.closest && e.target.closest('#modern-quick-search-btn')) {
                e.preventDefault();
                openCmdModal();
                return;
            }
            if (e.target && e.target.closest && e.target.closest('#modern-cmd-close')) {
                e.preventDefault();
                closeCmdModal();
                return;
            }
            var modal = document.getElementById('modern-cmd-modal');
            if (modal && !modal.hidden && e.target === modal) {
                closeCmdModal();
            }
        });
        document.addEventListener('input', function (e) {
            if (!e.target || e.target.id !== 'modern-cmd-input') return;
            var q = (e.target.value || '').trim();
            clearTimeout(cmdTimer);
            if (q.length < 2) {
                renderCmdResults([], q);
                return;
            }
            var box = document.getElementById('modern-cmd-results');
            if (box) box.innerHTML = '<div class="modern-cmd-hint"><i class="fa fa-spinner fa-spin"></i> Buscando...</div>';
            cmdTimer = window.setTimeout(function () {
                var gsBase = document.body.getAttribute('data-global-search-url') || '/notas/global-search';
                fetch(gsBase + (gsBase.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) { renderCmdResults(d && d.ok ? d.results : [], q); })
                    .catch(function () { renderCmdResults([], q); });
            }, 220);
        });
    }

    applyHints();
    syncRailActive();
    updateThemeToggleUI();
})();
JS);
}
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
    <head>
        <title><?= Html::encode($this->pageTitle) ?></title>
        <meta charset="<?= Yii::$app->charset ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <?php $this->head() ?>
        <?= $this->render('head') ?>
    </head>

    <?= Html::beginTag('body', ['class' => DeviceDetectorHelper::getBodyClasses(), 'data-global-search-url' => Url::to(['/notes/default/global-search'])]) ?>
        <?php $this->beginBody() ?>

        <?php if (!$isGuest): ?>
            <!-- start: mobile expand/collapse toggle & backdrop -->
            <button type="button"
                    class="modern-rail-mobile-toggle"
                    id="modern-rail-mobile-toggle"
                    aria-label="Expandir menu"
                    aria-expanded="false"
                    title="Menu">
                <i class="fa fa-bars"></i>
            </button>
            <div class="modern-rail-backdrop" id="modern-rail-backdrop" hidden></div>

            <!-- start: floating side navigation (replaces the top bars) -->
            <nav class="modern-rail" aria-label="<?= Html::encode(Yii::t('base', 'Sidebar')) ?>">
                <?php if ($identity !== null): ?>
                    <div class="modern-rail-account modern-rail-account--top dropdown">
                        <a href="#"
                           id="modern-rail-account-toggle"
                           class="modern-rail-account-toggle dropdown-toggle"
                           data-bs-toggle="dropdown"
                           data-bs-display="static"
                           aria-expanded="false"
                           data-rail-label="<?= Html::encode($identity->displayName) ?>"
                           aria-label="<?= Html::encode($identity->displayName) ?>">
                            <?= UserImage::widget([
                                'user' => $identity,
                                'width' => 48,
                                'height' => 48,
                                'link' => false,
                                'htmlOptions' => ['class' => 'modern-rail-avatar-img'],
                                'hideOnlineStatus' => true,
                            ]) ?>
                        </a>
                        <ul class="dropdown-menu modern-rail-menu modern-rail-menu--top" aria-labelledby="modern-rail-account-toggle">
                            <li class="modern-rail-menu-header">
                                <strong><?= Html::encode($identity->displayName) ?></strong>
                                <?php if ($identity->displayNameSub !== ''): ?>
                                    <span><?= Html::encode($identity->displayNameSub) ?></span>
                                <?php endif; ?>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= $identity->createUrl('/user/profile/home') ?>">
                                    <i class="fa fa-user"></i> Meu perfil
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= Url::to(['/user/account/edit']) ?>">
                                    <i class="fa fa-sliders"></i> Configurações
                                </a>
                            </li>
                            <?php if ($identity->isSystemAdmin()): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= Url::to(['/admin']) ?>">
                                        <i class="fa fa-cog"></i> Administração
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?= Url::to(['/user/auth/logout']) ?>" data-method="POST">
                                    <i class="fa fa-sign-out"></i> Sair
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="modern-rail-pill">
                <button type="button"
                        id="modern-quick-search-btn"
                        class="modern-rail-item modern-rail-search"
                        data-rail-label="Busca Rápida (Ctrl+K)"
                        aria-label="Busca Rápida">
                    <i class="fa fa-search"></i>
                </button>
                <a class="modern-rail-item<?= $isActive('/dashboard') || $currentUrl === '/' ? ' is-active' : '' ?>"
                   data-rail-prefixes="/dashboard,/"
                   href="<?= Url::to(['/dashboard/dashboard']) ?>" data-rail-label="Início" aria-label="Início">
                    <i class="fa fa-home"></i>
                </a>
                <a class="modern-rail-item<?= $isActive('/spaces') || $isActive('/space/spaces') || $isActive('/s/') ? ' is-active' : '' ?>"
                   data-rail-prefixes="/spaces,/space/spaces,/s/"
                   href="<?= Url::to(['/space/spaces']) ?>" data-rail-label="Espaços" aria-label="Espaços">
                    <i class="fa fa-cubes"></i>
                </a>
                <a class="modern-rail-item<?= $isActive('/people') || $isActive('/user/people') || $isActive('/u/') ? ' is-active' : '' ?>"
                   data-rail-prefixes="/people,/user/people,/u/"
                   href="<?= Url::to(['/user/people']) ?>" data-rail-label="Pessoas" aria-label="Pessoas">
                    <i class="fa fa-users"></i>
                </a>
                <?php if (Yii::$app->hasModule('sites')) : ?>
                    <a class="modern-rail-item<?= $isActive('/sites') || $isActive('/site/') || $isActive('/landing') || $isActive('/links') || $isActive('/blog') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/sites,/site/,/landing,/links,/blog"
                       href="<?= Url::to(['/sites/default/index']) ?>" data-rail-label="Sites" aria-label="Sites">
                        <i class="fa fa-globe"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('calendar')) : ?>
                    <a class="modern-rail-item<?= $isActive('/calendar') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/calendar"
                       href="<?= Url::to(['/calendar/default/index']) ?>" data-rail-label="Agenda" aria-label="Agenda">
                        <i class="fa fa-calendar"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('tasks')) : ?>
                    <a class="modern-rail-item<?= $isActive('/tasks') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/tasks"
                       href="<?= Url::to(['/tasks/default/index']) ?>" data-rail-label="Tarefas" aria-label="Tarefas">
                        <i class="fa fa-check-square-o"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('lms')) : ?>
                    <a class="modern-rail-item<?= $isActive('/lms') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/lms"
                       href="<?= Url::to(['/lms/default/index']) ?>" data-rail-label="Cursos" aria-label="Cursos">
                        <i class="fa fa-graduation-cap"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('drive')) : ?>
                    <a class="modern-rail-item<?= $isActive('/drive') || $isActive('/nextcloud') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/drive,/nextcloud"
                       href="<?= Url::to(['/drive/default/index']) ?>" data-rail-label="Arquivos" aria-label="Arquivos">
                        <i class="fa fa-folder-open"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('notes')) : ?>
                    <a class="modern-rail-item<?= $isActive('/notas') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/notas"
                       href="<?= Url::to(['/notes/default/index']) ?>" data-rail-label="Bloco de Notas" aria-label="Bloco de Notas">
                        <i class="fa fa-pencil-square-o"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('crm')) : ?>
                    <a class="modern-rail-item<?= $isActive('/crm') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/crm"
                       href="<?= Url::to(['/crm/default/index']) ?>" data-rail-label="CRM · Clientes" aria-label="CRM Clientes">
                        <i class="fa fa-address-book"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('mentoria')) : ?>
                    <a class="modern-rail-item<?= $isActive('/mentoria') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/mentoria"
                       href="<?= Url::to(['/mentoria/default/index']) ?>" data-rail-label="Mentoria" aria-label="Mentoria EX Devedor">
                        <i class="fa fa-handshake-o"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('unne')) : ?>
                    <a class="modern-rail-item<?= $isActive('/unne') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/unne"
                       href="<?= Url::to(['/unne/default/index']) ?>" data-rail-label="Campanhas &amp; Disparos" aria-label="Unne Marketing e WhatsApp">
                        <i class="fa fa-bullhorn"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('finance')) : ?>
                    <a class="modern-rail-item<?= $isActive('/financeiro') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/financeiro"
                       href="<?= Url::to(['/finance/default/index']) ?>" data-rail-label="Financeiro" aria-label="Financeiro">
                        <i class="fa fa-money"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('webmail')) : ?>
                    <?php $wmUnread = ($identity !== null && class_exists(WebmailMessage::class)) ? WebmailMessage::getUnreadTotalForUser((int)$identity->id) : 0; ?>
                    <a class="modern-rail-item modern-rail-chat<?= $isActive('/email') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/email"
                       href="<?= Url::to(['/webmail/default/index']) ?>"
                       data-rail-label="E-mail<?= $wmUnread > 0 ? ' (' . (int)$wmUnread . ')' : '' ?>"
                       aria-label="E-mail">
                        <i class="fa fa-envelope"></i>
                        <span class="modern-rail-badge"<?= $wmUnread > 0 ? '' : ' hidden' ?>><?= $wmUnread > 99 ? '99+' : (int)$wmUnread ?></span>
                    </a>
                <?php endif; ?>
                <?php if ($identity !== null && $identity->isSystemAdmin() && Yii::$app->hasModule('tutu')): ?>
                    <a class="modern-rail-item<?= $isActive('/tutu') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/tutu"
                       href="<?= Url::to(['/tutu/default/index']) ?>" data-rail-label="Tutu Admin" aria-label="Tutu Admin">
                        <i class="fa fa-shield"></i>
                    </a>
                <?php endif; ?>
                <?php if ($identity !== null && $identity->isSystemAdmin()): ?>
                    <a class="modern-rail-item<?= $isActive('/admin') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/admin"
                       href="<?= Url::to(['/admin']) ?>" data-rail-label="Administração" aria-label="Administração">
                        <i class="fa fa-cog"></i>
                    </a>
                <?php endif; ?>

                <span class="modern-rail-sep" aria-hidden="true"></span>

                <div class="modern-rail-bottom">
                    <button type="button"
                            id="modern-rail-theme-toggle"
                            class="modern-rail-item modern-rail-theme-toggle"
                            data-rail-label="Tema Escuro"
                            aria-label="Tema Escuro"
                            aria-pressed="false">
                        <i class="fa fa-moon-o"></i>
                    </button>
                </div>
                </div><!-- /.modern-rail-pill -->
                <?php if ($identity !== null): ?>
                    <a class="modern-rail-logout"
                       href="<?= Url::to(['/user/auth/logout']) ?>"
                       data-method="POST"
                       data-rail-label="Sair"
                       aria-label="Sair">
                        <i class="fa fa-sign-out"></i>
                    </a>
                <?php endif; ?>
            </nav>
            <!-- end: floating side navigation -->
        <?php endif; ?>

        <main id="main-content">
            <?= $content ?>
        </main>

        <?php if (!$isGuest && $identity !== null) : ?>
            <?php
            $fabNotifUnread = class_exists(Notification::class)
                ? (int) Notification::findUnseen($identity)->count()
                : 0;
            $fabTaskReqPending = (Yii::$app->hasModule('tasks') && class_exists(\humhub\modules\tasks\models\Task::class))
                ? count(\humhub\modules\tasks\models\Task::pendingRequests($identity, 50))
                : 0;
            $fabNotifTotal = $fabNotifUnread + $fabTaskReqPending;
            $fabChatUnread = (Yii::$app->hasModule('chat') && class_exists(ChatMessage::class))
                ? (int) ChatMessage::getUnreadCount((int) $identity->id)
                : 0;
            $fabNotifLabel = 'Notificações';
            if ($fabNotifTotal > 0) {
                $parts = [];
                if ($fabNotifUnread > 0) {
                    $parts[] = $fabNotifUnread . ' alerta' . ($fabNotifUnread === 1 ? '' : 's');
                }
                if ($fabTaskReqPending > 0) {
                    $parts[] = $fabTaskReqPending . ' solicitação' . ($fabTaskReqPending === 1 ? '' : 'ões') . ' de tarefa';
                }
                $fabNotifLabel = 'Notificações (' . implode(' · ', $parts) . ')';
            }
            ?>
            <div class="modern-fab-dock" id="modern-fab-dock" aria-label="Atalhos flutuantes de notificações e chat">
                <a class="modern-fab-btn<?= $fabNotifTotal > 0 ? ' is-alert' : '' ?>"
                   id="modern-fab-notif"
                   href="<?= Url::to(['/notification/overview']) ?>"
                   data-rail-label="<?= Html::encode($fabNotifLabel) ?>"
                   data-rail-tip-side="left"
                   aria-label="Notificações">
                    <i class="fa fa-bell"></i>
                    <span class="modern-fab-badge" data-fab-notif-badge<?= $fabNotifTotal > 0 ? '' : ' hidden' ?>><?= $fabNotifTotal > 99 ? '99+' : (int) $fabNotifTotal ?></span>
                </a>
                <?php if (Yii::$app->hasModule('chat')) : ?>
                    <a class="modern-fab-btn<?= $fabChatUnread > 0 ? ' is-alert' : '' ?>"
                       id="modern-fab-chat"
                       href="<?= Url::to(['/chat/default/index']) ?>"
                       data-rail-label="<?= $fabChatUnread > 0 ? ('Chat (' . (int)$fabChatUnread . ')') : 'Chat' ?>"
                       data-rail-tip-side="left"
                       aria-label="Chat">
                        <i class="fa fa-comments"></i>
                        <span class="modern-fab-badge" data-fab-chat-badge<?= $fabChatUnread > 0 ? '' : ' hidden' ?>><?= $fabChatUnread > 99 ? '99+' : (int) $fabChatUnread ?></span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Global Quick Search & Actions Palette (Ctrl+K / Cmd+K) -->
            <div class="modern-cmd-backdrop" id="modern-cmd-modal" hidden role="dialog" aria-modal="true" aria-label="Busca rápida global">
                <div class="modern-cmd-card">
                    <div class="modern-cmd-input-row">
                        <i class="fa fa-search"></i>
                        <input type="text" id="modern-cmd-input" placeholder="Buscar notas, espaços, clientes, tarefas, arquivos, cursos..." autocomplete="off">
                        <kbd class="modern-cmd-kbd">ESC</kbd>
                        <button type="button" id="modern-cmd-close" class="modern-cmd-close" aria-label="Fechar">&times;</button>
                    </div>
                    <div class="modern-cmd-quick">
                        <span class="modern-cmd-quick-label">Atalhos rápidos:</span>
                        <?php if (Yii::$app->hasModule('notes')) : ?>
                            <a href="<?= Url::to(['/notes/default/index']) ?>"><i class="fa fa-pencil-square-o"></i> Nova Nota</a>
                        <?php endif; ?>
                        <?php if (Yii::$app->hasModule('tasks')) : ?>
                            <a href="<?= Url::to(['/tasks/default/index']) ?>"><i class="fa fa-check-square-o"></i> Tarefas</a>
                        <?php endif; ?>
                        <?php if (Yii::$app->hasModule('crm')) : ?>
                            <a href="<?= Url::to(['/crm/default/index']) ?>"><i class="fa fa-address-book"></i> CRM</a>
                        <?php endif; ?>
                        <?php if (Yii::$app->hasModule('drive')) : ?>
                            <a href="<?= Url::to(['/drive/default/index']) ?>"><i class="fa fa-folder-open"></i> Arquivos</a>
                        <?php endif; ?>
                        <?php if (Yii::$app->hasModule('calendar')) : ?>
                            <a href="<?= Url::to(['/calendar/default/index']) ?>"><i class="fa fa-calendar"></i> Agenda</a>
                        <?php endif; ?>
                    </div>
                    <div class="modern-cmd-results" id="modern-cmd-results">
                        <div class="modern-cmd-hint">Digite pelo menos 2 letras para buscar em todo o sistema.</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php $this->endBody() ?>
    <?= Html::endTag('body') ?>
</html>
<?php $this->endPage() ?>
