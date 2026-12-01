<?php

use humhub\modules\landing\Module;

return [
    'id' => 'landing',
    'class' => Module::class,
    'namespace' => 'humhub\modules\landing',
    'urlManagerRules' => [
        'landing' => 'landing/default/index',
        'landing/create' => 'landing/default/create',
        'landing/update/<id:\d+>' => 'landing/default/update',
        'landing/delete/<id:\d+>' => 'landing/default/delete',
        'landing/duplicate/<id:\d+>' => 'landing/default/duplicate',
        'landing/toggle-publish/<id:\d+>' => 'landing/default/toggle-publish',
        'landing/upload-image' => 'landing/default/upload-image',
        'p/<slug:[a-z0-9-]+>' => 'landing/default/view',
        'p/<slug:[a-z0-9-]+>/click' => 'landing/default/click',
    ],
];
