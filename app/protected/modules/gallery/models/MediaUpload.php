<?php

namespace humhub\modules\gallery\models;

use humhub\modules\file\models\File;
use humhub\modules\file\models\FileUpload;
use humhub\modules\file\validators\FileValidator;

/**
 * MediaUpload
 *
 * Allows full-resolution photo and video uploads up to 50 MB per file
 * while keeping HumHub's FileValidator security checks intact.
 *
 * @author Sebastian Stumpf
 */
class MediaUpload extends FileUpload
{
    /**
     * Maximum allowed size per gallery photo/video (50 MB)
     */
    public const MAX_GALLERY_FILE_SIZE = 50 * 1024 * 1024;

    /**
     * The supported extensions
     */
    public $validExtensions = ['jpg', 'jpeg', 'gif', 'bmp', 'svg', 'tiff', 'tif', 'png', 'webp', 'heic', 'heif', 'avif', 'mp4', 'webm', 'mov'];

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return array_merge(File::rules(), [
            [['uploadedFile'], FileValidator::class, 'maxSize' => self::MAX_GALLERY_FILE_SIZE],
            ['uploadedFile', 'file', 'extensions' => $this->validExtensions, 'maxSize' => self::MAX_GALLERY_FILE_SIZE, 'checkExtensionByMimeType' => false],
        ]);
    }
}
