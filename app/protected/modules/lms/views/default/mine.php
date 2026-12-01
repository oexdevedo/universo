<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Enrollment;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $active Enrollment[] */
/* @var $completed Enrollment[] */
/* @var $recommended Course[] */

LmsAsset::register($this);

$total = count($active) + count($completed);
$resumeUrl = null;
if (!empty($active)) {
    $nextActive = $active[0]->getNextLesson();
    if ($nextActive !== null) {
        $resumeUrl = $nextActive->getUrl();
    }
}
?>
<div class="lms-page lms-mine-page lms-studio-page">
    <div class="lms-studio-shell">
        <?= $this->render('_studio_topbar', [
            'activeTab' => 'progress',
            'resumeUrl' => $resumeUrl,
            'canManageAny' => !empty($canManageAny),
        ]) ?>

        <header class="lms-hero">
        <div class="lms-hero-copy">
            <span class="lms-eyebrow"><i class="fa fa-bookmark-o"></i> Minha aprendizagem</span>
            <h1>Meus cursos</h1>
            <p>Acompanhe o que está em andamento, reveja cursos concluídos e baixe seus certificados.</p>
        </div>

        <div class="lms-hero-actions">
            <a class="btn btn-primary" href="<?= Url::to(['/lms/default/index']) ?>">
                <i class="fa fa-search"></i> Explorar catálogo
            </a>
        </div>
    </header>

    <section class="lms-stat-grid" aria-label="Resumo dos meus cursos">
        <article class="lms-stat">
            <span class="lms-stat-icon"><i class="fa fa-book"></i></span>
            <div>
                <strong><?= $total ?></strong>
                <span>cursos iniciados</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--blue"><i class="fa fa-play-circle"></i></span>
            <div>
                <strong><?= count($active) ?></strong>
                <span>em andamento</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--green"><i class="fa fa-check-circle"></i></span>
            <div>
                <strong><?= count($completed) ?></strong>
                <span>concluídos</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--amber"><i class="fa fa-certificate"></i></span>
            <div>
                <strong><?= count($completed) ?></strong>
                <span>certificados</span>
            </div>
        </article>
    </section>

    <section class="lms-section">
        <div class="lms-section-head">
            <div>
                <h2>Em andamento</h2>
                <p>Continue de onde parou — seu progresso está salvo.</p>
            </div>
        </div>

        <?php if (empty($active)): ?>
            <div class="lms-empty lms-empty--compact">
                <span class="lms-empty-icon"><i class="fa fa-play-circle"></i></span>
                <h3>Nenhum curso em andamento</h3>
                <p>Escolha um curso no catálogo para começar a aprender.</p>
                <a class="btn btn-primary" href="<?= Url::to(['/lms/default/index']) ?>">Ver catálogo</a>
            </div>
        <?php else: ?>
            <div class="lms-mine-grid">
                <?php foreach ($active as $enrollment): ?>
                    <?php
                    $course = $enrollment->course;
                    $next = $enrollment->getNextLesson();
                    $progress = $enrollment->getProgressPercent();
                    ?>
                    <article class="lms-mine-card">
                        <span class="lms-continue-icon lms-tone--<?= Html::encode($course->category) ?>">
                            <i class="fa <?= Html::encode($course->getCategoryIcon()) ?>"></i>
                        </span>
                        <div class="lms-mine-body">
                            <span class="lms-continue-category"><?= Html::encode($course->getCategoryLabel()) ?> · <?= Html::encode($course->getLevelLabel()) ?></span>
                            <h3><?= Html::encode($course->title) ?></h3>
                            <p><?= $next !== null ? 'Próxima: ' . Html::encode($next->title) : 'Continue pelo curso' ?></p>

                            <div class="lms-progress" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                                <span style="width: <?= $progress ?>%"></span>
                            </div>
                            <span class="lms-progress-label"><?= $progress ?>% · <?= $enrollment->getCompletedCount() ?>/<?= $enrollment->getTotalLessons() ?> aulas</span>
                        </div>
                        <div class="lms-mine-actions">
                            <?php if ($next !== null): ?>
                                <a class="btn btn-primary btn-sm" href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $next->id]) ?>">
                                    Continuar
                                </a>
                            <?php endif; ?>
                            <a class="lms-card-link" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">Detalhes</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="lms-section">
        <div class="lms-section-head">
            <div>
                <h2>Concluídos</h2>
                <p>Cursos finalizados e certificados disponíveis.</p>
            </div>
        </div>

        <?php if (empty($completed)): ?>
            <div class="lms-empty lms-empty--compact">
                <span class="lms-empty-icon"><i class="fa fa-trophy"></i></span>
                <h3>Seus certificados aparecem aqui</h3>
                <p>Conclua todas as aulas de um curso para emitir o certificado.</p>
            </div>
        <?php else: ?>
            <div class="lms-mine-grid">
                <?php foreach ($completed as $enrollment): ?>
                    <?php $course = $enrollment->course; ?>
                    <article class="lms-mine-card lms-mine-card--done">
                        <span class="lms-continue-icon lms-tone--done">
                            <i class="fa fa-trophy"></i>
                        </span>
                        <div class="lms-mine-body">
                            <span class="lms-continue-category"><?= Html::encode($course->getCategoryLabel()) ?> · <?= Html::encode($course->getLevelLabel()) ?></span>
                            <h3><?= Html::encode($course->title) ?></h3>
                            <p>Concluído em <?= Html::encode($enrollment->getCompletedAtLabel() ?: '—') ?></p>
                            <span class="lms-cert-code"><i class="fa fa-certificate"></i> <?= Html::encode($enrollment->certificate_code ?: '—') ?></span>
                        </div>
                        <div class="lms-mine-actions">
                            <a class="btn btn-primary btn-sm" href="<?= Url::to(['/lms/default/certificate', 'id' => $course->id]) ?>">
                                Certificado
                            </a>
                            <a class="lms-card-link" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">Revisar</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if (!empty($recommended)): ?>
        <section class="lms-section">
            <div class="lms-section-head">
                <div>
                    <h2>Próximos passos</h2>
                    <p>Cursos que combinam com o seu momento e ainda não estão na sua lista.</p>
                </div>
                <a class="lms-section-link" href="<?= Url::to(['/lms/default/index']) ?>">Ver catálogo <i class="fa fa-angle-right"></i></a>
            </div>

            <div class="lms-course-grid">
                <?php foreach ($recommended as $course): ?>
                    <article class="lms-course-card">
                        <div class="lms-course-thumb lms-tone--<?= Html::encode($course->category) ?>">
                            <span class="lms-course-category">
                                <i class="fa <?= Html::encode($course->getCategoryIcon()) ?>"></i>
                                <?= Html::encode($course->getCategoryLabel()) ?>
                            </span>
                            <span class="lms-course-level"><?= Html::encode($course->getLevelLabel()) ?></span>
                        </div>
                        <div class="lms-course-body">
                            <h3><?= Html::encode($course->title) ?></h3>
                            <p><?= Html::encode($course->summary) ?></p>
                            <div class="lms-course-meta">
                                <span><i class="fa fa-list-ul"></i> <?= $course->getLessonCount() ?> aulas</span>
                                <span><i class="fa fa-clock-o"></i> <?= Html::encode($course->getDurationLabel()) ?></span>
                            </div>
                        </div>
                        <footer class="lms-course-footer">
                            <a class="btn btn-primary" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">Ver curso</a>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    </div>
</div>
