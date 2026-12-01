<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $instructors array<int, string> */
/* @var $isAdmin bool */
/* @var $updated bool */

LmsAsset::register($this);
?>
<div class="lms-page lms-form-page">
    <a class="lms-back" href="<?= Url::to(['/lms/manage/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar à gestão
    </a>

    <?php if ($updated): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Curso atualizado com sucesso.
        </div>
    <?php endif; ?>

    <header class="lms-form-header">
        <span class="lms-eyebrow"><i class="fa fa-pencil"></i> Editar curso</span>
        <h1><?= Html::encode($course->title) ?></h1>
        <p>Atualize as informações do curso. As aulas são gerenciadas em uma página própria.</p>

        <div class="lms-form-header-actions">
            <a class="btn btn-primary" href="<?= Url::to(['/lms/manage/lessons', 'id' => $course->id]) ?>">
                <i class="fa fa-list-ul"></i> Gerenciar aulas
            </a>
            <a class="btn btn-light" href="<?= Url::to(['/lms/manage/students', 'id' => $course->id]) ?>">
                <i class="fa fa-users"></i> Alunos
            </a>
            <a class="lms-section-link" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">
                Ver curso <i class="fa fa-angle-right"></i>
            </a>
        </div>
    </header>

    <?= $this->render('_form', [
        'course' => $course,
        'instructors' => $instructors,
        'isAdmin' => $isAdmin,
    ]) ?>
</div>
