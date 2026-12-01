<?php

/**
 * Sites module — unified hub combining Company Sites (External / Intranet / Home),
 * Landing Pages, Link Aggregator + QR Code, and Blog.
 */

namespace humhub\modules\sites;

use Yii;

class Module extends \humhub\components\Module
{
    public function getAllowedImageExtensions(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    }

    public function getUploadPath(): string
    {
        return Yii::getAlias('@webroot/uploads/sites');
    }

    public function getUploadUrlPrefix(): string
    {
        return '/uploads/sites/';
    }
}
