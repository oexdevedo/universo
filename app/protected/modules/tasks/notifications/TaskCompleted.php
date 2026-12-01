<?php

namespace humhub\modules\tasks\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\tasks\models\Task;
use Yii;

class TaskCompleted extends BaseNotification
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
        return Yii::t('TasksModule.base', '{assignee} concluiu a tarefa {title} que você delegou.', [
            'assignee' => '<strong>' . Html::encode($this->source->assignee->displayName) . '</strong>',
            'title' => '<strong>' . Html::encode($this->source->title) . '</strong>',
        ]);
    }

    public function getMailSubject()
    {
        return Yii::t('TasksModule.base', 'Tarefa concluída: {title}', [
            'title' => $this->source->title,
        ]);
    }

    public function getUrl()
    {
        return $this->source->getUrl(true);
    }
}
