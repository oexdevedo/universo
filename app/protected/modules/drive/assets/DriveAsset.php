<?php

namespace humhub\modules\drive\assets;

use humhub\components\assets\AssetBundle;

class DriveAsset extends AssetBundle
{
    public $sourcePath = '@drive/resources';

    public $js = [
        'js/drive.js',
    ];
}
