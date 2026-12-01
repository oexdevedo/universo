<?php

use humhub\helpers\Html;
use humhub\modules\tasks\models\Task;
use humhub\modules\user\widgets\Image as UserImage;

/* @var $this \humhub\components\View */
/* @var $task Task */
/* @var $showBoardBadge bool */

$showBoardBadge = !empty($showBoardBadge);
$assignee = $task->assignee;
$creator = $task->creator;
$board = $task->board;
$isDelegated = (int)$task->creator_id !== (int)$task->assignee_id;
$dueTone = $task->getDueTone();
$priorityLabel = $task->getPriorityLabel();
?>
<article class="task-card dt-card task-card--<?= Html::encode($task->priority) ?><?= $task->isDone() ? ' is-done' : '' ?><?= $task->isOverdue() ? ' is-overdue' : '' ?>"
         draggable="true"
         data-task-id="<?= (int)$task->id ?>"
         data-task-status="<?= Html::encode($task->status) ?>"
         data-task-assignee="<?= (int)$task->assignee_id ?>">

    <div class="dt-card-top">
        <div class="dt-card-badges-row">
            <span class="dt-card-badge dt-card-badge--<?= Html::encode($task->priority) ?>">
                <?= Html::encode($priorityLabel) ?>
            </span>
            <?php if ($showBoardBadge && $board !== null): ?>
                <span class="dt-card-board dt-card-board--<?= Html::encode($board->color) ?>" title="Projeto: <?= Html::encode($board->name) ?>">
                    <i class="fa <?= Html::encode($board->icon) ?>" aria-hidden="true"></i>
                    <?= Html::encode($board->name) ?>
                </span>
            <?php endif; ?>
        </div>
        <a class="dt-card-more" href="<?= $task->getUrl() ?>" title="Abrir detalhes" aria-label="Abrir detalhes">
            <i class="fa fa-ellipsis-h" aria-hidden="true"></i>
        </a>
    </div>

    <a class="dt-card-title" href="<?= $task->getUrl() ?>"><?= Html::encode($task->title) ?></a>

    <?php if ($task->description): ?>
        <p class="dt-card-desc"><?= Html::encode($task->getDescriptionExcerpt(84)) ?></p>
    <?php endif; ?>

    <div class="dt-card-mid">
        <span class="dt-card-due dt-card-due--<?= Html::encode($dueTone) ?>">
            <?= Html::encode($task->getDueLabel()) ?>
        </span>

        <?php if ($assignee !== null): ?>
            <span class="dt-card-avatars" title="Responsável: <?= Html::encode($assignee->displayName) ?>">
                <?= UserImage::widget([
                    'user' => $assignee,
                    'width' => 24,
                    'height' => 24,
                    'link' => false,
                    'hideOnlineStatus' => true,
                ]) ?>
                <?php if ($isDelegated && $creator !== null): ?>
                    <span class="dt-card-avatar-second" title="Criada por: <?= Html::encode($creator->displayName) ?>">
                        <?= UserImage::widget([
                            'user' => $creator,
                            'width' => 24,
                            'height' => 24,
                            'link' => false,
                            'hideOnlineStatus' => true,
                        ]) ?>
                    </span>
                <?php endif; ?>
            </span>
        <?php endif; ?>
    </div>

    <footer class="dt-card-foot">
        <span class="dt-card-meta">
            <i class="fa fa-flag-o" aria-hidden="true"></i>
            <?= (int)(Task::PRIORITY_WEIGHTS[$task->priority] ?? 2) ?> pts
        </span>

        <select class="task-quick-move dt-quick-move" data-task-quick-move aria-label="Mover <?= Html::encode($task->title) ?> para outra coluna">
            <?php foreach (Task::STATUSES as $status => $label): ?>
                <option value="<?= Html::encode($status) ?>" <?= $task->status === $status ? 'selected' : '' ?>><?= Html::encode($label) ?></option>
            <?php endforeach; ?>
        </select>
    </footer>
</article>
