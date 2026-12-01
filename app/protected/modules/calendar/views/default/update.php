<?php

use humhub\helpers\Html;
use humhub\modules\calendar\models\Event;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $event Event */
/* @var $connections array */
?>
<div class="calendar-page calendar-form-page">
    <a class="calendar-back" href="<?= Url::to(['/calendar/default/view', 'id' => $event->id]) ?>">
        <i class="fa fa-angle-left"></i> Voltar ao evento
    </a>

    <header class="calendar-form-header">
        <span class="calendar-eyebrow"><i class="fa fa-pencil"></i> Editar evento</span>
        <h1><?= Html::encode($event->title) ?></h1>
        <p>Atualize os detalhes, o horário e a sala de videoconferência.</p>
    </header>

    <?= $this->render('_form', ['event' => $event, 'connections' => $connections]) ?>
</div>
