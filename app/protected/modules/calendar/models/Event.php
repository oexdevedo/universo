<?php

namespace humhub\modules\calendar\models;

use humhub\modules\calendar\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * A calendar event.
 *
 * `source` is `local` for events created in HumHub and the provider id for
 * events imported from an external .ics calendar. Imported events are
 * read-only inside HumHub and are refreshed by {@see IcsSync}.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string|null $location
 * @property int $start_at
 * @property int $end_at
 * @property int $all_day
 * @property string $visibility
 * @property string|null $conference_provider
 * @property string|null $conference_url
 * @property string $source
 * @property string|null $external_uid
 * @property string|null $external_url
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property User|null $createdBy
 */
class Event extends ActiveRecord
{
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PRIVATE = 'private';

    public const SOURCE_LOCAL = 'local';

    /** @var string|null datetime-local value for the form */
    public $startLocal;

    /** @var string|null datetime-local value for the form */
    public $endLocal;

    private static ?array $ptBrMonths = null;

    public static function tableName(): string
    {
        return 'calendar_event';
    }

    public function init(): void
    {
        parent::init();

        if ($this->isNewRecord) {
            if (trim((string)$this->visibility) === '') {
                $this->visibility = self::VISIBILITY_PUBLIC;
            }

            if (trim((string)$this->source) === '') {
                $this->source = self::SOURCE_LOCAL;
            }
        }
    }

    /**
     * @return array<string, string> visibility id => label
     */
    public static function getVisibilityOptions(): array
    {
        return [
            self::VISIBILITY_PUBLIC => 'Público',
            self::VISIBILITY_PRIVATE => 'Privado',
        ];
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
            [['title', 'startLocal'], 'required'],
            [['startLocal', 'endLocal'], 'safe'],
            [['startLocal', 'endLocal'], 'validateLocalValue'],
            [['title'], 'trim'],
            [['title'], 'string', 'max' => 255],
            [['description'], 'string'],
            [['location'], 'trim'],
            [['location'], 'string', 'max' => 255],
            [['all_day'], 'boolean'],
            [['visibility'], 'in', 'range' => array_keys(self::getVisibilityOptions())],
            [['conference_provider'], 'in', 'range' => array_keys(Module::getConferenceProviders()), 'skipOnEmpty' => true],
            [['conference_url'], 'trim'],
            [['conference_url'], 'string', 'max' => 500],
            [['conference_url'], 'validateConferenceUrl', 'skipOnEmpty' => true],
            [['start_at', 'end_at'], 'integer'],
            [['end_at'], 'validatePeriod'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'title' => 'Título',
            'description' => 'Descrição',
            'location' => 'Local',
            'startLocal' => 'Início',
            'endLocal' => 'Término',
            'all_day' => 'Dia inteiro',
            'visibility' => 'Visibilidade',
            'conference_provider' => 'Sala de videoconferência',
            'conference_url' => 'Link da sala',
        ];
    }

    public function validateConferenceUrl($attribute): void
    {
        $url = trim((string)$this->$attribute);

        if ($url === '') {
            return;
        }

        if (!preg_match('~^https?://~i', $url)) {
            $this->addError($attribute, 'Informe um link começando por http:// ou https://.');
        }
    }

    /**
     * Ensures the event ends after it starts.
     */
    public function validatePeriod($attribute): void
    {
        if (!is_int($this->start_at) || !is_int($this->end_at) || $this->end_at <= $this->start_at) {
            $target = trim((string)$this->endLocal) !== '' ? 'endLocal' : 'startLocal';
            $this->addError($target, 'O término precisa ser depois do início.');
        }
    }

    /**
     * Rejects malformed datetime-local values so the user gets a clear error.
     */
    public function validateLocalValue(string $attribute): void
    {
        $value = trim((string)$this->$attribute);

        if ($value === '') {
            return;
        }

        if ($this->parseLocalValue($value, new \DateTimeZone(Yii::$app->timeZone)) === null) {
            $this->addError($attribute, 'Informe uma data e hora válidas.');
        }
    }

    public function beforeValidate(): bool
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        $this->applyLocalTimes();

        return true;
    }

    /**
     * Converts the datetime-local form values into unix timestamps.
     *
     * The method intentionally does nothing when the virtual fields are empty,
     * so imported events (which only carry timestamps) can be saved directly.
     */
    public function applyLocalTimes(): void
    {
        $timeZone = new \DateTimeZone(Yii::$app->timeZone);

        $start = $this->parseLocalValue($this->startLocal, $timeZone);
        $end = $this->parseLocalValue($this->endLocal, $timeZone);

        if ($start !== null) {
            $this->start_at = $start;
        }

        if ($end !== null) {
            $this->end_at = $end;
        }

        if ($start !== null && $end === null && is_int($this->start_at)) {
            $this->end_at = $this->start_at + 3600;
        }

        if ($this->all_day) {
            if ($start !== null) {
                $this->start_at = (new \DateTimeImmutable('@' . $start))
                    ->setTimezone($timeZone)
                    ->setTime(0, 0, 0)
                    ->getTimestamp();
            }

            if (is_int($this->end_at)) {
                $this->end_at = (new \DateTimeImmutable('@' . $this->end_at))
                    ->setTimezone($timeZone)
                    ->setTime(23, 59, 59)
                    ->getTimestamp();
            }
        }
    }

    public function afterFind()
    {
        parent::afterFind();

        $this->startLocal = $this->formatLocalValue($this->start_at);
        $this->endLocal = $this->formatLocalValue($this->end_at);
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $userId = Yii::$app->user->id;

        $this->all_day = (int)$this->all_day;

        if (!in_array($this->visibility, array_keys(self::getVisibilityOptions()), true)) {
            $this->visibility = self::VISIBILITY_PUBLIC;
        }

        if (trim((string)$this->source) === '') {
            $this->source = self::SOURCE_LOCAL;
        }

        if (!is_string($this->conference_provider) || trim($this->conference_provider) === '') {
            $this->conference_provider = null;
            $this->conference_url = null;
        } else {
            $this->conference_provider = trim($this->conference_provider);
        }

        if (trim((string)$this->conference_url) === '') {
            $this->conference_url = null;
        }

        // Build a room link from the admin-configured template when the user
        // picked a provider but did not paste a link yet.
        if ($this->conference_url === null && $this->conference_provider !== null) {
            $this->conference_url = $this->buildConferenceUrl();
        }

        if ($insert && !$this->created_by) {
            $this->created_by = $userId;
        }

        $this->updated_by = $userId;

        return true;
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function isImported(): bool
    {
        return $this->source !== self::SOURCE_LOCAL;
    }

    public function isAllDay(): bool
    {
        return (int)$this->all_day === 1;
    }

    public function isPublic(): bool
    {
        return $this->visibility !== self::VISIBILITY_PRIVATE;
    }

    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    public function getVisibilityLabel(): string
    {
        return self::getVisibilityOptions()[$this->visibility] ?? 'Público';
    }

    public function getVisibilityIcon(): string
    {
        return $this->isPrivate() ? 'lock' : 'globe';
    }

    public function getSourceLabel(): string
    {
        if ($this->source === self::SOURCE_LOCAL) {
            return 'HumHub';
        }

        $meta = Module::getProviderMeta($this->source);

        if ($meta !== null) {
            return $meta['label'];
        }

        return Connection::labelForProvider($this->source) ?? ucfirst($this->source);
    }

    public function getSourceIcon(): string
    {
        if ($this->source === self::SOURCE_LOCAL) {
            return 'fa-calendar';
        }

        $meta = Module::getProviderMeta($this->source);

        return $meta['icon'] ?? 'fa-calendar';
    }

    public function getProviderLabel(): ?string
    {
        if (!$this->conference_provider) {
            return null;
        }

        $meta = Module::getProviderMeta($this->conference_provider);

        return $meta['label'] ?? $this->conference_provider;
    }

    public function getProviderIcon(): ?string
    {
        if (!$this->conference_provider) {
            return null;
        }

        $meta = Module::getProviderMeta($this->conference_provider);

        return $meta['icon'] ?? 'fa-video-camera';
    }

    public function getProviderCssClass(): string
    {
        return $this->conference_provider ?: 'none';
    }

    public function hasConference(): bool
    {
        return trim((string)$this->conference_url) !== '';
    }

    /**
     * Whether the given user may see this event.
     */
    public function canBeViewedBy(?User $user = null): bool
    {
        if ($this->isPublic()) {
            return true;
        }

        $user = $user ?: Yii::$app->user->identity;

        if ($user === null) {
            return false;
        }

        return (int)$this->created_by === (int)$user->id || $user->isSystemAdmin();
    }

    public function isOwnedBy(?User $user = null): bool
    {
        $user = $user ?: Yii::$app->user->identity;

        if ($user === null) {
            return false;
        }

        return (int)$this->created_by === (int)$user->id || $user->isSystemAdmin();
    }

    /**
     * Imported events are managed by the synchronisation and cannot be edited.
     */
    public function canBeEditedBy(?User $user = null): bool
    {
        if ($this->isImported()) {
            return false;
        }

        return $this->isOwnedBy($user);
    }

    /**
     * Restricts a query to the events the given user is allowed to see.
     */
    public static function findVisibleTo(?User $user = null): ActiveQuery
    {
        $query = static::find();
        $user = $user ?: Yii::$app->user->identity;

        if ($user !== null && $user->isSystemAdmin()) {
            return $query;
        }

        if ($user === null) {
            return $query->andWhere(['visibility' => self::VISIBILITY_PUBLIC]);
        }

        return $query->andWhere([
            'or',
            ['visibility' => self::VISIBILITY_PUBLIC],
            [
                'and',
                ['visibility' => self::VISIBILITY_PRIVATE],
                ['created_by' => (int)$user->id],
            ],
        ]);
    }

    public function getStartDate(): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@' . (int)$this->start_at))
            ->setTimezone(new \DateTimeZone(Yii::$app->timeZone));
    }

    public function getEndDate(): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@' . (int)$this->end_at))
            ->setTimezone(new \DateTimeZone(Yii::$app->timeZone));
    }

    public function getDayKey(): string
    {
        return $this->getStartDate()->format('Y-m-d');
    }

    /**
     * Human readable date, e.g. "27 de novembro de 2026".
     */
    public function getDateLabel(): string
    {
        return $this->formatDate($this->getStartDate());
    }

    public function getShortDateLabel(): string
    {
        $start = $this->getStartDate();
        $end = $this->getEndDate();

        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $start->format('d') . ' de ' . self::getMonthName((int)$start->format('n'));
        }

        return $start->format('d') . ' – ' . $end->format('d') . ' de ' . self::getMonthName((int)$end->format('n'));
    }

    /**
     * "09:00 – 10:30" or "Dia inteiro".
     */
    public function getTimeLabel(): string
    {
        if ($this->isAllDay()) {
            return 'Dia inteiro';
        }

        $start = $this->getStartDate();
        $end = $this->getEndDate();

        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $start->format('H:i') . ' – ' . $end->format('H:i');
        }

        return $start->format('d/m H:i') . ' – ' . $end->format('d/m H:i');
    }

    public function getStartTimeLabel(): string
    {
        return $this->isAllDay() ? 'Dia inteiro' : $this->getStartDate()->format('H:i');
    }

    public function getDateRangeLabel(): string
    {
        $start = $this->getStartDate();
        $end = $this->getEndDate();

        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $this->formatDate($start);
        }

        return $this->formatDate($start) . ' até ' . $this->formatDate($end);
    }

    /**
     * Link that opens a prefilled event in Google Calendar.
     */
    public function getGoogleCalendarUrl(): string
    {
        $start = $this->getStartDate();
        $end = $this->getEndDate();

        if ($this->isAllDay()) {
            $dates = $start->format('Ymd') . '/' . $end->modify('+1 day')->format('Ymd');
        } else {
            $dates = $start->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z')
                . '/' . $end->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z');
        }

        $params = [
            'action' => 'TEMPLATE',
            'text' => $this->title,
            'dates' => $dates,
            'details' => (string)$this->description,
            'location' => (string)$this->location,
        ];

        return 'https://calendar.google.com/calendar/render?' . http_build_query($params);
    }

    public function getViewUrl(): string
    {
        return Url::to(['/calendar/default/view', 'id' => $this->id]);
    }

    /**
     * Generates a room link from the provider's configured template.
     */
    private function buildConferenceUrl(): ?string
    {
        $connection = Connection::findOne(['provider' => $this->conference_provider, 'enabled' => 1]);
        $template = $connection !== null ? trim((string)$connection->conference_url_template) : '';

        if ($template === '') {
            return null;
        }

        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $this->title), '-'));

        if ($slug === '') {
            $slug = 'sala';
        }

        $replacement = [
            '{titulo}' => $slug,
            '{id}' => (string)($this->id ?: ''),
            '{sala}' => $slug . '-' . substr(sha1(uniqid('', true)), 0, 6),
        ];

        return mb_substr(strtr($template, $replacement), 0, 500);
    }

    private function parseLocalValue(?string $value, \DateTimeZone $timeZone): ?int
    {
        $value = trim((string)$value);

        if ($value === '') {
            return null;
        }

        $formats = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d'];

        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $value, $timeZone);

            if ($date !== false) {
                return $date->getTimestamp();
            }
        }

        return null;
    }

    private function formatLocalValue(?int $timestamp): ?string
    {
        if (!$timestamp) {
            return null;
        }

        return (new \DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new \DateTimeZone(Yii::$app->timeZone))
            ->format('Y-m-d\TH:i');
    }

    private function formatDate(\DateTimeImmutable $date): string
    {
        return $date->format('d') . ' de ' . self::getMonthName((int)$date->format('n')) . ' de ' . $date->format('Y');
    }

    public static function getMonthName(int $month): string
    {
        if (self::$ptBrMonths === null) {
            self::$ptBrMonths = [
                1 => 'janeiro',
                2 => 'fevereiro',
                3 => 'março',
                4 => 'abril',
                5 => 'maio',
                6 => 'junho',
                7 => 'julho',
                8 => 'agosto',
                9 => 'setembro',
                10 => 'outubro',
                11 => 'novembro',
                12 => 'dezembro',
            ];
        }

        return self::$ptBrMonths[$month] ?? '';
    }
}
