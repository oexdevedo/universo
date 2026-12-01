<?php

use humhub\modules\tasks\Module;

return [
    'id' => 'tasks',
    'class' => Module::class,
    'namespace' => 'humhub\modules\tasks',
    'urlManagerRules' => [
        'tasks' => 'tasks/default/index',
        'tasks/create' => 'tasks/default/create',
        'tasks/view/<id:\d+>' => 'tasks/default/view',
        'tasks/update/<id:\d+>' => 'tasks/default/update',
        'tasks/move/<id:\d+>' => 'tasks/default/move',
        'tasks/respond/<id:\d+>' => 'tasks/default/respond',
        'tasks/delete/<id:\d+>' => 'tasks/default/delete',
        'tasks/board/create' => 'tasks/default/board-create',
        'tasks/board/update/<id:\d+>' => 'tasks/default/board-update',
        'tasks/board/delete/<id:\d+>' => 'tasks/default/board-delete',
        'tasks/checklist/create' => 'tasks/default/checklist-create',
        'tasks/checklist/delete/<id:\d+>' => 'tasks/default/checklist-delete',
        'tasks/checklist/reset/<id:\d+>' => 'tasks/default/checklist-reset',
        'tasks/checklist/<id:\d+>/item' => 'tasks/default/checklist-item-add',
        'tasks/checklist-item/toggle/<id:\d+>' => 'tasks/default/checklist-item-toggle',
        'tasks/checklist-item/delete/<id:\d+>' => 'tasks/default/checklist-item-delete',
    ],
];
