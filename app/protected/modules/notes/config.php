<?php

use humhub\modules\notes\Events;
use humhub\modules\notes\Module;
use humhub\modules\space\widgets\Menu as SpaceMenu;

return [
    'id' => 'notes',
    'class' => Module::class,
    'namespace' => 'humhub\modules\notes',
    'events' => [
        [
            'class' => SpaceMenu::class,
            'event' => SpaceMenu::EVENT_INIT,
            'callback' => [Events::class, 'onSpaceMenuInit'],
        ],
    ],
    'urlManagerRules' => [
        'notas' => 'notes/default/index',
        'notas/save' => 'notes/default/save',
        'notas/delete/<id:\d+>' => 'notes/default/delete',
        'notas/pin/<id:\d+>' => 'notes/default/toggle-pin',
        'notas/download/<id:\d+>' => 'notes/default/download',
        'notas/share/list' => 'notes/default/share-list',
        'notas/share/add' => 'notes/default/share-add',
        'notas/share/remove' => 'notes/default/share-remove',
        'notas/global-search' => 'notes/default/global-search',
    ],
];
