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
        <span class="lms-eyebrow"><i class="fa fa-pencil"></i> Editar aula</span>
        <h1><?= Html::encode($lesson->title) ?></h1>
        <p>Ajuste o conteúdo, a duração e a verificação desta aula.</p>

        <div class="lms-form-header-actions">
            <a class="btn btn-light" href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $lesson->id]) ?>">
                <i class="fa fa-eye"></i> Ver como aluno
            </a>
        </div>
    </header>

    <?= $this->render('_lesson_form', [
        'course' => $course,
        'lesson' => $lesson,
    ]) ?>
</div>
