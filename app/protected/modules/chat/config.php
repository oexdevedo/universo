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
    ],
];
