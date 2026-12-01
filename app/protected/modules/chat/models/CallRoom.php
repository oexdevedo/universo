<?php

namespace humhub\modules\chat\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveRecord;

/**
 * Saved video-call rooms (Google Meet or pinned Nextcloud Talk links) for quick access in Chat.
 *
 * @property int $id
 * @property int $user_id
 * @property string $provider  meet|talk
 * @property string $title
 * @property string $url
 * @property string $scope     team|personal
 * @property int $created_at
 */
class CallRoom extends ActiveRecord
{
    public const PROVIDER_MEET = 'meet';
    public const PROVIDER_TALK = 'talk';

    public const SCOPE_TEAM = 'team';
    public const SCOPE_PERSONAL = 'personal';

    public static function tableName()
    {
        return 'chat_call_room';
    }

    public function rules()
    {
        return [
            [['user_id', 'title', 'url'], 'required'],
            [['user_id', 'created_at'], 'integer'],
            [['provider'], 'in', 'range' => [self::PROVIDER_MEET, self::PROVIDER_TALK]],
            [['scope'], 'in', 'range' => [self::SCOPE_TEAM, self::SCOPE_PERSONAL]],
            [['title'], 'string', 'max' => 160],
            [['url'], 'string', 'max' => 500],
            [['url'], 'validateCallUrl'],
        ];
    }

    public function validateCallUrl($attribute): void
    {
        $val = trim((string)$this->$attribute);
        if ($val !== '' && !preg_match('#^https?://#i', $val)) {
            $val = 'https://' . $val;
        }
        $this->$attribute = $val;
        if (!filter_var($val, FILTER_VALIDATE_URL)) {
            $this->addError($attribute, 'Informe um link válido (ex.: https://meet.google.com/abc-defg-hij).');
        }
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if ($insert && empty($this->created_at)) {
            $this->created_at = time();
        }
        if (empty($this->provider)) {
            $this->provider = self::PROVIDER_MEET;
        }
        if (empty($this->scope)) {
            $this->scope = self::SCOPE_TEAM;
        }
        return true;
    }

    /**
     * @return self[]
     */
    public static function findVisibleForUser(?User $user = null): array
    {
        if ($user === null) {
            $user = Yii::$app->user->identity;
        }
        if ($user === null) {
            return [];
        }
        return self::find()
            ->where(['or', ['scope' => self::SCOPE_TEAM], ['user_id' => (int)$user->id]])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
    }

    public function canDelete(?User $user = null): bool
    {
        if ($user === null) {
            $user = Yii::$app->user->identity;
        }
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->user_id === (int)$user->id;
    }
}
