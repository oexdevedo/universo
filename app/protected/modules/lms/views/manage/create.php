<?php

use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $instructors array<int, string> */
/* @var $isAdmin bool */

LmsAsset::register($this);
?>
<div class="lms-page lms-form-page">
    <a class="lms-back" href="<?= Url::to(['/lms/manage/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar à gestão
    </a>

    <header class="lms-form-header">
        <span class="lms-eyebrow"><i class="fa fa-plus"></i> Novo curso</span>
        <h1>Criar curso</h1>
        <p>Defina o conteúdo e a classificação. Depois de criar, adicione as aulas e publique quando estiver pronto.</p>
    </header>

    <?= $this->render('_form', [
        'course' => $course,
        'instructors' => $instructors,
        'isAdmin' => $isAdmin,
    ]) ?>
</div>
