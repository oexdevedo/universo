<?php
/**
 * This file provides to overwrite the default HumHub / Yii configuration by your local common (Console and Web) environments
 * @see http://www.yiiframework.com/doc-2.0/guide-concept-configurations.html
 * @see https://docs.humhub.org/docs/admin/advanced-configuration
 */
require_once __DIR__ . '/LocalSafeFileCache.php';
require_once __DIR__ . '/LocalDoltConnection.php';
require_once __DIR__ . '/LocalDoltSchema.php';
require_once __DIR__ . '/LocalDoltCommand.php';
require_once __DIR__ . '/LocalSessionHandler.php';

/**
 * PHP 8.6 + scssphp: o formatador de erros do scssphp usa `spl_object_hash()`,
 * que ficou obsoleto e, sem isso, o ErrorHandler do Yii transforma o aviso em
 * exceção — escondendo o erro real de SCSS. Silenciar apenas deprecations
 * (E_DEPRECATED) não afeta o comportamento normal da aplicação.
 */
error_reporting(E_ALL & ~E_DEPRECATED);

return [
    // Official HumHub switch: removes the "Powered by HumHub" credit that the
    // footer widgets render (sidebar and guest/login layouts alike).
    'params' => [
        'hidePoweredBy' => true,
    ],
    'modules' => [
        'file' => [
            'imageJpegQuality' => 94,
            'imageWebpQuality' => 92,
            'imagePreviewMaxWidth' => 1200,
            'imagePreviewMaxHeight' => 1200,
        ],
    ],
    'components' => [
        'cache' => [
            'class' => \LocalSafeFileCache::class,
        ],
        'session' => [
            'class' => \LocalSession::class,
        ],
        'db' => [
            'class' => \LocalDoltConnection::class,
            'commandClass' => \LocalDoltCommand::class,
            'schemaMap' => [
                'mysql' => \LocalDoltSchema::class,
            ],
        ],
        'view' => [
            'theme' => [
                'class' => \humhub\components\Theme::class,
                'name' => 'Modern',
                'basePath' => '@themes/Modern',
            ],
        ],
        'urlManager' => [
            'showScriptName' => false,
            'enablePrettyUrl' => true,
        ],
    ],
];
