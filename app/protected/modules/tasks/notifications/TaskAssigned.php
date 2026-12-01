<?php

namespace humhub\modules\tasks\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\tasks\models\Task;
use Yii;

class TaskAssigned extends BaseNotification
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
        return Yii::t('TasksModule.base', '{creator} atribuiu a você a tarefa {title}.', [
            'creator' => '<strong>' . Html::encode($this->originator->displayName) . '</strong>',
            'title' => '<strong>' . Html::encode($this->source->title) . '</strong>',
        ]) . ' ' . Yii::t('TasksModule.base', 'Prioridade {priority} · prazo {due}.', [
            'priority' => Html::encode($this->source->getPriorityLabel()),
            'due' => Html::encode($this->source->getDueLabel()),
        ]);
    }

    public function getMailSubject()
    {
        return Yii::t('TasksModule.base', '{creator} atribuiu uma tarefa a você: {title}', [
            'creator' => $this->originator->displayName,
            'title' => $this->source->title,
        ]);
    }

    public function getUrl()
    {
        return $this->source->getUrl(true);
    }
}
