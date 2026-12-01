<?php

namespace humhub\modules\tasks\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Standalone reusable or project-linked checklist.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int|null $board_id
 * @property string $color
 * @property string|null $due_date
 * @property int $creator_id
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read TaskBoard|null $board
 * @property-read User $creator
 * @property-read TaskChecklistItem[] $items
 */
class TaskChecklist extends ActiveRecord
{
    public static function tableName()
    {
        return 'task_checklist';
    }

    public function rules()
    {
        return [
            [['title'], 'required', 'message' => 'Informe o título do checklist.'],
            [['title'], 'string', 'max' => 160],
            [['description'], 'string', 'max' => 500],
            [['board_id', 'creator_id'], 'integer'],
            [['color'], 'in', 'range' => array_keys(TaskBoard::COLORS)],
            [['due_date'], 'match', 'pattern' => '/^\d{4}-\d{2}-\d{2}$/', 'skipOnEmpty' => true],
        ];
    }

    public function beforeValidate()
    {
        $this->title = trim((string)$this->title);
        if ($this->board_id === '' || (int)$this->board_id <= 0) {
            $this->board_id = null;
        }
        if ($this->due_date !== null) {
            $this->due_date = trim((string)$this->due_date) ?: null;
        }
        if (empty($this->color) || !isset(TaskBoard::COLORS[$this->color])) {
            $this->color = 'blue';
        }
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
            $this->creator_id = $this->creator_id ?: (int)Yii::$app->user->id;
        }
        $this->updated_at = $now;
        return true;
    }

    public function getBoard(): ActiveQuery
    {
        return $this->hasOne(TaskBoard::class, ['id' => 'board_id']);
    }

    public function getCreator(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'creator_id']);
    }

    public function getItems(): ActiveQuery
    {
        return $this->hasMany(TaskChecklistItem::class, ['checklist_id' => 'id'])
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * @return array{total:int, done:int, percent:int}
     */
    public function getProgress(): array
    {
        $items = $this->items;
        $total = count($items);
        $done = 0;
        foreach ($items as $item) {
            if ((int)$item->is_done === 1) {
                $done++;
            }
        }
        return [
            'total' => $total,
            'done' => $done,
            'percent' => $total > 0 ? (int)round(($done / $total) * 100) : 0,
        ];
    }

    public function getDueLabel(): ?string
    {
        if (empty($this->due_date)) {
            return null;
        }
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        if ($this->due_date === $today) {
            return 'Hoje';
        }
        if ($this->due_date === $tomorrow) {
            return 'Amanhã';
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $this->due_date);
        return $dt ? $dt->format('d/m/Y') : $this->due_date;
    }

    public function canManage(?User $user = null): bool
    {
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->creator_id === (int)$user->id;
    }
}
