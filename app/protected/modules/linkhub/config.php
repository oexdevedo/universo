<?php

use humhub\modules\linkhub\Module;

return [
    'id' => 'linkhub',
    'class' => Module::class,
    'namespace' => 'humhub\modules\linkhub',
    'urlManagerRules' => [
        'links' => 'linkhub/default/index',
        'links/create' => 'linkhub/default/create',
        'links/update/<id:\d+>' => 'linkhub/default/update',
        'links/delete/<id:\d+>' => 'linkhub/default/delete',
        'links/duplicate/<id:\d+>' => 'linkhub/default/duplicate',
        'links/toggle-publish/<id:\d+>' => 'linkhub/default/toggle-publish',
        'links/upload-avatar' => 'linkhub/default/upload-avatar',
        'links/qrcode' => 'linkhub/default/qrcode',
        'links/qr-render' => 'linkhub/default/qr-render',
        'l/<slug:[a-z0-9-]+>' => 'linkhub/default/view',
        'l/<slug:[a-z0-9-]+>/click' => 'linkhub/default/click',
        'l/<slug:[a-z0-9-]+>/qr' => 'linkhub/default/hub-qr',
    ],
];
