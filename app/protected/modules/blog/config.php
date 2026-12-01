<?php

use humhub\modules\blog\Events;
use humhub\modules\blog\Module;
use humhub\modules\content\widgets\WallEntryControls;
use humhub\modules\ui\menu\widgets\Menu;

return [
    'id' => 'blog',
    'class' => Module::class,
    'namespace' => 'humhub\modules\blog',
    'events' => [
        [WallEntryControls::class, Menu::EVENT_RUN, [Events::class, 'onWallEntryControlsRun']],
    ],
    'urlManagerRules' => [
        'blog' => 'blog/default/index',
        'blog/create' => 'blog/default/create',
        'blog/view/<id:\d+>' => 'blog/default/view',
        'blog/media/<id:\d+>' => 'blog/default/media',
        'blog/update/<id:\d+>' => 'blog/default/update',
        'blog/delete/<id:\d+>' => 'blog/default/delete',
        'blog/feature/<id:\d+>' => 'blog/default/feature',
    ],
];
