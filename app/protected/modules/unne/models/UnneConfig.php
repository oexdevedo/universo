<?php

namespace humhub\modules\unne\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Persisted connection to the Unne VPS backend (JWT + encrypted credentials).
 *
 * @property int $id
 * @property string $base_url
 * @property string $identifier
 * @property string $password_enc
 * @property string|null $jwt_token_enc
 * @property int $workspace_id
 * @property int $verify_ssl
 * @property string $status
 * @property string|null $last_error
 * @property int|null $updated_by
 * @property int $created_at
 * @property int $updated_at
 */
class UnneConfig extends ActiveRecord
{
    public const STATUS_CONNECTED = 'connected';
    public const STATUS_DISCONNECTED = 'disconnected';
    public const STATUS_ERROR = 'error';

    public static function tableName(): string
    {
        return 'unne_connection';
    }

    public static function tableExists(): bool
    {
        try {
            return Yii::$app->db->schema->getTableSchema(static::tableName(), false) !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function loadCurrent(): ?self
    {
        if (!self::tableExists()) {
            return null;
        }
        return static::find()->orderBy(['id' => SORT_ASC])->one();
    }

    public function rules(): array
    {
        return [
            [['base_url', 'identifier'], 'required', 'message' => 'Preencha URL do Unne e usuário/e-mail.'],
            [['base_url', 'identifier'], 'trim'],
            [['base_url'], 'string', 'max' => 255],
            [['identifier'], 'string', 'max' => 190],
            [['password_enc', 'jwt_token_enc'], 'string'],
            [['status'], 'string', 'max' => 24],
            [['last_error'], 'string', 'max' => 500],
            [['workspace_id', 'verify_ssl', 'updated_by', 'created_at', 'updated_at'], 'integer'],
        ];
    }

    public function beforeValidate(): bool
    {
        $url = rtrim(trim((string)$this->base_url), '/');
        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        // Strip frontend SPA routes like /mensagens, /login, /dashboard if user pasted a full browser URL
        $parts = @parse_url($url);
        if (is_array($parts) && !empty($parts['scheme']) && !empty($parts['host'])) {
            $url = $parts['scheme'] . '://' . $parts['host'] . (!empty($parts['port']) ? ':' . $parts['port'] : '');
        }
        $this->base_url = $url;
        if (empty($this->workspace_id)) {
            $this->workspace_id = 1;
        }
        if ($this->verify_ssl === null) {
            $this->verify_ssl = 1;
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
        }
        $this->updated_at = $now;
        if (!Yii::$app->user->isGuest) {
            $this->updated_by = (int)Yii::$app->user->id;
        }
        return true;
    }

    private static function secretKey(): string
    {
        $base = (string)(Yii::$app->request->cookieValidationKey ?? 'humhub_unne_fallback_key');
        return hash('sha256', 'humhub_unne_v1_' . $base);
    }

    private static function encryptVal(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        return base64_encode(Yii::$app->security->encryptByKey($plain, self::secretKey()));
    }

    private static function decryptVal(?string $enc): string
    {
        if (!$enc) {
            return '';
        }
        $raw = base64_decode($enc, true);
        if ($raw === false) {
            return '';
        }
        $dec = Yii::$app->security->decryptByKey($raw, self::secretKey());
        return is_string($dec) ? $dec : '';
    }

    public function setPassword(string $plain): void
    {
        $this->password_enc = self::encryptVal($plain);
    }

    public function getPassword(): string
    {
        return self::decryptVal($this->password_enc);
    }

    public function setJwtToken(string $token): void
    {
        $this->jwt_token_enc = self::encryptVal(trim($token));
    }

    public function getJwtToken(): string
    {
        return self::decryptVal($this->jwt_token_enc);
    }

    public function isConfigured(): bool
    {
        return trim((string)$this->base_url) !== ''
            && trim((string)$this->identifier) !== ''
            && $this->getPassword() !== '';
    }
}
