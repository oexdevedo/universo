<?php

namespace humhub\modules\webmail\models;

use humhub\modules\user\models\User;
use humhub\modules\webmail\Module;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * A user's connected external email account (Hostinger, Gmail, Outlook, Apple iCloud, etc.).
 *
 * @property int $id
 * @property int $user_id
 * @property string $provider
 * @property string $label
 * @property string|null $sender_name
 * @property string $email
 * @property string $username
 * @property string $password_enc
 * @property string $imap_host
 * @property int $imap_port
 * @property string $imap_encryption
 * @property string $smtp_host
 * @property int $smtp_port
 * @property string $smtp_encryption
 * @property string|null $signature
 * @property string $color
 * @property int $is_default
 * @property string $status
 * @property int|null $last_sync_at
 * @property string|null $last_error
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User|null $user
 * @property EmailMessage[] $messages
 */
class EmailAccount extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ERROR = 'error';

    public const ENCRYPTIONS = ['ssl', 'tls', 'none'];

    /** @var string Transient input field for password on create/edit forms */
    public string $plain_password = '';

    public static function tableName(): string
    {
        return 'webmail_account';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->schema->getTableSchema(static::tableName(), false) !== null;
    }

    public function init(): void
    {
        parent::init();
        if ($this->isNewRecord) {
            if (!$this->provider) {
                $this->provider = 'hostinger';
            }
            if (!$this->imap_port) {
                $this->imap_port = 993;
            }
            if (!$this->imap_encryption) {
                $this->imap_encryption = 'ssl';
            }
            if (!$this->smtp_port) {
                $this->smtp_port = 465;
            }
            if (!$this->smtp_encryption) {
                $this->smtp_encryption = 'ssl';
            }
            if (!$this->color) {
                $this->color = '#3d5aff';
            }
            if (!$this->status) {
                $this->status = self::STATUS_ACTIVE;
            }
        }
    }

    public function rules(): array
    {
        return [
            [['email', 'imap_host', 'smtp_host'], 'required', 'message' => 'Preencha este campo obrigatório.'],
            [['label', 'sender_name', 'email', 'username', 'imap_host', 'smtp_host', 'color'], 'trim'],
            [['email'], 'email', 'message' => 'Informe um endereço de e-mail válido.'],
            [['provider'], 'in', 'range' => array_keys(Module::getProviders())],
            [['label'], 'string', 'max' => 120],
            [['sender_name'], 'string', 'max' => 140],
            [['email', 'username', 'imap_host', 'smtp_host'], 'string', 'max' => 190],
            [['imap_port', 'smtp_port'], 'integer', 'min' => 1, 'max' => 65535],
            [['imap_encryption', 'smtp_encryption'], 'in', 'range' => self::ENCRYPTIONS],
            [['color'], 'string', 'max' => 16],
            [['signature', 'plain_password', 'password_enc'], 'string'],
            [['last_error'], 'string', 'max' => 500],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_ERROR]],
            [['user_id', 'is_default', 'last_sync_at', 'created_at', 'updated_at'], 'integer'],
            [['plain_password'], 'validatePasswordRequired'],
        ];
    }

    public function validatePasswordRequired(string $attribute): void
    {
        if (trim($this->plain_password) === '' && trim((string)$this->password_enc) === '') {
            $this->addError($attribute, 'Informe a senha (ou Senha de App) da conta de e-mail.');
        }
    }

    public function applyProviderDefaults(string $providerKey): void
    {
        $providers = Module::getProviders();
        if (!isset($providers[$providerKey])) {
            return;
        }
        $p = $providers[$providerKey];
        $this->provider = $providerKey;
        if (!empty($p['imap_host'])) {
            $this->imap_host = $p['imap_host'];
        }
        $this->imap_port = (int)($p['imap_port'] ?? 993);
        $this->imap_encryption = (string)($p['imap_encryption'] ?? 'ssl');
        if (!empty($p['smtp_host'])) {
            $this->smtp_host = $p['smtp_host'];
        }
        $this->smtp_port = (int)($p['smtp_port'] ?? 465);
        $this->smtp_encryption = (string)($p['smtp_encryption'] ?? 'ssl');
        $this->color = (string)($p['color'] ?? '#3d5aff');
    }

    public function beforeValidate(): bool
    {
        $this->email = mb_strtolower(trim((string)$this->email), 'UTF-8');
        if (trim((string)$this->username) === '' && $this->email !== '') {
            $this->username = $this->email;
        }
        if (trim((string)$this->label) === '' && $this->email !== '') {
            $meta = $this->getProviderMeta();
            $this->label = $meta['label'] . ' (' . $this->email . ')';
        }
        if (empty($this->color) || !preg_match('/^#[0-9a-fA-F]{6}$/', (string)$this->color)) {
            $this->color = $this->getProviderMeta()['color'] ?? '#3d5aff';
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
            // First account for this user automatically becomes default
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

    public function getProviderMeta(): array
    {
        $providers = Module::getProviders();
        return $providers[$this->provider] ?? $providers['custom'];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getMessages(): ActiveQuery
    {
        return $this->hasMany(EmailMessage::class, ['account_id' => 'id']);
    }

    public function getUnreadCount(): int
    {
        if (!EmailMessage::tableExists()) {
            return 0;
        }
        return (int)EmailMessage::find()
            ->where(['account_id' => (int)$this->id, 'folder' => EmailMessage::FOLDER_INBOX, 'is_read' => 0])
            ->count();
    }

    public function getSenderDisplayName(): string
    {
        if (trim((string)$this->sender_name) !== '') {
            return trim((string)$this->sender_name);
        }
        $u = $this->user;
        return $u !== null ? $u->displayName : $this->label;
    }
}
