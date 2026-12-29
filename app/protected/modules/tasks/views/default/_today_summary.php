<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $me \humhub\modules\user\models\User */
/* @var $view string */
/* @var $period string */
/* @var $planning array<string, mixed> */
/* @var $activeBoardId int|null */
/* @var $scope string */
/* @var $tab string */
/* @var $monthLabel string */
/* @var $prevWeek string */
/* @var $nextWeek string */
/* @var $weekDays array<int, array<string, mixed>> */
/* @var $checklist array */
/* @var $checklistFallback bool */
/* @var $createUrl string */
/* @var $requestCreateUrl string */
/* @var $totalAlertsCount int */
/* @var $pendingRequests array */
/* @var $overdueAlerts array */
/* @var $importantAlerts array */
/* @var $stats array<string, mixed> */
?>

<div class="dt-today-grid" aria-label="Resumo do dia e alertas">
    <!-- Left Column: Mini Week Calendar + Tarefas do Dia + Eficiência & Carga -->
    <div class="dt-today-col">
        <section class="dt-week dt-today-card">
            <div class="dt-week-head">
                <h2><?= Html::encode($monthLabel) ?></h2>
                <div class="dt-week-nav">
                    <a href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => 'today', 'period' => $period, 'date' => $planning['date'], 'board' => $activeBoardId, 'scope' => $scope, 'tab' => $tab, 'week' => $prevWeek])) ?>" title="Semana anterior" aria-label="Semana anterior">
                        <i class="fa fa-angle-left"></i>
                    </a>
                    <a href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => 'today', 'period' => $period, 'date' => $planning['date'], 'board' => $activeBoardId, 'scope' => $scope, 'tab' => $tab, 'week' => $nextWeek])) ?>" title="Próxima semana" aria-label="Próxima semana">
                        <i class="fa fa-angle-right"></i>
                    </a>
                </div>
            </div>

            <div class="dt-week-grid">
                <?php foreach ($weekDays as $wd): ?>
                    <a class="dt-week-day<?= $wd['isToday'] ? ' is-today' : '' ?><?= $wd['hasTasks'] ? ' has-tasks' : '' ?>"
                       href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => 'planning', 'period' => 'day', 'date' => $wd['key'], 'board' => $activeBoardId, 'scope' => $scope])) ?>"
                       title="Ver planejamento de <?= Html::encode($wd['weekday']) ?>, dia <?= (int)$wd['dayNum'] ?>">
                        <span class="dt-week-wd"><?= Html::encode($wd['weekday']) ?></span>
                        <span class="dt-week-num"><?= (int)$wd['dayNum'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="dt-checklist dt-checklist--sidebar dt-today-card" data-tasks-checklist aria-label="Checklist de tarefas do dia">
            <header class="dt-checklist-head">
                <div class="dt-checklist-title">
                    <span class="dt-checklist-icon"><i class="fa fa-check-square-o" aria-hidden="true"></i></span>
                    <div>
                        <h3><?= !empty($checklistFallback) ? 'Próximas tarefas' : 'Tarefas do dia' ?></h3>
                        <p><?= !empty($checklistFallback)
                            ? 'Nada vence hoje — marque ao concluir.'
                            : 'Checklist interativo de hoje' ?></p>
                    </div>
                </div>
            </header>

            <?php if (!empty($checklist)): ?>
                <div class="dt-checklist-progress">
                    <span class="dt-checklist-pending" data-checklist-pending>
                        <?= count($checklist) ?> <?= count($checklist) === 1 ? 'pendente' : 'pendentes' ?>
                    </span>
                    <span class="dt-checklist-bar"><span data-checklist-bar style="width: 0%"></span></span>
                </div>
            <?php endif; ?>

            <?php if (empty($checklist)): ?>
                <div class="dt-checklist-empty">
                    <i class="fa fa-check-circle" aria-hidden="true"></i>
                    <span>Nenhuma tarefa pendente hoje.</span>
                    <a href="<?= $createUrl ?>">+ Nova</a>
                </div>
            <?php else: ?>
                <ul class="dt-checklist-list">
                    <?php foreach ($checklist as $cTask): ?>
                        <?php $cDueTone = $cTask->getDueTone(); ?>
                        <li class="dt-checklist-item"
                            data-checklist-task
                            data-task-id="<?= (int)$cTask->id ?>"
                            data-task-status="<?= Html::encode($cTask->status) ?>"
                            data-task-prev-status="<?= Html::encode($cTask->status) ?>">
                            <label class="dt-checklist-label">
                                <input type="checkbox"
                                       data-checklist-toggle
                                       aria-label="Concluir <?= Html::encode($cTask->title) ?>">
                                <span class="dt-checklist-box" aria-hidden="true"><i class="fa fa-check"></i></span>
                                <span class="dt-checklist-copy">
                                    <span class="dt-checklist-name" title="<?= Html::encode($cTask->title) ?>"><?= Html::encode($cTask->title) ?></span>
                                    <span class="dt-checklist-meta">
                                        <span class="dt-card-badge dt-card-badge--<?= Html::encode($cTask->priority) ?>">
                                            <?= Html::encode($cTask->getPriorityLabel()) ?>
                                        </span>
                                        <span class="dt-card-due dt-card-due--<?= Html::encode($cDueTone) ?>">
                                            <?= Html::encode($cTask->getDueLabel()) ?>
                                        </span>
                                    </span>
                                </span>
                            </label>
                            <a class="dt-checklist-open"
                               href="<?= $cTask->getUrl() ?>"
                               title="Abrir tarefa"
                               aria-label="Abrir <?= Html::encode($cTask->title) ?>">
                                <i class="fa fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="dt-mini-stats dt-today-card">
            <div class="dt-mini-stat">
                <span>Eficiência</span>
                <strong data-task-stat="efficiency"><?= (int)$stats['efficiency'] ?>%</strong>
            </div>
            <div class="dt-mini-stat">
                <span>Carga</span>
                <strong><span data-task-stat="load"><?= (int)$stats['load'] ?></span>/<?= (int)$stats['capacity'] ?> pts</strong>
            </div>
            <div class="dt-mini-bar">
                <span data-task-load-bar style="width: <?= (int)$stats['loadPercent'] ?>%"></span>
            </div>
        </section>
    </div>

    <!-- Right Column: Central de Alertas (Solicitações, Atrasadas, Mais Importantes) -->
    <div class="dt-today-col">
        <section class="dt-alerts dt-today-card" aria-label="Central de alertas de tarefas">
            <div class="dt-alerts-head">
                <h3><i class="fa fa-bell" aria-hidden="true"></i> Alertas</h3>
                <?php if ($totalAlertsCount > 0): ?>
                    <span class="dt-alerts-total"><?= (int)$totalAlertsCount ?></span>
                <?php endif; ?>
            </div>

            <!-- Solicitações de Tarefa -->
            <div class="dt-alert-card dt-alert-card--requests<?= !empty($pendingRequests) ? ' has-items' : '' ?>" data-dt-requests-box>
                <div class="dt-alert-card-head">
                    <span class="dt-alert-card-title">
                        <i class="fa fa-inbox" aria-hidden="true"></i>
                        Solicitações de tarefa
                    </span>
                    <span class="dt-alert-count" data-dt-requests-count><?= count($pendingRequests) ?></span>
                </div>

                <?php if (empty($pendingRequests)): ?>
                    <div class="dt-alert-empty" data-dt-requests-empty>
                        <span>Nenhuma solicitação pendente.</span>
                        <a href="<?= $requestCreateUrl ?>">+ Solicitar</a>
                    </div>
                <?php else: ?>
                    <ul class="dt-alert-list" data-dt-requests-list>
                        <?php foreach ($pendingRequests as $req): ?>
                            <li class="dt-alert-item dt-alert-item--request" data-request-item="<?= (int)$req->id ?>">
                                <div class="dt-alert-item-main">
                                    <a class="dt-alert-item-title" href="<?= $req->getUrl() ?>">
                                        <?= Html::encode($req->title) ?>
                                    </a>
                                    <span class="dt-alert-item-meta">
                                        De <strong><?= Html::encode($req->creator !== null ? $req->creator->displayName : 'Equipe') ?></strong>
                                        · <?= Html::encode($req->getDueLabel()) ?>
                                    </span>
                                </div>
                                <div class="dt-alert-req-actions">
                                    <button type="button"
                                            class="dt-req-btn dt-req-btn--accept"
                                            data-request-respond="accept"
                                            data-task-id="<?= (int)$req->id ?>"
                                            title="Aceitar solicitação">
                                        <i class="fa fa-check" aria-hidden="true"></i> Aceitar
                                    </button>
                                    <button type="button"
                                            class="dt-req-btn dt-req-btn--decline"
                                            data-request-respond="decline"
                                            data-task-id="<?= (int)$req->id ?>"
                                            title="Recusar solicitação">
                                        <i class="fa fa-times" aria-hidden="true"></i> Recusar
                                    </button>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="dt-alert-empty" data-dt-requests-empty hidden>
                        <span>Todas as solicitações foram respondidas.</span>
                        <a href="<?= $requestCreateUrl ?>">+ Solicitar</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Tarefas Atrasadas -->
            <div class="dt-alert-card dt-alert-card--overdue<?= !empty($overdueAlerts) ? ' has-items' : '' ?>">
                <div class="dt-alert-card-head">
                    <span class="dt-alert-card-title">
                        <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                        Tarefas atrasadas
                    </span>
                    <span class="dt-alert-count"><?= count($overdueAlerts) ?></span>
                </div>

                <?php if (empty($overdueAlerts)): ?>
                    <div class="dt-alert-empty dt-alert-empty--ok">
                        <i class="fa fa-check-circle" aria-hidden="true"></i>
                        <span>Nenhuma tarefa atrasada.</span>
                    </div>
                <?php else: ?>
                    <ul class="dt-alert-list">
                        <?php foreach ($overdueAlerts as $oTask): ?>
                            <li class="dt-alert-item">
                                <a class="dt-alert-item-link" href="<?= $oTask->getUrl() ?>">
                                    <span class="dt-alert-item-title"><?= Html::encode($oTask->title) ?></span>
                                    <span class="dt-alert-item-meta">
                                        <span class="dt-alert-pill dt-alert-pill--late">
                                            Atrasada há <?= (int)$oTask->getOverdueDays() ?>d
                                        </span>
                                        <?php if ($oTask->assignee !== null && (int)$oTask->assignee_id !== (int)$me->id): ?>
                                            <span><?= Html::encode($oTask->assignee->displayName) ?></span>
                                        <?php endif; ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Mais Importantes -->
            <div class="dt-alert-card dt-alert-card--important<?= !empty($importantAlerts) ? ' has-items' : '' ?>">
                <div class="dt-alert-card-head">
                    <span class="dt-alert-card-title">
                        <i class="fa fa-star" aria-hidden="true"></i>
                        Mais importantes
                    </span>
                    <span class="dt-alert-count"><?= count($importantAlerts) ?></span>
                </div>

                <?php if (empty($importantAlerts)): ?>
                    <div class="dt-alert-empty dt-alert-empty--ok">
                        <i class="fa fa-check-circle" aria-hidden="true"></i>
                        <span>Sem tarefas urgentes ou altas em aberto.</span>
                    </div>
                <?php else: ?>
                    <ul class="dt-alert-list">
                        <?php foreach ($importantAlerts as $iTask): ?>
                            <li class="dt-alert-item">
                                <a class="dt-alert-item-link" href="<?= $iTask->getUrl() ?>">
                                    <span class="dt-alert-item-title"><?= Html::encode($iTask->title) ?></span>
                                    <span class="dt-alert-item-meta">
                                        <span class="dt-card-badge dt-card-badge--<?= Html::encode($iTask->priority) ?>">
                                            <?= Html::encode($iTask->getPriorityLabel()) ?>
                                        </span>
                                        <span class="dt-card-due dt-card-due--<?= Html::encode($iTask->getDueTone()) ?>">
                                            <?= Html::encode($iTask->getDueLabel()) ?>
                                        </span>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
