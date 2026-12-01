<?php

use humhub\helpers\Html;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Lesson;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $groups array<int, array<string, mixed>> */

$radius = 15;
$circumference = 2 * M_PI * $radius;
?>
<div class="lms-acc-stack" data-lms-accordion="1">
    <?php foreach ($groups as $gIdx => $group): ?>
        <?php
        $percent = max(0, min(100, (int)($group['percent'] ?? 0)));
        $isCompleted = !empty($group['isCompleted']);
        $isExpanded = !empty($group['isExpanded']);
        $isPending = !$isCompleted && !$isExpanded && $percent === 0;
        $dashOffset = $circumference * (1 - ($percent / 100));
        $items = $group['lessons'] ?? [];
        ?>
        <section class="lms-acc-card<?= $isExpanded ? ' is-open' : '' ?><?= $isCompleted ? ' is-done' : '' ?>" data-lms-acc-card="1">
            <button type="button"
                    class="lms-acc-head"
                    data-lms-acc-toggle="1"
                    aria-expanded="<?= $isExpanded ? 'true' : 'false' ?>">
                <span class="lms-acc-status">
                    <?php if ($isCompleted): ?>
                        <span class="lms-acc-badge lms-acc-badge--done" aria-label="Concluído">
                            <i class="fa fa-check"></i>
                        </span>
                    <?php elseif ($isPending): ?>
                        <span class="lms-acc-badge lms-acc-badge--pending" aria-label="Não iniciado">
                            <i class="fa fa-lock"></i>
                        </span>
                    <?php else: ?>
                        <span class="lms-acc-ring" aria-label="<?= $percent ?>% concluído">
                            <svg viewBox="0 0 38 38" width="38" height="38" aria-hidden="true">
                                <circle class="lms-acc-ring-track" cx="19" cy="19" r="<?= $radius ?>"></circle>
                                <circle class="lms-acc-ring-fill"
                                        cx="19"
                                        cy="19"
                                        r="<?= $radius ?>"
                                        stroke-dasharray="<?= number_format($circumference, 2, '.', '') ?>"
                                        stroke-dashoffset="<?= number_format($dashOffset, 2, '.', '') ?>"></circle>
                            </svg>
                            <span class="lms-acc-ring-text"><?= $percent ?>%</span>
                        </span>
                    <?php endif; ?>
                </span>

                <span class="lms-acc-title-wrap">
                    <strong class="lms-acc-title"><?= Html::encode($group['title']) ?></strong>
                    <?php if (!empty($group['subtitle'])): ?>
                        <small class="lms-acc-sub"><?= Html::encode($group['subtitle']) ?></small>
                    <?php endif; ?>
                </span>

                <span class="lms-acc-right">
                    <span class="lms-acc-duration"><?= Html::encode($group['durationLabel']) ?></span>
                    <i class="fa fa-angle-down lms-acc-chevron" aria-hidden="true"></i>
                </span>
            </button>

            <div class="lms-acc-body">
                <?php if (empty($items)): ?>
                    <div class="lms-acc-empty">Nenhuma aula neste módulo.</div>
                <?php else: ?>
                    <ol class="lms-acc-list">
                        <?php foreach ($items as $item): ?>
                            <?php
                            $isCurrent = !empty($item['isCurrent']);
                            $isDone = !empty($item['isDone']);
                            $iconClass = !empty($item['hasVideo'])
                                ? 'fa-play'
                                : (!empty($item['hasCheck']) ? 'fa-pencil' : 'fa-file-text-o');
                            ?>
                            <li class="lms-acc-item<?= $isCurrent ? ' is-current' : '' ?><?= $isDone ? ' is-done' : '' ?>">
                                <a class="lms-acc-lesson" href="<?= Html::encode($item['url']) ?>">
                                    <span class="lms-acc-lesson-icon">
                                        <i class="fa <?= $iconClass ?>" aria-hidden="true"></i>
                                        <?php if ($isDone && !$isCurrent): ?>
                                            <span class="lms-acc-lesson-check" title="Concluída"><i class="fa fa-check"></i></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="lms-acc-lesson-title"><?= Html::encode($item['title']) ?></span>
                                    <span class="lms-acc-lesson-dur"><?= Html::encode($item['durationLabel']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
