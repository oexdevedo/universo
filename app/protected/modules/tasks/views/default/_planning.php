<?php

use humhub\helpers\Html;
use humhub\modules\tasks\models\Task;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $planning array<string, mixed> */
/* @var $scope string */
/* @var $tab string */
/* @var $activeBoardId int|null */

$activeBoardId = $activeBoardId ?? null;
$period = $planning['period'];
$anchorDate = $planning['date'];
$summary = $planning['summary'];
$undatedTasks = $planning['undatedTasks'];

$planUrl = static function (array $params) use ($scope, $tab, $activeBoardId): string {
    return Url::to(array_filter(array_merge([
        '/tasks/default/index',
        'view' => 'planning',
        'scope' => $scope,
        'tab' => $tab,
        'board' => $activeBoardId,
    ], $params), static fn($v) => $v !== null && $v !== ''));
};
?>
<section class="dt-planning" aria-label="Planejamento de tarefas">
    <!-- Top Planning Bar: Period Switcher (Dia / Semana / Mês) + Range Navigation -->
    <div class="dt-plan-bar">
        <div class="dt-plan-segmented" role="tablist" aria-label="Visualização do planejamento">
            <a class="dt-plan-seg<?= $period === 'day' ? ' is-active' : '' ?>"
               href="<?= $planUrl(['period' => 'day', 'date' => $anchorDate]) ?>"
               role="tab"
               aria-selected="<?= $period === 'day' ? 'true' : 'false' ?>">
                <i class="fa fa-sun-o" aria-hidden="true"></i> Dia
            </a>
            <a class="dt-plan-seg<?= $period === 'week' ? ' is-active' : '' ?>"
               href="<?= $planUrl(['period' => 'week', 'date' => $anchorDate]) ?>"
               role="tab"
               aria-selected="<?= $period === 'week' ? 'true' : 'false' ?>">
                <i class="fa fa-calendar-o" aria-hidden="true"></i> Semana
            </a>
            <a class="dt-plan-seg<?= $period === 'month' ? ' is-active' : '' ?>"
               href="<?= $planUrl(['period' => 'month', 'date' => $anchorDate]) ?>"
               role="tab"
               aria-selected="<?= $period === 'month' ? 'true' : 'false' ?>">
                <i class="fa fa-calendar" aria-hidden="true"></i> Mês
            </a>
        </div>

        <div class="dt-plan-nav">
            <a class="dt-plan-nav-btn"
               href="<?= $planUrl(['period' => $period, 'date' => $planning['prevDate']]) ?>"
               title="Período anterior"
               aria-label="Período anterior">
                <i class="fa fa-angle-left" aria-hidden="true"></i>
            </a>
            <a class="dt-plan-today-btn"
               href="<?= $planUrl(['period' => $period, 'date' => $planning['today']]) ?>">
                Hoje
            </a>
            <a class="dt-plan-nav-btn"
               href="<?= $planUrl(['period' => $period, 'date' => $planning['nextDate']]) ?>"
               title="Próximo período"
               aria-label="Próximo período">
                <i class="fa fa-angle-right" aria-hidden="true"></i>
            </a>
            <h2 class="dt-plan-range"><?= Html::encode($planning['rangeLabel']) ?></h2>
        </div>

        <div class="dt-plan-summary">
            <span class="dt-plan-stat"><strong><?= (int)$summary['total'] ?></strong> no período</span>
            <span class="dt-plan-stat dt-plan-stat--done"><strong><?= (int)$summary['done'] ?></strong> concluídas</span>
            <?php if ((int)$summary['overdue'] > 0): ?>
                <span class="dt-plan-stat dt-plan-stat--late"><strong><?= (int)$summary['overdue'] ?></strong> atrasadas</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($period === 'day'): ?>
        <!-- DAY VIEW -->
        <div class="dt-plan-stage">
            <div class="dt-day-strip" aria-label="Dias da semana">
                <?php foreach ($planning['weekStrip'] as $stripDay): ?>
                    <a class="dt-day-strip-item<?= $stripDay['isSelected'] ? ' is-selected' : '' ?><?= $stripDay['isToday'] ? ' is-today' : '' ?>"
                       href="<?= $planUrl(['period' => 'day', 'date' => $stripDay['key']]) ?>">
                        <span class="dt-day-strip-wd"><?= Html::encode($stripDay['weekday']) ?></span>
                        <strong class="dt-day-strip-num"><?= (int)$stripDay['dayNum'] ?></strong>
                        <?php if ((int)$stripDay['count'] > 0): ?>
                            <span class="dt-day-strip-count"><?= (int)$stripDay['count'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="dt-day-head">
                <div>
                    <h3>Agenda do dia</h3>
                    <p><?= count($planning['dayTasks']) === 0
                        ? 'Nenhuma tarefa programada para esta data.'
                        : count($planning['dayTasks']) . (count($planning['dayTasks']) === 1 ? ' tarefa agendada' : ' tarefas agendadas') ?></p>
                </div>
                <a class="btn btn-primary btn-sm dt-plan-add-btn"
                   href="<?= Url::to(['/tasks/default/create', 'due_date' => $anchorDate]) ?>">
                    <i class="fa fa-plus" aria-hidden="true"></i> Nova tarefa neste dia
                </a>
            </div>

            <?php if (empty($planning['dayTasks'])): ?>
                <div class="dt-plan-empty">
                    <i class="fa fa-calendar-check-o" aria-hidden="true"></i>
                    <strong>Dia livre no planejamento</strong>
                    <span>Nenhuma tarefa com prazo em <?= Html::encode($planning['rangeLabel']) ?>.</span>
                    <a class="dt-plan-empty-link" href="<?= Url::to(['/tasks/default/create', 'due_date' => $anchorDate]) ?>">
                        + Agendar tarefa para este dia
                    </a>
                </div>
            <?php else: ?>
                <ul class="dt-day-list">
                    <?php foreach ($planning['dayTasks'] as $dTask): ?>
                        <?php $isDone = $dTask->isDone(); ?>
                        <li class="dt-plan-item dt-plan-item--<?= Html::encode($dTask->priority) ?><?= $isDone ? ' is-checked' : '' ?><?= $dTask->isOverdue() ? ' is-overdue' : '' ?>"
                            data-checklist-task
                            data-task-id="<?= (int)$dTask->id ?>"
                            data-task-status="<?= Html::encode($dTask->status) ?>"
                            data-task-prev-status="<?= Html::encode($isDone ? Task::STATUS_TODO : $dTask->status) ?>">
                            <label class="dt-checklist-label dt-plan-check">
                                <input type="checkbox"
                                       data-checklist-toggle
                                       <?= $isDone ? 'checked' : '' ?>
                                       aria-label="Concluir <?= Html::encode($dTask->title) ?>">
                                <span class="dt-checklist-box" aria-hidden="true"><i class="fa fa-check"></i></span>
                            </label>

                            <div class="dt-plan-item-body">
                                <div class="dt-plan-item-top">
                                    <a class="dt-plan-item-title" href="<?= $dTask->getUrl() ?>">
                                        <?= Html::encode($dTask->title) ?>
                                    </a>
                                    <span class="dt-card-badge dt-card-badge--<?= Html::encode($dTask->priority) ?>">
                                        <?= Html::encode($dTask->getPriorityLabel()) ?>
                                    </span>
                                    <span class="dt-plan-status dt-plan-status--<?= Html::encode($dTask->status) ?>">
                                        <?= Html::encode($dTask->getStatusLabel()) ?>
                                    </span>
                                    <?php if ($dTask->isOverdue()): ?>
                                        <span class="dt-card-due dt-card-due--overdue">
                                            Atrasada há <?= (int)$dTask->getOverdueDays() ?>d
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($dTask->description)): ?>
                                    <p class="dt-plan-item-desc"><?= Html::encode($dTask->getDescriptionExcerpt(130)) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="dt-plan-item-right">
                                <?php if ($dTask->assignee !== null): ?>
                                    <span class="dt-plan-assignee" title="Responsável: <?= Html::encode($dTask->assignee->displayName) ?>">
                                        <?= UserImage::widget([
                                            'user' => $dTask->assignee,
                                            'width' => 26,
                                            'height' => 26,
                                            'link' => false,
                                            'hideOnlineStatus' => true,
                                        ]) ?>
                                        <span><?= Html::encode($dTask->assignee->displayName) ?></span>
                                    </span>
                                <?php endif; ?>
                                <a class="dt-checklist-open" href="<?= $dTask->getUrl() ?>" title="Abrir tarefa" aria-label="Abrir tarefa">
                                    <i class="fa fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

    <?php elseif ($period === 'month'): ?>
        <!-- MONTH VIEW -->
        <div class="dt-plan-stage dt-plan-stage--month">
            <div class="dt-month-table">
                <div class="dt-month-weekdays">
                    <?php foreach ($planning['weekdays'] as $wdName): ?>
                        <span><?= Html::encode($wdName) ?></span>
                    <?php endforeach; ?>
                </div>

                <div class="dt-month-grid">
                    <?php foreach ($planning['weeks'] as $weekRow): ?>
                        <?php foreach ($weekRow as $cell): ?>
                            <?php
                            $cellTasks = $cell['tasks'];
                            $visibleTasks = array_slice($cellTasks, 0, 3);
                            $extraCount = count($cellTasks) - count($visibleTasks);
                            ?>
                            <div class="dt-month-cell<?= !$cell['inMonth'] ? ' is-outside' : '' ?><?= $cell['isToday'] ? ' is-today' : '' ?>">
                                <div class="dt-month-cell-head">
                                    <a class="dt-month-day-num"
                                       href="<?= $planUrl(['period' => 'day', 'date' => $cell['key']]) ?>"
                                       title="Ver tarefas deste dia">
                                        <?= (int)$cell['dayNum'] ?>
                                    </a>
                                    <a class="dt-month-add"
                                       href="<?= Url::to(array_filter(['/tasks/default/create', 'due_date' => $cell['key'], 'board' => $activeBoardId])) ?>"
                                       title="Nova tarefa em <?= Html::encode($cell['key']) ?>"
                                       aria-label="Nova tarefa neste dia">
                                        <i class="fa fa-plus" aria-hidden="true"></i>
                                    </a>
                                </div>

                                <div class="dt-month-tasks">
                                    <?php foreach ($visibleTasks as $mTask): ?>
                                        <a class="dt-month-task dt-month-task--<?= $mTask->isDone() ? 'done' : Html::encode($mTask->priority) ?><?= $mTask->isOverdue() ? ' is-overdue' : '' ?>"
                                           href="<?= $mTask->getUrl() ?>"
                                           title="<?= Html::encode($mTask->title . ' — ' . $mTask->getStatusLabel()) ?>">
                                            <span class="dt-month-task-dot" aria-hidden="true"></span>
                                            <span class="dt-month-task-text"><?= Html::encode($mTask->title) ?></span>
                                        </a>
                                    <?php endforeach; ?>

                                    <?php if ($extraCount > 0): ?>
                                        <a class="dt-month-more"
                                           href="<?= $planUrl(['period' => 'day', 'date' => $cell['key']]) ?>">
                                            +<?= (int)$extraCount ?> mais
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="dt-month-legend">
                <span><i class="dt-dot dt-dot--urgent"></i> Urgente</span>
                <span><i class="dt-dot dt-dot--high"></i> Alta</span>
                <span><i class="dt-dot dt-dot--normal"></i> Normal</span>
                <span><i class="dt-dot dt-dot--low"></i> Baixa</span>
                <span><i class="dt-dot dt-dot--done"></i> Concluída</span>
            </div>
        </div>

    <?php else: ?>
        <!-- WEEK VIEW -->
        <div class="dt-plan-stage dt-plan-stage--week">
            <div class="dt-week-planner">
                <?php foreach ($planning['days'] as $wDay): ?>
                    <section class="dt-week-col<?= $wDay['isToday'] ? ' is-today' : '' ?>">
                        <header class="dt-week-col-head">
                            <a class="dt-week-col-date"
                               href="<?= $planUrl(['period' => 'day', 'date' => $wDay['key']]) ?>"
                               title="Abrir agenda de <?= Html::encode($wDay['weekdayFull']) ?>">
                                <span class="dt-week-col-wd"><?= Html::encode($wDay['weekday']) ?></span>
                                <strong class="dt-week-col-num">
                                    <?= (int)$wDay['dayNum'] ?>
                                    <small><?= Html::encode($wDay['monthShort']) ?></small>
                                </strong>
                            </a>
                            <div class="dt-week-col-actions">
                                <span class="dt-week-col-count"><?= count($wDay['tasks']) ?></span>
                                <a class="dt-week-col-add"
                                   href="<?= Url::to(['/tasks/default/create', 'due_date' => $wDay['key']]) ?>"
                                   title="Adicionar tarefa neste dia"
                                   aria-label="Adicionar tarefa em <?= Html::encode($wDay['weekday']) ?> <?= (int)$wDay['dayNum'] ?>">
                                    <i class="fa fa-plus" aria-hidden="true"></i>
                                </a>
                            </div>
                        </header>

                        <div class="dt-week-col-body">
                            <?php if (empty($wDay['tasks'])): ?>
                                <div class="dt-week-col-empty">Livre</div>
                            <?php else: ?>
                                <?php foreach ($wDay['tasks'] as $wTask): ?>
                                    <a class="dt-plan-card dt-plan-card--<?= Html::encode($wTask->priority) ?><?= $wTask->isDone() ? ' is-done' : '' ?><?= $wTask->isOverdue() ? ' is-overdue' : '' ?>"
                                       href="<?= $wTask->getUrl() ?>">
                                        <div class="dt-plan-card-top">
                                            <span class="dt-card-badge dt-card-badge--<?= Html::encode($wTask->priority) ?>">
                                                <?= Html::encode($wTask->getPriorityLabel()) ?>
                                            </span>
                                            <?php if ($wTask->isOverdue()): ?>
                                                <span class="dt-plan-late-flag" title="Tarefa atrasada">
                                                    <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <strong class="dt-plan-card-title"><?= Html::encode($wTask->title) ?></strong>
                                        <div class="dt-plan-card-foot">
                                            <span class="dt-plan-status dt-plan-status--<?= Html::encode($wTask->status) ?>">
                                                <?= Html::encode($wTask->getStatusLabel()) ?>
                                            </span>
                                            <?php if ($wTask->assignee !== null): ?>
                                                <span class="dt-plan-card-avatar" title="<?= Html::encode($wTask->assignee->displayName) ?>">
                                                    <?= UserImage::widget([
                                                        'user' => $wTask->assignee,
                                                        'width' => 20,
                                                        'height' => 20,
                                                        'link' => false,
                                                        'hideOnlineStatus' => true,
                                                    ]) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($undatedTasks)): ?>
        <div class="dt-plan-undated">
            <span class="dt-plan-undated-label">
                <i class="fa fa-clock-o" aria-hidden="true"></i> Sem prazo definido (<?= count($undatedTasks) ?>):
            </span>
            <div class="dt-plan-undated-list">
                <?php foreach (array_slice($undatedTasks, 0, 6) as $uTask): ?>
                    <a class="dt-plan-undated-chip" href="<?= $uTask->getUrl() ?>">
                        <i class="dt-dot dt-dot--<?= Html::encode($uTask->priority) ?>"></i>
                        <?= Html::encode($uTask->title) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
