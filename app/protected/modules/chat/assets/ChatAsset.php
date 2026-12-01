<?php

namespace humhub\modules\chat\assets;

use humhub\components\assets\AssetBundle;

class ChatAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@chat/resources';

    /**
     * @inheritdoc
     */
    public $js = [
        'js/chat.js',
    ];
}
