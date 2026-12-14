<?php

use humhub\modules\mentoria\Events;
use humhub\modules\mentoria\Module;
use humhub\modules\user\authclient\Collection as AuthClientCollection;

return [
    'id' => 'mentoria',
    'class' => Module::class,
    'namespace' => 'humhub\modules\mentoria',
    'events' => [
        [
            'class' => AuthClientCollection::class,
            'event' => AuthClientCollection::EVENT_AFTER_CLIENTS_SET,
            'callback' => [Events::class, 'onAuthClientCollectionInit'],
        ],
    ],
    'urlManagerRules' => [
        'mentoria' => 'mentoria/default/index',
        'mentoria/novo' => 'mentoria/default/create',
        'mentoria/aluno/<id:\d+>' => 'mentoria/default/view',
        'mentoria/editar/<id:\d+>' => 'mentoria/default/update',
        'mentoria/excluir/<id:\d+>' => 'mentoria/default/delete',
        'mentoria/notas/<id:\d+>' => 'mentoria/default/save-notes',
        'mentoria/encontro/salvar/<id:\d+>' => 'mentoria/default/save-encounter',
        'mentoria/encontro/imprimir/<id:\d+>' => 'mentoria/default/print-action-plan',
        'mentoria/encontro/novo/<id:\d+>' => 'mentoria/default/create-encounter',
        'mentoria/documento/upload/<id:\d+>' => 'mentoria/default/upload-document',
        'mentoria/documento/download/<id:\d+>' => 'mentoria/default/download-document',
        'mentoria/documento/excluir/<id:\d+>' => 'mentoria/default/delete-document',
        'mentoria/tutu-sync' => 'mentoria/default/tutu-sync',
        'mentoria/tutu-auth-save' => 'mentoria/default/tutu-auth-save',
        'mentoria/mentores' => 'mentoria/default/mentors',
        'mentoria/mentores/criar' => 'mentoria/default/create-mentor',
        'mentoria/mentores/toggle/<id:\d+>' => 'mentoria/default/toggle-mentor',
    ],
];
