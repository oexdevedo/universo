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
            var label = isDark ? 'Ativar tema claro' : 'Ativar tema escuro';
            btn.setAttribute('title', label);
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

    <?= Html::beginTag('body', ['class' => DeviceDetectorHelper::getBodyClasses()]) ?>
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
                           title="<?= Html::encode($identity->displayName) ?>"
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
                <a class="modern-rail-item<?= $isActive('/dashboard') || $currentUrl === '/' ? ' is-active' : '' ?>"
                   data-rail-prefixes="/dashboard,/"
                   href="<?= Url::to(['/dashboard/dashboard']) ?>" title="Início" aria-label="Início">
                    <i class="fa fa-home"></i>
                </a>
                <a class="modern-rail-item<?= $isActive('/spaces') || $isActive('/space/spaces') || $isActive('/s/') ? ' is-active' : '' ?>"
                   data-rail-prefixes="/spaces,/space/spaces,/s/"
                   href="<?= Url::to(['/space/spaces']) ?>" title="Espaços" aria-label="Espaços">
                    <i class="fa fa-th-large"></i>
                </a>
                <a class="modern-rail-item<?= $isActive('/people') || $isActive('/user/people') || $isActive('/u/') ? ' is-active' : '' ?>"
                   data-rail-prefixes="/people,/user/people,/u/"
                   href="<?= Url::to(['/user/people']) ?>" title="Pessoas" aria-label="Pessoas">
                    <i class="fa fa-user"></i>
                </a>
                <?php if (Yii::$app->hasModule('sites')) : ?>
                    <a class="modern-rail-item<?= $isActive('/sites') || $isActive('/site/') || $isActive('/landing') || $isActive('/links') || $isActive('/blog') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/sites,/site/,/landing,/links,/blog"
                       href="<?= Url::to(['/sites/default/index']) ?>" title="Sites (Empresa, Intranet, Landing Pages, Links &amp; Blog)" aria-label="Sites">
                        <i class="fa fa-globe"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('calendar')) : ?>
                    <a class="modern-rail-item<?= $isActive('/calendar') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/calendar"
                       href="<?= Url::to(['/calendar/default/index']) ?>" title="Agenda" aria-label="Agenda">
                        <i class="fa fa-calendar"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('tasks')) : ?>
                    <a class="modern-rail-item<?= $isActive('/tasks') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/tasks"
                       href="<?= Url::to(['/tasks/default/index']) ?>" title="Tarefas" aria-label="Tarefas">
                        <i class="fa fa-check-square-o"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('lms')) : ?>
                    <a class="modern-rail-item<?= $isActive('/lms') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/lms"
                       href="<?= Url::to(['/lms/default/index']) ?>" title="Cursos" aria-label="Cursos">
                        <i class="fa fa-graduation-cap"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('drive')) : ?>
                    <a class="modern-rail-item<?= $isActive('/drive') || $isActive('/nextcloud') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/drive,/nextcloud"
                       href="<?= Url::to(['/drive/default/index']) ?>" title="Arquivos (Drive &amp; Nextcloud)" aria-label="Arquivos">
                        <i class="fa fa-folder-open-o"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('notes')) : ?>
                    <a class="modern-rail-item<?= $isActive('/notas') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/notas"
                       href="<?= Url::to(['/notes/default/index']) ?>" title="Bloco de Notas (Markdown)" aria-label="Bloco de Notas">
                        <i class="fa fa-sticky-note-o"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('crm')) : ?>
                    <a class="modern-rail-item<?= $isActive('/crm') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/crm"
                       href="<?= Url::to(['/crm/default/index']) ?>" title="CRM — Clientes" aria-label="CRM Clientes">
                        <i class="fa fa-address-book-o"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('mentoria')) : ?>
                    <a class="modern-rail-item<?= $isActive('/mentoria') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/mentoria"
                       href="<?= Url::to(['/mentoria/default/index']) ?>" title="Mentoria EX Devedor" aria-label="Mentoria EX Devedor">
                        <i class="fa fa-compass"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('unne')) : ?>
                    <a class="modern-rail-item<?= $isActive('/unne') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/unne"
                       href="<?= Url::to(['/unne/default/index']) ?>" title="Unne — WhatsApp QR &amp; Disparos" aria-label="Unne Marketing e WhatsApp">
                        <i class="fa fa-bullhorn"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('finance')) : ?>
                    <a class="modern-rail-item<?= $isActive('/financeiro') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/financeiro"
                       href="<?= Url::to(['/finance/default/index']) ?>" title="Financeiro &amp; Métricas" aria-label="Financeiro">
                        <i class="fa fa-line-chart"></i>
                    </a>
                <?php endif; ?>
                <?php if (Yii::$app->hasModule('webmail')) : ?>
                    <?php $wmUnread = ($identity !== null && class_exists(WebmailMessage::class)) ? WebmailMessage::getUnreadTotalForUser((int)$identity->id) : 0; ?>
                    <a class="modern-rail-item modern-rail-chat<?= $isActive('/email') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/email"
                       href="<?= Url::to(['/webmail/default/index']) ?>"
                       title="E-mail<?= $wmUnread > 0 ? ' (' . (int)$wmUnread . ' não lidos)' : '' ?>"
                       aria-label="E-mail">
                        <i class="fa fa-envelope-o"></i>
                        <span class="modern-rail-badge"<?= $wmUnread > 0 ? '' : ' hidden' ?>><?= $wmUnread > 99 ? '99+' : (int)$wmUnread ?></span>
                    </a>
                <?php endif; ?>
                <?php if ($identity !== null && $identity->isSystemAdmin() && Yii::$app->hasModule('tutu')): ?>
                    <a class="modern-rail-item<?= $isActive('/tutu') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/tutu"
                       href="<?= Url::to(['/tutu/default/index']) ?>" title="Tutu Admin (Somente Administradores)" aria-label="Tutu Admin">
                        <i class="fa fa-shield"></i>
                    </a>
                <?php endif; ?>
                <?php if ($identity !== null && $identity->isSystemAdmin()): ?>
                    <a class="modern-rail-item<?= $isActive('/admin') ? ' is-active' : '' ?>"
                       data-rail-prefixes="/admin"
                       href="<?= Url::to(['/admin']) ?>" title="Administração" aria-label="Administração">
                        <i class="fa fa-cog"></i>
                    </a>
                <?php endif; ?>

                <span class="modern-rail-sep" aria-hidden="true"></span>

                <div class="modern-rail-bottom">
                    <button type="button"
                            id="modern-rail-theme-toggle"
                            class="modern-rail-item modern-rail-theme-toggle"
                            title="Ativar tema escuro"
                            aria-label="Ativar tema escuro"
                            aria-pressed="false">
                        <i class="fa fa-moon-o"></i>
                    </button>
                </div>
                </div><!-- /.modern-rail-pill -->
                <?php if ($identity !== null): ?>
                    <a class="modern-rail-logout"
                       href="<?= Url::to(['/user/auth/logout']) ?>"
                       data-method="POST"
                       title="Sair"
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
            <a class="modern-fab-brand"
               id="modern-fab-brand"
               href="<?= Url::to(['/dashboard/dashboard']) ?>"
               title="<?= Html::encode($siteName) ?> — Início"
               aria-label="<?= Html::encode($siteName) ?>">
                <?php if (Yii::$app->img->icon->exists()): ?>
                    <img class="modern-fab-brand-img"
                         src="<?= Html::encode(Yii::$app->img->icon->getUrl(['width' => 96, 'height' => 96])) ?>"
                         alt="<?= Html::encode($siteName) ?>">
                <?php else: ?>
                    <span aria-hidden="true"><?= Html::encode($brandInitial) ?></span>
                <?php endif; ?>
            </a>

            <?php
            $fabNotifUnread = class_exists(Notification::class)
                ? (int) Notification::findUnseen($identity)->count()
                : 0;
            $fabChatUnread = (Yii::$app->hasModule('chat') && class_exists(ChatMessage::class))
                ? (int) ChatMessage::getUnreadCount((int) $identity->id)
                : 0;
            ?>
            <div class="modern-fab-dock" id="modern-fab-dock" aria-label="Atalhos flutuantes de notificações e chat">
                <a class="modern-fab-btn<?= $fabNotifUnread > 0 ? ' is-alert' : '' ?>"
                   id="modern-fab-notif"
                   href="<?= Url::to(['/notification/overview']) ?>"
                   title="<?= $fabNotifUnread > 0 ? ((int)$fabNotifUnread . ' notificação(ões) não lida(s)') : 'Notificações' ?>"
                   aria-label="Notificações">
                    <i class="fa fa-bell"></i>
                    <span class="modern-fab-badge" data-fab-notif-badge<?= $fabNotifUnread > 0 ? '' : ' hidden' ?>><?= $fabNotifUnread > 99 ? '99+' : (int) $fabNotifUnread ?></span>
                </a>
                <?php if (Yii::$app->hasModule('chat')) : ?>
                    <a class="modern-fab-btn<?= $fabChatUnread > 0 ? ' is-alert' : '' ?>"
                       id="modern-fab-chat"
                       href="<?= Url::to(['/chat/default/index']) ?>"
                       title="<?= $fabChatUnread > 0 ? ((int)$fabChatUnread . ' mensagem(ns) não lida(s) no Chat') : 'Chat' ?>"
                       aria-label="Chat">
                        <i class="fa fa-comments"></i>
                        <span class="modern-fab-badge" data-fab-chat-badge<?= $fabChatUnread > 0 ? '' : ' hidden' ?>><?= $fabChatUnread > 99 ? '99+' : (int) $fabChatUnread ?></span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php $this->endBody() ?>
    <?= Html::endTag('body') ?>
</html>
<?php $this->endPage() ?>
