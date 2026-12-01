<?php

namespace humhub\modules\crm\models;

use humhub\modules\crm\Module;
use humhub\modules\user\models\User;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $type
 * @property string $body
 * @property int|null $created_by
 * @property int $created_at
 *
 * @property User|null $author
 */
class Interaction extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'crm_interaction';
    }

    public function rules(): array
    {
        return [
            [['customer_id', 'body'], 'required'],
            [['customer_id', 'created_by', 'created_at'], 'integer'],
            [['body'], 'trim'],
            [['body'], 'string', 'max' => 4000],
            [['type'], 'in', 'range' => array_keys(Module::getInteractionTypes())],
        ];
    }

    public function getAuthor(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }
}
