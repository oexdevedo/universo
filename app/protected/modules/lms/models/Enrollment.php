<?php

namespace humhub\modules\lms\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * The link between a student and a course, including progress, certificate and
 * the last opened lesson.
 *
 * @property int $id
 * @property int $course_id
 * @property int $user_id
 * @property string $status
 * @property string|null $certificate_code
 * @property int|null $last_lesson_id
 * @property int $enrolled_at
 * @property int $updated_at
 * @property int|null $completed_at
 *
 * @property-read Course $course
 * @property-read User $user
 * @property-read Lesson $lastLesson
 */
class Enrollment extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Em andamento',
        self::STATUS_COMPLETED => 'Concluído',
    ];

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'lms_enrollment';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['course_id', 'user_id'], 'required'],
            [['course_id', 'user_id', 'last_lesson_id'], 'integer'],
            [['course_id'], 'exist',
                'targetClass' => Course::class,
                'targetAttribute' => ['course_id' => 'id'],
            ],
            [['user_id'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
            ],
            [['status'], 'in', 'range' => array_keys(self::STATUSES)],
            [['certificate_code'], 'string', 'max' => 40],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'status' => 'Situação',
            'certificate_code' => 'Código do certificado',
            'enrolled_at' => 'Matriculado em',
            'completed_at' => 'Concluído em',
        ];
    }

    /**
     * @inheritdoc
     */
    public function beforeValidate()
    {
        if ($this->status === null || $this->status === '') {
            $this->status = self::STATUS_ACTIVE;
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
            $this->enrolled_at = $this->enrolled_at ?: $now;
        }

        $this->updated_at = $now;

        return true;
    }

    /**
     * @return ActiveQuery
     */
    public function getCourse()
    {
        return $this->hasOne(Course::class, ['id' => 'course_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getLastLesson()
    {
        return $this->hasOne(Lesson::class, ['id' => 'last_lesson_id']);
    }

    /**
     * Finds the enrollment of a user in a course or creates a new one.
     */
    public static function findOrCreate(Course $course, User $user): self
    {
        $enrollment = static::find()
            ->where(['course_id' => (int)$course->id, 'user_id' => (int)$user->id])
            ->one();

        if ($enrollment !== null) {
            return $enrollment;
        }

        $enrollment = new static();
        $enrollment->course_id = (int)$course->id;
        $enrollment->user_id = (int)$user->id;
        $enrollment->status = self::STATUS_ACTIVE;
        $enrollment->enrolled_at = time();
        $enrollment->save(false);

        return $enrollment;
    }

    /**
     * @return int[] completed lesson ids of this student in this course
     */
    public function getCompletedLessonIds(): array
    {
        $ids = LessonCompletion::find()
            ->select('lms_lesson_completion.lesson_id')
            ->innerJoin('lms_lesson', 'lms_lesson.id = lms_lesson_completion.lesson_id')
            ->where([
                'lms_lesson.course_id' => (int)$this->course_id,
                'lms_lesson_completion.user_id' => (int)$this->user_id,
            ])
            ->column();

        return array_map('intval', $ids);
    }

    public function getCompletedCount(): int
    {
        return count($this->getCompletedLessonIds());
    }

    public function getTotalLessons(): int
    {
        return (int)Lesson::find()
            ->where(['course_id' => (int)$this->course_id])
            ->count();
    }

    public function getProgressPercent(): int
    {
        $total = $this->getTotalLessons();

        if ($total === 0) {
            return 0;
        }

        return (int)min(100, round(($this->getCompletedCount() / $total) * 100));
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isLessonCompleted(int $lessonId): bool
    {
        return in_array($lessonId, $this->getCompletedLessonIds(), true);
    }

    /**
     * Marks a lesson as completed and refreshes the enrollment progress.
     *
     * @return bool true when this call completed the whole course
     */
    public function completeLesson(Lesson $lesson): bool
    {
        if ((int)$lesson->course_id !== (int)$this->course_id) {
            return false;
        }

        $completion = LessonCompletion::find()
            ->where(['lesson_id' => (int)$lesson->id, 'user_id' => (int)$this->user_id])
            ->one();

        if ($completion === null) {
            $completion = new LessonCompletion();
            $completion->lesson_id = (int)$lesson->id;
            $completion->user_id = (int)$this->user_id;
            $completion->completed_at = time();
            $completion->save(false);
        }

        $this->last_lesson_id = (int)$lesson->id;
        $this->save(false);

        if ($this->isCompleted()) {
            return false;
        }

        if ($this->getProgressPercent() >= 100) {
            $this->markCompleted();

            return true;
        }

        return false;
    }

    public function markCompleted(): void
    {
        if ($this->isCompleted()) {
            return;
        }

        $this->status = self::STATUS_COMPLETED;
        $this->completed_at = time();
        $this->certificate_code = $this->certificate_code ?: static::generateCertificateCode();
        $this->save(false);
    }

    public static function generateCertificateCode(): string
    {
        do {
            $code = 'LMS-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        } while (static::find()->where(['certificate_code' => $code])->exists());

        return $code;
    }

    /**
     * Lesson the student should open next: the first unfinished one, or the
     * first lesson when everything is done.
     */
    public function getNextLesson(): ?Lesson
    {
        $lessons = Lesson::find()
            ->where(['course_id' => (int)$this->course_id])
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        if (empty($lessons)) {
            return null;
        }

        $completed = $this->getCompletedLessonIds();

        foreach ($lessons as $lesson) {
            if (!in_array((int)$lesson->id, $completed, true)) {
                return $lesson;
            }
        }

        return $lessons[0];
    }

    public function getCertificateUrl($absolute = false): string
    {
        return Url::to(['/lms/default/certificate', 'id' => $this->course_id], $absolute);
    }

    public function getCompletedAtLabel(): ?string
    {
        return $this->completed_at
            ? Yii::$app->formatter->asDate((int)$this->completed_at, 'medium')
            : null;
    }

    public function getEnrolledAtLabel(): string
    {
        return Yii::$app->formatter->asDate((int)$this->enrolled_at, 'medium');
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
