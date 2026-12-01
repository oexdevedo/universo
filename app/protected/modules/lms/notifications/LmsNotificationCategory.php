<?php

namespace humhub\modules\lms\notifications;

use Yii;
use humhub\modules\notification\components\NotificationCategory;

class LmsNotificationCategory extends NotificationCategory
{
    public $id = 'lms';

    public function getDescription()
    {
        return Yii::t('LmsModule.base', 'Receber avisos de cursos concluídos e de alunos que finalizaram seus cursos.');
    }

    public function getTitle()
    {
        return Yii::t('LmsModule.base', 'Cursos');
    }
}
