<?php

/**
 * Blog module.
 *
 * A lightweight, self-contained publishing area for news, tutorials and
 * videos. It lives outside the HumHub core so that updates never touch it.
 */

namespace humhub\modules\blog;

use Yii;

class Module extends \humhub\components\Module
{
    public const TYPE_NEWS = 'news';
    public const TYPE_TUTORIAL = 'tutorial';
    public const TYPE_VIDEO = 'video';

    /**
     * @return array<string, string> type id => translated label
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_NEWS => 'Notícia',
            self::TYPE_TUTORIAL => 'Tutorial',
            self::TYPE_VIDEO => 'Vídeo',
        ];
    }

    public static function getTypeIcon(string $type): string
    {
        return [
            self::TYPE_NEWS => 'fa-newspaper-o',
            self::TYPE_TUTORIAL => 'fa-graduation-cap',
            self::TYPE_VIDEO => 'fa-play-circle',
        ][$type] ?? 'fa-file-text-o';
    }

    /**
     * Absolute path where uploaded videos are stored.
     */
    public function getUploadPath(): string
    {
        return Yii::getAlias('@webroot') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'blog';
    }

    /**
     * Public directory (relative to the web root) that serves the videos.
     */
    public function getUploadRelativePath(): string
    {
        return 'uploads/blog';
    }

    /**
     * Allowed video extensions.
     *
     * @return string[]
     */
    public function getAllowedVideoExtensions(): array
    {
        return ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'm4v'];
    }
}
