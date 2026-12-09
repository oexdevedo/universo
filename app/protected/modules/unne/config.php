<?php

use humhub\modules\unne\Module;

return [
    'id' => 'unne',
    'class' => Module::class,
    'namespace' => 'humhub\modules\unne',
    'urlManagerRules' => [
        'unne' => 'unne/default/index',
        'unne/config-save' => 'unne/default/config-save',
        'unne/whatsapp-status' => 'unne/default/whatsapp-status',
        'unne/whatsapp-start' => 'unne/default/whatsapp-start',
        'unne/whatsapp-disconnect' => 'unne/default/whatsapp-disconnect',
        'unne/messages' => 'unne/default/messages',
        'unne/send' => 'unne/default/send',
        'unne/sync-crm' => 'unne/default/sync-crm',
        'unne/push-crm' => 'unne/default/push-crm',
        'unne/dispatch-start' => 'unne/default/dispatch-start',
        'unne/dispatch-status' => 'unne/default/dispatch-status',
        'unne/dispatch-control' => 'unne/default/dispatch-control',
    ],
];
