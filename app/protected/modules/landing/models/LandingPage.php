<?php

namespace humhub\modules\landing\models;

use humhub\modules\landing\Module;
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
 * @property string $template
 * @property string $status
 * @property string $headline
 * @property string|null $highlight_badge
 * @property string|null $subheadline
 * @property string|null $proof_text
 * @property string|null $price_label
 * @property string|null $compare_price
 * @property string|null $primary_cta_label
 * @property string|null $primary_cta_url
 * @property string|null $hero_image
 * @property string|null $gallery_json
 * @property string|null $cards_json
 * @property string|null $buttons_json
 * @property string|null $footer_headline
 * @property string|null $footer_body
 * @property string|null $footer_cta_label
 * @property string|null $footer_cta_url
 * @property string|null $footer_note
 * @property int $views
 * @property int $clicks
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property User|null $createdBy
 */
class LandingPage extends ActiveRecord
{
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT = 'draft';

    public static function tableName(): string
    {
        return 'landing_page';
    }

    public function init(): void
    {
        parent::init();

        if ($this->isNewRecord) {
            if (trim((string)$this->template) === '') {
                $this->template = Module::TEMPLATE_STUDIO;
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
            self::STATUS_PUBLISHED => 'Publicada (link público ativo)',
            self::STATUS_DRAFT => 'Rascunho (visível só para você)',
        ];
    }

    public function rules(): array
    {
        return [
            [['title', 'headline'], 'required'],
            [['title', 'slug', 'headline', 'highlight_badge', 'proof_text', 'price_label', 'compare_price', 'primary_cta_label', 'primary_cta_url', 'hero_image', 'footer_headline', 'footer_cta_label', 'footer_cta_url', 'footer_note'], 'trim'],
            [['title', 'headline', 'proof_text', 'footer_headline', 'footer_note'], 'string', 'max' => 255],
            [['slug'], 'string', 'max' => 160],
            [['highlight_badge', 'primary_cta_label', 'footer_cta_label'], 'string', 'max' => 120],
            [['price_label', 'compare_price'], 'string', 'max' => 80],
            [['primary_cta_url', 'footer_cta_url', 'hero_image'], 'string', 'max' => 500],
            [['subheadline', 'footer_body', 'gallery_json', 'cards_json', 'buttons_json'], 'string'],
            [['template'], 'in', 'range' => array_keys(Module::getTemplates())],
            [['status'], 'in', 'range' => array_keys(self::getStatusOptions())],
            [['primary_cta_url', 'footer_cta_url'], 'validateActionUrl', 'skipOnEmpty' => true],
            [['hero_image'], 'validateMediaUrl', 'skipOnEmpty' => true],
            [['slug'], 'validateSlugFormat', 'skipOnEmpty' => true],
            [['slug'], 'unique', 'message' => 'Já existe outra landing page usando este endereço.'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'title' => 'Nome da marca / página',
            'slug' => 'Endereço público (slug)',
            'template' => 'Modelo visual',
            'status' => 'Status',
            'headline' => 'Título principal (Headline)',
            'highlight_badge' => 'Selo / destaque',
            'subheadline' => 'Subtítulo / descrição da oferta',
            'proof_text' => 'Prova social / benefícios curtos',
            'price_label' => 'Preço principal',
            'compare_price' => 'Preço anterior (opcional)',
            'primary_cta_label' => 'Texto do botão de pagamento',
            'primary_cta_url' => 'Link de pagamento principal',
            'hero_image' => 'Imagem principal',
            'footer_headline' => 'Título da chamada final',
            'footer_body' => 'Texto de garantia ou depoimento',
            'footer_cta_label' => 'Texto do botão final',
            'footer_cta_url' => 'Link de pagamento final',
            'footer_note' => 'Texto do rodapé',
        ];
    }

    public function beforeValidate(): bool
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        $rawSlug = trim((string)$this->slug);
        if ($rawSlug === '') {
            $rawSlug = (string)($this->title ?: $this->headline);
        }

        $baseSlug = self::slugify($rawSlug);
        if ($baseSlug === '') {
            $baseSlug = 'pagina-de-vendas';
        }

        // Auto-resolve collision only when creating or when user left slug blank.
        if ($this->isNewRecord || trim((string)$this->slug) === '') {
            $this->slug = $this->makeUniqueSlug($baseSlug);
        } else {
            $this->slug = $baseSlug;
        }

        return true;
    }

    public function validateSlugFormat(string $attribute): void
    {
        $val = (string)$this->$attribute;
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $val)) {
            $this->addError($attribute, 'Use apenas letras minúsculas, números e hífens.');
        }
    }

    public function validateActionUrl(string $attribute): void
    {
        $url = trim((string)$this->$attribute);
        if ($url !== '' && !self::isSafeActionUrl($url)) {
            $this->addError($attribute, 'Informe um link válido começando com https://, http://, mailto: ou tel:.');
        }
    }

    public function validateMediaUrl(string $attribute): void
    {
        $url = trim((string)$this->$attribute);
        if ($url !== '' && !self::isSafeMediaUrl($url)) {
            $this->addError($attribute, 'Informe uma URL de imagem válida (https://, http:// ou imagem enviada).');
        }
    }

    public static function isSafeActionUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '#')) {
            return true;
        }
        if (preg_match('/^(https?:\/\/|mailto:|tel:)/i', $url)) {
            return true;
        }
        return false;
    }

    public static function isSafeMediaUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/uploads/landing/') || str_starts_with($url, '/uploads/drive/')) {
            return !str_contains($url, '..');
        }
        return (bool)preg_match('/^https?:\/\/.+/i', $url);
    }

    public static function slugify(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        $map = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, $map);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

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
        return Url::to(['/landing/default/view', 'slug' => $this->slug], $scheme);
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
     * @return array<int, array{url: string, caption: string}>
     */
    public function getGallery(): array
    {
        $decoded = json_decode((string)$this->gallery_json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $url = trim((string)($row['url'] ?? ''));
            if (!self::isSafeMediaUrl($url)) {
                continue;
            }
            $items[] = [
                'url' => $url,
                'caption' => trim((string)($row['caption'] ?? '')),
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array{url?: string, caption?: string}> $items
     */
    public function setGallery(array $items): void
    {
        $clean = [];
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $url = trim((string)($row['url'] ?? ''));
            if (!self::isSafeMediaUrl($url)) {
                continue;
            }
            $clean[] = [
                'url' => substr($url, 0, 500),
                'caption' => substr(trim((string)($row['caption'] ?? '')), 0, 140),
            ];
        }
        $this->gallery_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<int, array{title: string, price: string, description: string, image: string, cta_label: string, cta_url: string, featured: bool}>
     */
    public function getCards(): array
    {
        $decoded = json_decode((string)$this->cards_json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string)($row['title'] ?? ''));
            $description = trim((string)($row['description'] ?? ''));
            if ($title === '' && $description === '') {
                continue;
            }
            $image = trim((string)($row['image'] ?? ''));
            $ctaUrl = trim((string)($row['cta_url'] ?? ''));
            $items[] = [
                'title' => $title,
                'price' => trim((string)($row['price'] ?? '')),
                'description' => $description,
                'image' => self::isSafeMediaUrl($image) ? $image : '',
                'cta_label' => trim((string)($row['cta_label'] ?? '')),
                'cta_url' => self::isSafeActionUrl($ctaUrl) ? $ctaUrl : '',
                'featured' => !empty($row['featured']),
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function setCards(array $items): void
    {
        $clean = [];
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = substr(trim((string)($row['title'] ?? '')), 0, 140);
            $description = substr(trim((string)($row['description'] ?? '')), 0, 500);
            if ($title === '' && $description === '') {
                continue;
            }
            $image = trim((string)($row['image'] ?? ''));
            $ctaUrl = trim((string)($row['cta_url'] ?? ''));
            $clean[] = [
                'title' => $title,
                'price' => substr(trim((string)($row['price'] ?? '')), 0, 60),
                'description' => $description,
                'image' => self::isSafeMediaUrl($image) ? substr($image, 0, 500) : '',
                'cta_label' => substr(trim((string)($row['cta_label'] ?? '')), 0, 80),
                'cta_url' => self::isSafeActionUrl($ctaUrl) ? substr($ctaUrl, 0, 500) : '',
                'featured' => !empty($row['featured']),
            ];
        }
        $this->cards_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<int, array{label: string, url: string, style: string}>
     */
    public function getButtons(): array
    {
        $decoded = json_decode((string)$this->buttons_json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $allowedStyles = array_keys(Module::getButtonStyles());
        $items = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string)($row['label'] ?? ''));
            $url = trim((string)($row['url'] ?? ''));
            if ($label === '' || !self::isSafeActionUrl($url)) {
                continue;
            }
            $style = (string)($row['style'] ?? 'primary');
            if (!in_array($style, $allowedStyles, true)) {
                $style = 'primary';
            }
            $items[] = [
                'label' => $label,
                'url' => $url,
                'style' => $style,
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function setButtons(array $items): void
    {
        $allowedStyles = array_keys(Module::getButtonStyles());
        $clean = [];
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = substr(trim((string)($row['label'] ?? '')), 0, 100);
            $url = trim((string)($row['url'] ?? ''));
            if ($label === '' || !self::isSafeActionUrl($url)) {
                continue;
            }
            $style = (string)($row['style'] ?? 'primary');
            if (!in_array($style, $allowedStyles, true)) {
                $style = 'primary';
            }
            $clean[] = [
                'label' => $label,
                'url' => substr($url, 0, 500),
                'style' => $style,
            ];
        }
        $this->buttons_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    public function getPreviewImage(): string
    {
        if (self::isSafeMediaUrl((string)$this->hero_image)) {
            return (string)$this->hero_image;
        }
        foreach ($this->getGallery() as $item) {
            return $item['url'];
        }
        foreach ($this->getCards() as $card) {
            if ($card['image'] !== '') {
                return $card['image'];
            }
        }
        return '';
    }
}
