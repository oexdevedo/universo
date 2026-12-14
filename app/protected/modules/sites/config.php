<?php

use humhub\modules\sites\Module;

return [
    'id' => 'sites',
    'class' => Module::class,
    'namespace' => 'humhub\modules\sites',
    'urlManagerRules' => [
        '' => 'sites/public/entry',
        'sites' => 'sites/default/index',
        'sites/company/create' => 'sites/default/company-create',
        'sites/company/update/<id:\d+>' => 'sites/default/company-update',
        'sites/company/delete/<id:\d+>' => 'sites/default/company-delete',
        'sites/company/duplicate/<id:\d+>' => 'sites/default/company-duplicate',
        'sites/company/set-home/<id:\d+>' => 'sites/default/company-set-home',
        'sites/blog/set-home' => 'sites/default/blog-set-home',
        'sites/company/toggle-visibility/<id:\d+>' => 'sites/default/company-toggle-visibility',
        'sites/upload-image' => 'sites/default/upload-image',
        'sites/form/create' => 'sites/default/form-create',
        'sites/form/update/<id:\d+>' => 'sites/default/form-update',
        'sites/form/delete/<id:\d+>' => 'sites/default/form-delete',
        'site/<slug:[a-zA-Z0-9\-_]+>' => 'sites/public/view',
        'form/<slug:[a-zA-Z0-9\-_]+>/submit' => 'sites/public/lead-submit',
        'form/<slug:[a-zA-Z0-9\-_]+>' => 'sites/public/lead-form',
    ],
];
