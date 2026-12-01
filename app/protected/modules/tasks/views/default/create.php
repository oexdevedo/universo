<?php

/* @var $this \humhub\components\View */
/* @var $task \humhub\modules\tasks\models\Task */
/* @var $assignees array<int, string> */
/* @var $isRequestMode bool */
$isRequestMode = !empty($isRequestMode);
?>
<div class="tasks-page tasks-form-page">
    <a class="tasks-back" href="<?= \yii\helpers\Url::to(['/tasks/default/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar às tarefas
    </a>

    <header class="tasks-form-header">
        <span class="tasks-eyebrow">
            <i class="fa <?= $isRequestMode ? 'fa-paper-plane-o' : 'fa-plus-square-o' ?>"></i>
            <?= $isRequestMode ? 'Solicitação de tarefa' : 'Nova tarefa' ?>
        </span>
        <h1><?= $isRequestMode ? 'Solicitar uma tarefa para alguém' : 'O que precisa ser feito?' ?></h1>
        <p><?= $isRequestMode
            ? 'Escolha a pessoa responsável, defina prioridade e prazo. Ela receberá um alerta de solicitação na lateral de Tarefas para aceitar ou recusar.'
            : 'Defina a prioridade, o prazo e quem é o responsável. Você pode criar para si ou delegar como solicitação.' ?></p>
    </header>

    <?= $this->render('_form', ['task' => $task, 'assignees' => $assignees, 'boards' => $boards ?? []]) ?>
</div>
