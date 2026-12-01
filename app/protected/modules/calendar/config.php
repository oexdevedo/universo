<?php

use humhub\modules\calendar\Module;

return [
    'id' => 'calendar',
    'class' => Module::class,
    'namespace' => 'humhub\modules\calendar',
    'urlManagerRules' => [
        'calendar' => 'calendar/default/index',
        'calendar/create' => 'calendar/default/create',
        'calendar/view/<id:\d+>' => 'calendar/default/view',
        'calendar/update/<id:\d+>' => 'calendar/default/update',
        'calendar/delete/<id:\d+>' => 'calendar/default/delete',
        'calendar/connections' => 'calendar/connections/index',
        'calendar/connections/save' => 'calendar/connections/save',
        'calendar/connections/sync' => 'calendar/connections/sync',
        'calendar/connections/test' => 'calendar/connections/test',
    ],
];
