<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Lesson;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $lesson Lesson */

LmsAsset::register($this);
?>
<div class="lms-page lms-form-page">
    <a class="lms-back" href="<?= Url::to(['/lms/manage/lessons', 'id' => $course->id]) ?>">
        <i class="fa fa-angle-left"></i> <?= Html::encode($course->title) ?>
    </a>

    <header class="lms-form-header">
        <span class="lms-eyebrow"><i class="fa fa-plus"></i> Nova aula</span>
        <h1>Criar aula</h1>
        <p>A aula entra no fim da sequência. Você pode reordenar depois pela página de aulas.</p>
    </header>

    <?= $this->render('_lesson_form', [
        'course' => $course,
        'lesson' => $lesson,
    ]) ?>
</div>
