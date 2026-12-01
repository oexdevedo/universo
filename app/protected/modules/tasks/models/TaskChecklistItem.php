<?php

namespace humhub\modules\tasks\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Single checkable item inside a TaskChecklist.
 *
 * @property int $id
 * @property int $checklist_id
 * @property string $title
 * @property int $is_done
 * @property int $position
 * @property int|null $completed_at
 * @property int $created_at
 *
 * @property-read TaskChecklist $checklist
 */
class TaskChecklistItem extends ActiveRecord
{
    public static function tableName()
    {
        return 'task_checklist_item';
    }

    public function rules()
    {
        return [
            [['checklist_id', 'title'], 'required'],
            [['checklist_id', 'position', 'is_done'], 'integer'],
            [['title'], 'string', 'max' => 255],
        ];
    }

    public function beforeValidate()
    {
        $this->title = trim((string)$this->title);
        $this->is_done = (int)!empty($this->is_done);
        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            if (!$this->position) {
                $this->position = (int)static::find()
                    ->where(['checklist_id' => (int)$this->checklist_id])
                    ->max('position') + 1;
            }
        }
        $this->completed_at = ((int)$this->is_done === 1) ? ($this->completed_at ?: $now) : null;
        return true;
    }

    public function getChecklist(): ActiveQuery
    {
        return $this->hasOne(TaskChecklist::class, ['id' => 'checklist_id']);
    }
}
