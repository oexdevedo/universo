<?php

namespace humhub\modules\tutu;

use Yii;

class Module extends \humhub\components\Module
{
    public $controllerNamespace = 'humhub\modules\tutu\controllers';

    public static function getEncryptionSecret(): string
    {
        $key = (string)(Yii::$app->request->cookieValidationKey ?? '');
        if ($key === '') {
            $key = 'tutu-admin-fallback-key-2026';
        }
        return 'tutu-admin-v1|' . $key;
    }
}
