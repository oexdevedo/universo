<?php

namespace humhub\modules\lms\notifications;

use humhub\helpers\Html;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\notification\components\BaseNotification;
use Yii;

/**
 * Sent to the instructor when one of their students finishes a course.
 */
class LmsStudentCompleted extends BaseNotification
{
    /**
     * @var Enrollment
     */
    public $source;

    /**
     * @inheritdoc
     */
    public $moduleId = 'lms';

    /**
     * @inheritdoc
     */
    protected function category()
    {
        return new LmsNotificationCategory();
    }

    public function html()
    {
        return Yii::t('LmsModule.base', '{student} concluiu o curso {title}.', [
            'student' => '<strong>' . Html::encode($this->source->user->displayName) . '</strong>',
            'title' => '<strong>' . Html::encode($this->source->course->title) . '</strong>',
        ]);
    }

    public function getMailSubject()
    {
        return Yii::t('LmsModule.base', 'Aluno concluiu o curso: {title}', [
            'title' => $this->source->course->title,
        ]);
    }

    public function getUrl()
    {
        return $this->source->course->getUrl(true);
    }
}
