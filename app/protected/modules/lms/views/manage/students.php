<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $enrollments Enrollment[] */

LmsAsset::register($this);

$completedCount = 0;
$progressSum = 0;

foreach ($enrollments as $enrollment) {
    if ($enrollment->isCompleted()) {
        $completedCount++;
    }

    $progressSum += $enrollment->getProgressPercent();
}

$rate = count($enrollments) > 0 ? (int)round(($completedCount / count($enrollments)) * 100) : 0;
$average = count($enrollments) > 0 ? (int)round($progressSum / count($enrollments)) : 0;
?>
<div class="lms-page lms-manage-page">
    <a class="lms-back" href="<?= Url::to(['/lms/manage/lessons', 'id' => $course->id]) ?>">
        <i class="fa fa-angle-left"></i> <?= Html::encode($course->title) ?>
    </a>

    <header class="lms-hero lms-hero--course lms-tone--<?= Html::encode($course->category) ?>">
        <div class="lms-hero-copy">
            <span class="lms-eyebrow"><i class="fa fa-users"></i> Alunos do curso</span>
            <h1><?= Html::encode($course->title) ?></h1>
            <p>Acompanhe matrículas, progresso e certificados emitidos.</p>
        </div>

        <div class="lms-hero-actions">
            <a class="lms-hero-link" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">
                <i class="fa fa-eye"></i> Ver curso
            </a>
            <a class="btn btn-primary" href="<?= Url::to(['/lms/manage/lessons', 'id' => $course->id]) ?>">
                <i class="fa fa-list-ul"></i> Aulas
            </a>
        </div>
    </header>

    <section class="lms-stat-grid" aria-label="Resumo dos alunos">
        <article class="lms-stat">
            <span class="lms-stat-icon"><i class="fa fa-users"></i></span>
            <div>
                <strong><?= count($enrollments) ?></strong>
                <span>matriculados</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--green"><i class="fa fa-check-circle"></i></span>
            <div>
                <strong><?= $completedCount ?></strong>
                <span>concluíram</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--blue"><i class="fa fa-percent"></i></span>
            <div>
                <strong><?= $rate ?>%</strong>
                <span>taxa de conclusão</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--amber"><i class="fa fa-line-chart"></i></span>
            <div>
                <strong><?= $average ?>%</strong>
                <span>progresso médio</span>
            </div>
        </article>
    </section>

    <?php if (empty($enrollments)): ?>
        <div class="lms-empty">
            <span class="lms-empty-icon"><i class="fa fa-user-plus"></i></span>
            <h3>Nenhum aluno matriculado</h3>
            <p>As matrículas são criadas quando o aluno abre a primeira aula ou clica em "Começar curso".</p>
            <a class="btn btn-primary" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">Ver página do curso</a>
        </div>
    <?php else: ?>
        <div class="lms-table-card">
            <table class="lms-table">
                <thead>
                    <tr>
                        <th>Aluno</th>
                        <th>Situação</th>
                        <th>Progresso</th>
                        <th>Matrícula</th>
                        <th>Conclusão</th>
                        <th>Certificado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $enrollment): ?>
                        <?php
                        $student = $enrollment->user;
                        $progress = $enrollment->getProgressPercent();
                        ?>
                        <tr>
                            <td>
                                <div class="lms-table-user">
                                    <?php if ($student !== null): ?>
                                        <?= UserImage::widget(['user' => $student, 'width' => 34]) ?>
                                        <span>
                                            <strong><?= Html::encode($student->displayName) ?></strong>
                                            <small><?= Html::encode($student->username) ?></small>
                                        </span>
                                    <?php else: ?>
                                        <span><strong>Aluno removido</strong></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="lms-badge <?= $enrollment->isCompleted() ? 'lms-badge--done' : 'lms-badge--progress' ?>">
                                    <?= Html::encode($enrollment->getStatusLabel()) ?>
                                </span>
                            </td>
                            <td>
                                <div class="lms-table-progress">
                                    <div class="lms-progress lms-progress--slim" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                                        <span style="width: <?= $progress ?>%"></span>
                                    </div>
                                    <span><?= $progress ?>% · <?= $enrollment->getCompletedCount() ?>/<?= $enrollment->getTotalLessons() ?></span>
                                </div>
                            </td>
                            <td><?= Html::encode($enrollment->getEnrolledAtLabel()) ?></td>
                            <td><?= Html::encode($enrollment->getCompletedAtLabel() ?: '—') ?></td>
                            <td>
                                <?php if ($enrollment->certificate_code): ?>
                                    <code class="lms-cert-code"><?= Html::encode($enrollment->certificate_code) ?></code>
                                <?php else: ?>
                                    <span class="lms-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
