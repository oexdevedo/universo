<?php

use humhub\modules\webmail\Module;

return [
    'id' => 'webmail',
    'class' => Module::class,
    'namespace' => 'humhub\modules\webmail',
    'urlManagerRules' => [
        'email' => 'webmail/default/index',
        'email/accounts' => 'webmail/default/accounts',
        'email/account/create' => 'webmail/default/account-create',
        'email/account/<id:\d+>/edit' => 'webmail/default/account-edit',
        'email/account/<id:\d+>/delete' => 'webmail/default/account-delete',
        'email/account/test' => 'webmail/default/account-test',
        'email/sync' => 'webmail/default/sync',
        'email/send' => 'webmail/default/send',
        'email/message/<id:\d+>/star' => 'webmail/default/toggle-star',
        'email/message/<id:\d+>/read' => 'webmail/default/toggle-read',
        'email/message/<id:\d+>/trash' => 'webmail/default/trash',
        'email/message/<id:\d+>/restore' => 'webmail/default/restore',
        'email/message/<id:\d+>/delete' => 'webmail/default/delete',
        'email/unread' => 'webmail/default/unread',
    ],
];
