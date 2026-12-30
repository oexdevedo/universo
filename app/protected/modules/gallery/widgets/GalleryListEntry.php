<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\gallery\widgets;

use humhub\helpers\Html;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\file\models\File;
use humhub\modules\gallery\helpers\Url;
use humhub\modules\gallery\libs\FileUtils;
use humhub\modules\gallery\models\BaseGallery;
use humhub\modules\gallery\models\Media;
use humhub\modules\gallery\models\SquarePreviewImage;
use yii\base\Widget;
use Yii;

/**
 * Widget that renders an entry inside a list in the gallery module
 *
 * @package humhub.modules.gallery.widgets
 * @since 1.0
 * @author Sebastian Stumpf
 */
class GalleryListEntry extends Widget
{
    public $entryObject;
    public $parentGallery;

    public function run()
    {
        if ($this->entryObject instanceof Media) {
            $metaData = $this->getMediaMetaData($this->entryObject);
            $metaData['showTooltip'] = true;
        } elseif ($this->entryObject instanceof File || is_array($this->entryObject)) { // Stream gallery entries are returned as arrays and not as objects
            $metaData = $this->getFileMetaData($this->entryObject);
            $metaData['showTooltip'] = false;
        } elseif ($this->entryObject instanceof BaseGallery) {
            $metaData = $this->entryObject->getMetaData();
            $metaData['showTooltip'] = true;
        } else {
            return;
        }

        $metaData['creatorUrl'] = !empty($metaData['creator']) ? $metaData['creator']->createUrl() : '';
        $metaData['creatorThumbnailUrl'] = !empty($metaData['creator']) ? $metaData['creator']->image->getUrl() : '';
        $metaData['creatorName'] = !empty($metaData['creator']) ? $metaData['creator']->displayName : '';
        $metaData['uiGalleryId'] = $this->parentGallery ? "GalleryModule-Gallery-" . $this->parentGallery->id : '';

        $likesCount = 0;
        $commentsCount = 0;
        $obj = $metaData['contentObject'] ?? null;
        if (is_object($obj) && isset($obj->id)) {
            $cls = get_class($obj);
            if (class_exists(\humhub\modules\like\models\Like::class)) {
                try {
                    $likesCount = count(\humhub\modules\like\models\Like::GetLikes($cls, $obj->id));
                } catch (\Throwable $e) {
                }
            }
            if (class_exists(\humhub\modules\comment\models\Comment::class)) {
                try {
                    $commentsCount = (int)\humhub\modules\comment\models\Comment::GetCommentCount($cls, $obj->id);
                } catch (\Throwable $e) {
                }
            }
        }
        $metaData['likesCount'] = $likesCount;
        $metaData['commentsCount'] = $commentsCount;
        $metaData['isVideo'] = (bool)preg_match('/\.(mp4|webm|mov|m4v|ogv)(\?|$)/i', (string)($metaData['fileUrl'] ?? ''));

        return $this->render('galleryListEntry', $metaData);
    }

    private function getMediaMetaData(Media $media)
    {
        $contentContainer = Yii::$app->controller->contentContainer;
        $origUrl = (string)$media->getFileUrl();
        $rawDesc = trim((string)$media->description);
        $fileName = (string)($media->baseFile->file_name ?? 'Foto');
        $isTechnicalName = ($rawDesc === '');

        return [
            'mediaId' => (int)$media->id,
            'galleryId' => (int)$media->gallery_id,
            'setCoverUrl' => ($media->gallery_id && $media->content->canEdit())
                ? $contentContainer->createUrl('/gallery/custom-gallery/set-cover', ['gid' => $media->gallery_id, 'mediaId' => $media->id])
                : '',
            'creator' => $media->content->createdBy ?? '',
            'title' => $rawDesc !== '' ? $rawDesc : $fileName,
            'displayTitle' => $isTechnicalName ? '' : $rawDesc,
            'wallUrl' => $media->getWallUrl(),
            'deleteUrl' => Url::toDeleteMedia($contentContainer, $media->id),
            'editUrl' => Url::toEditMedia($contentContainer, $media),
            'downloadUrl' => $media->getFileUrl(true),
            'fileUrl' => $origUrl,
            'thumbnailUrl' => $origUrl !== '' ? $origUrl : $media->getSquarePreviewImageUrl(),
            'writeAccess' => $media->content->canEdit(),
            'contentObject' => $media,
            'footerOverwrite' => false,
            'alwaysShowHeading' => false,
            'imagePadding' => '',
        ];
    }

    private function getFileMetaData($model)
    {
        $file = $model instanceof File ? $model : File::findOne($model['id']);
        $contentObject = FileUtils::getBaseObject($file);
        $content = $contentObject->content;
        $origUrl = (string)$file->getUrl();

        return [
            'mediaId' => 0,
            'galleryId' => 0,
            'setCoverUrl' => '',
            'creator' => $content->createdBy ?? '',
            'title' => $file->file_name,
            'displayTitle' => '',
            'wallUrl' => $content->getUrl(),
            'deleteUrl' => '',
            'editUrl' => '',
            'downloadUrl' => $file->getUrl(['download' => true]),
            'fileUrl' => $origUrl,
            'thumbnailUrl' => $origUrl !== '' ? $origUrl : SquarePreviewImage::getSquarePreviewImageUrlFromFile($file),
            'writeAccess' => false,
            'contentObject' => $contentObject,
            'footerOverwrite' => false,
            'alwaysShowHeading' => false,
            'imagePadding' => '',
        ];
    }
}
