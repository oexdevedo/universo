<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $task \humhub\modules\tasks\models\Task */
/* @var $assignees array<int, string> */
?>
<div class="tasks-page tasks-form-page">
    <a class="tasks-back" href="<?= Url::to(['/tasks/default/view', 'id' => $task->id]) ?>">
        <i class="fa fa-angle-left"></i> Voltar à tarefa
    </a>

    <header class="tasks-form-header">
        <span class="tasks-eyebrow"><i class="fa fa-pencil"></i> Editar tarefa</span>
        <h1><?= Html::encode($task->title) ?></h1>
        <p>Atualize os detalhes, o responsável, a prioridade e o prazo.</p>
    </header>

    <?= $this->render('_form', ['task' => $task, 'assignees' => $assignees, 'boards' => $boards ?? []]) ?>
</div>
