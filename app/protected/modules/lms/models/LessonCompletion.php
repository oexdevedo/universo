<?php

namespace humhub\modules\lms\models;

use humhub\modules\user\models\User;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Records that a student finished a lesson.
 *
 * @property int $id
 * @property int $lesson_id
 * @property int $user_id
 * @property int $completed_at
 *
 * @property-read Lesson $lesson
 * @property-read User $user
 */
class LessonCompletion extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'lms_lesson_completion';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['lesson_id', 'user_id'], 'required'],
            [['lesson_id', 'user_id'], 'integer'],
            [['lesson_id'], 'exist',
                'targetClass' => Lesson::class,
                'targetAttribute' => ['lesson_id' => 'id'],
            ],
            [['user_id'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($insert && empty($this->completed_at)) {
            $this->completed_at = time();
        }

        return true;
    }

    /**
     * @return ActiveQuery
     */
    public function getLesson()
    {
        return $this->hasOne(Lesson::class, ['id' => 'lesson_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
