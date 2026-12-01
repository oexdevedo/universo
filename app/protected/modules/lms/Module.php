<?php

/**
 * LMS module.
 *
 * Local learning area: a course catalog, lessons, enrollment progress and
 * printable certificates. Everything is stored in the lms_* tables; no
 * external service is required.
 */

namespace humhub\modules\lms;

use Yii;
use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public const MAX_VIDEO_BYTES = 262144000; // 250 MB
    public const MAX_POSTER_BYTES = 8388608; // 8 MB

    public const ALLOWED_VIDEO_EXTENSIONS = ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'm4v'];
    public const ALLOWED_POSTER_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * @var string icon used in navigation entries
     */
    public $icon = 'graduation-cap';

    public function getName()
    {
        return 'Cursos';
    }

    public function getDescription()
    {
        return 'Catálogo de cursos com aulas em vídeo e texto, progresso de aprendizagem e certificados.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/lms/manage/index']);
    }

    public static function getVideoUploadPath(): string
    {
        return Yii::getAlias('@webroot/uploads/lms/videos');
    }

    public static function getVideoUploadUrlPrefix(): string
    {
        return '/uploads/lms/videos/';
    }

    public static function getPosterUploadPath(): string
    {
        return Yii::getAlias('@webroot/uploads/lms/posters');
    }

    public static function getPosterUploadUrlPrefix(): string
    {
        return '/uploads/lms/posters/';
    }
}
