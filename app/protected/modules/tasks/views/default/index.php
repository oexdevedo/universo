<?php

use humhub\helpers\Html;
use humhub\modules\tasks\assets\TasksAsset;
use humhub\modules\tasks\models\Task;
use humhub\modules\tasks\models\TaskBoard;
use humhub\modules\tasks\models\TaskChecklist;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $view string */
/* @var $period string */
/* @var $planning array<string, mixed> */
/* @var $boards TaskBoard[] */
/* @var $activeBoard TaskBoard|null */
/* @var $activeBoardId int|null */
/* @var $boardStats array<int, array<string, int>> */
/* @var $allBoardsTaskTotal int */
/* @var $customChecklists TaskChecklist[] */
/* @var $totalCustomChecklists int */
/* @var $columns array<string, Task[]> */
/* @var $stats array<string, mixed> */
/* @var $team array<int, array<string, mixed>> */
/* @var $scopes array<string, string> */
/* @var $scope string */
/* @var $scopeCounts array<string, int> */
/* @var $periods array<string, string> */
/* @var $tab string */
/* @var $periodCounts array<string, int> */
/* @var $checklist Task[] */
/* @var $checklistFallback bool */
/* @var $overdueAlerts Task[] */
/* @var $importantAlerts Task[] */
/* @var $pendingRequests Task[] */
/* @var $weekDays array<int, array<string, mixed>> */
/* @var $monthLabel string */
/* @var $prevWeek string */
/* @var $nextWeek string */
/* @var $created bool */
/* @var $updated bool */
/* @var $deleted bool */
/* @var $moved bool */
/* @var $boardSaved bool */
/* @var $boardDeleted bool */
/* @var $checklistSaved bool */
/* @var $checklistDeleted bool */
/* @var $checklistReset bool */
/* @var $requestDecision string */

TasksAsset::register($this);

$me = Yii::$app->user->identity;
$bannerState = $stats['overloaded'] ? 'overloaded' : ($stats['warning'] ? 'warning' : 'ok');
$createUrl = Url::to(array_filter(['/tasks/default/create', 'board' => $activeBoardId]));
$requestCreateUrl = Url::to(array_filter(['/tasks/default/create', 'request' => '1', 'board' => $activeBoardId]));
$moveUrl = Url::to(['/tasks/default/move', 'id' => 0]);
$respondUrl = Url::to(['/tasks/default/respond', 'id' => 0]);
$clAddUrl = Url::to(['/tasks/default/checklist-item-add', 'id' => 0]);
$clToggleUrl = Url::to(['/tasks/default/checklist-item-toggle', 'id' => 0]);
$clDeleteUrl = Url::to(['/tasks/default/checklist-item-delete', 'id' => 0]);
$clResetUrl = Url::to(['/tasks/default/checklist-reset', 'id' => 0]);

$isPlanning = ($view === 'planning');
$isChecklists = ($view === 'checklists');
$isGoals = ($view === 'goals');
$isBoard = ($view === 'board');

$totalAlertsCount = count($pendingRequests) + count($overdueAlerts) + count($importantAlerts);
$activeBoardStat = $activeBoardId !== null ? ($boardStats[$activeBoardId] ?? ['total' => 0, 'done' => 0, 'active' => 0, 'percent' => 0]) : null;
?>
<div class="tasks-page dt-page" data-tasks-board
     data-tasks-move-url="<?= Html::encode($moveUrl) ?>"
     data-tasks-respond-url="<?= Html::encode($respondUrl) ?>"
     data-tasks-cl-add-url="<?= Html::encode($clAddUrl) ?>"
     data-tasks-cl-toggle-url="<?= Html::encode($clToggleUrl) ?>"
     data-tasks-cl-delete-url="<?= Html::encode($clDeleteUrl) ?>"
     data-tasks-cl-reset-url="<?= Html::encode($clResetUrl) ?>"
     data-tasks-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>"
     data-tasks-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
     data-tasks-me="<?= (int)$me->id ?>">

    <?php if (!empty($created)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-check-circle"></i> Tarefa criada com sucesso.</div>
    <?php endif; ?>
    <?php if (!empty($updated)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-check-circle"></i> Tarefa atualizada.</div>
    <?php endif; ?>
    <?php if (!empty($deleted)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-trash-o"></i> Tarefa excluída.</div>
    <?php endif; ?>
    <?php if (!empty($moved)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-arrows"></i> Situação da tarefa atualizada.</div>
    <?php endif; ?>
    <?php if (!empty($boardSaved)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-columns"></i> Projeto salvo com sucesso.</div>
    <?php endif; ?>
    <?php if (!empty($boardDeleted)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-trash-o"></i> Projeto excluído. As tarefas existentes foram preservadas.</div>
    <?php endif; ?>
    <?php if (!empty($checklistSaved)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-check-square-o"></i> Checklist criado com sucesso.</div>
    <?php endif; ?>
    <?php if (!empty($checklistDeleted)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-trash-o"></i> Checklist excluído.</div>
    <?php endif; ?>
    <?php if (!empty($checklistReset)): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-undo"></i> Marcações do checklist reiniciadas.</div>
    <?php endif; ?>
    <?php if ($requestDecision === 'accept'): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-check-circle"></i> Solicitação de tarefa aceita!</div>
    <?php elseif ($requestDecision === 'decline'): ?>
        <div class="tasks-alert tasks-alert--success" role="status"><i class="fa fa-times-circle"></i> Solicitação de tarefa recusada.</div>
    <?php endif; ?>

    <div class="tasks-alert tasks-alert--limit" data-task-banner data-state="<?= $bannerState ?>" <?= $bannerState === 'ok' ? 'hidden' : '' ?>>
        <span class="tasks-alert-icon">
            <i class="fa <?= $bannerState === 'overloaded' ? 'fa-exclamation-triangle' : 'fa-hourglass-half' ?>"></i>
        </span>
        <div class="tasks-alert-body">
            <strong data-task-banner-title><?= $bannerState === 'overloaded'
                ? 'Você está no limite de tarefas.'
                : 'Atenção à sua carga de trabalho.' ?></strong>
            <span data-task-banner-text><?= $bannerState === 'overloaded'
                ? 'Sua carga é de ' . (int)$stats['load'] . ' de ' . (int)$stats['capacity'] . ' pontos. Conclua ou delegue antes de assumir mais.'
                : 'Você usa ' . (int)$stats['loadPercent'] . '% da capacidade (' . (int)$stats['load'] . ' de ' . (int)$stats['capacity'] . ' pontos).' ?></span>
        </div>
    </div>

    <div class="dt-shell<?= $isGoals ? ' is-goals-full' : '' ?>">
        <!-- Main Left/Center Workspace -->
        <div class="dt-main">
            <header class="dt-head">
                <div class="dt-head-title">
                    <h1>
                        <?php if ($isPlanning): ?>
                            Planejamento
                        <?php elseif ($isChecklists): ?>
                            Checklists
                        <?php elseif ($isGoals): ?>
                            Metas 2027 (BI)
                        <?php elseif ($activeBoard !== null): ?>
                            <?= Html::encode($activeBoard->name) ?>
                        <?php else: ?>
                            Tarefas & Projetos
                        <?php endif; ?>
                    </h1>
                    <p>
                        <?php if ($isPlanning): ?>
                            Visualize e organize suas tarefas por dia, semana ou mês
                        <?php elseif ($isChecklists): ?>
                            Crie e acompanhe checklists passo a passo por rotina ou projeto
                        <?php elseif ($isGoals): ?>
                            Painel BI Estratégico 2027 — Metas, Públicos, Receita, Fases e OKRs
                        <?php elseif ($activeBoard !== null && !empty($activeBoard->description)): ?>
                            <?= Html::encode($activeBoard->description) ?>
                        <?php else: ?>
                            Acompanhe seus projetos em quadros Kanban, checklists e prazos
                        <?php endif; ?>
                    </p>
                </div>

                <div class="dt-head-tools">
                    <label class="dt-search" aria-label="Buscar tarefa ou checklist">
                        <i class="fa fa-search" aria-hidden="true"></i>
                        <input type="search" placeholder="<?= $isChecklists ? 'Buscar checklist...' : 'Buscar tarefa...' ?>" data-dt-search autocomplete="off">
                    </label>

                    <?php if (!$isChecklists): ?>
                        <button type="button" class="dt-filter-toggle" data-dt-filter-toggle aria-expanded="false">
                            <i class="fa fa-sliders" aria-hidden="true"></i>
                            <span>Filtro</span>
                        </button>
                    <?php endif; ?>

                    <button type="button" class="dt-filter-toggle dt-aside-toggle" id="dt-aside-toggle" data-dt-aside-toggle aria-expanded="true" title="Recolher ou expandir painel lateral">
                        <i class="fa fa-columns" aria-hidden="true"></i>
                        <span data-dt-aside-label>Painel</span>
                    </button>

                    <a class="btn btn-primary dt-new-btn" href="<?= $createUrl ?>">
                        <i class="fa fa-plus"></i> Nova tarefa
                    </a>
                </div>
            </header>

            <!-- Primary View Tabs: Quadros | Checklists | Planejamento -->
            <div class="dt-view-tabs-row">
                <nav class="dt-view-tabs" aria-label="Abas de tarefas">
                    <a class="dt-view-tab<?= $isBoard ? ' is-active' : '' ?>"
                       href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => 'board', 'board' => $activeBoardId, 'scope' => $scope, 'tab' => $tab])) ?>">
                        <i class="fa fa-columns" aria-hidden="true"></i>
                        <span>Quadros</span>
                        <span class="dt-view-tab-count"><?= count($boards) ?></span>
                    </a>
                    <a class="dt-view-tab<?= $isChecklists ? ' is-active' : '' ?>"
                       href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => 'checklists', 'board' => $activeBoardId, 'scope' => $scope])) ?>">
                        <i class="fa fa-check-square-o" aria-hidden="true"></i>
                        <span>Checklists</span>
                        <span class="dt-view-tab-count"><?= (int)$totalCustomChecklists ?></span>
                    </a>
                    <a class="dt-view-tab<?= $isPlanning ? ' is-active' : '' ?>"
                       href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => 'planning', 'period' => $period, 'date' => $planning['date'], 'board' => $activeBoardId, 'scope' => $scope])) ?>">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span>Planejamento</span>
                    </a>
                    <a class="dt-view-tab<?= $isGoals ? ' is-active' : '' ?>"
                       href="<?= Url::to(['/tasks/default/index', 'view' => 'goals']) ?>">
                        <i class="fa fa-line-chart" aria-hidden="true"></i>
                        <span>Metas 2027 (BI)</span>
                    </a>
                </nav>

                <a class="dt-request-cta" href="<?= $requestCreateUrl ?>" title="Enviar uma solicitação de tarefa para outra pessoa">
                    <i class="fa fa-paper-plane-o" aria-hidden="true"></i>
                    <span>Solicitar tarefa</span>
                </a>
            </div>

            <!-- Collapsible Filter Bar (Period + Scope) -->
            <?php if (!$isChecklists && !$isGoals): ?>
                <div class="dt-filter-drawer" data-dt-filter-drawer<?= ($scope !== 'minhas' || ($isBoard && $tab !== 'all')) ? '' : ' hidden' ?>>
                    <?php if ($isBoard): ?>
                        <div class="dt-filter-group">
                            <span class="dt-filter-label">Período</span>
                            <nav class="dt-filter-pills" aria-label="Período das tarefas">
                                <?php foreach ($periods as $periodId => $periodLabel): ?>
                                    <a class="dt-pill<?= $tab === $periodId ? ' is-active' : '' ?>"
                                       href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => 'board', 'board' => $activeBoardId, 'scope' => $scope, 'tab' => $periodId])) ?>">
                                        <?= Html::encode($periodLabel) ?>
                                        <span><?= (int)($periodCounts[$periodId] ?? 0) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                    <?php endif; ?>

                    <div class="dt-filter-group">
                        <span class="dt-filter-label">Escopo</span>
                        <nav class="dt-filter-pills" aria-label="Escopo das tarefas">
                            <?php foreach ($scopes as $scopeId => $label): ?>
                                <a class="dt-pill<?= $scope === $scopeId ? ' is-active' : '' ?>"
                                   href="<?= $isPlanning
                                       ? Url::to(array_filter(['/tasks/default/index', 'view' => 'planning', 'period' => $period, 'date' => $planning['date'], 'board' => $activeBoardId, 'scope' => $scopeId]))
                                       : Url::to(array_filter(['/tasks/default/index', 'view' => 'board', 'board' => $activeBoardId, 'scope' => $scopeId, 'tab' => $tab])) ?>">
                                    <?= Html::encode($label) ?>
                                    <span><?= (int)($scopeCounts[$scopeId] ?? 0) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isGoals): ?>
                <?= $this->render('_goals_bi') ?>
            <?php elseif ($isChecklists): ?>
                <?= $this->render('_checklists', [
                    'customChecklists' => $customChecklists,
                    'boards' => $boards,
                    'activeBoardId' => $activeBoardId,
                    'scope' => $scope,
                ]) ?>
            <?php elseif ($isPlanning): ?>
                <!-- Optional Project Switcher in Planning -->
                <?php if (!empty($boards)): ?>
                    <div class="dt-boards-bar dt-boards-bar--compact">
                        <div class="dt-boards-scroll" role="navigation" aria-label="Projetos no planejamento">
                            <a class="dt-board-pill<?= $activeBoardId === null ? ' is-active' : '' ?>"
                               href="<?= Url::to(['/tasks/default/index', 'view' => 'planning', 'period' => $period, 'date' => $planning['date'], 'scope' => $scope]) ?>">
                                <i class="fa fa-th-large" aria-hidden="true"></i>
                                <span>Todos os projetos</span>
                                <span class="dt-board-pill-count"><?= (int)$allBoardsTaskTotal ?></span>
                            </a>
                            <?php foreach ($boards as $b): ?>
                                <?php $bStat = $boardStats[(int)$b->id] ?? ['total' => 0, 'done' => 0]; ?>
                                <a class="dt-board-pill dt-board-pill--<?= Html::encode($b->color) ?><?= (int)$activeBoardId === (int)$b->id ? ' is-active' : '' ?>"
                                   href="<?= Url::to(['/tasks/default/index', 'view' => 'planning', 'period' => $period, 'date' => $planning['date'], 'board' => $b->id, 'scope' => $scope]) ?>">
                                    <span class="dt-board-dot dt-board-dot--<?= Html::encode($b->color) ?>" aria-hidden="true"></span>
                                    <span><?= Html::encode($b->name) ?></span>
                                    <span class="dt-board-pill-count"><?= (int)$bStat['total'] ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?= $this->render('_planning', [
                    'planning' => $planning,
                    'scope' => $scope,
                    'tab' => $tab,
                    'activeBoardId' => $activeBoardId,
                ]) ?>
            <?php else: ?>
                <!-- Multi-Project Kanban Board Switcher -->
                <div class="dt-boards-bar">
                    <div class="dt-boards-scroll" role="navigation" aria-label="Projetos em quadro Kanban">
                        <a class="dt-board-pill<?= $activeBoardId === null ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/tasks/default/index', 'view' => 'board', 'scope' => $scope, 'tab' => $tab]) ?>">
                            <i class="fa fa-th-large" aria-hidden="true"></i>
                            <span>Todos os projetos</span>
                            <span class="dt-board-pill-count"><?= (int)$allBoardsTaskTotal ?></span>
                        </a>

                        <?php foreach ($boards as $b): ?>
                            <?php $bStat = $boardStats[(int)$b->id] ?? ['total' => 0, 'done' => 0, 'percent' => 0]; ?>
                            <a class="dt-board-pill dt-board-pill--<?= Html::encode($b->color) ?><?= (int)$activeBoardId === (int)$b->id ? ' is-active' : '' ?>"
                               href="<?= Url::to(['/tasks/default/index', 'view' => 'board', 'board' => $b->id, 'scope' => $scope, 'tab' => $tab]) ?>">
                                <i class="fa <?= Html::encode($b->icon) ?> dt-board-icon--<?= Html::encode($b->color) ?>" aria-hidden="true"></i>
                                <span><?= Html::encode($b->name) ?></span>
                                <span class="dt-board-pill-count"><?= (int)$bStat['done'] ?>/<?= (int)$bStat['total'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="dt-board-new-btn" data-dt-board-new-toggle aria-expanded="false">
                        <i class="fa fa-plus" aria-hidden="true"></i> Novo projeto
                    </button>
                </div>

                <!-- Inline Create New Project Board Panel -->
                <form method="post"
                      action="<?= Url::to(['/tasks/default/board-create']) ?>"
                      class="dt-inline-panel"
                      data-dt-board-new-form
                      hidden>
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <div class="dt-inline-panel-head">
                        <h3><i class="fa fa-columns" aria-hidden="true"></i> Novo projeto (Quadro Kanban)</h3>
                        <button type="button" class="dt-inline-close" data-dt-board-new-toggle aria-label="Fechar">
                            <i class="fa fa-times" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="dt-inline-grid">
                        <div class="dt-inline-field">
                            <label for="dt-board-name">Nome do projeto *</label>
                            <input id="dt-board-name" type="text" name="name" required maxlength="120"
                                   placeholder="Ex.: Campanha Black Friday, App Mobile, Expansão...">
                        </div>

                        <div class="dt-inline-field">
                            <label for="dt-board-icon">Ícone</label>
                            <select id="dt-board-icon" name="icon">
                                <?php foreach (TaskBoard::ICONS as $iconKey => $iconLabel): ?>
                                    <option value="<?= Html::encode($iconKey) ?>"><?= Html::encode($iconLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="dt-inline-field dt-inline-field--wide">
                            <label for="dt-board-desc">Objetivo do projeto (opcional)</label>
                            <input id="dt-board-desc" type="text" name="description" maxlength="500"
                                   placeholder="Descreva rapidamente o foco deste quadro Kanban">
                        </div>

                        <div class="dt-inline-field dt-inline-field--wide">
                            <label>Cor do projeto</label>
                            <div class="dt-color-picker">
                                <?php foreach (TaskBoard::COLORS as $cKey => $cLabel): ?>
                                    <label class="dt-color-option" title="<?= Html::encode($cLabel) ?>">
                                        <input type="radio" name="color" value="<?= Html::encode($cKey) ?>" <?= $cKey === 'blue' ? 'checked' : '' ?>>
                                        <span class="dt-color-swatch dt-color-swatch--<?= Html::encode($cKey) ?>"></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="dt-inline-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa fa-check" aria-hidden="true"></i> Criar projeto
                        </button>
                        <button type="button" class="btn btn-light btn-sm" data-dt-board-new-toggle>Cancelar</button>
                    </div>
                </form>

                <!-- Active Project Progress Banner + Quick Edit -->
                <?php if ($activeBoard !== null && $activeBoardStat !== null): ?>
                    <div class="dt-project-banner dt-project-banner--<?= Html::encode($activeBoard->color) ?>">
                        <div class="dt-project-banner-info">
                            <span class="dt-project-badge dt-project-badge--<?= Html::encode($activeBoard->color) ?>">
                                <i class="fa <?= Html::encode($activeBoard->icon) ?>" aria-hidden="true"></i>
                            </span>
                            <div>
                                <div class="dt-project-banner-title">
                                    <strong><?= Html::encode($activeBoard->name) ?></strong>
                                    <span class="dt-project-pct"><?= (int)$activeBoardStat['percent'] ?>% concluído</span>
                                </div>
                                <div class="dt-project-bar-wrap">
                                    <span class="dt-project-bar"><span style="width: <?= (int)$activeBoardStat['percent'] ?>%"></span></span>
                                    <small><?= (int)$activeBoardStat['done'] ?> de <?= (int)$activeBoardStat['total'] ?> tarefas entregues</small>
                                </div>
                            </div>
                        </div>

                        <div class="dt-project-banner-actions">
                            <a class="dt-project-action-btn"
                               href="<?= Url::to(['/tasks/default/index', 'view' => 'checklists', 'board' => $activeBoard->id]) ?>">
                                <i class="fa fa-check-square-o" aria-hidden="true"></i> Checklists
                            </a>
                            <?php if ($activeBoard->canManage($me)): ?>
                                <button type="button" class="dt-project-action-btn" data-dt-board-edit-toggle aria-expanded="false">
                                    <i class="fa fa-pencil" aria-hidden="true"></i> Editar projeto
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($activeBoard->canManage($me)): ?>
                        <div class="dt-inline-panel" data-dt-board-edit-form hidden>
                            <form method="post" action="<?= Url::to(['/tasks/default/board-update', 'id' => $activeBoard->id]) ?>">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <div class="dt-inline-panel-head">
                                    <h3><i class="fa fa-pencil" aria-hidden="true"></i> Editar projeto</h3>
                                    <button type="button" class="dt-inline-close" data-dt-board-edit-toggle aria-label="Fechar">
                                        <i class="fa fa-times" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div class="dt-inline-grid">
                                    <div class="dt-inline-field">
                                        <label for="dt-edit-board-name">Nome do projeto *</label>
                                        <input id="dt-edit-board-name" type="text" name="name" required maxlength="120"
                                               value="<?= Html::encode($activeBoard->name) ?>">
                                    </div>
                                    <div class="dt-inline-field">
                                        <label for="dt-edit-board-icon">Ícone</label>
                                        <select id="dt-edit-board-icon" name="icon">
                                            <?php foreach (TaskBoard::ICONS as $iconKey => $iconLabel): ?>
                                                <option value="<?= Html::encode($iconKey) ?>" <?= $activeBoard->icon === $iconKey ? 'selected' : '' ?>>
                                                    <?= Html::encode($iconLabel) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="dt-inline-field dt-inline-field--wide">
                                        <label for="dt-edit-board-desc">Objetivo</label>
                                        <input id="dt-edit-board-desc" type="text" name="description" maxlength="500"
                                               value="<?= Html::encode((string)$activeBoard->description) ?>">
                                    </div>
                                    <div class="dt-inline-field dt-inline-field--wide">
                                        <label>Cor</label>
                                        <div class="dt-color-picker">
                                            <?php foreach (TaskBoard::COLORS as $cKey => $cLabel): ?>
                                                <label class="dt-color-option" title="<?= Html::encode($cLabel) ?>">
                                                    <input type="radio" name="color" value="<?= Html::encode($cKey) ?>" <?= $activeBoard->color === $cKey ? 'checked' : '' ?>>
                                                    <span class="dt-color-swatch dt-color-swatch--<?= Html::encode($cKey) ?>"></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="dt-inline-actions dt-inline-actions--split">
                                    <div>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fa fa-check" aria-hidden="true"></i> Salvar alterações
                                        </button>
                                        <button type="button" class="btn btn-light btn-sm" data-dt-board-edit-toggle>Cancelar</button>
                                    </div>
                                </div>
                            </form>

                            <form method="post"
                                  action="<?= Url::to(['/tasks/default/board-delete', 'id' => $activeBoard->id]) ?>"
                                  class="dt-board-delete-form">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <button type="submit"
                                        class="btn btn-light btn-sm dt-danger-btn"
                                        data-modern-confirm="Excluir o projeto &quot;<?= Html::encode($activeBoard->name) ?>&quot;? As tarefas continuarão salvas em Todos os projetos.">
                                    <i class="fa fa-trash-o" aria-hidden="true"></i> Excluir projeto
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Tinted Kanban Stage -->
                <div class="dt-board-stage">
                    <div class="dt-board">
                        <?php foreach (Task::STATUSES as $status => $statusLabel): ?>
                            <?php $list = $columns[$status] ?? []; ?>
                            <section class="dt-column dt-column--<?= Html::encode($status) ?>" data-task-column="<?= Html::encode($status) ?>">
                                <header class="dt-column-head dt-column-head--<?= Html::encode($status) ?>">
                                    <span class="dt-column-title"><?= Html::encode($statusLabel) ?></span>
                                    <span class="dt-column-count" data-task-count><?= count($list) ?></span>
                                </header>

                                <a class="dt-add-card"
                                   href="<?= Url::to(array_filter(['/tasks/default/create', 'status' => $status, 'board' => $activeBoardId])) ?>"
                                   title="<?= Html::encode(Task::STATUS_HINTS[$status]) ?>">
                                    <span>Adicionar card</span>
                                    <i class="fa fa-plus" aria-hidden="true"></i>
                                </a>

                                <div class="dt-column-body" data-task-drop="<?= Html::encode($status) ?>">
                                    <?php foreach ($list as $task): ?>
                                        <?= $this->render('_card', [
                                            'task' => $task,
                                            'showBoardBadge' => $activeBoardId === null,
                                        ]) ?>
                                    <?php endforeach; ?>

                                    <div class="dt-column-empty" data-task-empty <?= !empty($list) ? 'hidden' : '' ?>>
                                        <i class="fa fa-hand-pointer-o"></i>
                                        <span>Solte uma tarefa aqui</span>
                                    </div>
                                </div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Sidebar Panel: Mini Calendar + Tarefas do Dia Checklist + Alert Center -->
        <aside class="dt-aside" aria-label="Alertas e tarefas do dia">
            <!-- 1. Mini Week Calendar Strip -->
            <section class="dt-week">
                <div class="dt-week-head">
                    <h2><?= Html::encode($monthLabel) ?></h2>
                    <div class="dt-week-nav">
                        <a href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => $view, 'period' => $period, 'date' => $planning['date'], 'board' => $activeBoardId, 'scope' => $scope, 'tab' => $tab, 'week' => $prevWeek])) ?>" title="Semana anterior" aria-label="Semana anterior">
                            <i class="fa fa-angle-left"></i>
                        </a>
                        <a href="<?= Url::to(array_filter(['/tasks/default/index', 'view' => $view, 'period' => $period, 'date' => $planning['date'], 'board' => $activeBoardId, 'scope' => $scope, 'tab' => $tab, 'week' => $nextWeek])) ?>" title="Próxima semana" aria-label="Próxima semana">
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

            <!-- 2. Interactive Daily Checklist (Tarefas do dia) in Sidebar -->
            <section class="dt-checklist dt-checklist--sidebar" data-tasks-checklist aria-label="Checklist de tarefas do dia">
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

            <!-- 3. Sidebar Alert Center: Solicitações, Atrasadas & Mais Importantes -->
            <section class="dt-alerts" aria-label="Central de alertas de tarefas">
                <div class="dt-alerts-head">
                    <h3><i class="fa fa-bell" aria-hidden="true"></i> Alertas</h3>
                    <?php if ($totalAlertsCount > 0): ?>
                        <span class="dt-alerts-total"><?= (int)$totalAlertsCount ?></span>
                    <?php endif; ?>
                </div>

                <!-- 3A. Solicitações de Tarefa -->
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

                <!-- 3B. Tarefas Atrasadas -->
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

                <!-- 3C. Tarefas Mais Importantes -->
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

            <!-- 4. Compact Performance & Load Footer -->
            <section class="dt-mini-stats">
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
        </aside>
    </div>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    var root = document.querySelector('.dt-page');
    if (!root || root.dataset.dtUiInit) return;
    root.dataset.dtUiInit = '1';

    function bindToggle(btnSel, panelSel) {
        var panel = root.querySelector(panelSel);
        if (!panel) return;
        root.querySelectorAll(btnSel).forEach(function (btn) {
            btn.addEventListener('click', function () {
                panel.hidden = !panel.hidden;
                root.querySelectorAll(btnSel).forEach(function (b) {
                    if (b.hasAttribute('aria-expanded')) {
                        b.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
                    }
                    b.classList.toggle('is-open', !panel.hidden);
                });
                if (!panel.hidden) {
                    var firstInput = panel.querySelector('input[type="text"]');
                    if (firstInput) firstInput.focus();
                }
            });
        });
    }

    bindToggle('[data-dt-filter-toggle]', '[data-dt-filter-drawer]');
    bindToggle('[data-dt-board-new-toggle]', '[data-dt-board-new-form]');
    bindToggle('[data-dt-board-edit-toggle]', '[data-dt-board-edit-form]');
    bindToggle('[data-dt-checklist-new-toggle]', '[data-dt-checklist-new-form]');

    // Collapsible right sidebar for extra Kanban breathing room on laptops
    var shell = root.querySelector('.dt-shell');
    var asideBtn = root.querySelector('[data-dt-aside-toggle]');
    var asideLabel = root.querySelector('[data-dt-aside-label]');
    function applyAsideState(collapsed) {
        if (!shell) return;
        shell.classList.toggle('is-aside-collapsed', collapsed);
        if (asideBtn) {
            asideBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            asideBtn.classList.toggle('is-collapsed', collapsed);
        }
        if (asideLabel) {
            asideLabel.textContent = collapsed ? 'Mostrar painel' : 'Recolher painel';
        }
    }
    if (shell && asideBtn) {
        var savedCollapsed = false;
        try { savedCollapsed = localStorage.getItem('tasks-aside-collapsed') === '1'; } catch (e) {}
        applyAsideState(savedCollapsed);
        asideBtn.addEventListener('click', function () {
            var next = !shell.classList.contains('is-aside-collapsed');
            applyAsideState(next);
            try { localStorage.setItem('tasks-aside-collapsed', next ? '1' : '0'); } catch (e) {}
        });
    }

    var search = root.querySelector('[data-dt-search]');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            root.querySelectorAll('.dt-card, .dt-plan-item, .dt-plan-card, .dt-month-task, .dt-cl-card').forEach(function (item) {
                var text = (item.textContent || '').toLowerCase();
                item.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }
})();
JS);
?>
