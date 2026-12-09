<?php

namespace humhub\modules\notification\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use yii\helpers\Url;

/**
 * Custom manual notification composed by a user/admin from /notification/overview.
 */
class ManualNotification extends BaseNotification
{
    /**
     * @inheritdoc
     */
    public $moduleId = 'notification';

    /**
     * @inheritdoc
     */
    public $requireSource = false;

    /**
     * @inheritdoc
     */
    public $suppressSendToOriginator = false;

    /**
     * @inheritdoc
     */
    public function category()
    {
        return null;
    }

    /**
     * @inheritdoc
     */
    public function html()
    {
        $sender = $this->originator ? Html::encode($this->originator->displayName) : 'Sistema';
        $message = Html::encode((string)($this->payload['message'] ?? 'Nova notificação'));
        return '<strong>' . $sender . '</strong>: ' . $message;
    }

    /**
     * @inheritdoc
     */
    public function text()
    {
        $sender = $this->originator ? $this->originator->displayName : 'Sistema';
        $message = (string)($this->payload['message'] ?? 'Nova notificação');
        return $sender . ': ' . $message;
    }

    /**
     * @inheritdoc
     */
    public function getUrl()
    {
        $custom = trim((string)($this->payload['url'] ?? ''));
        if ($custom !== '' && (str_starts_with($custom, '/') || preg_match('#^https?://#i', $custom))) {
            return $custom;
        }
        return Url::to(['/notification/overview']);
    }
}
