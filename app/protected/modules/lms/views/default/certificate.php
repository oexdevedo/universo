<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Enrollment;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $enrollment Enrollment */
/* @var $siteName string */
/* @var $completed bool */

LmsAsset::register($this);

$student = $enrollment->user;
$instructor = $course->instructor;
$hours = max(1, (int)ceil($course->getTotalMinutes() / 60));
?>
<div class="lms-page lms-certificate-page" data-lms-certificate>
    <?php if ($completed): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-trophy"></i> Parabéns! Você concluiu o curso e o certificado foi emitido.
        </div>
    <?php endif; ?>

    <div class="lms-certificate-toolbar">
        <a class="lms-back" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">
            <i class="fa fa-angle-left"></i> Voltar ao curso
        </a>
        <button type="button" class="btn btn-primary" data-lms-print>
            <i class="fa fa-print"></i> Imprimir certificado
        </button>
    </div>

    <article class="lms-certificate">
        <div class="lms-certificate-border">
            <header class="lms-certificate-head">
                <span class="lms-certificate-brand"><?= Html::encode($siteName) ?></span>
                <span class="lms-certificate-label">Certificado de conclusão</span>
            </header>

            <div class="lms-certificate-seal"><i class="fa fa-trophy"></i></div>

            <p class="lms-certificate-intro">Certificamos que</p>
            <h1 class="lms-certificate-name"><?= Html::encode($student !== null ? $student->displayName : 'Aluno') ?></h1>
            <p class="lms-certificate-text">concluiu com êxito o curso</p>
            <h2 class="lms-certificate-course"><?= Html::encode($course->title) ?></h2>

            <p class="lms-certificate-detail">
                Carga horária de <strong><?= $hours ?> <?= $hours === 1 ? 'hora' : 'horas' ?></strong>
                · <?= (int)$enrollment->getTotalLessons() ?> aulas
                · Nível <?= Html::encode(mb_strtolower($course->getLevelLabel())) ?>
            </p>

            <div class="lms-certificate-meta">
                <div>
                    <span>Concluído em</span>
                    <strong><?= Html::encode($enrollment->getCompletedAtLabel() ?: '—') ?></strong>
                </div>
                <div>
                    <span>Código de autenticação</span>
                    <strong><code><?= Html::encode($enrollment->certificate_code ?: '—') ?></code></strong>
                </div>
            </div>

            <footer class="lms-certificate-footer">
                <div class="lms-certificate-signature">
                    <span class="lms-certificate-line"></span>
                    <strong><?= Html::encode($instructor !== null ? $instructor->displayName : 'Equipe de aprendizagem') ?></strong>
                    <span>Instrutor responsável</span>
                </div>
                <div class="lms-certificate-signature">
                    <span class="lms-certificate-line"></span>
                    <strong><?= Html::encode($siteName) ?></strong>
                    <span>Programa de capacitação</span>
                </div>
            </footer>
        </div>
    </article>

    <p class="lms-certificate-note">
        <i class="fa fa-info-circle"></i>
        Guarde o código <strong><?= Html::encode($enrollment->certificate_code) ?></strong> para validar a autenticidade deste certificado.
    </p>
</div>
