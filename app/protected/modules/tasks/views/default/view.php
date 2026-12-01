<?php

use humhub\helpers\Html;
use humhub\modules\tasks\models\Task;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $task Task */
/* @var $assigneeStats array<string, mixed> */
/* @var $created bool */
/* @var $updated bool */
/* @var $moved bool */

$me = Yii::$app->user->identity;
$assignee = $task->assignee;
$creator = $task->creator;
$isDelegated = (int)$task->creator_id !== (int)$task->assignee_id;
$canEdit = $task->canEdit($me);
$canDelete = $task->canDelete($me);
$dueTone = $task->getDueTone();
$loadState = $assigneeStats['overloaded'] ? ' is-overloaded' : ($assigneeStats['warning'] ? ' is-warning' : '');
?>
<div class="tasks-page tasks-detail-page">
    <a class="tasks-back" href="<?= Url::to(['/tasks/default/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar às tarefas
    </a>

    <?php if (!empty($created)): ?>
        <div class="tasks-alert tasks-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Tarefa criada com sucesso.
        </div>
    <?php endif; ?>

    <?php if (!empty($updated)): ?>
        <div class="tasks-alert tasks-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Tarefa atualizada.
        </div>
    <?php endif; ?>

    <?php if (!empty($moved)): ?>
        <div class="tasks-alert tasks-alert--success" role="status">
            <i class="fa fa-arrows"></i> Situação da tarefa atualizada.
        </div>
    <?php endif; ?>

    <div class="tasks-detail-grid">
        <article class="tasks-detail-card tasks-detail-card--<?= Html::encode($task->priority) ?>">
            <header class="tasks-detail-badges">
                <span class="task-pill task-pill--status task-pill--status-<?= Html::encode($task->status) ?>">
                    <i class="fa <?= Html::encode($task->getStatusIcon()) ?>"></i>
                    <?= Html::encode($task->getStatusLabel()) ?>
                </span>

                <span class="task-pill task-pill--<?= Html::encode($task->priority) ?>">
                    <i class="fa <?= Html::encode($task->getPriorityIcon()) ?>"></i>
                    <?= Html::encode($task->getPriorityLabel()) ?>
                </span>

                <?php if ($task->board !== null): ?>
                    <a class="dt-card-board dt-card-board--<?= Html::encode($task->board->color) ?>"
                       href="<?= Url::to(['/tasks/default/index', 'view' => 'board', 'board' => $task->board->id]) ?>">
                        <i class="fa <?= Html::encode($task->board->icon) ?>" aria-hidden="true"></i>
                        <?= Html::encode($task->board->name) ?>
                    </a>
                <?php endif; ?>

                <?php if ($task->isOverdue()): ?>
                    <span class="task-pill task-pill--late">Atrasada</span>
                <?php endif; ?>

                <?php if ($isDelegated): ?>
                    <span class="task-pill task-pill--delegated"><i class="fa fa-share-alt"></i> Delegada</span>
                <?php endif; ?>

                <?php if ($task->isPendingRequest()): ?>
                    <span class="task-pill task-pill--request-pending"><i class="fa fa-inbox"></i> Solicitação pendente</span>
                <?php elseif ($task->isDeclinedRequest()): ?>
                    <span class="task-pill task-pill--late"><i class="fa fa-times-circle"></i> Solicitação recusada</span>
                <?php endif; ?>
            </header>

            <?php if ($task->isPendingRequest() && $task->canRespondRequest($me)): ?>
                <div class="tasks-request-banner">
                    <div>
                        <strong><i class="fa fa-bell"></i> Solicitação de tarefa aguardando sua resposta</strong>
                        <span>Enviada por <?= Html::encode($creator !== null ? $creator->displayName : 'equipe') ?>.</span>
                    </div>
                    <div class="tasks-request-banner-actions">
                        <form method="post" action="<?= Url::to(['/tasks/default/respond', 'id' => $task->id]) ?>" class="tasks-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <?= Html::hiddenInput('decision', 'accept') ?>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-check"></i> Aceitar</button>
                        </form>
                        <form method="post" action="<?= Url::to(['/tasks/default/respond', 'id' => $task->id]) ?>" class="tasks-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <?= Html::hiddenInput('decision', 'decline') ?>
                            <button type="submit" class="btn btn-light btn-sm"><i class="fa fa-times"></i> Recusar</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <h1><?= Html::encode($task->title) ?></h1>

            <div class="tasks-detail-meta">
                <?php if ($assignee !== null): ?>
                    <span class="tasks-detail-person">
                        <?= UserImage::widget(['user' => $assignee, 'width' => 30]) ?>
                        <span>
                            <small>Responsável</small>
                            <strong><?= Html::encode($assignee->displayName) ?></strong>
                        </span>
                    </span>
                <?php endif; ?>

                <?php if ($creator !== null): ?>
                    <span class="tasks-detail-person">
                        <?= UserImage::widget(['user' => $creator, 'width' => 30]) ?>
                        <span>
                            <small>Delegada por</small>
                            <strong><?= Html::encode($creator->displayName) ?></strong>
                        </span>
                    </span>
                <?php endif; ?>

                <span class="tasks-detail-fact tasks-detail-fact--<?= Html::encode($dueTone) ?>">
                    <i class="fa fa-clock-o"></i>
                    <span>
                        <small>Prazo</small>
                        <strong><?= Html::encode($task->getDueLabel()) ?></strong>
                    </span>
                </span>

                <span class="tasks-detail-fact">
                    <i class="fa fa-calendar-plus-o"></i>
                    <span>
                        <small>Criada em</small>
                        <strong><?= Html::encode(Yii::$app->formatter->asDatetime((int)$task->created_at, 'short')) ?></strong>
                    </span>
                </span>

                <?php if ($task->completed_at): ?>
                    <span class="tasks-detail-fact tasks-detail-fact--done">
                        <i class="fa fa-check-circle"></i>
                        <span>
                            <small>Concluída em</small>
                            <strong><?= Html::encode($task->getCompletedLabel()) ?></strong>
                        </span>
                    </span>
                <?php endif; ?>
            </div>

            <section class="tasks-detail-description">
                <h2>Descrição</h2>
                <?php if (trim((string)$task->description) !== ''): ?>
                    <div class="tasks-detail-text"><?= nl2br(Html::encode($task->description)) ?></div>
                <?php else: ?>
                    <p class="tasks-detail-empty">Esta tarefa ainda não tem descrição.</p>
                <?php endif; ?>
            </section>

            <section class="tasks-detail-status">
                <h2>Mover para</h2>

                <div class="tasks-status-actions">
                    <?php foreach (Task::STATUSES as $status => $label): ?>
                        <?php if ($task->status === $status): ?>
                            <span class="tasks-status-btn is-current">
                                <i class="fa <?= Html::encode(Task::STATUS_ICONS[$status]) ?>"></i>
                                <?= Html::encode($label) ?>
                            </span>
                        <?php else: ?>
                            <form method="post" action="<?= Url::to(['/tasks/default/move', 'id' => $task->id]) ?>" class="tasks-status-form">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <?= Html::hiddenInput('status', $status) ?>
                                <button class="tasks-status-btn" type="submit">
                                    <i class="fa <?= Html::encode(Task::STATUS_ICONS[$status]) ?>"></i>
                                    <?= Html::encode($label) ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <footer class="tasks-detail-actions">
                <?php if ($canEdit): ?>
                    <a class="btn btn-primary" href="<?= Url::to(['/tasks/default/update', 'id' => $task->id]) ?>">
                        <i class="fa fa-pencil"></i> Editar tarefa
                    </a>
                <?php endif; ?>

                <?php if ($canDelete): ?>
                    <form method="post" action="<?= Url::to(['/tasks/default/delete', 'id' => $task->id]) ?>" class="tasks-inline-form">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                        <button type="submit" class="btn btn-light" data-action-confirm="Excluir esta tarefa? Esta ação não pode ser desfeita.">
                            <i class="fa fa-trash-o"></i> Excluir
                        </button>
                    </form>
                <?php endif; ?>

                <a class="tasks-detail-board-link" href="<?= Url::to(['/tasks/default/index']) ?>">
                    Ver quadro kanban <i class="fa fa-angle-right"></i>
                </a>
            </footer>
        </article>

        <aside class="tasks-detail-side">
            <div class="tasks-side-card tasks-side-load<?= $loadState ?>">
                <div class="tasks-side-head">
                    <h2>Carga do responsável</h2>
                    <?php if ($assigneeStats['overloaded']): ?>
                        <span class="tasks-load-badge">No limite</span>
                    <?php elseif ($assigneeStats['warning']): ?>
                        <span class="tasks-load-badge">Atenção</span>
                    <?php endif; ?>
                </div>

                <?php if ($assignee !== null): ?>
                    <div class="tasks-side-person">
                        <?= UserImage::widget(['user' => $assignee, 'width' => 42]) ?>
                        <div>
                            <strong><?= Html::encode($assignee->displayName) ?></strong>
                            <span><?= (int)$assigneeStats['active'] ?> tarefas ativas · eficiência <?= (int)$assigneeStats['efficiency'] ?>%</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="tasks-load-bar">
                    <span style="width: <?= (int)$assigneeStats['loadPercent'] ?>%"></span>
                </div>

                <p class="tasks-load-numbers">
                    <strong><?= (int)$assigneeStats['load'] ?></strong> de <?= (int)$assigneeStats['capacity'] ?> pontos
                    <span><?= (int)$assigneeStats['loadPercent'] ?>%</span>
                </p>

                <p class="tasks-load-hint">
                    <?php if ($assigneeStats['overloaded']): ?>
                        Esta pessoa está no limite. Quem delegar uma nova tarefa para ela será avisado.
                    <?php elseif ($assigneeStats['warning']): ?>
                        Esta pessoa está perto do limite de tarefas ativas.
                    <?php else: ?>
                        Carga saudável. Ainda há espaço para novas tarefas.
                    <?php endif; ?>
                </p>
            </div>

            <div class="tasks-side-card">
                <h2>Medidor de eficiência</h2>
                <p class="tasks-side-text">
                    A eficiência é o peso das tarefas concluídas dividido pelo peso total das tarefas da pessoa.
                    Tarefas urgentes pesam 4, altas 3, normais 2 e baixas 1. Entregas depois do prazo valem 60% do peso.
                </p>
                <p class="tasks-side-text">
                    A carga soma os mesmos pesos das tarefas ainda ativas (a fazer, em andamento e em revisão).
                    O limite padrão é de <?= (int)$assigneeStats['capacity'] ?> pontos.
                </p>
            </div>
        </aside>
    </div>
</div>
