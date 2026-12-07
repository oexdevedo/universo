<?php

namespace humhub\modules\lms\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * A course of the local learning area.
 *
 * Courses contain ordered lessons and are managed by an administrator or by
 * the instructor assigned to them. Only published courses appear in the
 * catalog.
 *
 * @property int $id
 * @property string $title
 * @property string $summary
 * @property string|null $description
 * @property string $category
 * @property string $level
 * @property int $duration_minutes
 * @property int $instructor_id
 * @property string $status
 * @property int $position
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read User $instructor
 * @property-read Lesson[] $lessons
 * @property-read Enrollment[] $enrollments
 */
class Course extends ActiveRecord
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Rascunho',
        self::STATUS_PUBLISHED => 'Publicado',
    ];

    public const LEVEL_BEGINNER = 'iniciante';
    public const LEVEL_INTERMEDIATE = 'intermediario';
    public const LEVEL_ADVANCED = 'avancado';

    public const LEVELS = [
        self::LEVEL_BEGINNER => 'Iniciante',
        self::LEVEL_INTERMEDIATE => 'Intermediário',
        self::LEVEL_ADVANCED => 'Avançado',
    ];

    public const CATEGORIES = [
        'organizacao_financeira' => 'Organização Financeira',
        'planejamento' => 'Planejamento',
        'investimentos' => 'Investimentos',
        'dividas' => 'Dívidas',
        'comportamento' => 'Comportamento',
        'atendimento' => 'Atendimento',
        'comunicacao' => 'Comunicação',
        'produtividade' => 'Produtividade',
        'dados' => 'Dados',
        'gestao' => 'Gestão',
        'compliance' => 'Compliance',
    ];

    public const CATEGORY_ICONS = [
        'organizacao_financeira' => 'fa-calculator',
        'planejamento' => 'fa-compass',
        'investimentos' => 'fa-line-chart',
        'dividas' => 'fa-balance-scale',
        'comportamento' => 'fa-heart',
        'atendimento' => 'fa-headphones',
        'comunicacao' => 'fa-comments-o',
        'produtividade' => 'fa-bolt',
        'dados' => 'fa-bar-chart',
        'gestao' => 'fa-sitemap',
        'compliance' => 'fa-shield',
    ];

    public const LEVEL_ICONS = [
        self::LEVEL_BEGINNER => 'fa-seedling',
        self::LEVEL_INTERMEDIATE => 'fa-line-chart',
        self::LEVEL_ADVANCED => 'fa-trophy',
    ];

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'lms_course';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title'], 'string', 'max' => 180],
            [['summary'], 'string', 'max' => 300],
            [['description'], 'string', 'max' => 8000],
            [['category'], 'in', 'range' => array_keys(self::CATEGORIES)],
            [['level'], 'in', 'range' => array_keys(self::LEVELS)],
            [['status'], 'in', 'range' => array_keys(self::STATUSES)],
            [['duration_minutes', 'position'], 'integer', 'min' => 0, 'max' => 10000],
            [['instructor_id'], 'required'],
            [['instructor_id'], 'integer'],
            [['instructor_id'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => ['instructor_id' => 'id'],
                'filter' => ['status' => User::STATUS_ENABLED],
                'message' => 'Escolha um instrutor ativo.',
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'title' => 'Título do curso',
            'summary' => 'Resumo',
            'description' => 'Descrição',
            'category' => 'Categoria',
            'level' => 'Nível',
            'duration_minutes' => 'Duração (minutos)',
            'instructor_id' => 'Instrutor',
            'status' => 'Publicação',
        ];
    }

    /**
     * @inheritdoc
     */
    public function beforeValidate()
    {
        if ($this->category === null || $this->category === '') {
            $this->category = 'organizacao_financeira';
        }

        if ($this->level === null || $this->level === '') {
            $this->level = self::LEVEL_BEGINNER;
        }

        if ($this->status === null || $this->status === '') {
            $this->status = self::STATUS_DRAFT;
        }

        if ($this->summary === null) {
            $this->summary = '';
        }

        if ($this->duration_minutes === null || $this->duration_minutes === '') {
            $this->duration_minutes = 0;
        }

        if ($this->position === null || $this->position === '') {
            $this->position = 0;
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
        $this->summary = (string)($this->summary ?? '');
        $this->duration_minutes = (int)($this->duration_minutes ?: 0);
        $this->instructor_id = (int)($this->instructor_id ?: Yii::$app->user->id);

        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            $this->position = (int)($this->position ?: static::nextPosition());
        }

        $this->updated_at = $now;

        return true;
    }

    /**
     * @return ActiveQuery
     */
    public function getInstructor()
    {
        return $this->hasOne(User::class, ['id' => 'instructor_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getLessons()
    {
        return $this->hasMany(Lesson::class, ['course_id' => 'id'])
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * @return ActiveQuery
     */
    public function getEnrollments()
    {
        return $this->hasMany(Enrollment::class, ['course_id' => 'id']);
    }

    public function getCategoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getCategoryIcon(): string
    {
        return self::CATEGORY_ICONS[$this->category] ?? 'fa-book';
    }

    public function getLevelLabel(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function getLevelIcon(): string
    {
        return self::LEVEL_ICONS[$this->level] ?? 'fa-signal';
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function getLessonCount(): int
    {
        return (int)$this->getLessons()->count();
    }

    public function getVideoLessonCount(): int
    {
        if ($this->isRelationPopulated('lessons')) {
            $count = 0;
            foreach ($this->lessons as $lesson) {
                if ($lesson->hasVideo()) {
                    $count++;
                }
            }
            return $count;
        }

        return (int)$this->getLessons()
            ->andWhere(['not', ['video_url' => null]])
            ->andWhere(['<>', 'video_url', ''])
            ->count();
    }

    /**
     * Total time of the course. Uses the sum of the lessons when they have
     * durations, otherwise the time informed on the course itself.
     */
    public function getTotalMinutes(): int
    {
        $sum = (int)$this->getLessons()->sum('duration_minutes');

        if ($sum > 0) {
            return $sum;
        }

        return (int)$this->duration_minutes;
    }

    public function getDurationLabel(): string
    {
        return static::formatMinutes($this->getTotalMinutes());
    }

    public static function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);

        if ($minutes <= 0) {
            return 'Sem duração';
        }

        if ($minutes < 60) {
            return $minutes . ' min';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest > 0 ? $hours . 'h ' . $rest . 'min' : $hours . 'h';
    }

    public function getEnrolledCount(): int
    {
        return (int)$this->getEnrollments()->count();
    }

    public function getCompletedCount(): int
    {
        return (int)$this->getEnrollments()
            ->andWhere(['status' => Enrollment::STATUS_COMPLETED])
            ->count();
    }

    public function getCompletionRate(): int
    {
        $enrolled = $this->getEnrolledCount();

        if ($enrolled === 0) {
            return 0;
        }

        return (int)round(($this->getCompletedCount() / $enrolled) * 100);
    }

    public function getUrl($absolute = false): string
    {
        return Url::to(['/lms/default/view', 'id' => $this->id], $absolute);
    }

    public function getManageUrl($absolute = false): string
    {
        return Url::to(['/lms/manage/update', 'id' => $this->id], $absolute);
    }

    /**
     * Only administrators and the assigned instructor can manage a course.
     */
    public function canManage(?User $user = null): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isSystemAdmin() || (int)$this->instructor_id === (int)$user->id;
    }

    public function getEnrollmentFor(?User $user = null): ?Enrollment
    {
        if ($user === null) {
            return null;
        }

        return Enrollment::find()
            ->where(['course_id' => (int)$this->id, 'user_id' => (int)$user->id])
            ->one();
    }

    /**
     * First lesson the user still has to finish, or the last lesson when the
     * course is already complete. Null for an empty course.
     */
    public function getContinueLesson(?User $user = null): ?Lesson
    {
        $lessons = $this->getLessons()->all();

        if (empty($lessons)) {
            return null;
        }

        $enrollment = $this->getEnrollmentFor($user);

        if ($enrollment === null) {
            return $lessons[0];
        }

        $completed = $enrollment->getCompletedLessonIds();

        foreach ($lessons as $lesson) {
            if (!in_array((int)$lesson->id, $completed, true)) {
                return $lesson;
            }
        }

        return $lessons[0];
    }

    /**
     * @return ActiveQuery
     */
    public static function findPublished(): ActiveQuery
    {
        return static::find()
            ->andWhere(['status' => self::STATUS_PUBLISHED])
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public static function nextPosition(): int
    {
        return (int)static::find()->max('position') + 1;
    }

    /**
     * @return array<int, string> active users indexed by id
     */
    public static function instructorOptions(): array
    {
        $users = User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->joinWith('profile')
            ->orderBy(['profile.firstname' => SORT_ASC, 'profile.lastname' => SORT_ASC])
            ->all();

        $options = [];

        foreach ($users as $user) {
            $options[(int)$user->id] = $user->displayName;
        }

        return $options;
    }
}
