<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\models\forms\FilterForm;
use humhub\modules\notification\models\Notification;
use humhub\modules\notification\notifications\ManualNotification;
use humhub\modules\notification\widgets\OverviewWidget;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Throwable;
use Yii;
use yii\db\IntegrityException;
use yii\db\StaleObjectException;
use yii\web\Response;

/**
 * ListController
 *
 * @package humhub.modules_core.notification.controllers
 * @since 0.5
 */
class OverviewController extends Controller
{
    public const PAGINATION_PAGE_SIZE = 20;

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    /**
     * @param bool $reload if the request is a reload request
     * @return string
     * @throws Throwable
     * @throws StaleObjectException
     */
    public function actionIndex($reload = false)
    {
        $filterForm = $this->loadFilterForm($reload);

        if ($filterForm->hasFilter()) {
            $overview = OverviewWidget::widget([
                'pagination' => $filterForm->getPagination(self::PAGINATION_PAGE_SIZE),
                'notifications' => $this->prepareNotifications($filterForm->createQuery()->all()),
            ]);
        } else {
            $overview = OverviewWidget::widget([
                'notifications' => [],
            ]);
        }

        $users = User::find()->active()->orderBy(['username' => SORT_ASC])->limit(200)->all();
        $spaces = Space::find()->orderBy(['name' => SORT_ASC])->limit(100)->all();

        return $reload
            ? $this->renderAjaxPartial($overview)
            : $this->render('index', [
                'overview' => $overview,
                'filterForm' => $filterForm,
                'users' => $users,
                'spaces' => $spaces,
            ]);
    }

    /**
     * Composes and sends a custom ManualNotification to a user, a Space, or all active users.
     */
    public function actionSend()
    {
        $this->forcePostRequest();
        $sender = Yii::$app->user->identity;
        $target = trim((string)Yii::$app->request->post('target', 'self'));
        $message = trim((string)Yii::$app->request->post('message', ''));
        $linkUrl = trim((string)Yii::$app->request->post('url', ''));

        if ($message === '') {
            $this->view->error('Escreva a mensagem da notificação antes de enviar.');
            return $this->redirect(['index']);
        }

        $recipients = [];
        if ($target === 'all') {
            $recipients = User::find()->active()->all();
        } elseif ($target === 'self') {
            $recipients = [$sender];
        } elseif (str_starts_with($target, 'user:')) {
            $u = User::findOne(['id' => (int)substr($target, 5), 'status' => User::STATUS_ENABLED]);
            if ($u !== null) {
                $recipients = [$u];
            }
        } elseif (str_starts_with($target, 'space:')) {
            $spaceId = (int)substr($target, 6);
            $memberIds = Membership::find()
                ->select('user_id')
                ->where(['space_id' => $spaceId, 'status' => Membership::STATUS_MEMBER])
                ->column();
            if (!empty($memberIds)) {
                $recipients = User::find()->active()->andWhere(['in', 'id', $memberIds])->all();
            }
        }

        if (empty($recipients)) {
            $this->view->error('Nenhum destinatário encontrado para enviar a notificação.');
            return $this->redirect(['index']);
        }

        $sentCount = 0;
        foreach ($recipients as $recipient) {
            $notif = ManualNotification::instance()
                ->from($sender)
                ->payload([
                    'message' => mb_substr($message, 0, 500),
                    'url' => mb_substr($linkUrl, 0, 300),
                ]);
            if ($notif->saveRecord($recipient)) {
                if ($notif->record !== null) {
                    $notif->record->send_web_notifications = 1;
                    $notif->record->save(false, ['send_web_notifications']);
                }
                $sentCount++;
            }
        }

        $this->view->success('Notificação enviada para ' . $sentCount . ' destinatário(s)!');
        return $this->redirect(['index']);
    }

    /**
     * Deletes a single notification belonging to the current user.
     */
    public function actionDelete($id)
    {
        $this->forcePostRequest();
        $record = Notification::findOne([
            'id' => (int)$id,
            'user_id' => (int)Yii::$app->user->id,
        ]);
        if ($record !== null) {
            $record->delete();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $remainingUnseen = (int)Notification::findUnseen(Yii::$app->user->identity)->count();
            return ['ok' => true, 'unseen' => $remainingUnseen];
        }

        $this->view->success('Notificação excluída.');
        return $this->redirect(['index']);
    }

    /**
     * Deletes all notifications (or only seen ones) belonging to the current user.
     */
    public function actionClearAll()
    {
        $this->forcePostRequest();
        $onlySeen = (string)Yii::$app->request->post('onlySeen', '0') === '1';
        $cond = ['user_id' => (int)Yii::$app->user->id];
        if ($onlySeen) {
            $cond['seen'] = 1;
        }
        $deleted = Notification::deleteAll($cond);
        $this->view->success($deleted > 0 ? ($deleted . ' notificação(ões) removida(s).') : 'Nenhuma notificação para remover.');
        return $this->redirect(['index']);
    }

    /**
     * Loads the filters from the request into the form
     *
     * @param bool $reload
     * @return FilterForm
     */
    private function loadFilterForm(bool $reload = false): FilterForm
    {
        $filterForm = new FilterForm();

        if ($reload) {
            $filterForm->load(Yii::$app->request->post());
        } else {
            $filterForm->load(Yii::$app->request->get());
        }

        return $filterForm;
    }

    /**
     * Validates given notifications and returns a list of notification models of all valid notifications.
     *
     * @param $notifications Notification[]
     * @return array
     * @throws Throwable
     * @throws StaleObjectException
     */
    private function prepareNotifications($notifications)
    {
        $result = [];
        foreach ($notifications as $notificationRecord) {
            /* @var $notificationRecord Notification */

            try {
                $baseModel = $notificationRecord->getBaseModel();

                if ($baseModel instanceof BaseNotification && $baseModel->validate()) {
                    $result[] = $baseModel;
                } else {
                    throw new IntegrityException('Invalid base model (' . $notificationRecord->class . ') found for notification');
                }
            } catch (IntegrityException $ex) {
                $notificationRecord->delete();
                Yii::warning('Deleted inconsistent notification with id ' . $notificationRecord->id . '. ' . $ex->getMessage());
            }
        }
        return $result;
    }
}
