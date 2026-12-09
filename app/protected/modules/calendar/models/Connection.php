<?php

namespace humhub\modules\calendar\models;

use humhub\modules\calendar\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Configured integration: an external .ics agenda and/or a video room
 * provider (iCall, Candary, Call.com).
 *
 * @property int $id
 * @property string $provider
 * @property string|null $label
 * @property string|null $ics_url
 * @property string|null $conference_url_template
 * @property string|null $api_key
 * @property int $enabled
 * @property int|null $last_synced_at
 * @property string|null $last_status
 * @property int|null $last_event_count
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $created_at
 * @property int|null $updated_at
 */
class Connection extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'calendar_connection';
    }

    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(),
            ],
        ];
    }

    public function rules(): array
    {
        return [
            [['provider'], 'required'],
            [['provider'], 'match', 'pattern' => '/^[a-z0-9][a-z0-9_-]{0,31}$/'],
            [['provider'], 'unique'],
            [['label'], 'trim'],
            [['label'], 'string', 'max' => 120],
            [['label'], 'required', 'when' => static function (self $model): bool {
                return $model->isCustom();
            }],
            [['ics_url'], 'required', 'when' => static function (self $model): bool {
                return $model->isNewRecord && $model->isCustom();
            }],
            [['ics_url'], 'trim'],
            [['ics_url'], 'string', 'max' => 1000],
            [['ics_url'], 'validateIcsUrl', 'skipOnEmpty' => true],
            [['conference_url_template'], 'trim'],
            [['conference_url_template'], 'string', 'max' => 500],
            [['conference_url_template'], 'validateTemplate', 'skipOnEmpty' => true],
            [['api_key'], 'trim'],
            [['api_key'], 'string', 'max' => 255],
            [['enabled'], 'boolean'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'label' => 'Nome da agenda',
            'ics_url' => 'Endereço .ics da agenda',
            'conference_url_template' => 'Modelo de link da sala',
            'api_key' => 'Chave de API / token',
            'enabled' => 'Ativa',
        ];
    }

    public function validateIcsUrl($attribute): void
    {
        $url = $this->normalizeIcsUrl((string)$this->$attribute);

        if ($url === '') {
            return;
        }

        if (!preg_match('~^https?://~i', $url)) {
            $this->addError($attribute, 'Use um endereço http:// ou https:// (o formato webcal:// também é aceito).');
        }
    }

    public function validateTemplate($attribute): void
    {
        $value = trim((string)$this->$attribute);

        if ($value === '') {
            return;
        }

        if (!preg_match('~^https?://~i', $value)) {
            $this->addError($attribute, 'O modelo precisa começar por http:// ou https://.');
        }
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $this->enabled = (int)$this->enabled;
        $this->label = trim((string)$this->label) ?: null;
        $this->ics_url = $this->normalizeIcsUrl((string)$this->ics_url) ?: null;
        $this->conference_url_template = trim((string)$this->conference_url_template) ?: null;
        $this->api_key = trim((string)$this->api_key) ?: null;

        $userId = Yii::$app->user->id;

        if ($insert && !$this->created_by) {
            $this->created_by = $userId;
        }

        $this->updated_by = $userId;

        return true;
    }

    /**
     * Connection for a provider, creating an unsaved instance when needed.
     */
    public static function forProvider(string $provider): self
    {
        $connection = static::findOne(['provider' => $provider]);

        if ($connection === null) {
            $connection = new static();
            $connection->provider = $provider;
            $connection->enabled = 1;
        }

        return $connection;
    }

    /**
     * @return array<string, self> provider id => connection
     */
    public static function findAllIndexed(): array
    {
        $connections = [];

        foreach (static::find()->all() as $connection) {
            $connections[$connection->provider] = $connection;
        }

        return $connections;
    }

    public function getMeta(): ?array
    {
        return Module::getProviderMeta($this->provider);
    }

    /**
     * A connection is custom when its provider is not a built-in integration.
     */
    public function isCustom(): bool
    {
        return $this->provider !== null
            && $this->provider !== ''
            && Module::getProviderMeta($this->provider) === null;
    }

    public function getLabel(): string
    {
        $label = trim((string)$this->label);

        if ($label !== '') {
            return $label;
        }

        $meta = $this->getMeta();

        if ($meta !== null) {
            return $meta['label'];
        }

        return ucfirst(str_replace(['-', '_'], ' ', (string)$this->provider));
    }

    public function getDescription(): string
    {
        $meta = $this->getMeta();

        if ($meta !== null) {
            return $meta['description'];
        }

        return 'Agenda externa em formato iCal, importada somente para leitura.';
    }

    public function getIcon(): string
    {
        $meta = $this->getMeta();

        return $meta['icon'] ?? 'fa-calendar';
    }

    /**
     * Custom agendas only: every provider that is not built-in.
     *
     * @return self[]
     */
    public static function findCustom(): array
    {
        return static::find()
            ->where(['not in', 'provider', array_keys(Module::getConnections())])
            ->orderBy(['id' => SORT_ASC])
            ->all();
    }

    /**
     * Resolves the display name of an imported event source.
     */
    public static function labelForProvider(string $provider): ?string
    {
        static $cache = [];

        if (!array_key_exists($provider, $cache)) {
            $label = static::find()->select('label')->where(['provider' => $provider])->scalar();
            $cache[$provider] = is_string($label) && trim($label) !== '' ? trim($label) : null;
        }

        return $cache[$provider];
    }

    public function isCalComApi(): bool
    {
        $key = trim((string)$this->api_key);
        $url = trim((string)$this->ics_url);
        if ($key === '') {
            return false;
        }
        if ($url !== '' && preg_match('/\.ics(\?|$)/i', $url)) {
            return false;
        }
        return $this->provider === Module::PROVIDER_CALL_COM
            || stripos($key, 'cal_') === 0
            || stripos($url, 'cal.com') !== false;
    }

    public function hasAgenda(): bool
    {
        return trim((string)$this->ics_url) !== '' || $this->isCalComApi();
    }

    public function hasConference(): bool
    {
        return trim((string)$this->conference_url_template) !== '';
    }

    public function isEnabled(): bool
    {
        return (int)$this->enabled === 1;
    }

    public function isConnected(): bool
    {
        return $this->isEnabled() && ($this->hasAgenda() || $this->hasConference());
    }

    public function getStatusLabel(): string
    {
        if (!$this->isEnabled()) {
            return 'Desativada';
        }

        if (!$this->isConnected()) {
            return 'Não configurada';
        }

        if ($this->hasAgenda()) {
            return 'Agenda conectada';
        }

        return 'Sala configurada';
    }

    public function getLastSyncLabel(): ?string
    {
        if (!$this->last_synced_at) {
            return null;
        }

        return (new \DateTimeImmutable('@' . (int)$this->last_synced_at))
            ->setTimezone(new \DateTimeZone(Yii::$app->timeZone))
            ->format('d/m/Y H:i');
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Converts webcal:// links (common in calendar apps) to https://.
     */
    public function normalizeIcsUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        if (stripos($url, 'webcal://') === 0) {
            $url = 'https://' . substr($url, 9);
        }

        return $url;
    }
}
