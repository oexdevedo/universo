<?php

namespace humhub\modules\mentoria\models;

use humhub\modules\mentoria\Module;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $student_id
 * @property int $encounter_number
 * @property int $month_number
 * @property string $phase
 * @property string|null $protocol_code
 * @property string $title
 * @property string $status
 * @property string|null $scheduled_at
 * @property string|null $completed_at
 * @property string|null $mentor_protocol
 * @property string|null $attention_points
 * @property string|null $action_plan
 * @property int $action_plan_sent
 * @property int|null $action_plan_sent_at
 * @property string|null $mentor_notes
 * @property string|null $practical_result
 * @property float $debt_settled_in_session
 * @property float $savings_in_session
 * @property int $knowledge_rating
 * @property int $created_at
 * @property int $updated_at
 *
 * @property MentoriaStudent $student
 */
class MentoriaEncounter extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'mentoria_encounter';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules(): array
    {
        return [
            [['student_id', 'encounter_number', 'month_number', 'title'], 'required'],
            [['student_id', 'encounter_number', 'month_number', 'action_plan_sent', 'action_plan_sent_at', 'knowledge_rating'], 'integer'],
            [['knowledge_rating'], 'integer', 'min' => 0, 'max' => 5],
            [['debt_settled_in_session', 'savings_in_session'], 'number', 'min' => 0],
            [['phase'], 'in', 'range' => array_keys(Module::getPhases())],
            [['status'], 'in', 'range' => array_keys(Module::getEncounterStatuses())],
            [['protocol_code'], 'string', 'max' => 32],
            [['title'], 'string', 'max' => 190],
            [['mentor_protocol', 'attention_points', 'action_plan', 'mentor_notes', 'practical_result'], 'string'],
            [['scheduled_at', 'completed_at'], 'safe'],
        ];
    }

    public function getStudent(): ActiveQuery
    {
        return $this->hasOne(MentoriaStudent::class, ['id' => 'student_id']);
    }
}
