<?php

namespace humhub\modules\tutu\models;

use humhub\modules\tutu\Module;
use Yii;
use yii\db\ActiveRecord;

/**
 * Configuration for the Admin-only Tutu Admin embedded portal.
 *
 * @property int $id
 * @property string $admin_url
 * @property string $api_url
 * @property string|null $api_token_enc
 * @property string $embed_mode  iframe|link
 * @property int|null $updated_by
 * @property int $updated_at
 */
class TutuAdminConfig extends ActiveRecord
{
    public const MODE_IFRAME = 'iframe';
    public const MODE_LINK = 'link';

    public static function tableName()
    {
        return 'tutu_admin_config';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->getTableSchema(self::tableName(), true) !== null;
    }

    public function rules()
    {
        return [
            [['admin_url', 'api_url'], 'string', 'max' => 500],
            [['api_token_enc'], 'string'],
            [['embed_mode'], 'in', 'range' => [self::MODE_IFRAME, self::MODE_LINK]],
            [['updated_by', 'updated_at'], 'integer'],
        ];
    }

    public static function loadCurrent(): self
    {
        if (self::tableExists()) {
            $row = self::find()->orderBy(['id' => SORT_ASC])->one();
            if ($row !== null) {
                return $row;
            }
        }
        $m = new self();
        $m->admin_url = '';
        $m->api_url = '';
        $m->embed_mode = self::MODE_IFRAME;
        $m->updated_at = time();
        return $m;
    }

    public function setPlainToken(string $plain): void
    {
        $plain = trim($plain);
        if ($plain === '') {
            return;
        }
        $this->api_token_enc = base64_encode(Yii::$app->security->encryptByKey($plain, Module::getEncryptionSecret()));
    }

    public function getPlainToken(): string
    {
        if (empty($this->api_token_enc)) {
            return '';
        }
        $raw = base64_decode((string)$this->api_token_enc, true);
        if ($raw === false) {
            return '';
        }
        $dec = Yii::$app->security->decryptByKey($raw, Module::getEncryptionSecret());
        return is_string($dec) ? $dec : '';
    }

    public function isConfigured(): bool
    {
        return trim((string)$this->admin_url) !== '' && filter_var($this->admin_url, FILTER_VALIDATE_URL) !== false;
    }
}
