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
?>
<div class="container">
    <div class="row">
        <div class="col-lg-9 layout-content-container">
            <!-- Compose Notification Card (toggleable) -->
            <div class="panel panel-default" id="notif-compose-panel" style="display:none;margin-bottom:16px;">
                <div class="panel-heading">
                    <strong><i class="fa fa-paper-plane"></i> Escrever Notificação</strong>
                    <button type="button" class="btn btn-light btn-sm float-end" id="notif-compose-close" aria-label="Fechar">&times;</button>
                </div>
                <div class="panel-body">
                    <form method="post" action="<?= Html::encode($sendUrl) ?>">
                        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                        <div class="row" style="margin-bottom:12px;">
                            <div class="col-md-6" style="margin-bottom:10px;">
                                <label class="control-label" for="notif-target"><strong>Destinatário</strong></label>
                                <select id="notif-target" name="target" class="form-control">
                                    <option value="all">👥 Todos os usuários</option>
                                    <option value="self">👤 Somente para mim (lembrete/teste)</option>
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
                            <div class="col-md-6" style="margin-bottom:10px;">
                                <label class="control-label" for="notif-url"><strong>Link de destino (opcional)</strong></label>
                                <input type="text" id="notif-url" name="url" class="form-control" placeholder="Ex.: /notas, /crm ou https://...">
                            </div>
                        </div>
                        <div style="margin-bottom:12px;">
                            <label class="control-label" for="notif-message"><strong>Mensagem da notificação</strong></label>
                            <textarea id="notif-message" name="message" class="form-control" rows="3" maxlength="500" required placeholder="Escreva o aviso ou lembrete que aparecerá no sino de notificações..."></textarea>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-paper-plane"></i> Enviar Notificação
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="panel panel-default">
                <div class="panel-heading">
                    <?= Yii::t('NotificationModule.base', '<strong>Notification</strong> Overview') ?>
                    <div class="float-end" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-primary btn-sm" id="notif-compose-toggle">
                            <i class="fa fa-plus"></i> Escrever
                        </button>
                        <?= Button::light()
                            ->icon('check')
                            ->action('notification.markAsSeen', ['/notification/list/mark-as-seen'])
                            ->id('notification_overview_markseen')
                            ->sm()
                            ->tooltip(Yii::t('NotificationModule.base', 'Mark all as seen')) ?>
                        <form method="post" action="<?= Html::encode($clearAllUrl) ?>" style="display:inline;margin:0;" onsubmit="return window.confirm('Excluir TODAS as suas notificações?');">
                            <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                            <button type="submit" class="btn btn-light btn-sm" title="Excluir todas as notificações">
                                <i class="fa fa-trash-o"></i> Limpar todas
                            </button>
                        </form>
                        <?= Button::light()
                            ->icon('cog')
                            ->link(['/notification/user'])
                            ->sm()
                            ->tooltip(Yii::t('NotificationModule.base', 'Notification Settings')) ?>
                    </div>
                </div>
                <div class="panel-body">
                    <?= $overview ?>
                </div>
            </div>
        </div>
        <aside class="col-lg-3 layout-sidebar-container" aria-label="<?= Html::encode(Yii::t('base', 'Sidebar')) ?>">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <strong><?= Yii::t('NotificationModule.base', 'Filter') ?></strong>
                    <hr style="margin-bottom:0">
                </div>
                <div class="panel-body">
                    <?= NotificationFilterForm::widget(['filterForm' => $filterForm]) ?>
                </div>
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
var closeBtn = document.getElementById('notif-compose-close');
if (toggleBtn && panel) {
    toggleBtn.addEventListener('click', function() {
        panel.style.display = (panel.style.display === 'none' || !panel.style.display) ? 'block' : 'none';
        if (panel.style.display === 'block') {
            var msg = document.getElementById('notif-message');
            if (msg) msg.focus();
        }
    });
}
if (closeBtn && panel) {
    closeBtn.addEventListener('click', function() { panel.style.display = 'none'; });
}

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
