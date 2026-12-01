<?php

use humhub\helpers\Html;
use humhub\modules\calendar\models\Connection;
use humhub\modules\calendar\models\Event;
use humhub\modules\calendar\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $view string */
/* @var $anchorDate DateTimeImmutable */
/* @var $anchorKey string */
/* @var $todayKey string */
/* @var $navLabel string */
/* @var $prevDate string */
/* @var $nextDate string */
/* @var $isCurrentPeriod bool */
/* @var $days array<int, array<string, mixed>> */
/* @var $weekStrip array<int, array<string, mixed>> */
/* @var $hours int[] */
/* @var $byDay array<string, Event[]> */
/* @var $allDayByDay array<string, Event[]> */
/* @var $hourlyByDay array<string, array<int, Event[]>> */
/* @var $monthDate DateTimeImmutable */
/* @var $monthKey string */
/* @var $currentMonthKey string */
/* @var $prevMonth string */
/* @var $nextMonth string */
/* @var $scope string */
/* @var $scopes array<string, string> */
/* @var $scopeCounts array<string, int> */
/* @var $upcoming Event[] */
/* @var $connections array<string, Connection> */
/* @var $customConnections Connection[] */
/* @var $created bool */
/* @var $updated bool */
/* @var $deleted bool */

$isAdmin = Yii::$app->user->identity !== null && Yii::$app->user->identity->isSystemAdmin();
$weekdays = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];

$calUrl = static function (array $params = []) use ($view, $scope, $anchorKey): string {
    $merged = array_merge([
        '/calendar/default/index',
        'view' => $view,
        'scope' => $scope,
        'date' => $anchorKey,
    ], $params);
    return Url::to($merged);
};

$createUrl = static function (?string $date = null, ?int $hour = null): string {
    $params = ['/calendar/default/create'];
    if ($date !== null) {
        $params['date'] = $date;
    }
    if ($hour !== null) {
        $params['hour'] = $hour;
    }
    return Url::to($params);
};

$prevTitle = $view === 'day' ? 'Dia anterior' : ($view === 'week' ? 'Semana anterior' : 'Mês anterior');
$nextTitle = $view === 'day' ? 'Próximo dia' : ($view === 'week' ? 'Próxima semana' : 'Próximo mês');
?>
<div class="calendar-page">
    <header class="calendar-hero">
        <div class="calendar-hero-copy">
            <span class="calendar-eyebrow"><i class="fa fa-calendar-o"></i> Agenda</span>
            <h1>Calendário da equipe</h1>
            <p>Organize reuniões, acompanhe agendas externas e entre na sala de vídeo em um clique.</p>
        </div>

        <div class="calendar-hero-actions">
            <a class="btn btn-primary calendar-hero-cta" href="<?= $createUrl($view === 'day' ? $anchorKey : null) ?>">
                <i class="fa fa-plus"></i> Novo evento
            </a>

            <?php if ($isAdmin): ?>
                <a class="calendar-hero-ghost" href="<?= Url::to(['/calendar/connections/index']) ?>">
                    <i class="fa fa-plug"></i> Conexões
                </a>
            <?php endif; ?>
        </div>
    </header>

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

    <?php if (!empty($deleted)): ?>
        <div class="calendar-alert calendar-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Evento excluído.
        </div>
    <?php endif; ?>

    <div class="calendar-toolbar">
        <nav class="calendar-filters" aria-label="Filtrar eventos">
            <?php foreach ($scopes as $scopeId => $scopeLabel): ?>
                <a class="calendar-filter<?= $scope === $scopeId ? ' is-active' : '' ?>"
                   href="<?= $calUrl(['scope' => $scopeId]) ?>">
                    <?= Html::encode($scopeLabel) ?>
                    <span class="calendar-filter-count"><?= (int)($scopeCounts[$scopeId] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="calendar-toolbar-right">
            <!-- Segmented View Switcher: Diária | Semanal | Mensal -->
            <div class="calendar-viewswitch" role="tablist" aria-label="Modo de visualização do calendário">
                <a class="calendar-viewswitch-btn<?= $view === 'day' ? ' is-active' : '' ?>"
                   href="<?= $calUrl(['view' => 'day', 'date' => $anchorKey]) ?>"
                   role="tab"
                   aria-selected="<?= $view === 'day' ? 'true' : 'false' ?>">
                    <i class="fa fa-sun-o" aria-hidden="true"></i> Diária
                </a>
                <a class="calendar-viewswitch-btn<?= $view === 'week' ? ' is-active' : '' ?>"
                   href="<?= $calUrl(['view' => 'week', 'date' => $anchorKey]) ?>"
                   role="tab"
                   aria-selected="<?= $view === 'week' ? 'true' : 'false' ?>">
                    <i class="fa fa-columns" aria-hidden="true"></i> Semanal
                </a>
                <a class="calendar-viewswitch-btn<?= $view === 'month' ? ' is-active' : '' ?>"
                   href="<?= $calUrl(['view' => 'month', 'date' => $anchorKey]) ?>"
                   role="tab"
                   aria-selected="<?= $view === 'month' ? 'true' : 'false' ?>">
                    <i class="fa fa-calendar" aria-hidden="true"></i> Mensal
                </a>
            </div>

            <div class="calendar-monthnav" aria-label="Navegação do calendário">
                <a class="calendar-monthnav-arrow"
                   href="<?= $calUrl(['date' => $prevDate]) ?>"
                   title="<?= Html::encode($prevTitle) ?>"
                   aria-label="<?= Html::encode($prevTitle) ?>">
                    <i class="fa fa-angle-left"></i>
                </a>

                <span class="calendar-monthnav-label"><?= Html::encode($navLabel) ?></span>

                <a class="calendar-monthnav-arrow"
                   href="<?= $calUrl(['date' => $nextDate]) ?>"
                   title="<?= Html::encode($nextTitle) ?>"
                   aria-label="<?= Html::encode($nextTitle) ?>">
                    <i class="fa fa-angle-right"></i>
                </a>

                <?php if (!$isCurrentPeriod): ?>
                    <a class="calendar-monthnav-today"
                       href="<?= $calUrl(['date' => $todayKey]) ?>">
                        Hoje
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="calendar-body">
        <section class="calendar-board calendar-board--<?= Html::encode($view) ?>" aria-label="<?= Html::encode($navLabel) ?>">
            <?php if ($view === 'day'): ?>
                <!-- DAILY VIEW -->
                <?php $dayInfo = $days[0]; $dayKey = $dayInfo['key']; ?>
                <div class="calendar-day-strip" aria-label="Dias da semana">
                    <?php foreach ($weekStrip as $wd): ?>
                        <a class="calendar-day-strip-item<?= $wd['selected'] ? ' is-selected' : '' ?><?= $wd['today'] ? ' is-today' : '' ?>"
                           href="<?= $calUrl(['view' => 'day', 'date' => $wd['key']]) ?>">
                            <span><?= Html::encode($wd['weekday']) ?></span>
                            <strong><?= (int)$wd['day'] ?></strong>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="calendar-dayview-table">
                    <!-- All-day row -->
                    <div class="calendar-dayview-row calendar-dayview-row--allday">
                        <div class="calendar-time-gutter">Dia inteiro</div>
                        <div class="calendar-dayview-slot">
                            <?php $allDayList = $allDayByDay[$dayKey] ?? []; ?>
                            <?php if (empty($allDayList)): ?>
                                <span class="calendar-slot-empty">Sem eventos de dia inteiro</span>
                            <?php else: ?>
                                <div class="calendar-dayview-chips">
                                    <?php foreach ($allDayList as $event): ?>
                                        <?php $cssProvider = $event->conference_provider ?: $event->source; ?>
                                        <a class="calendar-chip calendar-chip--<?= Html::encode($cssProvider) ?><?= $event->isPrivate() ? ' is-private' : '' ?>"
                                           href="<?= $event->getViewUrl() ?>">
                                            <span class="calendar-chip-time">Dia inteiro</span>
                                            <span class="calendar-chip-title"><?= Html::encode($event->title) ?></span>
                                            <?php if ($event->hasConference()): ?>
                                                <i class="fa fa-video-camera calendar-chip-cam" aria-hidden="true"></i>
                                            <?php endif; ?>
                                            <?php if ($event->isPrivate()): ?>
                                                <i class="fa fa-lock calendar-chip-lock" aria-hidden="true"></i>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <a class="calendar-slot-add"
                               href="<?= $createUrl($dayKey) ?>"
                               title="Novo evento neste dia"
                               aria-label="Novo evento neste dia">
                                <i class="fa fa-plus" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Hourly rows -->
                    <?php foreach ($hours as $h): ?>
                        <?php $hourEvents = $hourlyByDay[$dayKey][$h] ?? []; ?>
                        <div class="calendar-dayview-row">
                            <div class="calendar-time-gutter"><?= sprintf('%02d:00', $h) ?></div>
                            <div class="calendar-dayview-slot">
                                <?php if (!empty($hourEvents)): ?>
                                    <div class="calendar-dayview-events">
                                        <?php foreach ($hourEvents as $event): ?>
                                            <?php $cssProvider = $event->conference_provider ?: $event->source; ?>
                                            <a class="calendar-day-event calendar-day-event--<?= Html::encode($cssProvider) ?><?= $event->isPrivate() ? ' is-private' : '' ?>"
                                               href="<?= $event->getViewUrl() ?>">
                                                <div class="calendar-day-event-head">
                                                    <strong><?= Html::encode($event->title) ?></strong>
                                                    <span class="calendar-day-event-time">
                                                        <i class="fa fa-clock-o" aria-hidden="true"></i>
                                                        <?= Html::encode($event->getTimeLabel()) ?>
                                                    </span>
                                                </div>
                                                <?php if (!empty($event->location) || $event->hasConference() || $event->isPrivate()): ?>
                                                    <div class="calendar-day-event-meta">
                                                        <?php if (!empty($event->location)): ?>
                                                            <span><i class="fa fa-map-marker" aria-hidden="true"></i> <?= Html::encode($event->location) ?></span>
                                                        <?php endif; ?>
                                                        <?php if ($event->hasConference()): ?>
                                                            <span><i class="fa <?= Html::encode($event->getProviderIcon()) ?>" aria-hidden="true"></i> <?= Html::encode($event->getProviderLabel()) ?></span>
                                                        <?php endif; ?>
                                                        <?php if ($event->isPrivate()): ?>
                                                            <span><i class="fa fa-lock" aria-hidden="true"></i> Privado</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <a class="calendar-slot-add"
                                   href="<?= $createUrl($dayKey, $h) ?>"
                                   title="Criar evento às <?= sprintf('%02d:00', $h) ?>"
                                   aria-label="Criar evento às <?= sprintf('%02d:00', $h) ?>">
                                    <i class="fa fa-plus" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($view === 'week'): ?>
                <!-- WEEKLY VIEW -->
                <div class="calendar-week-scroll">
                    <div class="calendar-week-table">
                        <!-- Sticky Header Row -->
                        <div class="calendar-week-head-row">
                            <div class="calendar-time-gutter calendar-week-corner">Hora</div>
                            <?php foreach ($days as $day): ?>
                                <div class="calendar-week-dayhead<?= $day['today'] ? ' is-today' : '' ?>">
                                    <a class="calendar-week-daylink"
                                       href="<?= $calUrl(['view' => 'day', 'date' => $day['key']]) ?>"
                                       title="Abrir visão diária de <?= Html::encode($day['weekdayFull']) ?>">
                                        <span class="calendar-week-wd"><?= Html::encode($day['weekday']) ?></span>
                                        <strong class="calendar-week-num"><?= (int)$day['day'] ?></strong>
                                    </a>
                                    <a class="calendar-day-add"
                                       href="<?= $createUrl($day['key']) ?>"
                                       title="Novo evento em <?= Html::encode($day['date']->format('d/m/Y')) ?>"
                                       aria-label="Novo evento">
                                        <i class="fa fa-plus" aria-hidden="true"></i>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- All-Day Row -->
                        <div class="calendar-week-row calendar-week-row--allday">
                            <div class="calendar-time-gutter">Dia int.</div>
                            <?php foreach ($days as $day): ?>
                                <?php $adEvents = $allDayByDay[$day['key']] ?? []; ?>
                                <div class="calendar-week-cell<?= $day['today'] ? ' is-today' : '' ?>">
                                    <?php foreach ($adEvents as $event): ?>
                                        <?php $cssProvider = $event->conference_provider ?: $event->source; ?>
                                        <a class="calendar-chip calendar-chip--<?= Html::encode($cssProvider) ?><?= $event->isPrivate() ? ' is-private' : '' ?>"
                                           href="<?= $event->getViewUrl() ?>"
                                           title="<?= Html::encode($event->title . ' · Dia inteiro') ?>">
                                            <span class="calendar-chip-time">Dia inteiro</span>
                                            <span class="calendar-chip-title"><?= Html::encode($event->title) ?></span>
                                            <?php if ($event->hasConference()): ?>
                                                <i class="fa fa-video-camera calendar-chip-cam" aria-hidden="true"></i>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Hourly Grid Rows (with continuous vertical + horizontal lines) -->
                        <?php foreach ($hours as $h): ?>
                            <div class="calendar-week-row">
                                <div class="calendar-time-gutter"><?= sprintf('%02d:00', $h) ?></div>
                                <?php foreach ($days as $day): ?>
                                    <?php $slotEvents = $hourlyByDay[$day['key']][$h] ?? []; ?>
                                    <div class="calendar-week-cell<?= $day['today'] ? ' is-today' : '' ?>">
                                        <?php foreach ($slotEvents as $event): ?>
                                            <?php $cssProvider = $event->conference_provider ?: $event->source; ?>
                                            <a class="calendar-chip calendar-chip--<?= Html::encode($cssProvider) ?><?= $event->isPrivate() ? ' is-private' : '' ?>"
                                               href="<?= $event->getViewUrl() ?>"
                                               title="<?= Html::encode($event->title . ' · ' . $event->getTimeLabel()) ?>">
                                                <span class="calendar-chip-time"><?= Html::encode($event->getStartDate()->format('H:i')) ?></span>
                                                <span class="calendar-chip-title"><?= Html::encode($event->title) ?></span>
                                                <?php if ($event->hasConference()): ?>
                                                    <i class="fa fa-video-camera calendar-chip-cam" aria-hidden="true"></i>
                                                <?php endif; ?>
                                                <?php if ($event->isPrivate()): ?>
                                                    <i class="fa fa-lock calendar-chip-lock" aria-hidden="true"></i>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>

                                        <a class="calendar-week-slot-add"
                                           href="<?= $createUrl($day['key'], $h) ?>"
                                           title="Criar evento em <?= Html::encode($day['date']->format('d/m')) ?> às <?= sprintf('%02d:00', $h) ?>"
                                           aria-label="Criar evento">
                                            <i class="fa fa-plus" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- MONTHLY VIEW (with continuous grid lines) -->
                <div class="calendar-month-table">
                    <div class="calendar-weekdays" aria-hidden="true">
                        <?php foreach ($weekdays as $weekday): ?>
                            <span><?= Html::encode($weekday) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="calendar-grid">
                        <?php foreach ($days as $day): ?>
                            <?php $dayEvents = $byDay[$day['key']] ?? []; ?>
                            <div class="calendar-day<?= $day['outside'] ? ' is-outside' : '' ?><?= $day['today'] ? ' is-today' : '' ?>">
                                <div class="calendar-day-head">
                                    <a class="calendar-daynum"
                                       href="<?= $calUrl(['view' => 'day', 'date' => $day['key']]) ?>"
                                       title="Abrir visão diária de <?= Html::encode($day['date']->format('d/m/Y')) ?>">
                                        <?= (int)$day['day'] ?>
                                    </a>
                                    <a class="calendar-day-add"
                                       href="<?= $createUrl($day['key']) ?>"
                                       title="Criar evento em <?= Html::encode($day['date']->format('d/m/Y')) ?>"
                                       aria-label="Criar evento em <?= Html::encode($day['date']->format('d/m/Y')) ?>">
                                        <i class="fa fa-plus"></i>
                                    </a>
                                </div>

                                <?php if (!empty($dayEvents)): ?>
                                    <div class="calendar-day-events">
                                        <?php foreach ($dayEvents as $event): ?>
                                            <?php
                                            $cssProvider = $event->conference_provider ?: $event->source;
                                            $time = $event->isAllDay()
                                                ? 'Dia inteiro'
                                                : ($event->getStartDate()->format('Y-m-d') === $day['key']
                                                    ? $event->getStartDate()->format('H:i')
                                                    : 'continua');
                                            ?>
                                            <a class="calendar-chip calendar-chip--<?= Html::encode($cssProvider) ?><?= $event->isPrivate() ? ' is-private' : '' ?>"
                                               href="<?= $event->getViewUrl() ?>"
                                               title="<?= Html::encode($event->title . ' · ' . $event->getTimeLabel()) ?>">
                                                <span class="calendar-chip-time"><?= Html::encode($time) ?></span>
                                                <span class="calendar-chip-title"><?= Html::encode($event->title) ?></span>

                                                <?php if ($event->hasConference()): ?>
                                                    <i class="fa fa-video-camera calendar-chip-cam" aria-hidden="true"></i>
                                                <?php endif; ?>

                                                <?php if ($event->isPrivate()): ?>
                                                    <i class="fa fa-lock calendar-chip-lock" aria-hidden="true"></i>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <aside class="calendar-side">
            <div class="calendar-side-card">
                <div class="calendar-side-head">
                    <h2>Próximos eventos</h2>
                    <span class="calendar-side-count"><?= count($upcoming) ?></span>
                </div>

                <?php if (empty($upcoming)): ?>
                    <div class="calendar-side-empty">
                        <i class="fa fa-calendar-check-o"></i>
                        <p>Nenhum evento futuro. Crie o primeiro para começar.</p>
                    </div>
                <?php else: ?>
                    <ul class="calendar-upcoming">
                        <?php foreach ($upcoming as $event): ?>
                            <?php $start = $event->getStartDate(); ?>
                            <li class="calendar-upcoming-item">
                                <a href="<?= $event->getViewUrl() ?>">
                                    <span class="calendar-upcoming-date">
                                        <strong><?= $start->format('d') ?></strong>
                                        <small><?= Html::encode(mb_substr(Event::getMonthName((int)$start->format('n')), 0, 3, 'UTF-8')) ?></small>
                                    </span>

                                    <span class="calendar-upcoming-body">
                                        <span class="calendar-upcoming-title"><?= Html::encode($event->title) ?></span>
                                        <span class="calendar-upcoming-meta">
                                            <i class="fa fa-clock-o"></i> <?= Html::encode($event->getTimeLabel()) ?>
                                            <?php if ($event->hasConference()): ?>
                                                <span class="calendar-upcoming-sep" aria-hidden="true">·</span>
                                                <i class="fa <?= Html::encode($event->getProviderIcon()) ?>"></i>
                                                <?= Html::encode($event->getProviderLabel()) ?>
                                            <?php endif; ?>
                                        </span>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="calendar-side-card">
                <div class="calendar-side-head">
                    <h2>Conexões</h2>
                    <?php if ($isAdmin): ?>
                        <a class="calendar-side-link" href="<?= Url::to(['/calendar/connections/index']) ?>" title="Gerenciar conexões">
                            <i class="fa fa-cog"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <ul class="calendar-connections">
                    <?php foreach (Module::getConnections() as $providerId => $meta): ?>
                        <?php $connection = $connections[$providerId] ?? null; ?>
                        <li class="calendar-connection<?= $connection !== null && $connection->isConnected() ? ' is-connected' : '' ?>">
                            <span class="calendar-connection-icon calendar-connection-icon--<?= Html::encode($providerId) ?>">
                                <i class="fa <?= Html::encode($meta['icon']) ?>"></i>
                            </span>

                            <span class="calendar-connection-body">
                                <span class="calendar-connection-name"><?= Html::encode($meta['label']) ?></span>
                                <span class="calendar-connection-status">
                                    <?= Html::encode($connection !== null ? $connection->getStatusLabel() : 'Não configurada') ?>
                                </span>
                            </span>

                            <span class="calendar-connection-dot" aria-hidden="true"></span>
                        </li>
                    <?php endforeach; ?>

                    <?php foreach ($customConnections as $connection): ?>
                        <li class="calendar-connection<?= $connection->isConnected() ? ' is-connected' : '' ?>">
                            <span class="calendar-connection-icon calendar-connection-icon--custom">
                                <i class="fa <?= Html::encode($connection->getIcon()) ?>"></i>
                            </span>

                            <span class="calendar-connection-body">
                                <span class="calendar-connection-name"><?= Html::encode($connection->getLabel()) ?></span>
                                <span class="calendar-connection-status">
                                    <?= Html::encode($connection->getStatusLabel()) ?>
                                </span>
                            </span>

                            <span class="calendar-connection-dot" aria-hidden="true"></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($isAdmin): ?>
                    <a class="calendar-connections-cta" href="<?= Url::to(['/calendar/connections/index']) ?>">
                        <i class="fa fa-plug"></i> Gerenciar conexões
                    </a>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>
