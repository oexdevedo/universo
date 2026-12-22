<?php

use humhub\commands\CronController;
use humhub\modules\finance\Events;
use humhub\modules\finance\Module;

return [
    'id' => 'finance',
    'class' => Module::class,
    'namespace' => 'humhub\modules\finance',
    'events' => [
        [
            'class' => CronController::class,
            'event' => CronController::EVENT_ON_HOURLY_RUN,
            'callback' => [Events::class, 'onHourlyCron'],
        ],
    ],
    'urlManagerRules' => [
        'financeiro' => 'finance/default/index',
        'financeiro/salvar' => 'finance/default/save',
        'financeiro/toggle-status' => 'finance/default/toggle-status',
        'financeiro/excluir' => 'finance/default/delete',
        'financeiro/caixa-inicial' => 'finance/default/set-initial-cash',
        'financeiro/exportar-csv' => 'finance/default/export-csv',
        'financeiro/tutu/salvar' => 'finance/default/tutu-save',
        'financeiro/tutu/testar' => 'finance/default/tutu-test',
        'financeiro/tutu/sincronizar' => 'finance/default/tutu-sync',
        'financeiro/tutu/webhook' => 'finance/default/tutu-webhook',
    ],
];
