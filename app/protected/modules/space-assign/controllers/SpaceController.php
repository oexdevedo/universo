<?php

namespace humhub\modules\spaceAssign\controllers;

use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\components\ContentContainerControllerAccess;
use humhub\modules\space\models\Space;

/**
 * Space settings tab: manage the people and groups of the current space.
 */
class SpaceController extends ContentContainerController
{
    use AssignmentsTrait;

    /**
     * @inheritdoc
     */
    public $validContentContainerClasses = [Space::class];

    /**
     * @inheritdoc
     */
    public $requireContainer = true;

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            ['login'],
            [ContentContainerControllerAccess::RULE_USER_GROUP_ONLY => [Space::USERGROUP_ADMIN]],
        ];
    }

    /**
     * All controllers of this module share the views directory.
     */
    public function init()
    {
        $this->viewPath = $this->module->getViewPath();

        parent::init();
    }

    /**
     * Space administrators must not remove themselves from this page, otherwise
     * they would immediately lose access to the tab.
     */
    protected function isSelfRemovalAllowed(): bool
    {
        return false;
    }

    /**
     * @inheritdoc
     */
    protected function getAssignmentSpace(): Space
    {
        return $this->contentContainer;
    }

    /**
     * @inheritdoc
     */
    protected function assignmentRedirect()
    {
        return $this->redirect($this->contentContainer->createUrl('/space-assign/space/index'));
    }

    /**
     * UserPickerField resolves the current space through this method when the
     * controller id is "space".
     */
    public function getSpace(): Space
    {
        return $this->contentContainer;
    }

    public function actionIndex()
    {
        $space = $this->contentContainer;

        return $this->render('space', [
            'space' => $space,
            'assignments' => $this->prepareAssignments($space, [
                'assignPerson' => $space->createUrl('/space-assign/space/assign-person'),
                'removePerson' => $space->createUrl('/space-assign/space/remove-person'),
                'assignGroup' => $space->createUrl('/space-assign/space/assign-group'),
                'removeGroup' => $space->createUrl('/space-assign/space/remove-group'),
            ]),
        ]);
    }
}
