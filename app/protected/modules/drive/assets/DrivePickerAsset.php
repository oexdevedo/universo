<?php

namespace humhub\modules\drive\assets;

use humhub\components\assets\AssetBundle;

class DrivePickerAsset extends AssetBundle
{
    public $sourcePath = '@drive/resources';

    public $js = [
        'js/drive-picker.js',
    ];
}
