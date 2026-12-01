<?php

namespace humhub\modules\blog\models;

use humhub\modules\blog\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\HtmlPurifier;
use yii\helpers\Markdown;
use yii\helpers\Url;
use yii\web\UploadedFile;

/**
 * @property int $id
 * @property string $title
 * @property string $type
 * @property string|null $summary
 * @property string|null $body
 * @property string|null $video_url
 * @property string|null $video_file
 * @property string|null $cover_image
 * @property string $visibility
 * @property int $featured
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int $views
 *
 * @property User|null $createdBy
 * @property User|null $updatedBy
 */
class Post extends ActiveRecord
{
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PRIVATE = 'private';

    /** @var UploadedFile|null transient upload field */
    public $videoFileUpload;

    /** @var UploadedFile|null transient cover upload field */
    public $coverImageUpload;

    public function init(): void
    {
        parent::init();

        if ($this->isNewRecord && trim((string)$this->visibility) === '') {
            $this->visibility = self::VISIBILITY_PUBLIC;
        }
    }

    public static function tableName(): string
    {
        return 'blog_post';
    }

    /**
     * @return array<string, string> visibility id => translated label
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
            [['title', 'type'], 'required'],
            [['title'], 'trim'],
            [['title'], 'string', 'max' => 255],
            [['type'], 'in', 'range' => array_keys(Module::getTypes())],
            [['summary'], 'string', 'max' => 1000],
            [['body'], 'string'],
            [['body'], 'required', 'when' => fn(self $model): bool => $model->type !== Module::TYPE_VIDEO],
            [['video_url'], 'trim'],
            [['video_url'], 'string', 'max' => 500],
            [['video_url'], 'validateVideoUrl', 'skipOnEmpty' => true],
            [['videoFileUpload'], 'file',
                'extensions' => $this->getAllowedVideoExtensions(),
                'maxSize' => 512 * 1024 * 1024,
                'checkExtensionByMimeType' => true,
                'skipOnEmpty' => true,
            ],
            [['video_url'], 'validateVideoSource'],
            [['featured'], 'boolean'],
            [['visibility'], 'in', 'range' => array_keys(self::getVisibilityOptions())],
            [['cover_image'], 'string', 'max' => 255],
            [['coverImageUpload'], 'file',
                'extensions' => 'jpg, jpeg, png, webp, gif',
                'maxSize' => 8 * 1024 * 1024,
                'checkExtensionByMimeType' => true,
                'skipOnEmpty' => true,
            ],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'title' => 'Título',
            'type' => 'Tipo de publicação',
            'summary' => 'Resumo',
            'body' => 'Conteúdo',
            'video_url' => 'Link do vídeo (YouTube, Vimeo ou MP4)',
            'videoFileUpload' => 'Arquivo de vídeo',
            'featured' => 'Destacar na página do blog',
            'coverImageUpload' => 'Imagem de destaque',
            'visibility' => 'Visibilidade',
        ];
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $userId = Yii::$app->user->id;

        // Normaliza o checkbox para 0/1 independentemente do driver.
        $this->featured = (int)$this->featured;

        if (!in_array($this->visibility, array_keys(self::getVisibilityOptions()), true)) {
            $this->visibility = self::VISIBILITY_PUBLIC;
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

    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    public function getAllowedVideoExtensions(): array
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('blog');

        return $module ? $module->getAllowedVideoExtensions() : ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'm4v'];
    }

    public function validateVideoUrl($attribute): void
    {
        if ($this->type !== Module::TYPE_VIDEO || !$this->$attribute) {
            return;
        }

        $url = trim((string)$this->$attribute);

        if (!preg_match('~^https?://~i', $url)) {
            $this->addError($attribute, 'Informe uma URL começando por http:// ou https://.');
            return;
        }

        if (static::parseVideoUrl($url) === null) {
            $this->addError($attribute, 'Use um link do YouTube, Vimeo ou um arquivo de vídeo direto (MP4, WebM).');
        }
    }

    public function validateVideoSource($attribute): void
    {
        if ($this->type !== Module::TYPE_VIDEO) {
            return;
        }

        $hasUrl = trim((string)$this->video_url) !== '';
        $hasFile = $this->videoFileUpload !== null || trim((string)$this->video_file) !== '';

        if (!$hasUrl && !$hasFile) {
            $this->addError($attribute, 'Para publicar um vídeo, envie um arquivo ou informe um link.');
        }
    }

    public function getTypeLabel(): string
    {
        return Module::getTypes()[$this->type] ?? $this->type;
    }

    public function getTypeIcon(): string
    {
        return Module::getTypeIcon($this->type);
    }

    public function getAuthorName(): string
    {
        return $this->createdBy ? $this->createdBy->displayName : 'Sistema';
    }

    public function isOwnedBy(?User $user = null): bool
    {
        $user = $user ?: Yii::$app->user->identity;

        if ($user === null) {
            return false;
        }

        return (int)$this->created_by === (int)$user->id || $user->isSystemAdmin();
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
        return self::getVisibilityOptions()[$this->visibility] ?? self::getVisibilityOptions()[self::VISIBILITY_PUBLIC];
    }

    public function getVisibilityIcon(): string
    {
        return $this->isPrivate() ? 'lock' : 'globe';
    }

    /**
     * Whether the given user may see this post and its media.
     *
     * Public posts are visible to everyone. Private posts are limited to the
     * author and system administrators.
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

    /**
     * Restricts a query to the posts the given user is allowed to see.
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

    /**
     * Plain-text preview used on the listing cards.
     */
    public function getExcerpt(int $length = 170): string
    {
        $summary = trim((string)$this->summary);

        if ($summary !== '') {
            return static::truncate($summary, $length);
        }

        $text = strip_tags(static::renderBody((string)$this->body));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return static::truncate(trim($text), $length);
    }

    /**
     * Renders the Markdown body and purifies the resulting HTML.
     */
    public static function renderBody(string $body): string
    {
        if (trim($body) === '') {
            return '';
        }

        $html = Markdown::process($body, 'gfm');

        return HtmlPurifier::process($html, static function ($config): void {
            $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
            $config->set('HTML.Nofollow', true);
            $config->set('HTML.Allowed', 'h1,h2,h3,h4,h5,h6,br,b,i,strong,em,a,pre,code,img,div,ins,del,sup,sub,p,ol,ul,table,thead,tbody,tfoot,blockquote,dl,dt,dd,kbd,q,samp,var,hr,li,tr,td,th,s,strike');
            $config->set('HTML.AllowedAttributes', 'img.src,img.alt,img.title,img.width,img.height,img.class,img.style,'
                . 'code.class,a.rel,a.target,a.href,a.title,th.align,td.align,ol.start');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'ftp' => true]);
        });
    }

    /**
     * Returns the video data needed by the view.
     *
     * @return array{type: string, src: string, poster: string|null}|null
     */
    public function getVideoData(): ?array
    {
        if ($this->type !== Module::TYPE_VIDEO) {
            return null;
        }

        if (trim((string)$this->video_file) !== '') {
            return [
                'type' => 'file',
                'src' => $this->getVideoFileUrl(),
                'poster' => null,
            ];
        }

        if (trim((string)$this->video_url) !== '') {
            return static::parseVideoUrl((string)$this->video_url);
        }

        return null;
    }

    public function hasVideo(): bool
    {
        return $this->getVideoData() !== null;
    }

    public function getVideoFileUrl(): ?string
    {
        if (trim((string)$this->video_file) === '') {
            return null;
        }

        return Url::to([
            '/blog/default/media',
            'id' => $this->id,
            'file' => 'video',
        ]);
    }

    public function getThumbnailUrl(): ?string
    {
        $video = $this->getVideoData();

        if ($video === null || $video['type'] !== 'youtube') {
            return null;
        }

        preg_match('~/embed/([A-Za-z0-9_-]+)~', $video['src'], $matches);

        return isset($matches[1]) ? 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg' : null;
    }

    /**
     * URL of the uploaded cover image, if any.
     */
    public function getCoverImageUrl(): ?string
    {
        if (trim((string)$this->cover_image) === '') {
            return null;
        }

        return Url::to([
            '/blog/default/media',
            'id' => $this->id,
            'file' => 'cover',
        ]);
    }

    /**
     * Image used by the listing cards and the "latest" sidebar.
     */
    public function getCardImageUrl(): ?string
    {
        return $this->getCoverImageUrl() ?? $this->getThumbnailUrl();
    }

    /**
     * Estimated reading time in minutes (200 words per minute).
     */
    public function getReadingTime(): int
    {
        $text = trim(strip_tags(static::renderBody((string)$this->body)));

        if ($text === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        return max(1, (int)ceil(count($words) / 200));
    }

    /**
     * Parses a YouTube, Vimeo or direct video URL.
     *
     * @return array{type: string, src: string, poster: string|null}|null
     */
    public static function parseVideoUrl(string $url): ?array
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        // YouTube
        $youtubePatterns = [
            '~youtube\.com/watch\?[^#]*v=([A-Za-z0-9_-]{6,})~i',
            '~youtu\.be/([A-Za-z0-9_-]{6,})~i',
            '~youtube\.com/embed/([A-Za-z0-9_-]{6,})~i',
            '~youtube\.com/shorts/([A-Za-z0-9_-]{6,})~i',
            '~youtube-nocookie\.com/embed/([A-Za-z0-9_-]{6,})~i',
        ];

        foreach ($youtubePatterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return [
                    'type' => 'youtube',
                    'src' => 'https://www.youtube-nocookie.com/embed/' . $matches[1],
                    'poster' => 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg',
                ];
            }
        }

        // Vimeo
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $url, $matches)) {
            return [
                'type' => 'vimeo',
                'src' => 'https://player.vimeo.com/video/' . $matches[1],
                'poster' => null,
            ];
        }

        // Direct video file
        if (preg_match('~^https?://.+\.(mp4|webm|ogg|ogv|mov|m4v)(\?.*)?$~i', $url)) {
            return [
                'type' => 'file',
                'src' => $url,
                'poster' => null,
            ];
        }

        return null;
    }

    private static function truncate(string $text, int $length): string
    {
        $text = trim($text);

        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $length - 1)) . '…';
    }
}
