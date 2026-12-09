<?php

use humhub\modules\chat\Module;

return [
    'id' => 'chat',
    'class' => Module::class,
    'namespace' => 'humhub\modules\chat',
    'urlManagerRules' => [
        'chat' => 'chat/default/index',
        'chat/chatwoot' => 'chat/default/chatwoot-config',
        'chat/chatwoot/test' => 'chat/default/chatwoot-test',
        'chat/chatwoot/conversations' => 'chat/default/chatwoot-conversations',
        'chat/chatwoot/messages' => 'chat/default/chatwoot-messages',
        'chat/chatwoot/send' => 'chat/default/chatwoot-send',
        'chat/chatwoot/status' => 'chat/default/chatwoot-status',
        'chat/chatwoot/webhook' => 'chat/default/chatwoot-webhook',
        'chat/support/resolve' => 'chat/default/support-resolve',
        'chat/support/flag' => 'chat/default/support-flag',
        'chat/calls/talk-create' => 'chat/default/talk-create',
        'chat/calls/meet-save' => 'chat/default/meet-save',
        'chat/calls/meet-delete' => 'chat/default/meet-delete',
        'chat/calls/invite' => 'chat/default/call-invite',
        'chat/share/list' => 'chat/default/share-list',
        'chat/share/add' => 'chat/default/share-add',
        'chat/share/remove' => 'chat/default/share-remove',
        'chat/unne/send' => 'chat/default/unne-send',
        'chat/unne/messages' => 'chat/default/unne-messages',
    ],
];
