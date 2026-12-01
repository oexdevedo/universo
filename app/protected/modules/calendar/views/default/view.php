<?php

use humhub\helpers\Html;
use humhub\modules\calendar\models\Event;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $event Event */
/* @var $canEdit bool */
/* @var $created bool */
/* @var $updated bool */

$isAdmin = Yii::$app->user->identity !== null && Yii::$app->user->identity->isSystemAdmin();
$backUrl = Url::to(['/calendar/default/index', 'month' => $event->getStartDate()->format('Y-m')]);
$editUrl = Url::to(['/calendar/default/update', 'id' => $event->id]);
$deleteUrl = Url::to(['/calendar/default/delete', 'id' => $event->id]);
$start = $event->getStartDate();
?>
<div class="calendar-page calendar-single">
    <a class="calendar-back" href="<?= $backUrl ?>">
        <i class="fa fa-angle-left"></i> Voltar à agenda
    </a>

    <?php if (!empty($created)): ?>
        <div class="calendar-alert calendar-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Evento criado com sucesso.
        </div>
    <?php endif; ?>

    <?php if (!empty($updated)): ?>
        <div class="calendar-alert calendar-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Evento atualizado.
        </div>
    <?php endif; ?>

    <article class="calendar-single-card calendar-single-card--<?= Html::encode($event->conference_provider ?: $event->source) ?>">
        <header class="calendar-single-head">
            <div class="calendar-single-date" aria-hidden="true">
                <strong><?= $start->format('d') ?></strong>
                <span><?= Html::encode(mb_substr(Event::getMonthName((int)$start->format('n')), 0, 3)) ?></span>
            </div>

            <div class="calendar-single-heading">
                <div class="calendar-single-badges">
                    <span class="calendar-badge calendar-badge--source">
                        <i class="fa <?= Html::encode($event->getSourceIcon()) ?>"></i>
                        <?= Html::encode($event->getSourceLabel()) ?>
                    </span>

                    <?php if ($event->conference_provider): ?>
                        <span class="calendar-badge calendar-badge--<?= Html::encode($event->getProviderCssClass()) ?>">
                            <i class="fa <?= Html::encode($event->getProviderIcon()) ?>"></i>
                            <?= Html::encode($event->getProviderLabel()) ?>
                        </span>
                    <?php endif; ?>

                    <span class="calendar-badge calendar-badge--<?= $event->isPrivate() ? 'private' : 'public' ?>">
                        <i class="fa fa-<?= Html::encode($event->getVisibilityIcon()) ?>"></i>
                        <?= Html::encode($event->getVisibilityLabel()) ?>
                    </span>

                    <?php if ($event->isAllDay()): ?>
                        <span class="calendar-badge calendar-badge--allday">
                            <i class="fa fa-sun-o"></i> Dia inteiro
                        </span>
                    <?php endif; ?>
                </div>

                <h1><?= Html::encode($event->title) ?></h1>

                <p class="calendar-single-when">
                    <i class="fa fa-calendar-o"></i> <?= Html::encode($event->getDateRangeLabel()) ?>
                    <?php if (!$event->isAllDay()): ?>
                        <span aria-hidden="true">·</span>
                        <i class="fa fa-clock-o"></i> <?= Html::encode($event->getTimeLabel()) ?>
                    <?php endif; ?>
                </p>
            </div>
        </header>

        <div class="calendar-single-actions">
            <?php if ($event->hasConference()): ?>
                <a class="btn btn-primary calendar-join" href="<?= Html::encode($event->conference_url) ?>" target="_blank" rel="noopener noreferrer">
                    <i class="fa fa-video-camera"></i> Entrar na sala
                </a>
            <?php endif; ?>

            <a class="btn btn-light" href="<?= Html::encode($event->getGoogleCalendarUrl()) ?>" target="_blank" rel="noopener noreferrer">
                <i class="fa fa-google"></i> Adicionar ao Google Agenda
            </a>

            <?php if ($canEdit): ?>
                <a class="btn btn-light" href="<?= $editUrl ?>">
                    <i class="fa fa-pencil"></i> Editar
                </a>

                <form class="calendar-inline-form"
                      action="<?= $deleteUrl ?>"
                      method="post">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <button type="submit" class="btn btn-danger"
                            data-action-confirm="Excluir este evento? Esta ação não pode ser desfeita.">
                        <i class="fa fa-trash"></i> Excluir
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="calendar-single-body">
            <dl class="calendar-meta">
                <div class="calendar-meta-row">
                    <dt><i class="fa fa-calendar"></i> Data</dt>
                    <dd><?= Html::encode($event->getDateRangeLabel()) ?></dd>
                </div>

                <div class="calendar-meta-row">
                    <dt><i class="fa fa-clock-o"></i> Horário</dt>
                    <dd><?= Html::encode($event->getTimeLabel()) ?></dd>
                </div>

                <?php if (trim((string)$event->location) !== ''): ?>
                    <div class="calendar-meta-row">
                        <dt><i class="fa fa-map-marker"></i> Local</dt>
                        <dd><?= Html::encode($event->location) ?></dd>
                    </div>
                <?php endif; ?>

                <?php if ($event->conference_provider): ?>
                    <div class="calendar-meta-row">
                        <dt><i class="fa fa-video-camera"></i> Sala</dt>
                        <dd>
                            <?php if ($event->hasConference()): ?>
                                <?= Html::encode($event->getProviderLabel()) ?>
                            <?php else: ?>
                                <?= Html::encode($event->getProviderLabel()) ?> — link ainda não configurado.
                            <?php endif; ?>
                        </dd>
                    </div>
                <?php endif; ?>

                <div class="calendar-meta-row">
                    <dt><i class="fa fa-user"></i> Criado por</dt>
                    <dd>
                        <?= Html::encode($event->createdBy !== null ? $event->createdBy->displayName : $event->getSourceLabel()) ?>
                    </dd>
                </div>
            </dl>

            <?php if (trim((string)$event->description) !== ''): ?>
                <div class="calendar-description">
                    <h2>Sobre o evento</h2>
                    <p><?= nl2br(Html::encode($event->description)) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($event->hasConference() && $event->external_url === null): ?>
                <div class="calendar-single-note">
                    <i class="fa fa-link"></i>
                    Link da sala: <a href="<?= Html::encode($event->conference_url) ?>" target="_blank" rel="noopener noreferrer"><?= Html::encode($event->conference_url) ?></a>
                </div>
            <?php endif; ?>

            <?php if ($event->isImported()): ?>
                <div class="calendar-single-note calendar-single-note--muted">
                    <i class="fa fa-refresh"></i>
                    Evento importado de <?= Html::encode($event->getSourceLabel()) ?>. A edição acontece na agenda de origem; use “Sincronizar” nas conexões para atualizar.
                </div>
            <?php elseif ($event->conference_provider && !$event->hasConference() && $isAdmin): ?>
                <div class="calendar-single-note calendar-single-note--muted">
                    <i class="fa fa-plug"></i>
                    Este provedor ainda não tem um modelo de link salvo.
                    <a href="<?= Url::to(['/calendar/connections/index']) ?>">Configurar conexões</a>.
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>
