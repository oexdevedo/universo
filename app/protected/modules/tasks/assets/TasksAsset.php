<?php

namespace humhub\modules\tasks\assets;

use humhub\components\assets\AssetBundle;

class TasksAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@tasks/resources';

    /**
     * @inheritdoc
     */
    public $js = [
        'js/tasks.js',
    ];
}
