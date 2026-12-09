<?php

use humhub\modules\executive\Module;

return [
    'id' => 'executive',
    'class' => Module::class,
    'namespace' => 'humhub\modules\executive',
    'urlManagerRules' => [
        'estrategico' => 'executive/default/index',
        'estrategico/tutu-salvar' => 'executive/default/tutu-save',
        'estrategico/tutu-sync-users' => 'executive/default/tutu-sync-users',
        'estrategico/tutu-sync-admin' => 'executive/default/tutu-sync-admin',
        'estrategico/tutu-sync-all' => 'executive/default/tutu-sync-all',
        'estrategico/tutu-webhook' => 'executive/default/tutu-webhook',
    ],
];
