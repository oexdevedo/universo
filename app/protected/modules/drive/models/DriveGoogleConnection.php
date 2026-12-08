<?php

namespace humhub\modules\drive\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * OAuth2 connection to Google Drive (personal or team-shared).
 *
 * @property int $id
 * @property int $user_id
 * @property string $scope personal|team
 * @property string $label
 * @property string|null $google_email
 * @property string $client_id
 * @property string $client_secret_enc
 * @property string|null $access_token_enc
 * @property string|null $refresh_token_enc
 * @property int|null $token_expires_at
 * @property string $root_folder_id
 * @property string $status pending|connected|error
 * @property string|null $last_error
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read User|null $user
 */
class DriveGoogleConnection extends ActiveRecord
{
    public const SCOPE_PERSONAL = 'personal';
    public const SCOPE_TEAM = 'team';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONNECTED = 'connected';
    public const STATUS_ERROR = 'error';

    public static function tableName(): string
    {
        return 'drive_google_connection';
    }

    public static function tableExists(): bool
    {
        try {
            return Yii::$app->db->schema->getTableSchema(static::tableName(), false) !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function init(): void
    {
        parent::init();
        if ($this->isNewRecord) {
            $this->scope = $this->scope ?: self::SCOPE_PERSONAL;
            $this->label = $this->label ?: 'Google Drive';
            $this->root_folder_id = $this->root_folder_id ?: 'root';
            $this->status = $this->status ?: self::STATUS_PENDING;
        }
    }

    public function rules(): array
    {
        return [
            [['client_id'], 'required', 'message' => 'Informe o Client ID do Google Cloud.'],
            [['label', 'client_id', 'root_folder_id', 'google_email'], 'trim'],
            [['label'], 'string', 'max' => 120],
            [['google_email'], 'string', 'max' => 190],
            [['client_id'], 'string', 'max' => 255],
            [['root_folder_id'], 'string', 'max' => 128],
            [['scope'], 'in', 'range' => [self::SCOPE_PERSONAL, self::SCOPE_TEAM]],
            [['status'], 'in', 'range' => [self::STATUS_PENDING, self::STATUS_CONNECTED, self::STATUS_ERROR]],
            [['last_error'], 'string', 'max' => 500],
            [['client_secret_enc', 'access_token_enc', 'refresh_token_enc'], 'string'],
            [['user_id', 'token_expires_at', 'created_at', 'updated_at'], 'integer'],
        ];
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        if ($insert) {
            $this->user_id = $this->user_id ?: (int)Yii::$app->user->id;
            $this->created_at = $this->created_at ?: $now;
        }
        if (trim((string)$this->root_folder_id) === '') {
            $this->root_folder_id = 'root';
        }
        if (trim((string)$this->label) === '') {
            $this->label = 'Google Drive';
        }
        $this->updated_at = $now;
        return true;
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    private static function secretKey(): string
    {
        $base = (string)(Yii::$app->request->cookieValidationKey ?? 'humhub_drive_fallback_key');
        return hash('sha256', 'humhub_drive_google_v1_' . $base);
    }

    private static function encryptValue(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        return base64_encode(Yii::$app->security->encryptByKey($plain, self::secretKey()));
    }

    private static function decryptValue(?string $encoded): string
    {
        if (!$encoded) {
            return '';
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false) {
            return '';
        }
        $dec = Yii::$app->security->decryptByKey($raw, self::secretKey());
        return is_string($dec) ? $dec : '';
    }

    public function setClientSecret(string $secret): void
    {
        $this->client_secret_enc = self::encryptValue(trim($secret));
    }

    public function getClientSecret(): string
    {
        return self::decryptValue($this->client_secret_enc);
    }

    public function setAccessToken(string $token): void
    {
        $this->access_token_enc = self::encryptValue(trim($token));
    }

    public function getAccessToken(): string
    {
        return self::decryptValue($this->access_token_enc);
    }

    public function setRefreshToken(string $token): void
    {
        $this->refresh_token_enc = self::encryptValue(trim($token));
    }

    public function getRefreshToken(): string
    {
        return self::decryptValue($this->refresh_token_enc);
    }

    public function isConnected(): bool
    {
        return $this->status === self::STATUS_CONNECTED && $this->getAccessToken() !== '';
    }

    public function isTokenExpired(): bool
    {
        return empty($this->token_expires_at) || ((int)$this->token_expires_at <= time() + 60);
    }

    public function canView(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        if ($user->isSystemAdmin() || (int)$this->user_id === (int)$user->id) {
            return true;
        }
        return $this->scope === self::SCOPE_TEAM;
    }

    public function canManage(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->user_id === (int)$user->id;
    }

    /**
     * @return self[]
     */
    public static function findVisibleForUser(?User $user = null): array
    {
        if (!self::tableExists()) {
            return [];
        }
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return [];
        }
        $q = static::find()->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$user->isSystemAdmin()) {
            $q->where([
                'or',
                ['user_id' => (int)$user->id],
                ['scope' => self::SCOPE_TEAM],
            ]);
        }
        return $q->all();
    }
}
