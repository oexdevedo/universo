<?php

use humhub\modules\tutu\Module;

return [
    'id' => 'tutu',
    'class' => Module::class,
    'namespace' => 'humhub\modules\tutu',
    'urlManagerRules' => [
        'tutu' => 'tutu/default/index',
        'tutu/config' => 'tutu/default/save-config',
        'tutu/test' => 'tutu/default/test-connection',
        'tutu/sync' => 'tutu/default/sync',
    ],
];
