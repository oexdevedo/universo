<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\lms\models\Lesson;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $lesson Lesson */
/* @var $lessons Lesson[] */
/* @var $trackCourses Course[] */
/* @var $trackEnrollmentMap array<int, Enrollment> */
/* @var $completedByCourse array<int, int[]> */
/* @var $enrollment Enrollment */
/* @var $completedIds int[] */
/* @var $alreadyCompleted bool */
/* @var $previousLesson Lesson|null */
/* @var $nextLesson Lesson|null */
/* @var $canManage bool */
/* @var $canManageAny bool */
/* @var $wrong bool */
/* @var $justDone bool */
/* @var $justEnrolled bool */

LmsAsset::register($this);

$progress = $enrollment->getProgressPercent();
$completedCount = count($completedIds);
$totalLessons = count($lessons);
$videoSpec = $lesson->getVideoSpec();
$hasTextContent = trim((string)$lesson->content) !== '';
$position = 1;

foreach ($lessons as $index => $item) {
    if ((int)$item->id === (int)$lesson->id) {
        $position = $index + 1;
        break;
    }
}

// Build Studio Accordion Groups:
// If the current course defines >= 2 distinct module_title values, group by modules;
// otherwise render the user's course track as stacked accordion modules (with current course expanded).
$distinctModules = [];
foreach ($lessons as $item) {
    $mName = trim((string)($item->module_title ?? ''));
    if ($mName !== '') {
        $distinctModules[$mName] = true;
    }
}

$playlistGroups = [];

if (count($distinctModules) >= 2) {
    $grouped = [];
    foreach ($lessons as $item) {
        $key = trim((string)($item->module_title ?? '')) ?: 'Aulas do curso';
        $grouped[$key][] = $item;
    }

    foreach ($grouped as $moduleTitle => $modLessons) {
        $modMinutes = 0;
        $modDone = 0;
        $containsCurrent = false;
        $mappedLessons = [];

        foreach ($modLessons as $ml) {
            $modMinutes += (int)$ml->duration_minutes;
            $isDone = in_array((int)$ml->id, $completedIds, true);
            if ($isDone) {
                $modDone++;
            }
            $isCurr = (int)$ml->id === (int)$lesson->id;
            if ($isCurr) {
                $containsCurrent = true;
            }
            $mappedLessons[] = [
                'id' => (int)$ml->id,
                'title' => $ml->title,
                'durationLabel' => $ml->getDurationLabel(),
                'url' => Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $ml->id]),
                'isDone' => $isDone,
                'isCurrent' => $isCurr,
                'hasVideo' => $ml->hasVideo(),
                'hasCheck' => $ml->hasCheck(),
            ];
        }

        $modTotal = count($modLessons);
        $modPct = $modTotal > 0 ? (int)round(($modDone / $modTotal) * 100) : 0;

        $playlistGroups[] = [
            'title' => $moduleTitle,
            'subtitle' => $modDone . '/' . $modTotal . ' aulas',
            'durationLabel' => Course::formatMinutes($modMinutes),
            'percent' => $modPct,
            'isCompleted' => $modTotal > 0 && $modDone >= $modTotal,
            'isExpanded' => $containsCurrent,
            'lessons' => $mappedLessons,
        ];
    }
} else {
    $coursesForStack = !empty($trackCourses) ? $trackCourses : [$course];

    foreach ($coursesForStack as $tc) {
        $tcId = (int)$tc->id;
        $isCurrentCourse = $tcId === (int)$course->id;
        $tcLessons = $isCurrentCourse ? $lessons : $tc->lessons;
        $tcCompletedIds = $completedByCourse[$tcId] ?? [];
        $tcEnr = $trackEnrollmentMap[$tcId] ?? null;

        $mappedLessons = [];
        $doneInCourse = 0;
        foreach ($tcLessons as $tl) {
            $isDone = in_array((int)$tl->id, $tcCompletedIds, true);
            if ($isDone) {
                $doneInCourse++;
            }
            $mappedLessons[] = [
                'id' => (int)$tl->id,
                'title' => $tl->title,
                'durationLabel' => $tl->getDurationLabel(),
                'url' => Url::to(['/lms/default/lesson', 'id' => $tcId, 'lessonId' => $tl->id]),
                'isDone' => $isDone,
                'isCurrent' => $isCurrentCourse && (int)$tl->id === (int)$lesson->id,
                'hasVideo' => $tl->hasVideo(),
                'hasCheck' => $tl->hasCheck(),
            ];
        }

        $tcTotal = count($tcLessons);
        $tcPct = $tcEnr !== null
            ? $tcEnr->getProgressPercent()
            : ($tcTotal > 0 ? (int)round(($doneInCourse / $tcTotal) * 100) : 0);
        $tcIsCompleted = ($tcEnr !== null && $tcEnr->isCompleted()) || ($tcTotal > 0 && $doneInCourse >= $tcTotal);

        $playlistGroups[] = [
            'title' => $tc->title,
            'subtitle' => $tc->getCategoryLabel() . ' · ' . $doneInCourse . '/' . $tcTotal . ' aulas',
            'durationLabel' => $tc->getDurationLabel(),
            'percent' => $tcPct,
            'isCompleted' => $tcIsCompleted,
            'isExpanded' => $isCurrentCourse,
            'lessons' => $mappedLessons,
        ];
    }
}
?>

<div class="lms-page lms-studio-page">
    <div class="lms-studio-shell">
        <?= $this->render('_studio_topbar', [
            'activeTab' => 'lesson',
            'resumeUrl' => $lesson->getUrl(),
            'canManageAny' => !empty($canManageAny) || $canManage,
        ]) ?>

        <?php if ($justEnrolled): ?>
            <div class="lms-alert lms-alert--success" role="status">
                <i class="fa fa-check-circle"></i> Matrícula criada automaticamente. Você já pode começar esta aula.
            </div>
        <?php endif; ?>

        <?php if ($justDone): ?>
            <div class="lms-alert lms-alert--success" role="status">
                <i class="fa fa-check-circle"></i> Aula concluída. Continue para a próxima.
            </div>
        <?php endif; ?>

        <?php if ($wrong): ?>
            <div class="lms-alert lms-alert--warning" role="status">
                <i class="fa fa-exclamation-triangle"></i> Resposta incorreta. Revise o conteúdo e tente novamente para concluir a aula.
            </div>
        <?php endif; ?>

        <div class="lms-studio-heading-row">
            <div class="lms-studio-heading-copy">
                <div class="lms-studio-kicker">
                    <a href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">
                        <i class="fa fa-angle-left"></i> <?= Html::encode($course->title) ?>
                    </a>
                    <span>·</span>
                    <span>Aula <?= $position ?> de <?= $totalLessons ?></span>
                    <?php if ($videoSpec !== null): ?>
                        <span class="lms-badge lms-badge--video"><i class="fa fa-play-circle"></i> Vídeo</span>
                    <?php endif; ?>
                    <?php if ($lesson->hasLiveLink()): ?>
                        <span class="lms-badge lms-badge--live"><i class="fa fa-podcast"></i> Ao vivo</span>
                    <?php endif; ?>
                    <?php if ($alreadyCompleted): ?>
                        <span class="lms-badge lms-badge--done"><i class="fa fa-check"></i> Concluída</span>
                    <?php endif; ?>
                </div>
                <h1><?= Html::encode($lesson->title) ?></h1>
            </div>

            <div class="lms-studio-progress-pill">
                <div class="lms-progress" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                    <span style="width: <?= $progress ?>%"></span>
                </div>
                <span><strong><?= $progress ?>%</strong> · <?= $completedCount ?>/<?= $totalLessons ?> aulas</span>
            </div>
        </div>

        <div class="lms-studio-body">
            <!-- Slim Floating Vertical Tool Dock (Desktop) -->
            <aside class="lms-studio-dock" aria-label="Atalhos da aula">
                <div class="lms-studio-dock-group">
                    <a class="lms-studio-dock-btn is-active" href="#lms-stage-video" title="Aula / Vídeo" aria-label="Aula">
                        <i class="fa <?= $videoSpec !== null ? 'fa-video-camera' : 'fa-play-circle' ?>"></i>
                    </a>
                    <?php if ($hasTextContent): ?>
                        <a class="lms-studio-dock-btn" href="#lms-stage-material" title="Material de apoio" aria-label="Material de apoio">
                            <i class="fa fa-file-text-o"></i>
                        </a>
                    <?php endif; ?>
                    <a class="lms-studio-dock-btn" href="#lms-stage-activity" title="<?= $lesson->hasCheck() ? 'Verificação' : 'Concluir aula' ?>" aria-label="Atividade">
                        <i class="fa <?= $lesson->hasCheck() ? 'fa-question-circle' : 'fa-check-circle' ?>"></i>
                    </a>
                    <a class="lms-studio-dock-btn" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>" title="Visão geral do curso" aria-label="Visão geral do curso">
                        <i class="fa fa-th-list"></i>
                    </a>
                    <?php if ($enrollment->isCompleted()): ?>
                        <a class="lms-studio-dock-btn" href="<?= Url::to(['/lms/default/certificate', 'id' => $course->id]) ?>" title="Ver certificado" aria-label="Certificado">
                            <i class="fa fa-certificate"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($canManage): ?>
                        <a class="lms-studio-dock-btn" href="<?= Url::to(['/lms/manage/lesson-update', 'lessonId' => $lesson->id]) ?>" title="Editar esta aula" aria-label="Editar aula">
                            <i class="fa fa-cog"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </aside>

            <!-- Center Column: Video Cinema Stage + Activity / Material Card -->
            <main class="lms-studio-stage">
                <?php if ($videoSpec !== null): ?>
                    <section class="lms-studio-video-card" id="lms-stage-video" aria-label="Player de vídeo da aula">
                        <div class="lms-video-frame lms-studio-video-frame">
                            <?php if ($videoSpec['type'] === 'html5'): ?>
                                <video
                                    class="lms-video-player"
                                    controls
                                    playsinline
                                    preload="metadata"
                                    controlsList="nodownload"
                                    <?= !empty($lesson->video_poster) ? 'poster="' . Html::encode($lesson->video_poster) . '"' : '' ?>
                                >
                                    <source src="<?= Html::encode($videoSpec['src']) ?>"<?= !empty($videoSpec['mime']) ? ' type="' . Html::encode($videoSpec['mime']) . '"' : '' ?>>
                                    Seu navegador não suporta a reprodução de vídeo HTML5.
                                </video>
                            <?php else: ?>
                                <iframe
                                    class="lms-video-iframe"
                                    src="<?= Html::encode($videoSpec['src']) ?>"
                                    title="<?= Html::encode($lesson->title) ?>"
                                    loading="lazy"
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                                    allowfullscreen
                                ></iframe>
                            <?php endif; ?>
                        </div>

                        <div class="lms-studio-video-bar">
                            <span class="lms-video-source">
                                <i class="fa <?= Html::encode($videoSpec['providerIcon']) ?>"></i>
                                <?= Html::encode($videoSpec['providerLabel']) ?>
                                <span>·</span>
                                <i class="fa fa-clock-o"></i> <?= Html::encode($lesson->getDurationLabel()) ?>
                            </span>
                            <div class="lms-studio-video-links">
                                <?php if ($videoSpec['type'] === 'iframe'): ?>
                                    <a class="lms-video-external" href="<?= Html::encode($videoSpec['originalUrl']) ?>" target="_blank" rel="noopener noreferrer">
                                        Abrir em nova aba <i class="fa fa-external-link"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($canManage): ?>
                                    <a class="lms-studio-edit-chip" href="<?= Url::to(['/lms/manage/lesson-update', 'lessonId' => $lesson->id]) ?>">
                                        <i class="fa fa-pencil"></i> Editar vídeo
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>
                <?php else: ?>
                    <section class="lms-studio-cover lms-tone--<?= Html::encode($course->category) ?>" id="lms-stage-video">
                        <div class="lms-studio-cover-inner">
                            <span class="lms-studio-cover-icon">
                                <i class="fa <?= Html::encode($course->getCategoryIcon()) ?>"></i>
                            </span>
                            <div class="lms-studio-cover-copy">
                                <span class="lms-studio-cover-tag">
                                    <?= Html::encode($course->getCategoryLabel()) ?> · <?= Html::encode($lesson->getDurationLabel()) ?>
                                </span>
                                <h2><?= Html::encode($lesson->title) ?></h2>
                                <?php if (trim((string)$lesson->summary) !== ''): ?>
                                    <p><?= Html::encode($lesson->summary) ?></p>
                                <?php endif; ?>
                            </div>
                            <?php if ($canManage): ?>
                                <div class="lms-studio-cover-actions">
                                    <a class="btn btn-primary btn-sm lms-studio-add-video-btn" href="<?= Url::to(['/lms/manage/lesson-update', 'lessonId' => $lesson->id]) ?>">
                                        <i class="fa fa-video-camera"></i> Adicionar vídeo
                                    </a>
                                    <?php if (!$lesson->hasLiveLink()): ?>
                                        <a class="btn btn-default btn-sm lms-studio-add-live-btn" href="<?= Url::to(['/lms/manage/lesson-update', 'lessonId' => $lesson->id, '#' => 'lms-live-section']) ?>">
                                            <i class="fa fa-podcast"></i> Link ao vivo
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($lesson->hasLiveLink()): ?>
                    <section class="lms-live-card" id="lms-stage-live" aria-label="Aula ao vivo">
                        <div class="lms-live-card-left">
                            <span class="lms-live-pill">
                                <span class="lms-live-dot" aria-hidden="true"></span> AO VIVO · <?= Html::encode($lesson->getLivePlatformLabel()) ?>
                            </span>
                            <h3>Transmissão / Sala ao vivo desta aula</h3>
                            <?php if ($lesson->getLiveScheduledLabel() !== null): ?>
                                <p class="lms-live-schedule">
                                    <i class="fa fa-calendar"></i> Agendada para <strong><?= Html::encode($lesson->getLiveScheduledLabel()) ?></strong>
                                </p>
                            <?php else: ?>
                                <p class="lms-live-schedule">
                                    <i class="fa fa-link"></i> Acesse diretamente pelo botão ao lado para participar em tempo real.
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="lms-live-card-actions">
                            <a class="btn btn-primary lms-live-join-btn"
                               href="<?= Html::encode($lesson->live_url) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               data-pjax-prevent>
                                <i class="fa fa-external-link"></i> Entrar na Aula ao Vivo
                            </a>
                            <?php if ($canManage): ?>
                                <a class="btn btn-default btn-sm lms-live-edit-btn"
                                   href="<?= Url::to(['/lms/manage/lesson-update', 'lessonId' => $lesson->id, '#' => 'lms-live-section']) ?>">
                                    <i class="fa fa-pencil"></i> Editar link
                                </a>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Activity, Material & Knowledge Check Card -->
                <section class="lms-studio-activity-card" id="lms-stage-activity">
                    <header class="lms-studio-activity-head">
                        <div class="lms-studio-activity-title">
                            <span class="lms-studio-step-num"><?= $position ?></span>
                            <h2>
                                <?php if ($lesson->hasCheck() && !$alreadyCompleted): ?>
                                    <?= Html::encode($lesson->check_question) ?>
                                <?php elseif ($videoSpec !== null): ?>
                                    <?= $hasTextContent ? 'Material de apoio e conclusão' : 'Conclusão da aula' ?>
                                <?php else: ?>
                                    Conteúdo da aula
                                <?php endif; ?>
                            </h2>
                        </div>

                        <div class="lms-studio-step-arrows" aria-label="Navegação rápida entre aulas">
                            <?php if ($previousLesson !== null): ?>
                                <a class="lms-studio-arrow-btn"
                                   href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $previousLesson->id]) ?>"
                                   title="Aula anterior: <?= Html::encode($previousLesson->title) ?>"
                                   aria-label="Aula anterior">
                                    <i class="fa fa-angle-left"></i>
                                </a>
                            <?php else: ?>
                                <span class="lms-studio-arrow-btn is-disabled" aria-disabled="true"><i class="fa fa-angle-left"></i></span>
                            <?php endif; ?>

                            <?php if ($nextLesson !== null): ?>
                                <a class="lms-studio-arrow-btn"
                                   href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $nextLesson->id]) ?>"
                                   title="Próxima aula: <?= Html::encode($nextLesson->title) ?>"
                                   aria-label="Próxima aula">
                                    <i class="fa fa-angle-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="lms-studio-arrow-btn is-disabled" aria-disabled="true"><i class="fa fa-angle-right"></i></span>
                            <?php endif; ?>
                        </div>
                    </header>

                    <?php if (trim((string)$lesson->summary) !== '' && $videoSpec !== null): ?>
                        <p class="lms-studio-summary"><?= Html::encode($lesson->summary) ?></p>
                    <?php endif; ?>

                    <?php if ($hasTextContent): ?>
                        <div class="lms-studio-prose" id="lms-stage-material">
                            <?= nl2br(Html::encode($lesson->content)) ?>
                        </div>
                    <?php elseif ($videoSpec === null): ?>
                        <p class="lms-muted">O conteúdo desta aula será disponibilizado em breve.</p>
                    <?php endif; ?>

                    <?php if ($alreadyCompleted): ?>
                        <footer class="lms-studio-done-bar">
                            <div class="lms-lesson-done">
                                <span class="lms-lesson-done-icon"><i class="fa fa-check"></i></span>
                                <div>
                                    <strong>Aula concluída</strong>
                                    <span>Seu progresso foi salvo. Siga para a próxima etapa!</span>
                                </div>
                            </div>
                            <?php if ($nextLesson !== null): ?>
                                <a class="btn btn-primary lms-studio-cta-dark" href="<?= Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $nextLesson->id]) ?>">
                                    Próxima aula <i class="fa fa-arrow-right"></i>
                                </a>
                            <?php elseif ($enrollment->isCompleted()): ?>
                                <a class="btn btn-primary lms-studio-cta-dark" href="<?= Url::to(['/lms/default/certificate', 'id' => $course->id]) ?>">
                                    <i class="fa fa-certificate"></i> Ver certificado
                                </a>
                            <?php endif; ?>
                        </footer>
                    <?php elseif ($lesson->hasCheck()): ?>
                        <?php $options = $lesson->getCheckOptions(); ?>
                        <form class="lms-quiz lms-studio-quiz" method="post" action="<?= Url::to(['/lms/default/complete', 'id' => $course->id, 'lessonId' => $lesson->id]) ?>">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                            <?php if ($hasTextContent): ?>
                                <div class="lms-studio-quiz-question">
                                    <span class="lms-quiz-kicker"><i class="fa fa-question-circle"></i> Verificação de conhecimento</span>
                                    <strong><?= Html::encode($lesson->check_question) ?></strong>
                                </div>
                            <?php endif; ?>

                            <div class="lms-studio-quiz-pills">
                                <?php foreach ($options as $index => $option): ?>
                                    <?php $value = $index + 1; ?>
                                    <label class="lms-studio-quiz-pill">
                                        <input type="radio" name="answer" value="<?= $value ?>" required>
                                        <span class="lms-studio-quiz-letter"><?= chr(64 + $value) ?></span>
                                        <span class="lms-studio-quiz-text"><?= Html::encode($option) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <div class="lms-quiz-actions">
                                <button type="submit" class="btn btn-primary lms-studio-cta-dark">
                                    <i class="fa fa-check"></i> Responder e concluir
                                </button>
                                <span class="lms-quiz-hint">Escolha a alternativa correta para liberar a conclusão.</span>
                            </div>
                        </form>
                    <?php else: ?>
                        <form class="lms-studio-complete-bar" method="post" action="<?= Url::to(['/lms/default/complete', 'id' => $course->id, 'lessonId' => $lesson->id]) ?>">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <button type="submit" class="btn btn-primary lms-studio-cta-dark">
                                <i class="fa fa-check"></i> Concluir aula
                            </button>
                            <span class="lms-quiz-hint">Marque a aula como concluída para avançar no curso.</span>
                        </form>
                    <?php endif; ?>
                </section>
            </main>

            <!-- Right Column: Stacked Accordion Modules / Course Playlist -->
            <aside class="lms-studio-playlist" aria-label="Módulos e aulas">
                <?= $this->render('_studio_playlist', [
                    'groups' => $playlistGroups,
                ]) ?>

                <?php if ($canManage): ?>
                    <div class="lms-studio-manage-strip">
                        <a href="<?= Url::to(['/lms/manage/lesson-update', 'lessonId' => $lesson->id]) ?>">
                            <i class="fa fa-pencil"></i> Editar aula
                        </a>
                        <a href="<?= Url::to(['/lms/manage/lessons', 'id' => $course->id]) ?>">
                            <i class="fa fa-list-ul"></i> Gerenciar aulas
                        </a>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</div>
