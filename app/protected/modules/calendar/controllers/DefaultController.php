<?php

namespace humhub\modules\calendar\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\calendar\models\Connection;
use humhub\modules\calendar\models\Event;
use humhub\modules\calendar\Module;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;

/**
 * Month view, event pages and event persistence.
 */
class DefaultController extends Controller
{
    public $subLayout = '@calendar/views/_layout';

    private const SCOPES = [
        'todos' => 'Todos',
        'meus' => 'Meus',
        'importados' => 'Importados',
        'reunioes' => 'Com sala',
    ];

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex($month = null, $scope = 'todos', $view = 'month', $date = null)
    {
        $scope = is_string($scope) && isset(self::SCOPES[$scope]) ? $scope : 'todos';
        $view = in_array($view, ['month', 'week', 'day'], true) ? $view : 'month';
        $timeZone = new \DateTimeZone(Yii::$app->timeZone ?: 'America/Sao_Paulo');
        $today = (new \DateTimeImmutable('now', $timeZone))->setTime(0, 0, 0);
        $todayKey = $today->format('Y-m-d');

        // Resolve anchor date from ?date=YYYY-MM-DD or ?month=YYYY-MM or today
        $parsedDate = $this->parseDateParam($date, $timeZone);
        if ($parsedDate !== null) {
            $anchorDate = $parsedDate->setTime(0, 0, 0);
        } elseif (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $parsedMonth = $this->parseMonth($month, $timeZone);
            $anchorDate = ($parsedMonth->format('Y-m') === $today->format('Y-m')) ? $today : $parsedMonth;
        } else {
            $anchorDate = $today;
        }

        $weekdaysShort = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
        $weekdaysFull = [
            1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira',
            5 => 'Sexta-feira', 6 => 'Sábado', 7 => 'Domingo',
        ];

        $monthDate = $anchorDate->modify('first day of this month')->setTime(0, 0, 0);
        $days = [];
        $weekStrip = [];
        $hours = range(7, 21);

        if ($view === 'day') {
            $gridStart = $anchorDate->setTime(0, 0, 0);
            $gridEnd = $anchorDate->setTime(23, 59, 59);
            $navLabel = sprintf(
                '%s, %d de %s de %s',
                $weekdaysFull[(int)$anchorDate->format('N')],
                (int)$anchorDate->format('j'),
                ucfirst(Event::getMonthName((int)$anchorDate->format('n'))),
                $anchorDate->format('Y')
            );
            $prevDate = $anchorDate->modify('-1 day')->format('Y-m-d');
            $nextDate = $anchorDate->modify('+1 day')->format('Y-m-d');
            $isCurrentPeriod = ($anchorDate->format('Y-m-d') === $todayKey);

            $days = [[
                'date' => $anchorDate,
                'key' => $anchorDate->format('Y-m-d'),
                'day' => (int)$anchorDate->format('j'),
                'weekday' => $weekdaysShort[(int)$anchorDate->format('N')],
                'weekdayFull' => $weekdaysFull[(int)$anchorDate->format('N')],
                'monthShort' => mb_substr(ucfirst(Event::getMonthName((int)$anchorDate->format('n'))), 0, 3, 'UTF-8'),
                'outside' => false,
                'today' => $anchorDate->format('Y-m-d') === $todayKey,
            ]];

            $stripDow = (int)$anchorDate->format('N') - 1;
            $stripStart = $anchorDate->modify('-' . $stripDow . ' days');
            for ($i = 0; $i < 7; $i++) {
                $d = $stripStart->modify('+' . $i . ' days');
                $k = $d->format('Y-m-d');
                $weekStrip[] = [
                    'key' => $k,
                    'day' => (int)$d->format('j'),
                    'weekday' => $weekdaysShort[(int)$d->format('N')],
                    'today' => $k === $todayKey,
                    'selected' => $k === $anchorDate->format('Y-m-d'),
                ];
            }
        } elseif ($view === 'week') {
            $dowOffset = (int)$anchorDate->format('N') - 1;
            $gridStart = $anchorDate->modify('-' . $dowOffset . ' days')->setTime(0, 0, 0);
            $gridEnd = $gridStart->modify('+6 days')->setTime(23, 59, 59);

            $startMonthName = ucfirst(Event::getMonthName((int)$gridStart->format('n')));
            $endMonthName = ucfirst(Event::getMonthName((int)$gridEnd->format('n')));
            if ($gridStart->format('Y-m') === $gridEnd->format('Y-m')) {
                $navLabel = sprintf(
                    '%02d – %02d de %s de %s',
                    (int)$gridStart->format('j'),
                    (int)$gridEnd->format('j'),
                    $startMonthName,
                    $gridStart->format('Y')
                );
            } else {
                $navLabel = sprintf(
                    '%02d %s – %02d %s de %s',
                    (int)$gridStart->format('j'),
                    mb_substr($startMonthName, 0, 3, 'UTF-8'),
                    (int)$gridEnd->format('j'),
                    mb_substr($endMonthName, 0, 3, 'UTF-8'),
                    $gridEnd->format('Y')
                );
            }

            $prevDate = $gridStart->modify('-7 days')->format('Y-m-d');
            $nextDate = $gridStart->modify('+7 days')->format('Y-m-d');
            $isCurrentPeriod = ($todayKey >= $gridStart->format('Y-m-d') && $todayKey <= $gridEnd->format('Y-m-d'));

            for ($i = 0; $i < 7; $i++) {
                $d = $gridStart->modify('+' . $i . ' days');
                $k = $d->format('Y-m-d');
                $days[] = [
                    'date' => $d,
                    'key' => $k,
                    'day' => (int)$d->format('j'),
                    'weekday' => $weekdaysShort[(int)$d->format('N')],
                    'weekdayFull' => $weekdaysFull[(int)$d->format('N')],
                    'monthShort' => mb_substr(ucfirst(Event::getMonthName((int)$d->format('n'))), 0, 3, 'UTF-8'),
                    'outside' => false,
                    'today' => $k === $todayKey,
                ];
            }
        } else {
            $firstOfMonth = $monthDate;
            $offset = (int)$firstOfMonth->format('N') - 1;
            $daysInMonth = (int)$firstOfMonth->format('t');
            $cellCount = (int)(ceil(($offset + $daysInMonth) / 7) * 7);

            $gridStart = $firstOfMonth->modify('-' . $offset . ' days');
            $gridEnd = $gridStart->modify('+' . ($cellCount - 1) . ' days')->setTime(23, 59, 59);
            $days = $this->buildDays($gridStart, $cellCount, $monthDate, $timeZone);

            $navLabel = ucfirst(Event::getMonthName((int)$firstOfMonth->format('n'))) . ' de ' . $firstOfMonth->format('Y');
            $prevDate = $firstOfMonth->modify('-1 month')->format('Y-m-d');
            $nextDate = $firstOfMonth->modify('+1 month')->format('Y-m-d');
            $isCurrentPeriod = ($firstOfMonth->format('Y-m') === $today->format('Y-m'));
        }

        $baseQuery = Event::findVisibleTo()
            ->andWhere(['<', 'start_at', $gridEnd->getTimestamp() + 1])
            ->andWhere(['>=', 'end_at', $gridStart->getTimestamp()]);

        $events = $this->applyScope(clone $baseQuery, $scope)
            ->orderBy(['start_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $byDay = $this->groupByDay($events, $gridStart, $gridEnd, $timeZone);

        // Organize timed events by day + hour and all-day events by day for week/day views
        $allDayByDay = [];
        $hourlyByDay = [];
        if ($view === 'week' || $view === 'day') {
            $minHour = 7;
            $maxHour = 21;
            foreach ($byDay as $dayKey => $dayEvents) {
                foreach ($dayEvents as $ev) {
                    $evStart = $ev->getStartDate();
                    $isMultiDaySpan = $evStart->format('Y-m-d') !== $dayKey;
                    if ($ev->isAllDay() || $isMultiDaySpan) {
                        $allDayByDay[$dayKey][] = $ev;
                    } else {
                        $h = (int)$evStart->format('G');
                        if ($h < $minHour) {
                            $minHour = $h;
                        }
                        if ($h > $maxHour) {
                            $maxHour = $h;
                        }
                        $hourlyByDay[$dayKey][$h][] = $ev;
                    }
                }
            }
            $hours = range($minHour, $maxHour);
        }

        $scopeCounts = [];

        foreach (array_keys(self::SCOPES) as $scopeId) {
            $scopeCounts[$scopeId] = (int)$this->applyScope(clone $baseQuery, $scopeId)->count();
        }

        $upcoming = Event::findVisibleTo()
            ->andWhere(['>=', 'end_at', time()])
            ->orderBy(['start_at' => SORT_ASC, 'id' => SORT_ASC])
            ->limit(6)
            ->all();

        $connections = Connection::findAllIndexed();
        $currentMonthKey = $monthDate->format('Y-m');

        $this->view->setPageTitle('Agenda');

        return $this->render('index', [
            'view' => $view,
            'anchorDate' => $anchorDate,
            'anchorKey' => $anchorDate->format('Y-m-d'),
            'todayKey' => $todayKey,
            'navLabel' => $navLabel,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'isCurrentPeriod' => $isCurrentPeriod,
            'days' => $days,
            'weekStrip' => $weekStrip,
            'hours' => $hours,
            'byDay' => $byDay,
            'allDayByDay' => $allDayByDay,
            'hourlyByDay' => $hourlyByDay,
            'monthDate' => $monthDate,
            'monthKey' => $currentMonthKey,
            'currentMonthKey' => $today->format('Y-m'),
            'prevMonth' => $monthDate->modify('-1 month')->format('Y-m'),
            'nextMonth' => $monthDate->modify('+1 month')->format('Y-m'),
            'scope' => $scope,
            'scopes' => self::SCOPES,
            'scopeCounts' => $scopeCounts,
            'upcoming' => $upcoming,
            'connections' => $connections,
            'customConnections' => Connection::findCustom(),
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'deleted' => Yii::$app->request->get('deleted') === '1',
        ]);
    }

    public function actionView($id)
    {
        $event = $this->findModel($id);

        if (!$event->canBeViewedBy()) {
            throw new NotFoundHttpException('Evento não encontrado.');
        }

        $this->view->setPageTitle($event->title);

        return $this->render('view', [
            'event' => $event,
            'canEdit' => $event->canBeEditedBy(),
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
        ]);
    }

    public function actionCreate($date = null, $hour = null)
    {
        $timeZone = new \DateTimeZone(Yii::$app->timeZone ?: 'America/Sao_Paulo');
        $event = new Event();
        $event->source = Event::SOURCE_LOCAL;
        $event->visibility = Event::VISIBILITY_PUBLIC;

        $day = $this->parseDateParam($date, $timeZone);
        $parsedHour = ($hour !== null && is_numeric($hour) && (int)$hour >= 0 && (int)$hour <= 23)
            ? (int)$hour
            : null;

        if ($day !== null) {
            $start = $day->setTime($parsedHour ?? 9, 0, 0);
        } else {
            $now = new \DateTimeImmutable('now', $timeZone);
            $start = $parsedHour !== null
                ? $now->setTime($parsedHour, 0, 0)
                : $now->setTime((int)$now->format('H'), 0, 0)->modify('+1 hour');
        }

        $event->startLocal = $start->format('Y-m-d\TH:i');
        $event->endLocal = $start->modify('+1 hour')->format('Y-m-d\TH:i');

        if ($this->request->isPost) {
            $event->load($this->request->post());

            if ($event->validate() && $event->save(false)) {
                return $this->redirect(['view', 'id' => $event->id, 'created' => '1']);
            }
        }

        $this->view->setPageTitle('Novo evento');

        return $this->render('create', [
            'event' => $event,
            'connections' => Connection::findAllIndexed(),
        ]);
    }

    public function actionUpdate($id)
    {
        $event = $this->findModel($id);
        $this->authorizeEdit($event);

        $this->view->setPageTitle('Editar: ' . $event->title);

        if ($this->request->isPost) {
            $event->load($this->request->post());

            if ($event->validate() && $event->save(false)) {
                return $this->redirect(['view', 'id' => $event->id, 'updated' => '1']);
            }
        }

        return $this->render('update', [
            'event' => $event,
            'connections' => Connection::findAllIndexed(),
        ]);
    }

    public function actionDelete($id)
    {
        $event = $this->findModel($id);
        $this->authorizeEdit($event);

        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige uma requisição POST.');
        }

        $event->delete();

        return $this->redirect(['index', 'deleted' => '1']);
    }

    private function applyScope($query, string $scope)
    {
        $me = (int)Yii::$app->user->id;

        switch ($scope) {
            case 'meus':
                return $query->andWhere(['created_by' => $me]);
            case 'importados':
                return $query->andWhere(['<>', 'source', Event::SOURCE_LOCAL]);
            case 'reunioes':
                return $query->andWhere(['not', ['conference_provider' => null]]);
            default:
                return $query;
        }
    }

    /**
     * Places events on every day they cover inside the visible grid.
     *
     * @param Event[] $events
     * @return array<string, Event[]>
     */
    private function groupByDay(array $events, \DateTimeImmutable $gridStart, \DateTimeImmutable $gridEnd, \DateTimeZone $timeZone): array
    {
        $byDay = [];
        $gridStartTs = $gridStart->getTimestamp();
        $gridEndTs = $gridEnd->getTimestamp();

        foreach ($events as $event) {
            $startTs = max((int)$event->start_at, $gridStartTs);
            $endTs = min((int)$event->end_at, $gridEndTs);

            $cursor = (new \DateTimeImmutable('@' . $startTs))
                ->setTimezone($timeZone)
                ->setTime(0, 0, 0);

            while ($cursor->getTimestamp() <= $endTs) {
                $byDay[$cursor->format('Y-m-d')][] = $event;
                $cursor = $cursor->modify('+1 day');
            }
        }

        return $byDay;
    }

    /**
     * @return array<int, array{date: \DateTimeImmutable, key: string, day: int, outside: bool, today: bool}>
     */
    private function buildDays(\DateTimeImmutable $gridStart, int $cellCount, \DateTimeImmutable $monthDate, \DateTimeZone $timeZone): array
    {
        $today = (new \DateTimeImmutable('now', $timeZone))->format('Y-m-d');
        $month = $monthDate->format('Y-m');
        $days = [];

        for ($i = 0; $i < $cellCount; $i++) {
            $date = $gridStart->modify('+' . $i . ' days');
            $key = $date->format('Y-m-d');

            $days[] = [
                'date' => $date,
                'key' => $key,
                'day' => (int)$date->format('j'),
                'outside' => $date->format('Y-m') !== $month,
                'today' => $key === $today,
            ];
        }

        return $days;
    }

    private function parseMonth(?string $month, \DateTimeZone $timeZone): \DateTimeImmutable
    {
        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01', $timeZone);

            if ($date !== false) {
                return $date;
            }
        }

        return (new \DateTimeImmutable('now', $timeZone))->modify('first day of this month')->setTime(0, 0, 0);
    }

    private function parseDateParam(?string $date, \DateTimeZone $timeZone): ?\DateTimeImmutable
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timeZone);

        return $parsed !== false ? $parsed : null;
    }

    private function authorizeEdit(Event $event): void
    {
        if ($event->isImported()) {
            throw new ForbiddenHttpException('Eventos importados são somente leitura e são atualizados pela sincronização.');
        }

        if (!$event->isOwnedBy()) {
            throw new ForbiddenHttpException('Você só pode editar ou excluir os seus próprios eventos.');
        }
    }

    private function findModel($id): Event
    {
        $event = Event::findOne(['id' => (int)$id]);

        if ($event === null) {
            throw new NotFoundHttpException('Evento não encontrado.');
        }

        return $event;
    }
}
