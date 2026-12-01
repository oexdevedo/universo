<?php

use humhub\modules\calendar\models\Event;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $event Event */
/* @var $connections array */
?>
<div class="calendar-page calendar-form-page">
    <a class="calendar-back" href="<?= Url::to(['/calendar/default/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar à agenda
    </a>

    <header class="calendar-form-header">
        <span class="calendar-eyebrow"><i class="fa fa-calendar-plus-o"></i> Novo evento</span>
        <h1>Adicionar à agenda</h1>
        <p>Preencha os detalhes e, se quiser, vincule uma sala de videoconferência.</p>
    </header>

    <?= $this->render('_form', ['event' => $event, 'connections' => $connections]) ?>
</div>
