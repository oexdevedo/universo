<?php

/**
 * Drive (Arquivos) module.
 *
 * Google Drive-style workspace for team file sharing, nested folders,
 * rich media previews, and tagging videos/images for use in Cursos (LMS)
 * and Sites (Company Sites, Landing Pages & Blog).
 */

namespace humhub\modules\drive;

use Yii;
use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public const MAX_FILE_BYTES = 262144000; // 250 MB

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];
    public const VIDEO_EXTENSIONS = ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'm4v'];
    public const AUDIO_EXTENSIONS = ['mp3', 'wav', 'm4a', 'aac', 'flac', 'oga'];
    public const PDF_EXTENSIONS = ['pdf'];
    public const DOCUMENT_EXTENSIONS = ['doc', 'docx', 'odt', 'rtf', 'txt', 'md', 'markdown', 'json', 'yml', 'yaml', 'xml', 'log', 'ini', 'sql', 'ppt', 'pptx', 'odp'];
    public const TEXT_PREVIEW_EXTENSIONS = ['md', 'markdown', 'txt', 'json', 'csv', 'yml', 'yaml', 'xml', 'log', 'ini', 'sql'];
    public const SPREADSHEET_EXTENSIONS = ['xls', 'xlsx', 'ods', 'csv'];
    public const ARCHIVE_EXTENSIONS = ['zip', 'rar', '7z', 'tar', 'gz'];

    public const FOLDER_COLORS = [
        '#3d5aff' => 'Azul Taxa Zero',
        '#ff7338' => 'Laranja Editorial',
        '#6355e8' => 'Roxo Vibrante',
        '#16a34a' => 'Verde Esmeralda',
        '#0ea5e9' => 'Azul Céu',
        '#d97706' => 'Âmbar',
        '#05001a' => 'Azul Tutu',
    ];

    public $icon = 'folder-open-o';

    public function getName()
    {
        return 'Arquivos';
    }

    public function getDescription()
    {
        return 'Central de arquivos estilo Google Drive para compartilhamento entre usuários e mídia de Cursos e Sites.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/drive/default/index']);
    }

    public static function getUploadPath(): string
    {
        return Yii::getAlias('@webroot/uploads/drive');
    }

    public static function getUploadUrlPrefix(): string
    {
        return '/uploads/drive/';
    }

    /**
     * @return string[]
     */
    public static function getAllowedExtensions(): array
    {
        return array_merge(
            self::IMAGE_EXTENSIONS,
            self::VIDEO_EXTENSIONS,
            self::AUDIO_EXTENSIONS,
            self::PDF_EXTENSIONS,
            self::DOCUMENT_EXTENSIONS,
            self::SPREADSHEET_EXTENSIONS,
            self::ARCHIVE_EXTENSIONS
        );
    }

    public static function detectMediaType(string $extension): string
    {
        $ext = strtolower(trim($extension));

        if (in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return 'image';
        }
        if (in_array($ext, self::VIDEO_EXTENSIONS, true)) {
            return 'video';
        }
        if (in_array($ext, self::AUDIO_EXTENSIONS, true)) {
            return 'audio';
        }
        if (in_array($ext, self::PDF_EXTENSIONS, true)) {
            return 'pdf';
        }
        if (in_array($ext, self::DOCUMENT_EXTENSIONS, true)) {
            return 'document';
        }
        if (in_array($ext, self::SPREADSHEET_EXTENSIONS, true)) {
            return 'spreadsheet';
        }
        if (in_array($ext, self::ARCHIVE_EXTENSIONS, true)) {
            return 'archive';
        }

        return 'other';
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
    }
}
