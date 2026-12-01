<?php

use humhub\helpers\Html;
use humhub\modules\tasks\models\Task;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $task Task */
/* @var $assignees array<int, string> */
/* @var $boards array<int, string> */

$boards = $boards ?? [];
$isNew = $task->isNewRecord;
$me = Yii::$app->user->identity;
$cancelUrl = $isNew
    ? Url::to(['/tasks/default/index'])
    : Url::to(['/tasks/default/view', 'id' => $task->id]);
?>
<?php $form = ActiveForm::begin(['options' => ['class' => 'tasks-form']]); ?>

<div class="tasks-form-grid">
    <div class="tasks-form-main">
        <div class="tasks-form-card">
            <?= $form->field($task, 'title')->textInput([
                'maxlength' => true,
                'placeholder' => 'Ex.: Preparar apresentação do trimestre',
                'autofocus' => $isNew,
            ]) ?>

            <?= $form->field($task, 'description')->textarea([
                'rows' => 8,
                'placeholder' => 'Contexto, passos e o que precisa estar pronto (opcional).',
            ]) ?>
        </div>

        <div class="tasks-form-card">
            <h2 class="tasks-form-section-title"><i class="fa fa-flag"></i> Prioridade</h2>

            <?= $form->field($task, 'priority')->radioList([
                Task::PRIORITY_LOW => ['icon' => 'angle-down', 'label' => 'Baixa'],
                Task::PRIORITY_NORMAL => ['icon' => 'minus', 'label' => 'Normal'],
                Task::PRIORITY_HIGH => ['icon' => 'angle-up', 'label' => 'Alta'],
                Task::PRIORITY_URGENT => ['icon' => 'exclamation', 'label' => 'Urgente'],
            ], [
                'template' => 'pills',
                'wide' => true,
            ])->hint('A prioridade define os pontos de carga: baixa 1, normal 2, alta 3 e urgente 4.') ?>

            <?= $form->field($task, 'due_date')->textInput([
                'type' => 'date',
            ])->hint('O prazo termina às 23:59 do dia escolhido. Deixe vazio para "sem prazo".') ?>
        </div>
    </div>

    <aside class="tasks-form-side">
        <div class="tasks-form-card">
            <h2 class="tasks-form-section-title"><i class="fa fa-users"></i> Responsável</h2>

            <?= $form->field($task, 'assignee_id')->dropDownList($assignees, [
                'prompt' => 'Escolha uma pessoa',
            ])->hint('Escolha outra pessoa para delegar. O responsável recebe uma notificação.') ?>

            <div class="tasks-form-note">
                <i class="fa fa-shield"></i>
                Se a pessoa estiver acima da capacidade de <?= (int)Task::capacityPoints() ?> pontos ativos,
                ela é avisada de que está no limite e você também recebe um aviso de sobrecarga.
            </div>
        </div>

        <div class="tasks-form-card">
            <h2 class="tasks-form-section-title"><i class="fa fa-columns"></i> Projeto e Situação</h2>

            <?php if (!empty($boards)): ?>
                <?= $form->field($task, 'board_id')->dropDownList($boards, [
                    'prompt' => 'Sem projeto específico',
                ])->hint('Vincule a tarefa a um projeto Kanban para acompanhar o progresso projeto a projeto.') ?>
            <?php endif; ?>

            <?= $form->field($task, 'status')->dropDownList(Task::STATUSES)->hint('Mover para "Concluída" registra a data de conclusão e alimenta o medidor de eficiência.') ?>
        </div>

        <?php if (!$isNew): ?>
            <div class="tasks-form-card tasks-form-person">
                <span class="tasks-form-person-label">Criada por</span>
                <strong><?= Html::encode($task->creator !== null ? $task->creator->displayName : '—') ?></strong>
                <span><?= Html::encode(Yii::$app->formatter->asDatetime((int)$task->created_at, 'short')) ?></span>
            </div>
        <?php endif; ?>
    </aside>
</div>

<div class="tasks-form-actions">
    <button type="submit" class="btn btn-primary">
        <i class="fa <?= $isNew ? 'fa-paper-plane' : 'fa-check' ?>"></i>
        <?= $isNew ? 'Criar tarefa' : 'Salvar alterações' ?>
    </button>

    <a class="btn btn-light" href="<?= $cancelUrl ?>">Cancelar</a>
</div>

<?php ActiveForm::end() ?>
