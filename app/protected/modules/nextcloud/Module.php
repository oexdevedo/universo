<?php

namespace humhub\modules\nextcloud;

use Yii;
use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public $icon = 'cloud';

    public function getName()
    {
        return 'Nextcloud';
    }

    public function getDescription()
    {
        return 'Integração nativa com servidores Nextcloud via WebDAV e OCS API (arquivos, pastas, links públicos e sincronização com o Drive).';
    }

    public function getConfigUrl()
    {
        return Url::to(['/nextcloud/default/connections']);
    }

    public static function getEncryptionSecret(): string
    {
        $key = (string)(Yii::$app->request->cookieValidationKey ?? '');
        if ($key === '') {
            $key = (string)(Yii::$app->params['secret'] ?? 'humhub-nextcloud-secret-key');
        }
        return hash('sha256', 'nextcloud-v1|' . $key, true);
    }
}
