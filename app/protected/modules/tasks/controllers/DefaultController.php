<?php

namespace humhub\modules\tasks\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\tasks\models\Task;
use humhub\modules\tasks\models\TaskBoard;
use humhub\modules\tasks\models\TaskChecklist;
use humhub\modules\tasks\models\TaskChecklistItem;
use humhub\modules\tasks\notifications\AssigneeOverloaded;
use humhub\modules\tasks\notifications\TaskAssigned;
use humhub\modules\tasks\notifications\TaskCompleted;
use humhub\modules\tasks\notifications\TaskOverloadLimit;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Kanban board, task pages and the move endpoint used by drag and drop.
 */
class DefaultController extends Controller
{
    public $subLayout = '@tasks/views/_layout';

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex($scope = 'minhas', $tab = 'all', $week = null, $view = 'board', $period = 'week', $date = null, $board = null)
    {
        $user = Yii::$app->user->identity;
        $scopes = Task::scopes();
        $periods = Task::periods();

        if (!is_string($scope) || !isset($scopes[$scope])) {
            $scope = 'minhas';
        }

        if (!is_string($tab) || !isset($periods[$tab])) {
            $tab = 'all';
        }

        if (!in_array($view, ['today', 'board', 'checklists', 'planning', 'goals'], true)) {
            $view = 'board';
        }

        if (!in_array($period, ['day', 'week', 'month'], true)) {
            $period = 'week';
        }

        // Load all project Kanban boards and compute task progress per project
        $boards = TaskBoard::allOrdered();
        $activeBoard = null;
        $activeBoardId = null;
        if ($board !== null && $board !== '' && is_numeric($board)) {
            $reqBoardId = (int)$board;
            foreach ($boards as $b) {
                if ((int)$b->id === $reqBoardId) {
                    $activeBoard = $b;
                    $activeBoardId = $reqBoardId;
                    break;
                }
            }
        }

        $boardStats = [];
        foreach ($boards as $b) {
            $boardStats[(int)$b->id] = ['total' => 0, 'done' => 0, 'active' => 0, 'percent' => 0];
        }
        $allScopedForCounts = Task::applyScope(Task::findVisibleTo($user), $scope, $user)
            ->andWhere(['<>', 'request_status', Task::REQUEST_DECLINED])
            ->select(['board_id', 'status'])
            ->asArray()
            ->all();
        $allBoardsTaskTotal = count($allScopedForCounts);
        foreach ($allScopedForCounts as $row) {
            $bid = (int)($row['board_id'] ?? 0);
            if ($bid > 0 && isset($boardStats[$bid])) {
                $boardStats[$bid]['total']++;
                if (($row['status'] ?? '') === Task::STATUS_DONE) {
                    $boardStats[$bid]['done']++;
                } else {
                    $boardStats[$bid]['active']++;
                }
            }
        }
        foreach ($boardStats as $bid => $bs) {
            $boardStats[$bid]['percent'] = $bs['total'] > 0 ? (int)round(($bs['done'] / $bs['total']) * 100) : 0;
        }

        $scopedQuery = Task::applyScope(Task::findVisibleTo($user), $scope, $user);
        if ($activeBoardId !== null) {
            $scopedQuery->andWhere(['board_id' => $activeBoardId]);
        }

        $tasks = Task::applyPeriod($scopedQuery, $tab)
            ->with(['assignee', 'creator', 'board'])
            ->all();

        $columns = [];

        foreach (array_keys(Task::STATUSES) as $status) {
            $columns[$status] = [];
        }

        foreach ($tasks as $task) {
            if (!isset($columns[$task->status])) {
                $columns[$task->status] = [];
            }

            $columns[$task->status][] = $task;
        }

        foreach ($columns as $status => $list) {
            $columns[$status] = Task::sortForBoard($list);
        }

        $scopeCounts = [];

        foreach (array_keys($scopes) as $scopeId) {
            $sq = Task::applyScope(Task::findVisibleTo($user), $scopeId, $user);
            if ($activeBoardId !== null) {
                $sq->andWhere(['board_id' => $activeBoardId]);
            }
            $scopeCounts[$scopeId] = (int)$sq->count();
        }

        $periodCounts = [];

        foreach (array_keys($periods) as $periodId) {
            $pq = Task::applyScope(Task::findVisibleTo($user), $scope, $user);
            if ($activeBoardId !== null) {
                $pq->andWhere(['board_id' => $activeBoardId]);
            }
            $periodCounts[$periodId] = (int)Task::applyPeriod($pq, $periodId)->count();
        }

        // Load standalone custom checklists (filtered by project if selected)
        $totalCustomChecklists = (int)TaskChecklist::find()->count();
        $customChecklistsQuery = TaskChecklist::find()
            ->with(['board', 'items', 'creator'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        if ($activeBoardId !== null) {
            $customChecklistsQuery->andWhere(['board_id' => $activeBoardId]);
        }
        $customChecklists = $customChecklistsQuery->all();

        $checklist = Task::todayChecklist($user);
        $checklistFallback = empty($checklist);

        if ($checklistFallback) {
            $checklist = Task::nextTasks($user);
        }

        $overdueAlerts = Task::overdueAlerts($user, 6);
        $importantAlerts = Task::importantAlerts($user, 6);
        $pendingRequests = Task::pendingRequests($user, 8);

        $stats = Task::statsFor($user);
        $team = Task::workloadOverview();

        $tz = new \DateTimeZone(Yii::$app->timeZone ?: 'America/Sao_Paulo');
        $todayDate = new \DateTimeImmutable('today', $tz);
        $todayKey = $todayDate->format('Y-m-d');

        $monthsPt = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];
        $monthsShortPt = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];
        $weekdaysPt = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
        $weekdaysFullPt = [
            1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira',
            5 => 'Sexta-feira', 6 => 'Sábado', 7 => 'Domingo',
        ];

        // Mini week calendar for right sidebar
        $weekAnchor = $todayDate;
        if (is_string($week) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $week, $tz);
            if ($parsed !== false) {
                $weekAnchor = $parsed;
            }
        }
        $dow = (int)$weekAnchor->format('N');
        $weekStart = $weekAnchor->modify('-' . ($dow - 1) . ' days');
        $prevWeek = $weekStart->modify('-7 days')->format('Y-m-d');
        $nextWeek = $weekStart->modify('+7 days')->format('Y-m-d');
        $monthLabel = ($monthsPt[(int)$weekStart->format('n')] ?? $weekStart->format('F')) . ' ' . $weekStart->format('Y');

        // Load all scoped tasks (excluding declined) for Planning tab
        $planningQuery = Task::applyScope(Task::findVisibleTo($user), $scope, $user)
            ->andWhere(['<>', 'request_status', Task::REQUEST_DECLINED])
            ->with(['assignee', 'creator', 'board']);
        if ($activeBoardId !== null) {
            $planningQuery->andWhere(['board_id' => $activeBoardId]);
        }
        $planningTasksAll = $planningQuery->all();

        $allTasksByDay = [];
        $undatedTasks = [];
        foreach ($planningTasksAll as $pt) {
            if ($pt->due_at) {
                $dKey = (new \DateTimeImmutable('@' . (int)$pt->due_at))->setTimezone($tz)->format('Y-m-d');
                $allTasksByDay[$dKey][] = $pt;
            } else {
                $undatedTasks[] = $pt;
            }
        }

        foreach ($allTasksByDay as $dKey => $dList) {
            $allTasksByDay[$dKey] = Task::sortForBoard($dList);
        }
        $undatedTasks = Task::sortForBoard($undatedTasks);

        // Map all visible active tasks by day for mini-calendar indicators
        $visibleActiveByDay = [];
        $allVisibleActive = Task::findVisibleTo($user)
            ->andWhere(['in', 'status', Task::ACTIVE_STATUSES])
            ->andWhere(['<>', 'request_status', Task::REQUEST_DECLINED])
            ->andWhere(['is not', 'due_at', null])
            ->all();
        foreach ($allVisibleActive as $vt) {
            $dKey = (new \DateTimeImmutable('@' . (int)$vt->due_at))->setTimezone($tz)->format('Y-m-d');
            $visibleActiveByDay[$dKey] = ($visibleActiveByDay[$dKey] ?? 0) + 1;
        }

        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $dayObj = $weekStart->modify('+' . $i . ' days');
            $key = $dayObj->format('Y-m-d');
            $weekDays[] = [
                'key' => $key,
                'weekday' => $weekdaysPt[(int)$dayObj->format('N')],
                'dayNum' => (int)$dayObj->format('j'),
                'isToday' => $key === $todayKey,
                'hasTasks' => !empty($visibleActiveByDay[$key]),
                'taskCount' => (int)($visibleActiveByDay[$key] ?? 0),
            ];
        }

        // Build Planning view payload (Dia / Semana / Mês)
        $planAnchor = $todayDate;
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $tz);
            if ($parsedDate !== false) {
                $planAnchor = $parsedDate;
            }
        }
        $planAnchorKey = $planAnchor->format('Y-m-d');

        $planning = [
            'period' => $period,
            'date' => $planAnchorKey,
            'today' => $todayKey,
            'rangeLabel' => '',
            'prevDate' => $planAnchorKey,
            'nextDate' => $planAnchorKey,
            'weekdays' => array_values($weekdaysPt),
            'days' => [],
            'weeks' => [],
            'weekStrip' => [],
            'dayTasks' => [],
            'undatedTasks' => array_values(array_filter($undatedTasks, static fn(Task $t) => !$t->isDone())),
            'summary' => ['total' => 0, 'active' => 0, 'done' => 0, 'overdue' => 0],
        ];

        $accumulateSummary = static function (array $dayTaskList) use (&$planning): void {
            foreach ($dayTaskList as $t) {
                $planning['summary']['total']++;
                if ($t->isDone()) {
                    $planning['summary']['done']++;
                } else {
                    $planning['summary']['active']++;
                    if ($t->isOverdue()) {
                        $planning['summary']['overdue']++;
                    }
                }
            }
        };

        if ($period === 'day') {
            $planning['rangeLabel'] = sprintf(
                '%s, %d de %s de %s',
                $weekdaysFullPt[(int)$planAnchor->format('N')],
                (int)$planAnchor->format('j'),
                $monthsPt[(int)$planAnchor->format('n')],
                $planAnchor->format('Y')
            );
            $planning['prevDate'] = $planAnchor->modify('-1 day')->format('Y-m-d');
            $planning['nextDate'] = $planAnchor->modify('+1 day')->format('Y-m-d');

            $pDow = (int)$planAnchor->format('N');
            $stripStart = $planAnchor->modify('-' . ($pDow - 1) . ' days');
            for ($i = 0; $i < 7; $i++) {
                $dObj = $stripStart->modify('+' . $i . ' days');
                $dKey = $dObj->format('Y-m-d');
                $dTasks = $allTasksByDay[$dKey] ?? [];
                $planning['weekStrip'][] = [
                    'key' => $dKey,
                    'weekday' => $weekdaysPt[(int)$dObj->format('N')],
                    'dayNum' => (int)$dObj->format('j'),
                    'isToday' => $dKey === $todayKey,
                    'isSelected' => $dKey === $planAnchorKey,
                    'count' => count($dTasks),
                ];
            }

            $dayList = $allTasksByDay[$planAnchorKey] ?? [];
            usort($dayList, static function (Task $a, Task $b) {
                $aDone = $a->isDone() ? 1 : 0;
                $bDone = $b->isDone() ? 1 : 0;
                if ($aDone !== $bDone) {
                    return $aDone <=> $bDone;
                }
                return $b->getPriorityWeight() <=> $a->getPriorityWeight();
            });
            $planning['dayTasks'] = $dayList;
            $accumulateSummary($dayList);
        } elseif ($period === 'month') {
            $firstOfMonth = $planAnchor->modify('first day of this month');
            $lastOfMonth = $planAnchor->modify('last day of this month');
            $planning['rangeLabel'] = ($monthsPt[(int)$firstOfMonth->format('n')] ?? $firstOfMonth->format('F')) . ' ' . $firstOfMonth->format('Y');
            $planning['prevDate'] = $firstOfMonth->modify('-1 month')->format('Y-m-d');
            $planning['nextDate'] = $firstOfMonth->modify('+1 month')->format('Y-m-d');

            $gridStartOffset = (int)$firstOfMonth->format('N') - 1;
            $gridStart = $firstOfMonth->modify('-' . $gridStartOffset . ' days');
            $gridEndOffset = 7 - (int)$lastOfMonth->format('N');
            $gridEnd = $lastOfMonth->modify('+' . $gridEndOffset . ' days');

            $cursor = $gridStart;
            $currentMonthNum = (int)$firstOfMonth->format('n');
            $weeks = [];
            $weekRow = [];
            while ($cursor <= $gridEnd) {
                $cKey = $cursor->format('Y-m-d');
                $inMonth = (int)$cursor->format('n') === $currentMonthNum;
                $cellTasks = $allTasksByDay[$cKey] ?? [];
                if ($inMonth) {
                    $accumulateSummary($cellTasks);
                }
                $weekRow[] = [
                    'key' => $cKey,
                    'dayNum' => (int)$cursor->format('j'),
                    'inMonth' => $inMonth,
                    'isToday' => $cKey === $todayKey,
                    'tasks' => $cellTasks,
                ];
                if (count($weekRow) === 7) {
                    $weeks[] = $weekRow;
                    $weekRow = [];
                }
                $cursor = $cursor->modify('+1 day');
            }
            $planning['weeks'] = $weeks;
        } else {
            $pDow = (int)$planAnchor->format('N');
            $pWeekStart = $planAnchor->modify('-' . ($pDow - 1) . ' days');
            $pWeekEnd = $pWeekStart->modify('+6 days');
            if ((int)$pWeekStart->format('n') === (int)$pWeekEnd->format('n')) {
                $planning['rangeLabel'] = sprintf(
                    '%02d a %02d de %s de %s',
                    (int)$pWeekStart->format('j'),
                    (int)$pWeekEnd->format('j'),
                    $monthsPt[(int)$pWeekStart->format('n')],
                    $pWeekStart->format('Y')
                );
            } else {
                $planning['rangeLabel'] = sprintf(
                    '%02d de %s a %02d de %s de %s',
                    (int)$pWeekStart->format('j'),
                    $monthsShortPt[(int)$pWeekStart->format('n')],
                    (int)$pWeekEnd->format('j'),
                    $monthsShortPt[(int)$pWeekEnd->format('n')],
                    $pWeekEnd->format('Y')
                );
            }
            $planning['prevDate'] = $pWeekStart->modify('-7 days')->format('Y-m-d');
            $planning['nextDate'] = $pWeekStart->modify('+7 days')->format('Y-m-d');

            for ($i = 0; $i < 7; $i++) {
                $dObj = $pWeekStart->modify('+' . $i . ' days');
                $dKey = $dObj->format('Y-m-d');
                $dTasks = $allTasksByDay[$dKey] ?? [];
                $accumulateSummary($dTasks);
                $planning['days'][] = [
                    'key' => $dKey,
                    'weekday' => $weekdaysPt[(int)$dObj->format('N')],
                    'weekdayFull' => $weekdaysFullPt[(int)$dObj->format('N')],
                    'dayNum' => (int)$dObj->format('j'),
                    'monthShort' => $monthsShortPt[(int)$dObj->format('n')],
                    'isToday' => $dKey === $todayKey,
                    'tasks' => $dTasks,
                ];
            }
        }

        if ($view === 'planning') {
            $this->view->setPageTitle('Planejamento de Tarefas');
        } elseif ($view === 'checklists') {
            $this->view->setPageTitle('Checklists de Tarefas');
        } elseif ($activeBoard !== null) {
            $this->view->setPageTitle('Projeto: ' . $activeBoard->name);
        } else {
            $this->view->setPageTitle('Tarefas Diárias');
        }

        return $this->render('index', [
            'view' => $view,
            'period' => $period,
            'planning' => $planning,
            'boards' => $boards,
            'activeBoard' => $activeBoard,
            'activeBoardId' => $activeBoardId,
            'boardStats' => $boardStats,
            'allBoardsTaskTotal' => $allBoardsTaskTotal,
            'customChecklists' => $customChecklists,
            'totalCustomChecklists' => $totalCustomChecklists,
            'columns' => $columns,
            'stats' => $stats,
            'team' => $team,
            'scopes' => $scopes,
            'scope' => $scope,
            'scopeCounts' => $scopeCounts,
            'periods' => $periods,
            'tab' => $tab,
            'periodCounts' => $periodCounts,
            'checklist' => $checklist,
            'checklistFallback' => $checklistFallback,
            'overdueAlerts' => $overdueAlerts,
            'importantAlerts' => $importantAlerts,
            'pendingRequests' => $pendingRequests,
            'weekDays' => $weekDays,
            'monthLabel' => $monthLabel,
            'prevWeek' => $prevWeek,
            'nextWeek' => $nextWeek,
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'deleted' => Yii::$app->request->get('deleted') === '1',
            'moved' => Yii::$app->request->get('moved') === '1',
            'boardSaved' => Yii::$app->request->get('boardSaved') === '1',
            'boardDeleted' => Yii::$app->request->get('boardDeleted') === '1',
            'checklistSaved' => Yii::$app->request->get('checklistSaved') === '1',
            'checklistDeleted' => Yii::$app->request->get('checklistDeleted') === '1',
            'checklistReset' => Yii::$app->request->get('checklistReset') === '1',
            'requestDecision' => (string)Yii::$app->request->get('requestDecision', ''),
        ]);
    }

    public function actionCreate($status = null, $due_date = null, $request = null, $board = null)
    {
        $user = Yii::$app->user->identity;
        $isRequestMode = $request === '1';

        $task = new Task();
        $task->creator_id = (int)$user->id;
        $task->assignee_id = $isRequestMode ? null : (int)$user->id;
        $task->status = is_string($status) && isset(Task::STATUSES[$status]) ? $status : Task::STATUS_TODO;
        $task->priority = Task::PRIORITY_NORMAL;
        if ($board !== null && is_numeric($board) && (int)$board > 0) {
            $task->board_id = (int)$board;
        }
        if (is_string($due_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
            $task->due_date = $due_date;
        }

        if ($task->load(Yii::$app->request->post()) && $task->save()) {
            $this->sendAssignmentNotifications($task, true, null);
            return $this->redirect(['view', 'id' => $task->id, 'created' => '1']);
        }

        $this->view->setPageTitle($isRequestMode ? 'Solicitar tarefa' : 'Nova tarefa');

        return $this->render('create', [
            'task' => $task,
            'assignees' => Task::assigneeOptions(),
            'boards' => TaskBoard::options(),
            'isRequestMode' => $isRequestMode,
        ]);
    }

    public function actionUpdate($id)
    {
        $task = $this->findTask((int)$id);
        $user = Yii::$app->user->identity;

        if (!$task->canEdit($user)) {
            throw new ForbiddenHttpException('Você não pode editar esta tarefa.');
        }

        $previousAssignee = (int)$task->assignee_id;

        if ($task->load(Yii::$app->request->post()) && $task->save()) {
            $this->sendAssignmentNotifications($task, false, $previousAssignee);
            return $this->redirect(['view', 'id' => $task->id, 'updated' => '1']);
        }

        $this->view->setPageTitle('Editar tarefa');

        return $this->render('update', [
            'task' => $task,
            'assignees' => Task::assigneeOptions(),
            'boards' => TaskBoard::options(),
        ]);
    }

    public function actionView($id)
    {
        $task = $this->findTask((int)$id);
        $user = Yii::$app->user->identity;

        if (!$task->canView($user)) {
            throw new ForbiddenHttpException('Você não pode ver esta tarefa.');
        }

        $this->view->setPageTitle($task->title);

        return $this->render('view', [
            'task' => $task,
            'assigneeStats' => Task::statsFor($task->assignee),
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'moved' => Yii::$app->request->get('moved') === '1',
        ]);
    }

    /**
     * Moves a task to another kanban column. Accepts AJAX (drag and drop) and
     * regular form posts (the status buttons on the task page).
     */
    public function actionMove($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para mover a tarefa.');
        }

        $task = $this->findTask((int)$id);
        $user = Yii::$app->user->identity;

        if (!$task->canMove($user)) {
            throw new ForbiddenHttpException('Você não pode mover esta tarefa.');
        }

        $status = Yii::$app->request->post('status', '');

        if (!is_string($status) || !isset(Task::STATUSES[$status])) {
            if (Yii::$app->request->isAjax) {
                return $this->asJson(['ok' => false, 'message' => 'Situação inválida.']);
            }

            return $this->redirect(['view', 'id' => $task->id]);
        }

        $wasDone = $task->isDone();
        $task->status = $status;
        $task->position = Task::nextPosition($status);
        $task->save(false);

        if (!$wasDone && $task->isDone()
            && (int)$task->creator_id !== (int)$task->assignee_id) {
            (new TaskCompleted(['source' => $task]))
                ->from($user)
                ->send($task->creator);
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            return $this->asJson([
                'ok' => true,
                'status' => $task->status,
                'statusLabel' => $task->getStatusLabel(),
                'assigneeId' => (int)$task->assignee_id,
                'stats' => Task::statsFor($task->assignee),
            ]);
        }

        return $this->redirect(['view', 'id' => $task->id, 'moved' => '1']);
    }

    /**
     * Accepts or declines a pending task request assigned to the user.
     */
    public function actionRespond($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para responder à solicitação.');
        }

        $task = $this->findTask((int)$id);
        $user = Yii::$app->user->identity;

        if (!$task->canRespondRequest($user)) {
            throw new ForbiddenHttpException('Você não pode responder a esta solicitação de tarefa.');
        }

        $decision = (string)Yii::$app->request->post('decision', '');
        if (!in_array($decision, ['accept', 'decline'], true)) {
            if (Yii::$app->request->isAjax) {
                return $this->asJson(['ok' => false, 'message' => 'Decisão inválida.']);
            }
            return $this->redirect(['index']);
        }

        $task->request_status = $decision === 'accept' ? Task::REQUEST_ACCEPTED : Task::REQUEST_DECLINED;
        $task->save(false);

        if ($task->creator !== null && (int)$task->creator_id !== (int)$user->id) {
            try {
                (new \humhub\modules\tasks\notifications\TaskRequestResponded(['source' => $task]))
                    ->from($user)
                    ->send($task->creator);
            } catch (\Throwable $e) {
                Yii::warning('TaskRequestResponded notification failed: ' . $e->getMessage(), 'tasks');
            }
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return $this->asJson([
                'ok' => true,
                'decision' => $decision,
                'requestStatus' => $task->request_status,
                'pendingCount' => count(Task::pendingRequests($user, 50)),
            ]);
        }

        return $this->redirect(['index', 'requestDecision' => $decision]);
    }

    public function actionDelete($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para excluir a tarefa.');
        }

        $task = $this->findTask((int)$id);
        $user = Yii::$app->user->identity;

        if (!$task->canDelete($user)) {
            throw new ForbiddenHttpException('Você não pode excluir esta tarefa.');
        }

        $task->delete();

        return $this->redirect(['index', 'deleted' => '1']);
    }

    /* -----------------------------------------------------------------
     *  Project Kanban Boards (multi-board support)
     * --------------------------------------------------------------- */

    public function actionBoardCreate()
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para criar o projeto.');
        }

        $board = new TaskBoard();
        $board->creator_id = (int)Yii::$app->user->id;
        $board->name = (string)Yii::$app->request->post('name', '');
        $board->description = (string)Yii::$app->request->post('description', '');
        $board->color = (string)Yii::$app->request->post('color', 'blue');
        $board->icon = (string)Yii::$app->request->post('icon', 'fa-columns');

        if ($board->save()) {
            return $this->redirect(['index', 'view' => 'board', 'board' => $board->id, 'boardSaved' => '1']);
        }

        return $this->redirect(['index', 'view' => 'board']);
    }

    public function actionBoardUpdate($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para atualizar o projeto.');
        }

        $board = $this->findBoard((int)$id);
        $user = Yii::$app->user->identity;
        if (!$board->canManage($user)) {
            throw new ForbiddenHttpException('Você não pode editar este projeto.');
        }

        $board->name = (string)Yii::$app->request->post('name', $board->name);
        $board->description = (string)Yii::$app->request->post('description', $board->description);
        $board->color = (string)Yii::$app->request->post('color', $board->color);
        $board->icon = (string)Yii::$app->request->post('icon', $board->icon);
        $board->save();

        return $this->redirect(['index', 'view' => 'board', 'board' => $board->id, 'boardSaved' => '1']);
    }

    public function actionBoardDelete($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para excluir o projeto.');
        }

        $board = $this->findBoard((int)$id);
        $user = Yii::$app->user->identity;
        if (!$board->canManage($user)) {
            throw new ForbiddenHttpException('Você não pode excluir este projeto.');
        }

        // Preserve existing tasks & checklists by unlinking them safely
        Task::updateAll(['board_id' => null], ['board_id' => (int)$board->id]);
        TaskChecklist::updateAll(['board_id' => null], ['board_id' => (int)$board->id]);
        $board->delete();

        return $this->redirect(['index', 'view' => 'board', 'boardDeleted' => '1']);
    }

    /* -----------------------------------------------------------------
     *  Standalone Checklists & Checklist Items
     * --------------------------------------------------------------- */

    public function actionChecklistCreate()
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para criar o checklist.');
        }

        $checklist = new TaskChecklist();
        $checklist->creator_id = (int)Yii::$app->user->id;
        $checklist->title = (string)Yii::$app->request->post('title', '');
        $checklist->description = (string)Yii::$app->request->post('description', '');
        $checklist->board_id = Yii::$app->request->post('board_id') ?: null;
        $checklist->color = (string)Yii::$app->request->post('color', 'blue');
        $checklist->due_date = Yii::$app->request->post('due_date') ?: null;

        if ($checklist->save()) {
            $rawItems = (string)Yii::$app->request->post('items_text', '');
            $lines = preg_split('/\r\n|\r|\n/', $rawItems) ?: [];
            $pos = 1;
            foreach ($lines as $line) {
                $clean = trim($line);
                if ($clean === '') {
                    continue;
                }
                $item = new TaskChecklistItem();
                $item->checklist_id = (int)$checklist->id;
                $item->title = mb_substr($clean, 0, 255, 'UTF-8');
                $item->position = $pos++;
                $item->save();
            }

            $params = ['index', 'view' => 'checklists', 'checklistSaved' => '1'];
            if ($checklist->board_id) {
                $params['board'] = (int)$checklist->board_id;
            }
            return $this->redirect($params);
        }

        return $this->redirect(['index', 'view' => 'checklists']);
    }

    public function actionChecklistDelete($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para excluir o checklist.');
        }

        $checklist = $this->findChecklist((int)$id);
        $user = Yii::$app->user->identity;
        if (!$checklist->canManage($user)) {
            throw new ForbiddenHttpException('Você não pode excluir este checklist.');
        }

        TaskChecklistItem::deleteAll(['checklist_id' => (int)$checklist->id]);
        $checklist->delete();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return $this->asJson(['ok' => true]);
        }

        return $this->redirect(['index', 'view' => 'checklists', 'checklistDeleted' => '1']);
    }

    public function actionChecklistReset($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para resetar o checklist.');
        }

        $checklist = $this->findChecklist((int)$id);
        TaskChecklistItem::updateAll(
            ['is_done' => 0, 'completed_at' => null],
            ['checklist_id' => (int)$checklist->id]
        );

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $checklist->refresh();
            return $this->asJson(['ok' => true, 'progress' => $checklist->getProgress()]);
        }

        return $this->redirect(['index', 'view' => 'checklists', 'checklistReset' => '1']);
    }

    public function actionChecklistItemAdd($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para adicionar item.');
        }

        $checklist = $this->findChecklist((int)$id);
        $title = trim((string)Yii::$app->request->post('title', ''));

        if ($title === '') {
            if (Yii::$app->request->isAjax) {
                return $this->asJson(['ok' => false, 'message' => 'Digite o texto do item.']);
            }
            return $this->redirect(['index', 'view' => 'checklists']);
        }

        $item = new TaskChecklistItem();
        $item->checklist_id = (int)$checklist->id;
        $item->title = mb_substr($title, 0, 255, 'UTF-8');
        $item->is_done = 0;
        $item->save();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $checklist->refresh();
            return $this->asJson([
                'ok' => true,
                'item' => [
                    'id' => (int)$item->id,
                    'title' => $item->title,
                    'isDone' => false,
                ],
                'progress' => $checklist->getProgress(),
            ]);
        }

        return $this->redirect(['index', 'view' => 'checklists']);
    }

    public function actionChecklistItemToggle($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para atualizar item.');
        }

        $item = TaskChecklistItem::findOne((int)$id);
        if ($item === null) {
            throw new NotFoundHttpException('Item do checklist não encontrado.');
        }

        $donePost = Yii::$app->request->post('is_done', null);
        if ($donePost !== null) {
            $item->is_done = ((string)$donePost === '1' || $donePost === true) ? 1 : 0;
        } else {
            $item->is_done = ((int)$item->is_done === 1) ? 0 : 1;
        }
        $item->save(false);

        $checklist = $this->findChecklist((int)$item->checklist_id);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return $this->asJson([
                'ok' => true,
                'id' => (int)$item->id,
                'isDone' => (int)$item->is_done === 1,
                'progress' => $checklist->getProgress(),
            ]);
        }

        return $this->redirect(['index', 'view' => 'checklists']);
    }

    public function actionChecklistItemDelete($id)
    {
        if (!Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Use POST para excluir item.');
        }

        $item = TaskChecklistItem::findOne((int)$id);
        if ($item === null) {
            throw new NotFoundHttpException('Item do checklist não encontrado.');
        }

        $checklistId = (int)$item->checklist_id;
        $item->delete();
        $checklist = $this->findChecklist($checklistId);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return $this->asJson([
                'ok' => true,
                'progress' => $checklist->getProgress(),
            ]);
        }

        return $this->redirect(['index', 'view' => 'checklists']);
    }

    private function findTask(int $id): Task
    {
        $task = Task::find()->with(['assignee', 'creator', 'board'])->where(['id' => $id])->one();

        if ($task === null) {
            throw new NotFoundHttpException('Tarefa não encontrada.');
        }

        return $task;
    }

    private function findBoard(int $id): TaskBoard
    {
        $board = TaskBoard::findOne($id);
        if ($board === null) {
            throw new NotFoundHttpException('Projeto não encontrado.');
        }
        return $board;
    }

    private function findChecklist(int $id): TaskChecklist
    {
        $checklist = TaskChecklist::find()->with(['items', 'board'])->where(['id' => $id])->one();
        if ($checklist === null) {
            throw new NotFoundHttpException('Checklist não encontrado.');
        }
        return $checklist;
    }

    /**
     * Sends the assignment, completion and overload warnings after a task is
     * created or reassigned.
     */
    private function sendAssignmentNotifications(Task $task, bool $isNew, ?int $previousAssignee): void
    {
        $me = Yii::$app->user->identity;
        $assignee = $task->assignee;
        $creator = $task->creator;

        if ($me === null || $assignee === null || $creator === null || $task->isDone()) {
            return;
        }

        $reassigned = !$isNew
            && $previousAssignee !== null
            && $previousAssignee !== (int)$task->assignee_id;
        $assignedToOther = (int)$task->assignee_id !== (int)$task->creator_id;

        if ($assignedToOther && ($isNew || $reassigned)) {
            if ($task->request_status === Task::REQUEST_PENDING) {
                (new \humhub\modules\tasks\notifications\TaskRequested(['source' => $task]))
                    ->from($me)
                    ->send($assignee);
            } else {
                (new TaskAssigned(['source' => $task]))
                    ->from($me)
                    ->send($assignee);
            }
        }

        if (($isNew || $reassigned) && (int)$assignee->id !== (int)$me->id) {
            $stats = Task::statsFor($assignee);

            if (!empty($stats['overloaded'])) {
                (new TaskOverloadLimit(['source' => $task, 'stats' => $stats]))
                    ->from($me)
                    ->payload(['stats' => $stats])
                    ->send($assignee);

                (new AssigneeOverloaded(['source' => $task, 'stats' => $stats]))
                    ->from($me)
                    ->payload(['stats' => $stats])
                    ->send($me);
            }
        }
    }
}
