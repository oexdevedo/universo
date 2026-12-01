<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\lms\models\Lesson;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $courses Course[] */
/* @var $trackCourses Course[] */
/* @var $enrollmentMap array<int, Enrollment> */
/* @var $completedByCourse array<int, int[]> */
/* @var $featuredCourse Course|null */
/* @var $featuredLesson Lesson|null */
/* @var $activeEnrollments Enrollment[] */
/* @var $completedEnrollments Enrollment[] */
/* @var $stats array<string, int> */
/* @var $q string */
/* @var $category string */
/* @var $level string */
/* @var $canManageAny bool */

LmsAsset::register($this);

$user = Yii::$app->user->identity;
$baseRoute = ['/lms/default/index'];

$filterUrl = static function (array $params) use ($baseRoute): string {
    return Url::to(array_merge($baseRoute, $params));
};

$resumeUrl = $featuredLesson !== null ? $featuredLesson->getUrl() : null;
$featuredSpec = $featuredLesson !== null ? $featuredLesson->getVideoSpec() : null;
$featuredEnrollment = $featuredCourse !== null ? ($enrollmentMap[(int)$featuredCourse->id] ?? null) : null;
$featuredProgress = $featuredEnrollment !== null ? $featuredEnrollment->getProgressPercent() : 0;

// Build right-hand Studio accordion playlist for the top featured dashboard
$homePlaylistGroups = [];
$stackCourses = !empty($trackCourses) ? $trackCourses : array_slice($courses, 0, 5);
foreach ($stackCourses as $idx => $tc) {
    $tcId = (int)$tc->id;
    $tcLessons = $tc->lessons;
    $tcEnr = $enrollmentMap[$tcId] ?? null;
    $tcCompletedIds = $completedByCourse[$tcId] ?? [];
    $isFeatured = $featuredCourse !== null ? ($tcId === (int)$featuredCourse->id) : ($idx === 0);

    $mapped = [];
    $doneCount = 0;
    foreach ($tcLessons as $tl) {
        $isDone = in_array((int)$tl->id, $tcCompletedIds, true);
        if ($isDone) {
            $doneCount++;
        }
        $mapped[] = [
            'id' => (int)$tl->id,
            'title' => $tl->title,
            'durationLabel' => $tl->getDurationLabel(),
            'url' => Url::to(['/lms/default/lesson', 'id' => $tcId, 'lessonId' => $tl->id]),
            'isDone' => $isDone,
            'isCurrent' => $featuredLesson !== null && (int)$tl->id === (int)$featuredLesson->id,
            'hasVideo' => $tl->hasVideo(),
            'hasCheck' => $tl->hasCheck(),
        ];
    }

    $tcTotal = count($tcLessons);
    $tcPct = $tcEnr !== null
        ? $tcEnr->getProgressPercent()
        : ($tcTotal > 0 ? (int)round(($doneCount / $tcTotal) * 100) : 0);
    $tcDone = ($tcEnr !== null && $tcEnr->isCompleted()) || ($tcTotal > 0 && $doneCount >= $tcTotal);

    $homePlaylistGroups[] = [
        'title' => $tc->title,
        'subtitle' => $tc->getCategoryLabel() . ' · ' . $doneCount . '/' . $tcTotal . ' aulas',
        'durationLabel' => $tc->getDurationLabel(),
        'percent' => $tcPct,
        'isCompleted' => $tcDone,
        'isExpanded' => $isFeatured,
        'lessons' => $mapped,
    ];
}
?>

<div class="lms-page lms-studio-page">
    <div class="lms-studio-shell">
        <?= $this->render('_studio_topbar', [
            'activeTab' => 'catalog',
            'resumeUrl' => $resumeUrl,
            'canManageAny' => $canManageAny,
        ]) ?>

        <?php if ($featuredCourse !== null && $featuredLesson !== null && $q === '' && $category === '' && $level === ''): ?>
            <!-- Featured Studio Showcase Split (mirrors the lesson player studio aesthetic) -->
            <div class="lms-studio-heading-row">
                <div class="lms-studio-heading-copy">
                    <div class="lms-studio-kicker">
                        <span><i class="fa fa-graduation-cap"></i> Universidade interna</span>
                        <span>·</span>
                        <span><?= Html::encode($featuredCourse->getCategoryLabel()) ?></span>
                    </div>
                    <h1><?= $featuredEnrollment !== null ? 'Continue assistindo à aula' : 'Assista à primeira aula' ?></h1>
                </div>

                <?php if ($canManageAny): ?>
                    <a class="btn btn-primary lms-studio-cta-dark" href="<?= Url::to(['/lms/manage/create']) ?>">
                        <i class="fa fa-plus"></i> Novo curso
                    </a>
                <?php endif; ?>
            </div>

            <div class="lms-studio-home-grid">
                <div class="lms-studio-stage">
                    <section class="lms-studio-spotlight">
                        <?php if ($featuredSpec !== null && $featuredSpec['type'] === 'html5'): ?>
                            <div class="lms-video-frame lms-studio-video-frame">
                                <video class="lms-video-player" controls playsinline preload="metadata" controlsList="nodownload"
                                       <?= !empty($featuredLesson->video_poster) ? 'poster="' . Html::encode($featuredLesson->video_poster) . '"' : '' ?>>
                                    <source src="<?= Html::encode($featuredSpec['src']) ?>"<?= !empty($featuredSpec['mime']) ? ' type="' . Html::encode($featuredSpec['mime']) . '"' : '' ?>>
                                </video>
                            </div>
                        <?php elseif ($featuredSpec !== null): ?>
                            <div class="lms-video-frame lms-studio-video-frame">
                                <iframe class="lms-video-iframe"
                                        src="<?= Html::encode($featuredSpec['src']) ?>"
                                        title="<?= Html::encode($featuredLesson->title) ?>"
                                        loading="lazy"
                                        referrerpolicy="strict-origin-when-cross-origin"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                                        allowfullscreen></iframe>
                            </div>
                        <?php else: ?>
                            <a class="lms-studio-poster-stage lms-tone--<?= Html::encode($featuredCourse->category) ?>"
                               href="<?= Html::encode($featuredLesson->getUrl()) ?>">
                                <span class="lms-studio-poster-badge">
                                    <i class="fa <?= Html::encode($featuredCourse->getCategoryIcon()) ?>"></i>
                                    <?= Html::encode($featuredCourse->title) ?>
                                </span>
                                <span class="lms-studio-play-big"><i class="fa fa-play"></i></span>
                                <div class="lms-studio-poster-caption">
                                    <strong><?= Html::encode($featuredLesson->title) ?></strong>
                                    <span><?= Html::encode($featuredLesson->summary ?: $featuredCourse->summary) ?></span>
                                </div>
                            </a>
                        <?php endif; ?>
                    </section>

                    <!-- Compact Activity & Stats Card below Spotlight -->
                    <section class="lms-studio-activity-card lms-studio-activity-card--home">
                        <div class="lms-studio-home-lesson-row">
                            <div class="lms-studio-activity-title">
                                <span class="lms-studio-step-num"><i class="fa fa-play"></i></span>
                                <div>
                                    <h2><?= Html::encode($featuredLesson->title) ?></h2>
                                    <p class="lms-studio-home-sub">
                                        <?= Html::encode($featuredCourse->title) ?> · <?= Html::encode($featuredLesson->getDurationLabel()) ?>
                                        <?php if ($featuredProgress > 0): ?>
                                            · <?= $featuredProgress ?>% concluído
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>

                            <a class="btn btn-primary lms-studio-cta-dark" href="<?= Html::encode($featuredLesson->getUrl()) ?>">
                                <?= $featuredEnrollment !== null ? 'Continuar aula' : 'Abrir aula' ?> <i class="fa fa-arrow-right"></i>
                            </a>
                        </div>

                        <div class="lms-studio-mini-stats" aria-label="Resumo da aprendizagem">
                            <div class="lms-studio-mini-stat">
                                <strong><?= (int)$stats['published'] ?></strong>
                                <span>cursos no catálogo</span>
                            </div>
                            <div class="lms-studio-mini-stat">
                                <strong><?= (int)$stats['active'] ?></strong>
                                <span>em andamento</span>
                            </div>
                            <div class="lms-studio-mini-stat">
                                <strong><?= (int)$stats['completed'] ?></strong>
                                <span>concluídos</span>
                            </div>
                            <div class="lms-studio-mini-stat">
                                <strong><?= (int)$stats['certificates'] ?></strong>
                                <span>certificados</span>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="lms-studio-playlist" aria-label="Trilha de cursos">
                    <?= $this->render('_studio_playlist', [
                        'groups' => $homePlaylistGroups,
                    ]) ?>
                </aside>
            </div>
        <?php endif; ?>

        <!-- Full Searchable Course Catalog -->
        <section class="lms-section lms-section--catalog lms-studio-catalog" id="lms-catalog">
            <div class="lms-section-head">
                <div>
                    <h2>Catálogo de cursos</h2>
                    <p>Escolha por habilidade e nível para se capacitar no que importa agora.</p>
                </div>
                <span class="lms-result-count"><?= count($courses) ?> <?= count($courses) === 1 ? 'curso' : 'cursos' ?></span>
            </div>

            <div class="lms-filters">
                <form class="lms-search" method="get" action="<?= Url::to($baseRoute) ?>">
                    <i class="fa fa-search"></i>
                    <input type="search" name="q" value="<?= Html::encode($q) ?>" placeholder="Buscar curso, tema ou habilidade" aria-label="Buscar cursos">
                    <?php if ($category !== ''): ?>
                        <input type="hidden" name="category" value="<?= Html::encode($category) ?>">
                    <?php endif; ?>
                    <select name="level" aria-label="Filtrar por nível">
                        <option value="">Todos os níveis</option>
                        <?php foreach (Course::LEVELS as $levelId => $levelLabel): ?>
                            <option value="<?= Html::encode($levelId) ?>"<?= $level === $levelId ? ' selected' : '' ?>>
                                <?= Html::encode($levelLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary lms-studio-cta-dark">Filtrar</button>
                </form>

                <div class="lms-filter-chips" aria-label="Filtrar por categoria">
                    <a class="lms-chip<?= $category === '' ? ' is-active' : '' ?>"
                       href="<?= $filterUrl(['q' => $q ?: null, 'level' => $level ?: null]) ?>">
                        Todas
                    </a>
                    <?php foreach (Course::CATEGORIES as $categoryId => $categoryLabel): ?>
                        <a class="lms-chip<?= $category === $categoryId ? ' is-active' : '' ?>"
                           href="<?= $filterUrl(['q' => $q ?: null, 'category' => $categoryId, 'level' => $level ?: null]) ?>">
                            <i class="fa <?= Html::encode(Course::CATEGORY_ICONS[$categoryId] ?? 'fa-book') ?>"></i>
                            <?= Html::encode($categoryLabel) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($courses)): ?>
                <div class="lms-empty">
                    <span class="lms-empty-icon"><i class="fa fa-search"></i></span>
                    <h3>Nenhum curso encontrado</h3>
                    <p>Tente outra busca ou remova os filtros para ver o catálogo completo.</p>
                    <a class="btn btn-primary" href="<?= Url::to($baseRoute) ?>">Limpar filtros</a>
                    <?php if ($user->isSystemAdmin()): ?>
                        <a class="lms-empty-secondary" href="<?= Url::to(['/lms/manage/create']) ?>">
                            <i class="fa fa-plus"></i> Criar um curso
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="lms-course-grid">
                    <?php foreach ($courses as $course): ?>
                        <?php
                        $enrollment = $enrollmentMap[(int)$course->id] ?? null;
                        $progress = $enrollment !== null ? $enrollment->getProgressPercent() : 0;
                        $isCompleted = $enrollment !== null && $enrollment->isCompleted();
                        $courseVideoCount = $course->getVideoLessonCount();
                        ?>
                        <article class="lms-course-card">
                            <div class="lms-course-thumb lms-tone--<?= Html::encode($course->category) ?>">
                                <span class="lms-course-category">
                                    <i class="fa <?= Html::encode($course->getCategoryIcon()) ?>"></i>
                                    <?= Html::encode($course->getCategoryLabel()) ?>
                                </span>
                                <span class="lms-course-level">
                                    <i class="fa <?= Html::encode($course->getLevelIcon()) ?>"></i>
                                    <?= Html::encode($course->getLevelLabel()) ?>
                                </span>
                                <?php if (!$course->isPublished()): ?>
                                    <span class="lms-course-draft">Rascunho</span>
                                <?php elseif ($isCompleted): ?>
                                    <span class="lms-course-done"><i class="fa fa-check"></i> Concluído</span>
                                <?php endif; ?>
                            </div>

                            <div class="lms-course-body">
                                <h3><?= Html::encode($course->title) ?></h3>
                                <p><?= Html::encode($course->summary ?: 'Curso de ' . mb_strtolower($course->getCategoryLabel()) . ' para aprimorar suas habilidades.') ?></p>

                                <div class="lms-course-meta">
                                    <span><i class="fa fa-list-ul"></i> <?= $course->getLessonCount() ?> aulas</span>
                                    <?php if ($courseVideoCount > 0): ?>
                                        <span><i class="fa fa-play-circle"></i> <?= $courseVideoCount ?> <?= $courseVideoCount === 1 ? 'vídeo' : 'vídeos' ?></span>
                                    <?php endif; ?>
                                    <span><i class="fa fa-clock-o"></i> <?= Html::encode($course->getDurationLabel()) ?></span>
                                    <span><i class="fa fa-user-o"></i> <?= Html::encode($course->instructor !== null ? $course->instructor->displayName : 'Equipe') ?></span>
                                </div>

                                <?php if ($enrollment !== null): ?>
                                    <div class="lms-course-progress">
                                        <div class="lms-progress" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                                            <span style="width: <?= $progress ?>%"></span>
                                        </div>
                                        <span><?= $progress ?>% concluído</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <footer class="lms-course-footer">
                                <?php if ($isCompleted): ?>
                                    <a class="btn btn-primary lms-studio-cta-dark" href="<?= Url::to(['/lms/default/certificate', 'id' => $course->id]) ?>">
                                        <i class="fa fa-certificate"></i> Certificado
                                    </a>
                                    <a class="lms-card-link" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">Revisar</a>
                                <?php elseif ($enrollment !== null): ?>
                                    <?php $next = $enrollment->getNextLesson(); ?>
                                    <a class="btn btn-primary lms-studio-cta-dark" href="<?= $next !== null ? Url::to(['/lms/default/lesson', 'id' => $course->id, 'lessonId' => $next->id]) : Url::to(['/lms/default/view', 'id' => $course->id]) ?>">
                                        Continuar curso
                                    </a>
                                <?php else: ?>
                                    <a class="btn btn-primary lms-studio-cta-dark" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">
                                        Ver curso
                                    </a>
                                <?php endif; ?>

                                <?php if ($course->canManage($user)): ?>
                                    <a class="lms-card-manage" href="<?= Url::to(['/lms/manage/lessons', 'id' => $course->id]) ?>" title="Gerenciar aulas" aria-label="Gerenciar aulas">
                                        <i class="fa fa-sliders"></i>
                                    </a>
                                <?php endif; ?>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
