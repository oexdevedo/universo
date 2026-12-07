<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $courses Course[] */
/* @var $isAdmin bool */
/* @var $created bool */
/* @var $updated bool */
/* @var $deleted bool */

LmsAsset::register($this);

$published = 0;
$drafts = 0;
$enrolledTotal = 0;
$completedTotal = 0;

foreach ($courses as $course) {
    if ($course->isPublished()) {
        $published++;
    } else {
        $drafts++;
    }

    $enrolledTotal += $course->getEnrolledCount();
    $completedTotal += $course->getCompletedCount();
}
?>
<div class="lms-page lms-manage-page lms-studio-page">
    <div class="lms-studio-shell">
        <?= $this->render('@lms/views/default/_studio_topbar', [
            'activeTab' => 'manage',
            'resumeUrl' => null,
            'canManageAny' => true,
        ]) ?>

        <header class="lms-hero">
        <div class="lms-hero-copy">
            <span class="lms-eyebrow"><i class="fa fa-sliders"></i> Gestão de aprendizagem</span>
            <h1>Gerenciar cursos</h1>
            <p><?= $isAdmin
                ? 'Crie cursos, organize aulas e acompanhe a conclusão dos alunos.'
                : 'Gerencie os cursos sob sua responsabilidade, organize aulas e acompanhe seus alunos.' ?></p>
        </div>

        <div class="lms-hero-actions">
            <a class="lms-hero-link" href="<?= Url::to(['/lms/default/index']) ?>">
                <i class="fa fa-book"></i> Ver catálogo
            </a>
            <?php if ($isAdmin): ?>
                <a class="btn btn-primary" href="<?= Url::to(['/lms/manage/create']) ?>">
                    <i class="fa fa-plus"></i> Novo curso
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($created): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Curso criado. Agora adicione as aulas.
        </div>
    <?php endif; ?>

    <?php if ($updated): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Curso atualizado.
        </div>
    <?php endif; ?>

    <?php if ($deleted): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-trash-o"></i> Curso excluído com todas as aulas e matrículas.
        </div>
    <?php endif; ?>

    <section class="lms-stat-grid" aria-label="Resumo dos cursos gerenciados">
        <article class="lms-stat">
            <span class="lms-stat-icon"><i class="fa fa-book"></i></span>
            <div>
                <strong><?= count($courses) ?></strong>
                <span>cursos</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--green"><i class="fa fa-eye"></i></span>
            <div>
                <strong><?= $published ?></strong>
                <span>publicados</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--blue"><i class="fa fa-user-plus"></i></span>
            <div>
                <strong><?= $enrolledTotal ?></strong>
                <span>matrículas</span>
            </div>
        </article>
        <article class="lms-stat">
            <span class="lms-stat-icon lms-stat-icon--amber"><i class="fa fa-certificate"></i></span>
            <div>
                <strong><?= $completedTotal ?></strong>
                <span>conclusões</span>
            </div>
        </article>
    </section>

    <?php if ($drafts > 0): ?>
        <div class="lms-alert lms-alert--info">
            <i class="fa fa-eye-slash"></i>
            <?= $drafts ?> <?= $drafts === 1 ? 'curso está em rascunho' : 'cursos estão em rascunho' ?> e não aparecem no catálogo.
        </div>
    <?php endif; ?>

    <?php if (empty($courses)): ?>
        <div class="lms-empty">
            <span class="lms-empty-icon"><i class="fa fa-graduation-cap"></i></span>
            <h3>Nenhum curso <?= $isAdmin ? 'cadastrado' : 'atribuído a você' ?></h3>
            <p><?= $isAdmin
                ? 'Comece criando o primeiro curso e organize as aulas em seguida.'
                : 'Quando um administrador atribuir um curso a você, ele aparecerá aqui.' ?></p>
            <?php if ($isAdmin): ?>
                <a class="btn btn-primary" href="<?= Url::to(['/lms/manage/create']) ?>">
                    <i class="fa fa-plus"></i> Criar curso
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="lms-manage-list">
            <?php foreach ($courses as $course): ?>
                <?php
                $lessons = $course->getLessonCount();
                $enrolled = $course->getEnrolledCount();
                $completedCount = $course->getCompletedCount();
                $rate = $course->getCompletionRate();
                ?>
                <article class="lms-manage-row">
                    <span class="lms-manage-icon lms-tone--<?= Html::encode($course->category) ?>">
                        <i class="fa <?= Html::encode($course->getCategoryIcon()) ?>"></i>
                    </span>

                    <div class="lms-manage-main">
                        <div class="lms-manage-title">
                            <h3><?= Html::encode($course->title) ?></h3>
                            <span class="lms-badge <?= $course->isPublished() ? 'lms-badge--published' : 'lms-badge--draft' ?>">
                                <?= Html::encode($course->getStatusLabel()) ?>
                            </span>
                        </div>

                        <div class="lms-manage-meta">
                            <span><i class="fa fa-list-ul"></i> <?= $lessons ?> aulas</span>
                            <span><i class="fa fa-clock-o"></i> <?= Html::encode($course->getDurationLabel()) ?></span>
                            <span><i class="fa fa-user-o"></i> <?= Html::encode($course->instructor !== null ? $course->instructor->displayName : '—') ?></span>
                            <span><i class="fa fa-users"></i> <?= $enrolled ?> matriculados</span>
                            <span><i class="fa fa-check-circle"></i> <?= $completedCount ?> concluíram (<?= $rate ?>%)</span>
                        </div>

                        <div class="lms-progress lms-progress--slim" role="progressbar" aria-valuenow="<?= $rate ?>" aria-valuemin="0" aria-valuemax="100">
                            <span style="width: <?= $rate ?>%"></span>
                        </div>
                    </div>

                    <div class="lms-manage-actions">
                        <a class="btn btn-primary btn-sm" href="<?= Url::to(['/lms/manage/lessons', 'id' => $course->id]) ?>">
                            <i class="fa fa-list-ul"></i> Aulas
                        </a>
                        <a class="btn btn-light btn-sm" href="<?= Url::to(['/lms/manage/update', 'id' => $course->id]) ?>">
                            <i class="fa fa-pencil"></i> Editar
                        </a>
                        <a class="btn btn-light btn-sm" href="<?= Url::to(['/lms/manage/students', 'id' => $course->id]) ?>">
                            <i class="fa fa-users"></i> Alunos
                        </a>
                        <button type="button"
                                class="btn btn-light btn-sm"
                                data-lms-share-open="1"
                                data-course-id="<?= (int)$course->id ?>"
                                data-course-title="<?= Html::encode($course->title) ?>"
                                title="Compartilhar com Espaços ou Grupos">
                            <i class="fa fa-share-alt"></i> Compartilhar
                        </button>
                        <a class="lms-card-link" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>"><i class="fa fa-eye"></i> Ver</a>

                        <form method="post" action="<?= Url::to(['/lms/manage/delete', 'id' => $course->id]) ?>" class="lms-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <button type="submit" class="lms-icon-button" title="Excluir curso" aria-label="Excluir curso"
                                    data-action-confirm="Excluir o curso &quot;<?= Html::encode($course->title) ?>&quot;? Aulas, matrículas e certificados serão removidos.">
                                <i class="fa fa-trash-o"></i>
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>
</div>

<?= $this->render('_share_modal') ?>
