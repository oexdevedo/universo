<?php

namespace humhub\modules\lms\assets;

use humhub\components\assets\AssetBundle;

class LmsAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@lms/resources';

    /**
     * @inheritdoc
     */
    public $js = [
        'js/lms.js',
    ];
}
