<?php

/**
 * Chat module.
 *
 * Provides private one-to-one conversations between the members of the
 * network. Messages are stored in the chat_message table and delivered by
 * short polling so the page keeps working without any extra service.
 */

namespace humhub\modules\chat;

use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    /**
     * @var string icon used in navigation entries
     */
    public $icon = 'comments';

    public function getName()
    {
        return 'Chat';
    }

    public function getDescription()
    {
        return 'Conversas privadas entre as pessoas da rede.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/chat/default/index']);
    }
}
