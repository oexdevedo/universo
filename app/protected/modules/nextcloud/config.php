<?php

use humhub\modules\nextcloud\Module;

return [
    'id' => 'nextcloud',
    'class' => Module::class,
    'namespace' => 'humhub\modules\nextcloud',
    'urlManagerRules' => [
        'nextcloud' => 'nextcloud/default/index',
        'nextcloud/connections' => 'nextcloud/default/connections',
        'nextcloud/connect' => 'nextcloud/default/connect',
        'nextcloud/connection/<id:\d+>/edit' => 'nextcloud/default/edit',
        'nextcloud/connection/<id:\d+>/delete' => 'nextcloud/default/delete-connection',
        'nextcloud/test' => 'nextcloud/default/test',
        'nextcloud/mkdir' => 'nextcloud/default/mkdir',
        'nextcloud/upload' => 'nextcloud/default/upload',
        'nextcloud/download' => 'nextcloud/default/download',
        'nextcloud/delete' => 'nextcloud/default/delete-item',
        'nextcloud/share' => 'nextcloud/default/share',
        'nextcloud/import-drive' => 'nextcloud/default/import-to-drive',
    ],
];
