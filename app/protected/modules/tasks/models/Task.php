<?php

namespace humhub\modules\tasks\models;

use humhub\modules\tasks\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * A single task.
 *
 * Tasks can be created for oneself or delegated to another member. While they
 * are not done they count towards the assignee's workload; the priority defines
 * how many load points the task carries.
 *
 * @property int $id
 * @property int|null $board_id
 * @property string $title
 * @property string|null $description
 * @property string $status
 * @property string $priority
 * @property string $request_status
 * @property int $creator_id
 * @property int $assignee_id
 * @property int|null $due_at
 * @property int|null $completed_at
 * @property int $position
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read TaskBoard|null $board
 * @property-read User $assignee
 * @property-read User $creator
 */
class Task extends ActiveRecord
{
    public const STATUS_TODO = 'todo';
    public const STATUS_DOING = 'doing';
    public const STATUS_REVIEW = 'review';
    public const STATUS_DONE = 'done';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    public const REQUEST_NONE = 'none';
    public const REQUEST_PENDING = 'pending';
    public const REQUEST_ACCEPTED = 'accepted';
    public const REQUEST_DECLINED = 'declined';

    public const REQUEST_STATUSES = [
        self::REQUEST_NONE => 'Direta',
        self::REQUEST_PENDING => 'Solicitação pendente',
        self::REQUEST_ACCEPTED => 'Aceita',
        self::REQUEST_DECLINED => 'Recusada',
    ];

    public const STATUSES = [
        self::STATUS_TODO => 'A fazer',
        self::STATUS_DOING => 'Em andamento',
        self::STATUS_REVIEW => 'Em revisão',
        self::STATUS_DONE => 'Concluída',
    ];

    public const STATUS_ICONS = [
        self::STATUS_TODO => 'fa-inbox',
        self::STATUS_DOING => 'fa-play-circle',
        self::STATUS_REVIEW => 'fa-eye',
        self::STATUS_DONE => 'fa-check-circle',
    ];

    public const STATUS_HINTS = [
        self::STATUS_TODO => 'Ideias e tarefas ainda não iniciadas.',
        self::STATUS_DOING => 'O que está sendo feito agora.',
        self::STATUS_REVIEW => 'Aguardando revisão ou validação.',
        self::STATUS_DONE => 'Tarefas finalizadas.',
    ];

    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Baixa',
        self::PRIORITY_NORMAL => 'Normal',
        self::PRIORITY_HIGH => 'Alta',
        self::PRIORITY_URGENT => 'Urgente',
    ];

    public const PRIORITY_ICONS = [
        self::PRIORITY_LOW => 'fa-angle-down',
        self::PRIORITY_NORMAL => 'fa-minus',
        self::PRIORITY_HIGH => 'fa-angle-up',
        self::PRIORITY_URGENT => 'fa-exclamation',
    ];

    /**
     * Load points carried by each active task.
     */
    public const PRIORITY_WEIGHTS = [
        self::PRIORITY_LOW => 1,
        self::PRIORITY_NORMAL => 2,
        self::PRIORITY_HIGH => 3,
        self::PRIORITY_URGENT => 4,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_TODO,
        self::STATUS_DOING,
        self::STATUS_REVIEW,
    ];

    /**
     * Date windows used by the board tabs. "Hoje" also brings overdue tasks
     * that still need attention; "week" covers the next seven days.
     */
    public const PERIODS = [
        'today' => 'Hoje',
        'week' => 'Esta semana',
        'all' => 'Todas',
    ];

    /**
     * @var string|null date used by the form (Y-m-d). Converted to due_at,
     * stored as the last second of the chosen day.
     */
    public $due_date;

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'task';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title'], 'string', 'max' => 180],
            [['description'], 'string', 'max' => 4000],
            [['status'], 'in', 'range' => array_keys(self::STATUSES)],
            [['priority'], 'in', 'range' => array_keys(self::PRIORITIES)],
            [['request_status'], 'in', 'range' => array_keys(self::REQUEST_STATUSES)],
            [['assignee_id'], 'required'],
            [['assignee_id', 'creator_id', 'position', 'board_id'], 'integer'],
            [['board_id'], 'exist',
                'targetClass' => TaskBoard::class,
                'targetAttribute' => ['board_id' => 'id'],
                'skipOnEmpty' => true,
            ],
            [['assignee_id'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => ['assignee_id' => 'id'],
                'filter' => ['status' => User::STATUS_ENABLED],
                'message' => 'Escolha uma pessoa ativa.',
            ],
            [['due_date'], 'validateDueDate'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'board_id' => 'Projeto (Quadro)',
            'title' => 'Título',
            'description' => 'Descrição',
            'status' => 'Situação',
            'priority' => 'Prioridade',
            'assignee_id' => 'Responsável',
            'due_date' => 'Prazo',
        ];
    }

    /**
     * @inheritdoc
     */
    public function beforeValidate()
    {
        if ($this->status === null || $this->status === '') {
            $this->status = self::STATUS_TODO;
        }

        if ($this->priority === null || $this->priority === '') {
            $this->priority = self::PRIORITY_NORMAL;
        }

        if ($this->request_status === null || $this->request_status === '') {
            $this->request_status = self::REQUEST_NONE;
        }

        if ($this->board_id === '' || $this->board_id === null || (int)$this->board_id <= 0) {
            $this->board_id = null;
        }

        return parent::beforeValidate();
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $now = time();

        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            $this->creator_id = $this->creator_id ?: (int)Yii::$app->user->id;
            $this->assignee_id = $this->assignee_id ?: $this->creator_id;

            if ((int)$this->assignee_id !== (int)$this->creator_id && ($this->request_status === null || $this->request_status === self::REQUEST_NONE)) {
                $this->request_status = self::REQUEST_PENDING;
            }

            if (!$this->position) {
                $this->position = static::nextPosition($this->status);
            }
        }

        $this->updated_at = $now;

        if ($this->status === self::STATUS_DONE) {
            $this->completed_at = $this->completed_at ?: $now;
            if ($this->request_status === self::REQUEST_PENDING) {
                $this->request_status = self::REQUEST_ACCEPTED;
            }
        } else {
            $this->completed_at = null;
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    public function afterFind()
    {
        parent::afterFind();
        $this->due_date = $this->due_at
            ? date('Y-m-d', (int)$this->due_at)
            : '';
    }

    /**
     * Validates the form date and stores it as the end of the chosen day.
     */
    public function validateDueDate($attribute)
    {
        $value = trim((string)$this->due_date);

        if ($value === '') {
            $this->due_at = null;
            return;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone(Yii::$app->timeZone));

        if ($date === false || $date->format('Y-m-d') !== $value) {
            $this->addError($attribute, 'Informe uma data válida.');
            return;
        }

        $this->due_at = $date->setTime(23, 59, 59)->getTimestamp();
    }

    /**
     * @return ActiveQuery
     */
    public function getBoard()
    {
        return $this->hasOne(TaskBoard::class, ['id' => 'board_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getAssignee()
    {
        return $this->hasOne(User::class, ['id' => 'assignee_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getCreator()
    {
        return $this->hasOne(User::class, ['id' => 'creator_id']);
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusIcon(): string
    {
        return self::STATUS_ICONS[$this->status] ?? 'fa-circle-o';
    }

    public function getPriorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? $this->priority;
    }

    public function getPriorityIcon(): string
    {
        return self::PRIORITY_ICONS[$this->priority] ?? 'fa-minus';
    }

    public function getPriorityWeight(): int
    {
        return (int)(self::PRIORITY_WEIGHTS[$this->priority] ?? 2);
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isOverdue(): bool
    {
        return !$this->isDone() && !empty($this->due_at) && (int)$this->due_at < time();
    }

    public function getOverdueDays(): int
    {
        if (!$this->isOverdue() || empty($this->due_at)) {
            return 0;
        }

        $todayTs = (int)strtotime('today');
        $dueDayTs = (int)strtotime(date('Y-m-d', (int)$this->due_at));
        return max(1, (int)floor(($todayTs - $dueDayTs) / 86400));
    }

    public function isImportant(): bool
    {
        return !$this->isDone() && in_array($this->priority, [self::PRIORITY_URGENT, self::PRIORITY_HIGH], true);
    }

    public function isPendingRequest(): bool
    {
        return !$this->isDone() && $this->request_status === self::REQUEST_PENDING;
    }

    public function isDeclinedRequest(): bool
    {
        return $this->request_status === self::REQUEST_DECLINED;
    }

    public function getRequestStatusLabel(): string
    {
        return self::REQUEST_STATUSES[$this->request_status] ?? 'Direta';
    }

    public function canRespondRequest(?User $user = null): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isSystemAdmin() || (int)$this->assignee_id === (int)$user->id;
    }

    public function isCompletedLate(): bool
    {
        return $this->isDone()
            && !empty($this->completed_at)
            && !empty($this->due_at)
            && (int)$this->completed_at > (int)$this->due_at;
    }

    /**
     * @return string one of overdue, today, soon, normal, none
     */
    public function getDueTone(): string
    {
        if (empty($this->due_at)) {
            return 'none';
        }

        if ($this->isOverdue()) {
            return 'overdue';
        }

        $today = date('Y-m-d');
        $due = date('Y-m-d', (int)$this->due_at);

        if ($due === $today) {
            return 'today';
        }

        if (strtotime($due . ' 23:59:59') - time() <= 2 * 86400) {
            return 'soon';
        }

        return 'normal';
    }

    public function getDueLabel(): string
    {
        if (empty($this->due_at)) {
            return 'Sem prazo';
        }

        $due = date('Y-m-d', (int)$this->due_at);
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        if ($due === $today) {
            return 'Hoje';
        }

        if ($due === $tomorrow) {
            return 'Amanhã';
        }

        return Yii::$app->formatter->asDate((int)$this->due_at, 'short');
    }

    public function getCompletedLabel(): ?string
    {
        return $this->completed_at
            ? Yii::$app->formatter->asDatetime((int)$this->completed_at, 'short')
            : null;
    }

    public function getDescriptionExcerpt(int $length = 120): string
    {
        $text = trim((string)preg_replace('/\s+/', ' ', (string)$this->description));

        return mb_strlen($text) > $length
            ? mb_substr($text, 0, $length - 1) . '…'
            : $text;
    }

    public function getUrl($absolute = false): string
    {
        return Url::to(['/tasks/default/view', 'id' => $this->id], $absolute);
    }

    public function canView(?User $user = null): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isSystemAdmin()
            || (int)$this->assignee_id === (int)$user->id
            || (int)$this->creator_id === (int)$user->id;
    }

    public function canEdit(?User $user = null): bool
    {
        return $this->canView($user);
    }

    public function canDelete(?User $user = null): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isSystemAdmin() || (int)$this->creator_id === (int)$user->id;
    }

    public function canMove(?User $user = null): bool
    {
        return $this->canView($user);
    }

    /**
     * Tasks a user may see: their own and the ones they delegated. Admins see
     * everything.
     */
    public static function findVisibleTo(?User $user = null): ActiveQuery
    {
        $query = static::find();

        if ($user === null) {
            return $query->andWhere('1 = 0');
        }

        if ($user->isSystemAdmin()) {
            return $query;
        }

        return $query->andWhere([
            'or',
            ['assignee_id' => (int)$user->id],
            ['creator_id' => (int)$user->id],
        ]);
    }

    public static function scopes(): array
    {
        return [
            'minhas' => 'Minhas tarefas',
            'delegadas' => 'Delegadas por mim',
            'concluidas' => 'Concluídas',
            'todas' => 'Todas',
        ];
    }

    public static function applyScope(ActiveQuery $query, string $scope, User $user): ActiveQuery
    {
        switch ($scope) {
            case 'delegadas':
                return $query
                    ->andWhere(['creator_id' => (int)$user->id])
                    ->andWhere(['<>', 'assignee_id', (int)$user->id]);
            case 'concluidas':
                return $query->andWhere([
                    'assignee_id' => (int)$user->id,
                    'status' => self::STATUS_DONE,
                ]);
            case 'todas':
                return $query;
            case 'minhas':
            default:
                return $query->andWhere(['assignee_id' => (int)$user->id]);
        }
    }

    /**
     * @return array<string, string> date tab id => label
     */
    public static function periods(): array
    {
        return self::PERIODS;
    }

    /**
     * Restricts a query to the selected date window. Overdue tasks are kept
     * inside "Hoje" and "Esta semana" so they are not hidden while pending.
     */
    public static function applyPeriod(ActiveQuery $query, string $period): ActiveQuery
    {
        $startOfToday = (int)strtotime('today');
        $endOfToday = (int)strtotime('tomorrow') - 1;
        $endOfWeek = $startOfToday + 7 * 86400 - 1;

        switch ($period) {
            case 'today':
                return $query->andWhere([
                    'or',
                    ['between', 'due_at', $startOfToday, $endOfToday],
                    ['and', ['<', 'due_at', $startOfToday], ['<>', 'status', self::STATUS_DONE]],
                ]);
            case 'week':
                return $query->andWhere([
                    'or',
                    ['between', 'due_at', $startOfToday, $endOfWeek],
                    ['and', ['<', 'due_at', $startOfToday], ['<>', 'status', self::STATUS_DONE]],
                ]);
            case 'all':
            default:
                return $query;
        }
    }

    /**
     * Active tasks assigned to the user that are due today or already overdue.
     *
     * @return Task[]
     */
    public static function todayChecklist(User $user, int $limit = 12): array
    {
        $endOfToday = (int)strtotime('tomorrow') - 1;

        return static::find()
            ->where(['assignee_id' => (int)$user->id])
            ->andWhere(['<>', 'status', self::STATUS_DONE])
            ->andWhere(['<>', 'request_status', self::REQUEST_DECLINED])
            ->andWhere(['<=', 'due_at', $endOfToday])
            ->with(['assignee', 'creator'])
            ->orderBy(['due_at' => SORT_ASC, 'id' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Active tasks assigned to the user ordered by the closest deadline, used
     * as a friendly fallback when nothing is due today.
     *
     * @return Task[]
     */
    public static function nextTasks(User $user, int $limit = 8): array
    {
        $tasks = static::find()
            ->where(['assignee_id' => (int)$user->id])
            ->andWhere(['<>', 'status', self::STATUS_DONE])
            ->andWhere(['<>', 'request_status', self::REQUEST_DECLINED])
            ->with(['assignee', 'creator'])
            ->all();

        usort($tasks, static function (Task $a, Task $b) {
            $aDue = $a->due_at ?: PHP_INT_MAX;
            $bDue = $b->due_at ?: PHP_INT_MAX;

            if ($aDue !== $bDue) {
                return $aDue <=> $bDue;
            }

            return $a->id <=> $b->id;
        });

        return array_slice($tasks, 0, $limit);
    }

    /**
     * Overdue active tasks visible to the user, prioritizing tasks assigned to them.
     *
     * @return Task[]
     */
    public static function overdueAlerts(User $user, int $limit = 6): array
    {
        $tasks = static::findVisibleTo($user)
            ->andWhere(['in', 'status', self::ACTIVE_STATUSES])
            ->andWhere(['<>', 'request_status', self::REQUEST_DECLINED])
            ->andWhere(['and', ['is not', 'due_at', null], ['<', 'due_at', time()]])
            ->with(['assignee', 'creator'])
            ->all();

        $uid = (int)$user->id;
        usort($tasks, static function (Task $a, Task $b) use ($uid) {
            $aMine = ((int)$a->assignee_id === $uid) ? 0 : 1;
            $bMine = ((int)$b->assignee_id === $uid) ? 0 : 1;
            if ($aMine !== $bMine) {
                return $aMine <=> $bMine;
            }
            if ((int)$a->due_at !== (int)$b->due_at) {
                return (int)$a->due_at <=> (int)$b->due_at;
            }
            return $b->getPriorityWeight() <=> $a->getPriorityWeight();
        });

        return array_slice($tasks, 0, $limit);
    }

    /**
     * Urgent and high-priority active tasks visible to the user (own tasks first).
     *
     * @return Task[]
     */
    public static function importantAlerts(User $user, int $limit = 6): array
    {
        $tasks = static::findVisibleTo($user)
            ->andWhere(['in', 'status', self::ACTIVE_STATUSES])
            ->andWhere(['<>', 'request_status', self::REQUEST_DECLINED])
            ->andWhere(['in', 'priority', [self::PRIORITY_URGENT, self::PRIORITY_HIGH]])
            ->with(['assignee', 'creator'])
            ->all();

        $uid = (int)$user->id;
        usort($tasks, static function (Task $a, Task $b) use ($uid) {
            $aMine = ((int)$a->assignee_id === $uid) ? 0 : 1;
            $bMine = ((int)$b->assignee_id === $uid) ? 0 : 1;
            if ($aMine !== $bMine) {
                return $aMine <=> $bMine;
            }
            $w = $b->getPriorityWeight() <=> $a->getPriorityWeight();
            if ($w !== 0) {
                return $w;
            }
            $aDue = $a->due_at ?: PHP_INT_MAX;
            $bDue = $b->due_at ?: PHP_INT_MAX;
            return $aDue <=> $bDue;
        });

        return array_slice($tasks, 0, $limit);
    }

    /**
     * Pending task requests addressed to the user (created by someone else).
     *
     * @return Task[]
     */
    public static function pendingRequests(User $user, int $limit = 8): array
    {
        return static::find()
            ->where([
                'assignee_id' => (int)$user->id,
                'request_status' => self::REQUEST_PENDING,
            ])
            ->andWhere(['<>', 'status', self::STATUS_DONE])
            ->andWhere(['<>', 'creator_id', (int)$user->id])
            ->with(['assignee', 'creator'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /**
     * Sorts a list of tasks inside a kanban column: priority first, then the
     * closest deadline.
     */
    public static function sortForBoard(array $tasks): array
    {
        usort($tasks, static function (Task $a, Task $b) {
            $weight = $b->getPriorityWeight() <=> $a->getPriorityWeight();

            if ($weight !== 0) {
                return $weight;
            }

            $aDue = $a->due_at ?: PHP_INT_MAX;
            $bDue = $b->due_at ?: PHP_INT_MAX;

            if ($aDue !== $bDue) {
                return $aDue <=> $bDue;
            }

            return $a->id <=> $b->id;
        });

        return $tasks;
    }

    /**
     * @return int next ordering position inside a column
     */
    public static function nextPosition(string $status): int
    {
        return (int)static::find()
            ->where(['status' => $status])
            ->max('position') + 1;
    }

    /**
     * Workload, priority breakdown and efficiency for the tasks assigned to a
     * user.
     *
     * Efficiency is weighted by priority and by on-time delivery: a late task
     * still counts as done, but only 60% of its weight. The result is the
     * share of weighted work that was completed, so it grows with the number
     * of tasks and reflects how much of the workload was delivered.
     *
     * @return array<string, mixed>
     */
    public static function statsFor(User $user): array
    {
        $tasks = static::find()
            ->where(['assignee_id' => (int)$user->id])
            ->all();

        return static::buildStats($tasks);
    }

    /**
     * @param Task[] $tasks
     * @return array<string, mixed>
     */
    public static function buildStats(array $tasks): array
    {
        $capacity = static::capacityPoints();

        $stats = [
            'total' => 0,
            'todo' => 0,
            'doing' => 0,
            'review' => 0,
            'done' => 0,
            'overdue' => 0,
            'dueSoon' => 0,
            'active' => 0,
            'delegated' => 0,
            'load' => 0,
            'capacity' => $capacity,
            'loadPercent' => 0,
            'weightedTotal' => 0.0,
            'weightedDone' => 0.0,
            'efficiency' => 0,
            'overloaded' => false,
            'warning' => false,
            'counts' => [
                self::PRIORITY_LOW => 0,
                self::PRIORITY_NORMAL => 0,
                self::PRIORITY_HIGH => 0,
                self::PRIORITY_URGENT => 0,
            ],
            'doneCounts' => [
                self::PRIORITY_LOW => 0,
                self::PRIORITY_NORMAL => 0,
                self::PRIORITY_HIGH => 0,
                self::PRIORITY_URGENT => 0,
            ],
        ];

        foreach ($tasks as $task) {
            $stats['total']++;
            $stats['counts'][$task->priority] = ($stats['counts'][$task->priority] ?? 0) + 1;

            $weight = $task->getPriorityWeight();
            $stats['weightedTotal'] += $weight;

            if ($task->isDone()) {
                $stats['done']++;
                $stats['doneCounts'][$task->priority] = ($stats['doneCounts'][$task->priority] ?? 0) + 1;
                $stats['weightedDone'] += $task->isCompletedLate() ? $weight * 0.6 : $weight;
                continue;
            }

            if (!$task->isActive()) {
                continue;
            }

            $stats['active']++;
            $stats['load'] += $weight;
            $stats[$task->status] = ($stats[$task->status] ?? 0) + 1;

            if ($task->isOverdue()) {
                $stats['overdue']++;
            } elseif ($task->getDueTone() === 'today' || $task->getDueTone() === 'soon') {
                $stats['dueSoon']++;
            }
        }

        if ($stats['weightedTotal'] > 0) {
            $stats['efficiency'] = (int)round(($stats['weightedDone'] / $stats['weightedTotal']) * 100);
        }

        if ($capacity > 0) {
            $stats['loadPercent'] = (int)min(100, round(($stats['load'] / $capacity) * 100));
            $stats['overloaded'] = $stats['load'] >= $capacity;
            $stats['warning'] = !$stats['overloaded'] && $stats['load'] >= (int)ceil($capacity * 0.8);
        }

        return $stats;
    }

    /**
     * Workload for every active member, sorted from the busiest to the
     * lightest. Used by the team panel and the overload warnings.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function workloadOverview(): array
    {
        $users = User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        if (empty($users)) {
            return [];
        }

        $tasks = static::find()
            ->where(['assignee_id' => array_map(static fn(User $user) => (int)$user->id, $users)])
            ->all();

        $grouped = [];

        foreach ($tasks as $task) {
            $grouped[(int)$task->assignee_id][] = $task;
        }

        $result = [];

        foreach ($users as $user) {
            $stats = static::buildStats($grouped[(int)$user->id] ?? []);
            $stats['user'] = $user;
            $result[] = $stats;
        }

        usort($result, static function (array $a, array $b) {
            if ($a['load'] === $b['load']) {
                return $b['total'] <=> $a['total'];
            }

            return $b['load'] <=> $a['load'];
        });

        return $result;
    }

    /**
     * @return array<int, string> active users indexed by id
     */
    public static function assigneeOptions(): array
    {
        $users = User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->orderBy(['profile.firstname' => SORT_ASC, 'profile.lastname' => SORT_ASC])
            ->joinWith('profile')
            ->all();

        $options = [];

        foreach ($users as $user) {
            $options[(int)$user->id] = $user->displayName;
        }

        return $options;
    }

    public static function capacityPoints(): int
    {
        $module = Yii::$app->getModule('tasks');

        if ($module instanceof Module) {
            return max(1, (int)$module->capacityPoints);
        }

        return 12;
    }
}
