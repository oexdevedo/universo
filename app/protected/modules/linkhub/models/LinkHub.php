<?php

namespace humhub\modules\linkhub\models;

use humhub\modules\linkhub\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $handle
 * @property string|null $bio
 * @property string|null $avatar_url
 * @property string $theme
 * @property string $status
 * @property string|null $links_json
 * @property string|null $socials_json
 * @property string|null $footer_note
 * @property int $views
 * @property int $total_clicks
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property User|null $createdBy
 */
class LinkHub extends ActiveRecord
{
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT = 'draft';

    public static function tableName(): string
    {
        return 'linkhub_page';
    }

    public function init(): void
    {
        parent::init();

        if ($this->isNewRecord) {
            if (trim((string)$this->theme) === '') {
                $this->theme = Module::THEME_LIGHT;
            }
            if (trim((string)$this->status) === '') {
                $this->status = self::STATUS_PUBLISHED;
            }
        }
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

    /**
     * @return array<string, string>
     */
    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_PUBLISHED => 'Publicado (link e QR públicos)',
            self::STATUS_DRAFT => 'Rascunho (só você visualiza)',
        ];
    }

    public function rules(): array
    {
        return [
            [['title'], 'required'],
            [['title', 'slug', 'handle', 'avatar_url', 'footer_note'], 'trim'],
            [['title', 'footer_note'], 'string', 'max' => 255],
            [['slug'], 'string', 'max' => 160],
            [['handle'], 'string', 'max' => 120],
            [['avatar_url'], 'string', 'max' => 500],
            [['bio', 'links_json', 'socials_json'], 'string'],
            [['theme'], 'in', 'range' => array_keys(Module::getThemes())],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['avatar_url'], 'validateMediaUrl', 'skipOnEmpty' => true],
            [['slug'], 'validateSlugFormat', 'skipOnEmpty' => true],
            [['slug'], 'unique', 'message' => 'Este endereço já está sendo usado por outro agregador.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'title' => 'Nome da empresa / página',
            'slug' => 'Endereço público (/l/...)',
            'handle' => 'Arroba ou subtítulo',
            'bio' => 'Descrição curta',
            'avatar_url' => 'Logo ou foto de perfil',
            'theme' => 'Tema visual',
            'status' => 'Status',
            'footer_note' => 'Rodapé',
        ];
    }

    public function beforeValidate(): bool
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        $rawSlug = trim((string)$this->slug);
        if ($rawSlug === '') {
            $rawSlug = (string)$this->title;
        }

        $baseSlug = self::slugify($rawSlug);
        if ($baseSlug === '') {
            $baseSlug = 'links-empresa';
        }

        if ($this->isNewRecord || trim((string)$this->slug) === '') {
            $this->slug = $this->makeUniqueSlug($baseSlug);
        } else {
            $this->slug = $baseSlug;
        }

        return true;
    }

    public function validateSlugFormat(string $attribute): void
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string)$this->$attribute)) {
            $this->addError($attribute, 'Use apenas letras minúsculas, números e hífens.');
        }
    }

    public function validateMediaUrl(string $attribute): void
    {
        $url = trim((string)$this->$attribute);
        if ($url !== '' && !self::isSafeMediaUrl($url)) {
            $this->addError($attribute, 'Informe uma imagem válida (upload ou link https://).');
        }
    }

    public static function isSafeLinkUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return !str_contains($url, '..') && !str_starts_with($url, '//');
        }
        return (bool)preg_match('/^(https?:\/\/|mailto:|tel:)/i', $url);
    }

    public static function isSafeMediaUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/uploads/linkhub/')) {
            return !str_contains($url, '..');
        }
        return (bool)preg_match('/^https?:\/\/.+/i', $url);
    }

    public static function slugify(string $text): string
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        $text = strtr(mb_strtolower(trim($text), 'UTF-8'), $map);
        $text = trim(preg_replace('/[^a-z0-9]+/', '-', $text) ?? '', '-');
        return substr($text, 0, 140);
    }

    private function makeUniqueSlug(string $base): string
    {
        $candidate = $base;
        $counter = 2;

        while (true) {
            $query = self::find()->where(['slug' => $candidate]);
            if (!$this->isNewRecord && $this->id) {
                $query->andWhere(['<>', 'id', (int)$this->id]);
            }
            if (!$query->exists()) {
                return $candidate;
            }
            $candidate = substr($base, 0, 130) . '-' . $counter;
            $counter++;
        }
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function getPublicUrl(bool $scheme = false): string
    {
        return Url::to(['/linkhub/default/view', 'slug' => $this->slug], $scheme);
    }

    public function getQrUrl(string $format = 'svg', string $fg = '05001a', string $bg = 'ffffff', bool $download = false): string
    {
        $params = [
            '/linkhub/default/hub-qr',
            'slug' => $this->slug,
            'format' => $format,
            'fg' => $fg,
            'bg' => $bg,
        ];
        if ($download) {
            $params['download'] = '1';
        }
        return Url::to($params);
    }

    public function canBeEditedBy(?User $user = null): bool
    {
        $user ??= Yii::$app->user->identity;
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->created_by === (int)$user->id;
    }

    public function canBeViewedBy(?User $user = null): bool
    {
        if ($this->isPublished()) {
            return true;
        }
        return $this->canBeEditedBy($user);
    }

    /**
     * @return array<int, array{id: string, label: string, subtitle: string, url: string, icon: string, featured: bool, clicks: int}>
     */
    public function getLinks(): array
    {
        $decoded = json_decode((string)$this->links_json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $allowedIcons = array_keys(Module::getLinkIcons());
        $items = [];
        foreach ($decoded as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string)($row['label'] ?? ''));
            $url = trim((string)($row['url'] ?? ''));
            if ($label === '' || !self::isSafeLinkUrl($url)) {
                continue;
            }
            $icon = (string)($row['icon'] ?? 'fa-globe');
            if (!in_array($icon, $allowedIcons, true)) {
                $icon = 'fa-globe';
            }
            $id = trim((string)($row['id'] ?? ''));
            if ($id === '') {
                $id = 'lnk-' . ($idx + 1);
            }
            $items[] = [
                'id' => $id,
                'label' => $label,
                'subtitle' => trim((string)($row['subtitle'] ?? '')),
                'url' => $url,
                'icon' => $icon,
                'featured' => !empty($row['featured']),
                'clicks' => max(0, (int)($row['clicks'] ?? 0)),
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function setLinks(array $items): void
    {
        $existingClicks = [];
        foreach ($this->getLinks() as $existing) {
            $existingClicks[$existing['id']] = (int)$existing['clicks'];
        }

        $allowedIcons = array_keys(Module::getLinkIcons());
        $clean = [];
        foreach ($items as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = substr(trim((string)($row['label'] ?? '')), 0, 120);
            $url = trim((string)($row['url'] ?? ''));
            if ($label === '' || !self::isSafeLinkUrl($url)) {
                continue;
            }
            $icon = (string)($row['icon'] ?? 'fa-globe');
            if (!in_array($icon, $allowedIcons, true)) {
                $icon = 'fa-globe';
            }
            $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($row['id'] ?? '')) ?: ('lnk-' . ($idx + 1) . '-' . substr(md5($label . $url), 0, 6));
            $clean[] = [
                'id' => $id,
                'label' => $label,
                'subtitle' => substr(trim((string)($row['subtitle'] ?? '')), 0, 160),
                'url' => substr($url, 0, 500),
                'icon' => $icon,
                'featured' => !empty($row['featured']),
                'clicks' => $existingClicks[$id] ?? 0,
            ];
        }

        $this->links_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    public function recordLinkClick(string $linkId): void
    {
        $links = $this->getLinks();
        $changed = false;
        foreach ($links as &$link) {
            if ($link['id'] === $linkId) {
                $link['clicks']++;
                $changed = true;
                break;
            }
        }
        unset($link);

        $this->total_clicks = (int)$this->total_clicks + 1;
        if ($changed) {
            $this->links_json = json_encode($links, JSON_UNESCAPED_UNICODE);
            $this->save(false, ['links_json', 'total_clicks']);
        } else {
            self::updateAllCounters(['total_clicks' => 1], ['id' => $this->id]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function getSocials(): array
    {
        $decoded = json_decode((string)$this->socials_json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $allowed = array_keys(Module::getSocialNetworks());
        $clean = [];
        foreach ($allowed as $key) {
            $val = trim((string)($decoded[$key] ?? ''));
            if ($val !== '' && self::isSafeLinkUrl($val)) {
                $clean[$key] = $val;
            }
        }
        return $clean;
    }

    /**
     * @param array<string, mixed> $socials
     */
    public function setSocials(array $socials): void
    {
        $allowed = array_keys(Module::getSocialNetworks());
        $clean = [];
        foreach ($allowed as $key) {
            $val = trim((string)($socials[$key] ?? ''));
            if ($val !== '' && self::isSafeLinkUrl($val)) {
                $clean[$key] = substr($val, 0, 500);
            }
        }
        $this->socials_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }
}
