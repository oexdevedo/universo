<?php

namespace humhub\modules\tasks\notifications;

use Yii;
use humhub\modules\notification\components\NotificationCategory;

class TasksNotificationCategory extends NotificationCategory
{
    public $id = 'tasks';

    public function getDescription()
    {
        return Yii::t('TasksModule.base', 'Receber avisos de tarefas atribuídas, concluídas e de sobrecarga de trabalho.');
    }

    public function getTitle()
    {
        return Yii::t('TasksModule.base', 'Tarefas');
    }
}
