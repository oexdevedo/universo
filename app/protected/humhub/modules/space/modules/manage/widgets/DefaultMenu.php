<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\modules\manage\widgets;

use humhub\helpers\ControllerHelper;
use humhub\modules\space\models\Space;
use humhub\modules\ui\menu\MenuLink;
use humhub\modules\ui\menu\widgets\TabMenu;
use Yii;

/**
 * Space Administration Menu
 *
 * @author Luke
 */
class DefaultMenu extends TabMenu
{
    /**
     * @var Space
     */
    public $space;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->addEntry(new MenuLink([
            'label' => Yii::t('AdminModule.base', 'Basic'),
            'url' => $this->space->createUrl('/space/manage/default/index'),
            'sortOrder' => 100,
            'isActive' => ControllerHelper::isActivePath(null, 'default', 'index'),
        ]));

        $this->addEntry(new MenuLink([
            'label' => Yii::t('AdminModule.base', 'Advanced'),
            'url' => $this->space->createUrl('/space/manage/default/advanced'),
            'sortOrder' => 200,
            'isActive' => ControllerHelper::isActivePath(null, 'default', 'advanced'),
        ]));

        if ($this->space->canDelete()) {
            $this->addEntry(new MenuLink([
                'label' => Yii::t('SpaceModule.manage', 'Delete'),
                'url' => $this->space->createUrl('/space/manage/default/delete'),
                'sortOrder' => 300,
                'isActive' => ControllerHelper::isActivePath(null, 'default', 'delete'),
            ]));
        }

        parent::init();
    }

}
