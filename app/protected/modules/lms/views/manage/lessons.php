<?php

use humhub\helpers\Html;
use humhub\modules\lms\assets\LmsAsset;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Lesson;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $lessons Lesson[] */
/* @var $completedCounts array<int, int> */
/* @var $created bool */
/* @var $updated bool */
/* @var $deleted bool */
/* @var $moved bool */

LmsAsset::register($this);
?>
<div class="lms-page lms-manage-page">
    <a class="lms-back" href="<?= Url::to(['/lms/manage/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar à gestão
    </a>

    <?php if ($created): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Aula criada com sucesso.
        </div>
    <?php endif; ?>

    <?php if ($updated): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Aula atualizada.
        </div>
    <?php endif; ?>

    <?php if ($deleted): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-trash-o"></i> Aula excluída.
        </div>
    <?php endif; ?>

    <?php if ($moved): ?>
        <div class="lms-alert lms-alert--success" role="status">
            <i class="fa fa-arrows-v"></i> Ordem das aulas atualizada.
        </div>
    <?php endif; ?>

    <header class="lms-hero lms-hero--course lms-tone--<?= Html::encode($course->category) ?>">
        <div class="lms-hero-copy">
            <span class="lms-eyebrow"><i class="fa <?= Html::encode($course->getCategoryIcon()) ?>"></i> <?= Html::encode($course->getCategoryLabel()) ?></span>
            <h1><?= Html::encode($course->title) ?></h1>
            <p><?= count($lessons) ?> aulas · <?= Html::encode($course->getDurationLabel()) ?> · <?= $course->getEnrolledCount() ?> alunos matriculados</p>
        </div>

        <div class="lms-hero-actions">
            <a class="lms-hero-link" href="<?= Url::to(['/lms/default/view', 'id' => $course->id]) ?>">
                <i class="fa fa-eye"></i> Ver curso
            </a>
            <a class="lms-hero-link" href="<?= Url::to(['/lms/manage/students', 'id' => $course->id]) ?>">
                <i class="fa fa-users"></i> Alunos
            </a>
            <a class="btn btn-primary" href="<?= Url::to(['/lms/manage/lesson-create', 'id' => $course->id]) ?>">
                <i class="fa fa-plus"></i> Nova aula
            </a>
        </div>
    </header>

    <div class="lms-lessons-toolbar">
        <div>
            <h2>Aulas do curso</h2>
            <p>Use as setas para reordenar. A numeração define a sequência do aluno.</p>
        </div>
        <a class="lms-section-link" href="<?= Url::to(['/lms/manage/update', 'id' => $course->id]) ?>">
            <i class="fa fa-pencil"></i> Editar dados do curso
        </a>
    </div>

    <?php if (empty($lessons)): ?>
        <div class="lms-empty">
            <span class="lms-empty-icon"><i class="fa fa-list-ul"></i></span>
            <h3>Nenhuma aula cadastrada</h3>
            <p>Adicione a primeira aula para que o curso tenha conteúdo para os alunos.</p>
            <a class="btn btn-primary" href="<?= Url::to(['/lms/manage/lesson-create', 'id' => $course->id]) ?>">
                <i class="fa fa-plus"></i> Criar primeira aula
            </a>
        </div>
    <?php else: ?>
        <ol class="lms-manage-lessons">
            <?php foreach ($lessons as $index => $lesson): ?>
                <?php $completions = (int)($completedCounts[(int)$lesson->id] ?? 0); ?>
                <li class="lms-manage-lesson">
                    <span class="lms-manage-lesson-number"><?= $index + 1 ?></span>

                    <div class="lms-manage-lesson-main">
                        <div class="lms-manage-title">
                            <h3><?= Html::encode($lesson->title) ?></h3>
                            <?php if ($lesson->hasVideo()): ?>
                                <span class="lms-badge lms-badge--video"><i class="fa fa-play-circle"></i> Vídeo</span>
                            <?php endif; ?>
                            <?php if ($lesson->hasCheck()): ?>
                                <span class="lms-badge lms-badge--quiz"><i class="fa fa-question-circle"></i> Verificação</span>
                            <?php endif; ?>
                        </div>
                        <div class="lms-manage-meta">
                            <span><i class="fa fa-clock-o"></i> <?= Html::encode($lesson->getDurationLabel()) ?></span>
                            <span><i class="fa fa-check-circle"></i> <?= $completions ?> conclusões</span>
                            <?php if (trim((string)$lesson->summary) !== ''): ?>
                                <span><?= Html::encode($lesson->summary) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="lms-manage-lesson-actions">
                        <form method="post" action="<?= Url::to(['/lms/manage/lesson-move', 'lessonId' => $lesson->id]) ?>" class="lms-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" class="lms-icon-button" title="Mover para cima" aria-label="Mover para cima"<?= $index === 0 ? ' disabled' : '' ?>>
                                <i class="fa fa-arrow-up"></i>
                            </button>
                        </form>

                        <form method="post" action="<?= Url::to(['/lms/manage/lesson-move', 'lessonId' => $lesson->id]) ?>" class="lms-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" class="lms-icon-button" title="Mover para baixo" aria-label="Mover para baixo"<?= $index === count($lessons) - 1 ? ' disabled' : '' ?>>
                                <i class="fa fa-arrow-down"></i>
                            </button>
                        </form>

                        <a class="btn btn-light btn-sm" href="<?= Url::to(['/lms/manage/lesson-update', 'lessonId' => $lesson->id]) ?>">
                            <i class="fa fa-pencil"></i> Editar
                        </a>

                        <form method="post" action="<?= Url::to(['/lms/manage/lesson-delete', 'lessonId' => $lesson->id]) ?>" class="lms-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <button type="submit" class="lms-icon-button lms-icon-button--danger" title="Excluir aula" aria-label="Excluir aula"
                                    data-action-confirm="Excluir a aula &quot;<?= Html::encode($lesson->title) ?>&quot;? O progresso dos alunos nesta aula será removido.">
                                <i class="fa fa-trash-o"></i>
                            </button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</div>
