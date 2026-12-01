<?php

namespace humhub\modules\tasks\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * A Kanban project board used to organize tasks project by project.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string $color
 * @property string $icon
 * @property int $creator_id
 * @property int $position
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read User $creator
 * @property-read Task[] $tasks
 */
class TaskBoard extends ActiveRecord
{
    public const COLORS = [
        'blue' => 'Azul Tutu',
        'coral' => 'Coral',
        'emerald' => 'Verde',
        'amber' => 'Âmbar',
        'purple' => 'Roxo',
        'slate' => 'Grafite',
    ];

    public const ICONS = [
        'fa-columns' => 'Quadro',
        'fa-rocket' => 'Lançamento',
        'fa-briefcase' => 'Negócios',
        'fa-bullhorn' => 'Marketing',
        'fa-code' => 'Tecnologia',
        'fa-line-chart' => 'Financeiro',
        'fa-users' => 'Equipe',
        'fa-star' => 'Destaque',
    ];

    public static function tableName()
    {
        return 'task_board';
    }

    public function rules()
    {
        return [
            [['name'], 'required', 'message' => 'Informe o nome do projeto.'],
            [['name'], 'string', 'max' => 120],
            [['description'], 'string', 'max' => 500],
            [['color'], 'in', 'range' => array_keys(self::COLORS)],
            [['icon'], 'in', 'range' => array_keys(self::ICONS)],
            [['creator_id', 'position'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Nome do projeto',
            'description' => 'Descrição',
            'color' => 'Cor',
            'icon' => 'Ícone',
        ];
    }

    public function beforeValidate()
    {
        $this->name = trim((string)$this->name);
        if (empty($this->color) || !isset(self::COLORS[$this->color])) {
            $this->color = 'blue';
        }
        if (empty($this->icon) || !isset(self::ICONS[$this->icon])) {
            $this->icon = 'fa-columns';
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
            if (!$this->position) {
                $this->position = (int)static::find()->max('position') + 1;
            }
        }
        $this->updated_at = $now;
        return true;
    }

    public function getCreator(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'creator_id']);
    }

    public function getTasks(): ActiveQuery
    {
        return $this->hasMany(Task::class, ['board_id' => 'id']);
    }

    public function canManage(?User $user = null): bool
    {
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->creator_id === (int)$user->id;
    }

    /**
     * @return TaskBoard[]
     */
    public static function allOrdered(): array
    {
        return static::find()
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (static::allOrdered() as $board) {
            $out[(int)$board->id] = $board->name;
        }
        return $out;
    }
}
