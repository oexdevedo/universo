<?php

use humhub\modules\drive\Module;

return [
    'id' => 'drive',
    'class' => Module::class,
    'namespace' => 'humhub\modules\drive',
    'urlManagerRules' => [
        'drive' => 'drive/default/index',
        'drive/folder/create' => 'drive/default/folder-create',
        'drive/folder/<id:\d+>/rename' => 'drive/default/folder-rename',
        'drive/folder/<id:\d+>/trash' => 'drive/default/folder-trash',
        'drive/folder/<id:\d+>/restore' => 'drive/default/folder-restore',
        'drive/folder/<id:\d+>/delete' => 'drive/default/folder-delete',
        'drive/folder/<id:\d+>/star' => 'drive/default/folder-star',
        'drive/upload' => 'drive/default/upload',
        'drive/file/<id:\d+>/update' => 'drive/default/file-update',
        'drive/file/<id:\d+>/move' => 'drive/default/file-move',
        'drive/file/<id:\d+>/star' => 'drive/default/file-star',
        'drive/file/<id:\d+>/usage' => 'drive/default/file-usage',
        'drive/file/<id:\d+>/trash' => 'drive/default/file-trash',
        'drive/file/<id:\d+>/restore' => 'drive/default/file-restore',
        'drive/file/<id:\d+>/delete' => 'drive/default/file-delete',
        'drive/file/<id:\d+>/download' => 'drive/default/download',
        'drive/trash/empty' => 'drive/default/empty-trash',
        'drive/share' => 'drive/default/share-info',
        'drive/share/save' => 'drive/default/share-save',
        'drive/api/library' => 'drive/default/library',
    ],
];
