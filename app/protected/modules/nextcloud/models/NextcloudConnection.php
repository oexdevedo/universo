<?php

namespace humhub\modules\nextcloud\models;

use humhub\modules\nextcloud\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * A personal or team-shared connection to a Nextcloud server (WebDAV + OCS API).
 *
 * @property int $id
 * @property int $user_id
 * @property string $scope personal|team
 * @property string $label
 * @property string $base_url
 * @property string $username
 * @property string $password_enc
 * @property string $root_path
 * @property int $verify_ssl
 * @property int $is_default
 * @property string $status active|error
 * @property string|null $server_version
 * @property int|null $quota_used
 * @property int|null $quota_total
 * @property int|null $last_checked_at
 * @property string|null $last_error
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User|null $user
 */
class NextcloudConnection extends ActiveRecord
{
    public const SCOPE_PERSONAL = 'personal';
    public const SCOPE_TEAM = 'team';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ERROR = 'error';

    /** @var string Transient plain password / App Password on create/edit forms */
    public string $plain_password = '';

    public static function tableName(): string
    {
        return 'nextcloud_connection';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->schema->getTableSchema(static::tableName(), false) !== null;
    }

    public function init(): void
    {
        parent::init();
        if ($this->isNewRecord) {
            if (!$this->scope) {
                $this->scope = self::SCOPE_PERSONAL;
            }
            if (!$this->root_path) {
                $this->root_path = '/';
            }
            if ($this->verify_ssl === null) {
                $this->verify_ssl = 1;
            }
            if (!$this->status) {
                $this->status = self::STATUS_ACTIVE;
            }
        }
    }

    public function rules(): array
    {
        return [
            [['base_url', 'username'], 'required', 'message' => 'Preencha este campo obrigatório.'],
            [['label', 'base_url', 'username', 'root_path'], 'trim'],
            [['label'], 'string', 'max' => 120],
            [['base_url'], 'string', 'max' => 300],
            [['base_url'], 'validateBaseUrl'],
            [['username'], 'string', 'max' => 160],
            [['root_path'], 'string', 'max' => 255],
            [['scope'], 'in', 'range' => [self::SCOPE_PERSONAL, self::SCOPE_TEAM]],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_ERROR]],
            [['server_version'], 'string', 'max' => 60],
            [['last_error'], 'string', 'max' => 500],
            [['plain_password', 'password_enc'], 'string'],
            [['user_id', 'verify_ssl', 'is_default', 'quota_used', 'quota_total', 'last_checked_at', 'created_at', 'updated_at'], 'integer'],
            [['plain_password'], 'validatePasswordRequired'],
        ];
    }

    public function validateBaseUrl(string $attribute): void
    {
        $url = rtrim(trim((string)$this->$attribute), '/');
        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $this->addError($attribute, 'Informe uma URL válida do servidor Nextcloud (ex.: https://cloud.suaempresa.com.br).');
            return;
        }
        $this->$attribute = $url;
    }

    public function validatePasswordRequired(string $attribute): void
    {
        if (trim($this->plain_password) === '' && trim((string)$this->password_enc) === '') {
            $this->addError($attribute, 'Informe a Senha de Aplicativo (App Password) ou senha da conta Nextcloud.');
        }
    }

    public function beforeValidate(): bool
    {
        $this->base_url = rtrim(trim((string)$this->base_url), '/');
        if ($this->base_url !== '' && !preg_match('#^https?://#i', $this->base_url)) {
            $this->base_url = 'https://' . $this->base_url;
        }

        if (trim((string)$this->label) === '' && $this->base_url !== '') {
            $host = (string)(parse_url($this->base_url, PHP_URL_HOST) ?: 'Nextcloud');
            $this->label = 'Nextcloud (' . $host . ')';
        }

        $this->root_path = self::normalizePath((string)$this->root_path);
        $this->verify_ssl = (int)!empty($this->verify_ssl);
        $this->is_default = (int)!empty($this->is_default);

        // Only system admins can create/edit team-shared connections
        $identity = Yii::$app->user->isGuest ? null : Yii::$app->user->identity;
        if ($this->scope === self::SCOPE_TEAM && ($identity === null || !$identity->isSystemAdmin())) {
            $this->scope = self::SCOPE_PERSONAL;
        }

        if ($this->plain_password !== '') {
            $this->setPlainPassword($this->plain_password);
        }

        return parent::beforeValidate();
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            if (!$this->user_id) {
                $this->user_id = (int)Yii::$app->user->id;
            }
            if (!static::find()->where(['user_id' => (int)$this->user_id])->exists()) {
                $this->is_default = 1;
            }
        }
        $this->updated_at = $now;

        if ((int)$this->is_default === 1) {
            $cond = ['user_id' => (int)$this->user_id];
            if ($this->id) {
                $cond = ['and', $cond, ['<>', 'id', (int)$this->id]];
            }
            static::updateAll(['is_default' => 0], $cond);
        }

        return true;
    }

    public function setPlainPassword(string $plain): void
    {
        $cipher = Yii::$app->security->encryptByKey($plain, Module::getEncryptionSecret());
        $this->password_enc = base64_encode($cipher);
    }

    public function getPlainPassword(): string
    {
        if ($this->plain_password !== '') {
            return $this->plain_password;
        }
        if (empty($this->password_enc)) {
            return '';
        }
        $raw = base64_decode((string)$this->password_enc, true);
        if ($raw === false) {
            return '';
        }
        $plain = Yii::$app->security->decryptByKey($raw, Module::getEncryptionSecret());
        return is_string($plain) ? $plain : '';
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function isTeam(): bool
    {
        return $this->scope === self::SCOPE_TEAM;
    }

    public function canView(?User $user = null): bool
    {
        $user = $user ?: (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        return $this->isTeam() || (int)$this->user_id === (int)$user->id;
    }

    public function canManage(?User $user = null): bool
    {
        $user = $user ?: (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        if ($this->isTeam()) {
            return $user->isSystemAdmin();
        }
        return (int)$this->user_id === (int)$user->id;
    }

    /**
     * @return self[]
     */
    public static function findVisibleForUser(?User $user = null): array
    {
        if (!self::tableExists()) {
            return [];
        }
        $user = $user ?: (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return [];
        }
        return static::find()
            ->where(['or', ['user_id' => (int)$user->id], ['scope' => self::SCOPE_TEAM]])
            ->orderBy(['is_default' => SORT_DESC, 'scope' => SORT_DESC, 'id' => SORT_ASC])
            ->all();
    }

    public function getWebDavFilesBaseUrl(): string
    {
        return rtrim($this->base_url, '/') . '/remote.php/dav/files/' . rawurlencode($this->username);
    }

    public function getQuotaPercent(): ?int
    {
        if ($this->quota_total === null || (int)$this->quota_total <= 0 || $this->quota_used === null) {
            return null;
        }
        return (int)min(100, round(((float)$this->quota_used / (float)$this->quota_total) * 100));
    }

    public static function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $segments = array_values(array_filter(explode('/', $path), static function (string $seg): bool {
            return $seg !== '' && $seg !== '.' && $seg !== '..';
        }));
        return '/' . implode('/', $segments);
    }

    public static function formatBytes(?int $bytes): string
    {
        if ($bytes === null || $bytes < 0) {
            return '—';
        }
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
    }
}
