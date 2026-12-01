<?php

/**
 * Modern theme override — space home.
 *
 * Adds the reference-style "Sobre o espaço" card to the space sidebar while
 * keeping the real stream, composer and widgets untouched.
 *
 * @var \humhub\components\View $this
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\activity\widgets\ActivityBox;
use humhub\modules\content\widgets\WallCreateContentFormContainer;
use humhub\modules\space\models\Space;
use humhub\modules\space\Module;
use humhub\modules\space\modules\manage\widgets\PendingApprovals;
use humhub\modules\space\widgets\Members;
use humhub\modules\space\widgets\Sidebar;
use humhub\modules\stream\widgets\StreamViewer;

/* @var $space Space */
/* @var $canCreateEntries bool */
/* @var $isMember bool */
/* @var $isSingleContentRequest bool */

if ($canCreateEntries) {
    $emptyMessage = Yii::t('SpaceModule.base', '<b>This space is still empty!</b><br>Start by posting something here...');
} elseif ($isMember) {
    $emptyMessage = Yii::t('SpaceModule.base', '<b>This space is still empty!</b>');
} else {
    $emptyMessage = Yii::t('SpaceModule.base', '<b>You are not member of this space and there is no public content, yet!</b>');
}

/** @var Module $module */
$module = Yii::$app->getModule('space');

$description = trim((string) $space->description);
if ($description === '') {
    $description = trim(strip_tags((string) $space->about));
}

$visibilityLabel = match ((int) $space->visibility) {
    Space::VISIBILITY_ALL => 'Público',
    Space::VISIBILITY_REGISTERED_ONLY => 'Usuários registrados',
    default => 'Privado',
};
?>

<?php if ($canCreateEntries && !$isSingleContentRequest) : ?>
    <div data-stream-create-content="stream.wall.WallStream">
        <?= WallCreateContentFormContainer::widget(['contentContainer' => $space]); ?>
    </div>
<?php endif; ?>

<?= StreamViewer::widget([
    'contentContainer' => $space,
    'streamAction' => '/space/space/stream',
    'messageStreamEmpty' => $emptyMessage,
    'messageStreamEmptyCss' => $canCreateEntries ? 'placeholder-empty-stream' : '',
]); ?>

<?php
$this->beginBlock('sidebar');
?>
<div class="panel panel-default modern-about-card">
    <div class="panel-heading">Sobre o espaço</div>
    <div class="panel-body">
        <?php if ($description !== ''): ?>
            <p><?= Html::encode($description) ?></p>
        <?php endif; ?>
        <div class="modern-about-tags">
            <?php if ($space->isMember()): ?>
                <span class="badge text-bg-success">Membro</span>
            <?php endif; ?>
            <span class="badge modern-badge-soft"><?= Html::encode($visibilityLabel) ?></span>
            <a class="badge modern-badge-sky" href="<?= $space->createUrl('/space/space/about') ?>">Sobre</a>
        </div>
    </div>
</div>
<?php
$widgets = [];

if (!$space->getAdvancedSettings()->hideActivities) {
    $widgets[] = [ActivityBox::class, ['contentContainer' => $space], ['sortOrder' => 10]];
}

$widgets[] = [PendingApprovals::class, ['space' => $space], ['sortOrder' => 20]];

if (!$space->getAdvancedSettings()->hideMembers) {
    $widgets[] = [Members::class, ['space' => $space], ['sortOrder' => 30]];
}
?>
<?= Sidebar::widget(['space' => $space, 'widgets' => $widgets]); ?>
<?php $this->endBlock(); ?>
