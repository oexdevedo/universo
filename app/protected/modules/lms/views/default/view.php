<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\lms\models\Lesson;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $lessons Lesson[] */
/* @var $enrollment Enrollment|null */
/* @var $completedIds int[] */
/* @var $nextLesson Lesson|null */
/* @var $canManage bool */
/* @var $enrolled bool */
/* @var $lessonDone bool */
/* @var $notCompleted bool */

LmsAsset::register($this);

$user = Yii::$app->user->identity;
$progress = $enrollment !== null ? $enrollment->getProgressPercent() : 0;
$isCompleted = $enrollment !== null && $enrollment->isCompleted();
$instructor = $course->instructor;
$manageBase = ['/lms/manage/lessons', 'id' => $course->id];
$videoLessonCount = 0;
foreach ($lessons as $lItem) {
    if ($lItem->hasVideo()) {
        $videoLessonCount++;
    }
}
?>
<div class="lms-page lms-course-page lms-studio-page">
    <div class="lms-studio-shell">
        <?= $this->render('_studio_topbar', [
            'activeTab' => 'lesson',
            'resumeUrl' => $nextLesson !== null ? $nextLesson->getUrl() : null,
            'canManageAny' => $canManage || ($user !== null && $user->isSystemAdmin()),
        ]) ?>

        <a class="lms-back" href="<?= Url::to(['/lms/default/index']) ?>">
            <i class="fa fa-angle-left"></i> Voltar aos cursos
        </a>

    <?php if ($enrolled): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Matrícula realizada. Bom estudo!
        </div>
    <?php endif; ?>

    <?php if ($lessonDone): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Aula concluída e progresso atualizado.
        </div>
    <?php endif; ?>

    <?php if ($notCompleted): ?>
        <div class="lms-alert lms-alert--info" role="status">
            <i class="fa fa-info-circle"></i> Conclua todas as aulas para liberar o certificado.
        </div>
    <?php endif; ?>

    <?php if (!$course->isPublished()): ?>
        <div class="lms-alert lms-alert--warning" role="status">
            <i class="fa fa-eye-slash"></i> Este curso está em rascunho e só é visível para quem pode gerenciá-lo.
        </div>
    <?php endif; ?>

    <header class="lms-course-hero lms-tone--<?= Html::encode($course->category) ?>">
        <div class="lms-course-hero-main">
            <div class="lms-course-hero-badges">
                <span class="lms-badge lms-badge--category">
                    <i class="fa <?= Html::encode($course->getCategoryIcon()) ?>"></i>
                    <?= Html::encode($course->getCategoryLabel()) ?>
                </span>
                <span class="lms-badge">
                    <i class="fa <?= Html::encode($course->getLevelIcon()) ?>"></i>
                    <?= Html::encode($course->getLevelLabel()) ?>
                </span>
                <?php if ($isCompleted): ?>
                    <span class="lms-badge lms-badge--done"><i class="fa fa-check"></i> Concluído</span>
                <?php elseif ($enrollment !== null): ?>
                    <span class="lms-badge lms-badge--progress"><?= $progress ?>% concluído</span>
                <?php endif; ?>
            </div>

            <h1><?= Html::encode($course->title) ?></h1>
            <p><?= Html::encode($course->summary ?: 'Curso de ' . mb_strtolower($course->getCategoryLabel()) . ' para se capacitar com aulas curtas e objetivas.') ?></p>

            <div class="lms-course-hero-meta">
                <span><i class="fa fa-list-ul"></i> <?= count($lessons) ?> aulas</span>
                <?php if ($videoLessonCount > 0): ?>
                    <span><i class="fa fa-play-circle"></i> <?= $videoLessonCount ?> <?= $videoLessonCount === 1 ? 'vídeo' : 'vídeos' ?></span>
                <?php endif; ?>
                <span><i class="fa fa-clock-o"></i> <?= Html::encode($course->getDurationLabel()) ?></span>
                <span><i class="fa fa-users"></i> <?= $course->getEnrolledCount() ?> matriculados</span>
                <?php if ($instructor !== null): ?>
                    <span class="lms-hero-instructor">
                        <?= UserImage::widget(['user' => $instructor, 'width' => 24]) ?>
                        <?= Html::encode($instructor->displayName) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="lms-course-hero-actions">
                <?php if ($isCompleted): ?>
                    <a class="btn btn-primary" href="<?= Url::to(['/lms/default/certificate', 'id' => $course->id]) ?>">
                        <i class="fa fa-certificate"></i> Ver certificado
                    </a>
                    <?php if ($nextLesson !== null): ?>
                        <a class="btn btn-light" href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $nextLesson->id]) ?>">
                            Revisar aulas
                        </a>
                    <?php endif; ?>
                <?php elseif ($enrollment !== null): ?>
                    <?php if ($nextLesson !== null): ?>
                        <a class="btn btn-primary" href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $nextLesson->id]) ?>">
                            <i class="fa fa-play"></i> Continuar curso
                        </a>
                    <?php endif; ?>
                <?php elseif (!empty($lessons)): ?>
                    <form method="post" action="<?= Url::to(['/lms/default/enroll', 'id' => $course->id]) ?>" class="lms-inline-form">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-graduation-cap"></i> Começar curso
                        </button>
                    </form>
                <?php else: ?>
                    <span class="lms-badge lms-badge--muted">Aulas em preparação</span>
                <?php endif; ?>

                <button type="button"
                        class="btn btn-light"
                        data-lms-share-open="1"
                        data-course-id="<?= (int)$course->id ?>"
                        data-course-title="<?= Html::encode($course->title) ?>"
                        title="Compartilhar curso em um Espaço ou Grupo">
                    <i class="fa fa-share-alt"></i> Compartilhar
                </button>

                <?php if ($canManage): ?>
                    <span class="lms-manage-actions">
                        <a class="lms-manage-link" href="<?= Url::to(['/lms/manage/update', 'id' => $course->id]) ?>">
                            <i class="fa fa-pencil"></i> Editar curso
                        </a>
                        <a class="lms-manage-link" href="<?= Url::to($manageBase) ?>">
                            <i class="fa fa-list-ul"></i> Gerenciar aulas
                        </a>
                        <a class="lms-manage-link" href="<?= Url::to(['/lms/manage/students', 'id' => $course->id]) ?>">
                            <i class="fa fa-users"></i> Alunos
                        </a>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($enrollment !== null && !$isCompleted): ?>
            <div class="lms-course-hero-progress">
                <strong><?= $progress ?>%</strong>
                <span><?= $enrollment->getCompletedCount() ?> de <?= $enrollment->getTotalLessons() ?> aulas</span>
            </div>
        <?php elseif ($isCompleted): ?>
            <div class="lms-course-hero-progress lms-course-hero-progress--done">
                <strong><i class="fa fa-trophy"></i></strong>
                <span>Curso concluído</span>
            </div>
        <?php endif; ?>
    </header>

    <div class="lms-course-layout">
        <main class="lms-course-main">
            <section class="lms-panel lms-panel--lessons">
                <header class="lms-panel-head">
                    <div>
                        <h2>Conteúdo do curso</h2>
                        <p>Avance aula por aula. Aulas com verificação pedem uma resposta correta para concluir.</p>
                    </div>
                    <span class="lms-panel-count"><?= count($completedIds) ?>/<?= count($lessons) ?></span>
                </header>

                <?php if (empty($lessons)): ?>
                    <div class="lms-empty lms-empty--compact">
                        <span class="lms-empty-icon"><i class="fa fa-list-ul"></i></span>
                        <h3>Nenhuma aula publicada</h3>
                        <p><?= $canManage ? 'Adicione a primeira aula para liberar o curso.' : 'O instrutor está preparando o conteúdo.' ?></p>
                        <?php if ($canManage): ?>
                            <a class="btn btn-primary" href="<?= Url::to(['/lms/manage/lesson-create', 'id' => $course->id]) ?>">
                                <i class="fa fa-plus"></i> Adicionar aula
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <ol class="lms-lesson-list">
                        <?php foreach ($lessons as $index => $lesson): ?>
                            <?php
                            $isDone = in_array((int)$lesson->id, $completedIds, true);
                            $isNext = $nextLesson !== null && (int)$lesson->id === (int)$nextLesson->id && !$isDone;
                            ?>
                            <li class="lms-lesson-item<?= $isDone ? ' is-done' : '' ?><?= $isNext ? ' is-next' : '' ?>">
                                <span class="lms-lesson-number">
                                    <?php if ($isDone): ?>
                                        <i class="fa fa-check"></i>
                                    <?php else: ?>
                                        <?= $index + 1 ?>
                                    <?php endif; ?>
                                </span>
                                <div class="lms-lesson-copy">
                                    <h3><?= Html::encode($lesson->title) ?></h3>
                                    <?php if (trim((string)$lesson->summary) !== ''): ?>
                                        <p><?= Html::encode($lesson->summary) ?></p>
                                    <?php endif; ?>
                                    <span class="lms-lesson-meta">
                                        <i class="fa fa-clock-o"></i> <?= Html::encode($lesson->getDurationLabel()) ?>
                                        <?php if ($lesson->hasVideo()): ?>
                                            · <span class="lms-lesson-video-tag"><i class="fa fa-play-circle"></i> Vídeo</span>
                                        <?php endif; ?>
                                        <?php if ($lesson->hasCheck()): ?>
                                            · <i class="fa fa-question-circle"></i> Verificação
                                        <?php endif; ?>
                                        <?php if ($isDone): ?>
                                            · <span class="lms-lesson-done-label">Concluída</span>
                                        <?php elseif ($isNext): ?>
                                            · <span class="lms-lesson-next-label">Próxima</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <a class="lms-lesson-open" href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $lesson->id]) ?>">
                                    <?= $isDone ? 'Revisar' : 'Abrir' ?> <i class="fa fa-angle-right"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>

            <?php if (trim((string)$course->description) !== ''): ?>
                <section class="lms-panel">
                    <header class="lms-panel-head">
                        <div>
                            <h2>Sobre o curso</h2>
                        </div>
                    </header>
                    <div class="lms-prose"><?= nl2br(Html::encode($course->description)) ?></div>
                </section>
            <?php endif; ?>
        </main>

        <aside class="lms-course-side">
            <section class="lms-side-card">
                <h2>Seu progresso</h2>

                <?php if ($enrollment !== null): ?>
                    <div class="lms-progress lms-progress--lg" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                        <span style="width: <?= $progress ?>%"></span>
                    </div>
                    <p class="lms-side-progress-label">
                        <strong><?= $progress ?>%</strong> · <?= $enrollment->getCompletedCount() ?> de <?= $enrollment->getTotalLessons() ?> aulas
                    </p>
                    <dl class="lms-side-list">
                        <div>
                            <dt>Matrícula</dt>
                            <dd><?= Html::encode($enrollment->getEnrolledAtLabel()) ?></dd>
                        </div>
                        <div>
                            <dt>Situação</dt>
                            <dd><?= Html::encode($enrollment->getStatusLabel()) ?></dd>
                        </div>
                        <?php if ($isCompleted && $enrollment->completed_at): ?>
                            <div>
                                <dt>Concluído em</dt>
                                <dd><?= Html::encode($enrollment->getCompletedAtLabel()) ?></dd>
                            </div>
                            <div>
                                <dt>Certificado</dt>
                                <dd><code><?= Html::encode($enrollment->certificate_code) ?></code></dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                <?php else: ?>
                    <p class="lms-side-hint">Você ainda não se matriculou. Ao abrir a primeira aula, sua matrícula é criada automaticamente.</p>
                <?php endif; ?>
            </section>

            <?php if ($instructor !== null): ?>
                <section class="lms-side-card lms-side-card--instructor">
                    <h2>Instrutor</h2>
                    <div class="lms-instructor">
                        <?= UserImage::widget(['user' => $instructor, 'width' => 46]) ?>
                        <div>
                            <strong><?= Html::encode($instructor->displayName) ?></strong>
                            <span>Responsável pelo curso</span>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="lms-side-card lms-side-card--hint">
                <h2>Como funciona</h2>
                <ul class="lms-hint-list">
                    <li><i class="fa fa-check"></i> Estude no seu ritmo e retome quando quiser.</li>
                    <li><i class="fa fa-check"></i> Aulas com verificação exigem a resposta correta.</li>
                    <li><i class="fa fa-check"></i> Ao concluir 100%, o certificado é emitido.</li>
                </ul>
            </section>
        </aside>
    </div>
    </div>
</div>

<?= $this->render('@lms/views/manage/_share_modal') ?>
