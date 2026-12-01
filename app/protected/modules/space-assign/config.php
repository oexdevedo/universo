<?php

use humhub\modules\admin\widgets\SpaceMenu;
use humhub\modules\space\modules\manage\widgets\DefaultMenu;
use humhub\modules\spaceAssign\Events;
use humhub\modules\spaceAssign\Module;

return [
    'id' => 'space-assign',
    'class' => Module::class,
    'namespace' => 'humhub\modules\spaceAssign',
    'events' => [
        [
            'class' => SpaceMenu::class,
            'event' => SpaceMenu::EVENT_INIT,
            'callback' => [Events::class, 'onAdminSpaceMenuInit'],
        ],
        [
            'class' => DefaultMenu::class,
            'event' => DefaultMenu::EVENT_INIT,
            'callback' => [Events::class, 'onSpaceSettingsMenuInit'],
        ],
    ],
];
