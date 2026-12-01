<?php

namespace humhub\modules\lms\notifications;

use humhub\helpers\Html;
use humhub\modules\lms\models\Enrollment;
use humhub\modules\notification\components\BaseNotification;
use Yii;

/**
 * Sent to the student when a course reaches 100% and the certificate is
 * issued.
 */
class LmsCourseCompleted extends BaseNotification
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
     * The student triggers the completion themselves, so the originator must
     * not be suppressed.
     *
     * @inheritdoc
     */
    public $suppressSendToOriginator = false;

    /**
     * @inheritdoc
     */
    protected function category()
    {
        return new LmsNotificationCategory();
    }

    public function html()
    {
        return Yii::t('LmsModule.base', 'Você concluiu o curso {title} e seu certificado já está disponível.', [
            'title' => '<strong>' . Html::encode($this->source->course->title) . '</strong>',
        ]);
    }

    public function getMailSubject()
    {
        return Yii::t('LmsModule.base', 'Curso concluído: {title}', [
            'title' => $this->source->course->title,
        ]);
    }

    public function getUrl()
    {
        return $this->source->getCertificateUrl(true);
    }
}
