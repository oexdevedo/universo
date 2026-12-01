<?php

namespace humhub\modules\spaceAssign\controllers;

use humhub\modules\admin\components\Controller;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\space\models\Space;
use humhub\modules\spaceAssign\models\SpaceSelectForm;
use Yii;
use yii\helpers\Url;
use yii\web\HttpException;

/**
 * Global administration page: choose any space and manage its people and groups.
 */
class AdminController extends Controller
{
    use AssignmentsTrait;

    /**
     * @inheritdoc
     */
    public $adminOnly = false;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->viewPath = $this->module->getViewPath();
        $this->subLayout = '@admin/views/layouts/space';
        $this->appendPageTitle(Yii::t('SpaceAssignModule.base', 'Pessoas e grupos'));

        parent::init();
    }

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            ['permission' => ManageSpaces::class],
        ];
    }

    /**
     * Shows the space chooser or, when a space was selected, its assignments.
     */
    public function actionIndex()
    {
        $spaceId = (int)Yii::$app->request->get('spaceId');

        if (!$spaceId) {
            return $this->render('admin', [
                'space' => null,
                'selectForm' => new SpaceSelectForm(),
                'assignments' => null,
            ]);
        }

        $space = $this->findSpace($spaceId);

        return $this->render('admin', [
            'space' => $space,
            'selectForm' => new SpaceSelectForm(),
            'assignments' => $this->prepareAssignments($space, [
                'assignPerson' => Url::to(['assign-person', 'spaceId' => $space->id]),
                'removePerson' => Url::to(['remove-person', 'spaceId' => $space->id]),
                'assignGroup' => Url::to(['assign-group', 'spaceId' => $space->id]),
                'removeGroup' => Url::to(['remove-group', 'spaceId' => $space->id]),
                'selectSpace' => Url::to(['index']),
            ]),
        ]);
    }

    /**
     * Resolves the space picked in the chooser and forwards to its assignments.
     */
    public function actionSelect()
    {
        $this->forcePostRequest();
        $model = new SpaceSelectForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            return $this->redirect(['index', 'spaceId' => $model->getSpace()->id]);
        }

        return $this->render('admin', [
            'space' => null,
            'selectForm' => $model,
            'assignments' => null,
        ]);
    }

    protected function findSpace(int $spaceId): Space
    {
        $space = Space::findOne(['id' => $spaceId]);

        if ($space === null) {
            throw new HttpException(404, 'Espaço não encontrado.');
        }

        return $space;
    }

    /**
     * @inheritdoc
     */
    protected function getAssignmentSpace(): Space
    {
        return $this->findSpace((int)Yii::$app->request->get('spaceId', Yii::$app->request->post('spaceId')));
    }

    /**
     * @inheritdoc
     */
    protected function assignmentRedirect()
    {
        return $this->redirect(['index', 'spaceId' => (int)Yii::$app->request->get('spaceId', Yii::$app->request->post('spaceId'))]);
    }
}
