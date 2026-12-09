<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\modules\notification\models\forms\FilterForm;
use humhub\modules\notification\widgets\NotificationFilterForm;
use humhub\widgets\bootstrap\Button;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

/* @var string $overview */
/* @var FilterForm $filterForm */
/* @var \humhub\modules\user\models\User[] $users */
/* @var \humhub\modules\space\models\Space[] $spaces */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->getCsrfToken();
$sendUrl = Url::to(['/notification/overview/send']);
$clearAllUrl = Url::to(['/notification/overview/clear-all']);
$deleteBaseUrl = Url::to(['/notification/overview/delete', 'id' => 0]);
$isEmptyOverview = str_contains($overview, 'No notifications found') || str_contains($overview, 'Nenhuma notificação encontrada');
?>

<div class="notif-page">
    <!-- Hero Header -->
    <header class="notif-header">
        <div class="notif-header-left">
            <div class="notif-brand-icon" aria-hidden="true">
                <i class="fa fa-bell"></i>
            </div>
            <div>
                <h1>Central de Notificações</h1>
                <p>Acompanhe alertas do sistema, envie avisos para colegas ou Espaços e mantenha sua caixa limpa.</p>
            </div>
        </div>
        <div class="notif-header-actions">
            <button type="button" class="btn btn-primary notif-btn-compose" id="notif-compose-toggle">
                <i class="fa fa-paper-plane"></i> Escrever Notificação
            </button>
            <?= Button::light('Marcar lidas')
                ->icon('check')
                ->action('notification.markAsSeen', ['/notification/list/mark-as-seen'])
                ->id('notification_overview_markseen')
                ->cssClass('notif-btn-action')
                ->tooltip(Yii::t('NotificationModule.base', 'Mark all as seen')) ?>
            <form method="post" action="<?= Html::encode($clearAllUrl) ?>" class="notif-inline-form" onsubmit="return window.confirm('Excluir TODAS as suas notificações?');">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <button type="submit" class="btn btn-default notif-btn-action notif-btn-danger" title="Excluir todas as notificações">
                    <i class="fa fa-trash-o"></i> Limpar todas
                </button>
            </form>
            <a class="btn btn-default notif-btn-icon" href="<?= Url::to(['/notification/user']) ?>" title="<?= Html::encode(Yii::t('NotificationModule.base', 'Notification Settings')) ?>">
                <i class="fa fa-cog"></i>
            </a>
        </div>
    </header>

    <!-- Compose Notification Card (toggleable) -->
    <section class="notif-card notif-compose-card" id="notif-compose-panel" hidden>
        <div class="notif-card-head">
            <h2><i class="fa fa-paper-plane"></i> Nova Notificação</h2>
            <button type="button" class="notif-close-btn" id="notif-compose-close" aria-label="Fechar">&times;</button>
        </div>
        <form method="post" action="<?= Html::encode($sendUrl) ?>" class="notif-compose-form">
            <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
            <div class="notif-form-grid">
                <div class="notif-field">
                    <label for="notif-target">Destinatário</label>
                    <select id="notif-target" name="target" class="form-control">
                        <option value="all">👥 Todos os usuários</option>
                        <option value="self">👤 Somente para mim (lembrete / teste)</option>
                        <?php if (!empty($spaces)): ?>
                            <optgroup label="Espaços">
                                <?php foreach ($spaces as $sp): ?>
                                    <option value="space:<?= (int)$sp->id ?>">Espaço: <?= Html::encode($sp->name) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if (!empty($users)): ?>
                            <optgroup label="Usuários">
                                <?php foreach ($users as $u): ?>
                                    <option value="user:<?= (int)$u->id ?>"><?= Html::encode($u->displayName) ?> (@<?= Html::encode($u->username) ?>)</option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="notif-field">
                    <label for="notif-url">Link de destino (opcional)</label>
                    <input type="text" id="notif-url" name="url" class="form-control" placeholder="Ex.: /notas, /crm ou https://...">
                </div>
            </div>
            <div class="notif-field">
                <label for="notif-message">Mensagem</label>
                <textarea id="notif-message" name="message" class="form-control" rows="3" maxlength="500" required placeholder="Escreva o aviso ou lembrete que aparecerá no sino de notificações..."></textarea>
            </div>
            <div class="notif-form-actions">
                <button type="button" class="btn btn-default" id="notif-compose-cancel">Cancelar</button>
                <button type="submit" class="btn btn-primary notif-btn-compose">
                    <i class="fa fa-paper-plane"></i> Enviar Agora
                </button>
            </div>
        </form>
    </section>

    <!-- Main 2-column Grid -->
    <div class="notif-grid">
        <!-- Notifications Feed -->
        <section class="notif-card notif-list-card">
            <div class="notif-card-head">
                <h2><i class="fa fa-inbox"></i> Suas Notificações</h2>
            </div>
            <div class="notif-list-body">
                <?php if ($isEmptyOverview): ?>
                    <div class="notif-empty-state">
                        <div class="notif-empty-icon"><i class="fa fa-bell-slash-o"></i></div>
                        <h3>Tudo em dia por aqui!</h3>
                        <p>Você não tem nenhuma notificação para este filtro no momento.</p>
                        <button type="button" class="btn btn-primary notif-btn-compose" id="notif-empty-compose-btn">
                            <i class="fa fa-paper-plane"></i> Escrever Notificação
                        </button>
                    </div>
                <?php else: ?>
                    <?= $overview ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Filter Sidebar -->
        <aside class="notif-card notif-filter-card" aria-label="Filtros de notificação">
            <div class="notif-card-head">
                <h2><i class="fa fa-sliders"></i> Filtros</h2>
            </div>
            <div class="notif-filter-body">
                <?= NotificationFilterForm::widget(['filterForm' => $filterForm]) ?>
            </div>
        </aside>
    </div>
</div>

<?php
$notifJsCfg = Json::encode([
    'csrf' => $csrfToken,
    'deleteBaseUrl' => $deleteBaseUrl,
]);
$notifJs = "(function(){\nvar ncfg = " . $notifJsCfg . ";\n" . <<<'JS'
var panel = document.getElementById('notif-compose-panel');
var toggleBtn = document.getElementById('notif-compose-toggle');
var emptyComposeBtn = document.getElementById('notif-empty-compose-btn');
var closeBtn = document.getElementById('notif-compose-close');
var cancelBtn = document.getElementById('notif-compose-cancel');

function openCompose(forceOpen) {
    if (!panel) return;
    var show = forceOpen ? true : panel.hidden;
    panel.hidden = !show;
    if (show) {
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        var msg = document.getElementById('notif-message');
        if (msg) msg.focus();
    }
}

if (toggleBtn) toggleBtn.addEventListener('click', function() { openCompose(false); });
if (emptyComposeBtn) emptyComposeBtn.addEventListener('click', function() { openCompose(true); });
if (closeBtn) closeBtn.addEventListener('click', function() { if (panel) panel.hidden = true; });
if (cancelBtn) cancelBtn.addEventListener('click', function() { if (panel) panel.hidden = true; });

document.addEventListener('click', function(e) {
    var btn = e.target.closest('[data-notif-delete]');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    var id = btn.getAttribute('data-notif-delete');
    if (!id) return;
    var url = ncfg.deleteBaseUrl.replace(/([=\/])0($|[&#?])/, '$1' + String(id) + '$2');
    var metaCsrf = document.querySelector('meta[name="csrf-token"]');
    var csrf = (metaCsrf && metaCsrf.getAttribute('content')) ? metaCsrf.getAttribute('content') : ncfg.csrf;
    var fd = new FormData();
    fd.append('_csrf', csrf);

    fetch(url, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf }
    })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d && d.ok) {
                var row = btn.closest('li') || btn.closest('a');
                if (row) row.remove();
                var fabBtn = document.getElementById('modern-fab-notif');
                var fabBadge = document.querySelector('[data-fab-notif-badge]');
                if (fabBtn && fabBadge && typeof d.unseen === 'number') {
                    fabBtn.classList.toggle('is-alert', d.unseen > 0);
                    fabBadge.hidden = d.unseen <= 0;
                    fabBadge.textContent = d.unseen > 99 ? '99+' : String(d.unseen);
                }
            }
        });
});
})();
JS;
$this->registerJs($notifJs, View::POS_READY, 'notif-overview-actions-js');
?>
