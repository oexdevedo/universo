<?php

use humhub\modules\crm\Module;

return [
    'id' => 'crm',
    'class' => Module::class,
    'namespace' => 'humhub\modules\crm',
    'urlManagerRules' => [
        'crm' => 'crm/default/index',
        'crm/create' => 'crm/default/create',
        'crm/view/<id:\d+>' => 'crm/default/view',
        'crm/update/<id:\d+>' => 'crm/default/update',
        'crm/delete/<id:\d+>' => 'crm/default/delete',
        'crm/stage/<id:\d+>' => 'crm/default/stage',
        'crm/interaction/<id:\d+>' => 'crm/default/add-interaction',
        'crm/interaction-delete/<id:\d+>' => 'crm/default/delete-interaction',
        'crm/export' => 'crm/default/export',
        'crm/share/list' => 'crm/default/share-list',
        'crm/share/add' => 'crm/default/share-add',
        'crm/share/remove' => 'crm/default/share-remove',
    ],
];
