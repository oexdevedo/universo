<?php

namespace humhub\modules\tasks\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\tasks\models\Task;
use Yii;

class TaskRequestResponded extends BaseNotification
{
    /**
     * @var Task
     */
    public $source;

    /**
     * @inheritdoc
     */
    public $moduleId = 'tasks';

    /**
     * @inheritdoc
     */
    protected function category()
    {
        return new TasksNotificationCategory();
    }

    public function html()
    {
        $accepted = $this->source !== null && $this->source->request_status === Task::REQUEST_ACCEPTED;
        $verb = $accepted ? 'aceitou' : 'recusou';

        return Yii::t('TasksModule.base', '{responder} ' . $verb . ' sua solicitação de tarefa: {title}.', [
            'responder' => '<strong>' . Html::encode($this->originator->displayName) . '</strong>',
            'title' => '<strong>' . Html::encode($this->source->title) . '</strong>',
        ]);
    }

    public function getMailSubject()
    {
        $accepted = $this->source !== null && $this->source->request_status === Task::REQUEST_ACCEPTED;
        $verb = $accepted ? 'aceitou' : 'recusou';

        return Yii::t('TasksModule.base', '{responder} ' . $verb . ' sua solicitação de tarefa: {title}', [
            'responder' => $this->originator->displayName,
            'title' => $this->source->title,
        ]);
    }

    public function getUrl()
    {
        return $this->source->getUrl(true);
    }
}
