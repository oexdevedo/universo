<?php

namespace humhub\modules\spaceAssign;

use humhub\helpers\ControllerHelper;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\ui\menu\MenuLink;
use Yii;

class Events
{
    /**
     * Adds a page to Administration > Spaces where any space can be selected.
     */
    public static function onAdminSpaceMenuInit($event): void
    {
        /* @var \humhub\modules\admin\widgets\SpaceMenu $menu */
        $menu = $event->sender;

        if (!Yii::$app->user->can(ManageSpaces::class)) {
            return;
        }

        $menu->addEntry(new MenuLink([
            'id' => 'space-assign',
            'label' => 'Pessoas e grupos',
            'url' => ['/space-assign/admin/index'],
            'icon' => 'users',
            'sortOrder' => 250,
            'isActive' => ControllerHelper::isActivePath('space-assign', 'admin'),
            'isVisible' => true,
        ]));
    }

    /**
     * Adds a tab to the settings of every space, visible to space administrators.
     */
    public static function onSpaceSettingsMenuInit($event): void
    {
        /* @var \humhub\modules\space\modules\manage\widgets\DefaultMenu $menu */
        $menu = $event->sender;
        $space = $menu->space ?? null;

        if ($space === null) {
            return;
        }

        $menu->addEntry(new MenuLink([
            'id' => 'space-assign',
            'label' => 'Pessoas e grupos',
            'url' => $space->createUrl('/space-assign/space/index'),
            'sortOrder' => 250,
            'isActive' => ControllerHelper::isActivePath('space-assign', 'space'),
            'isVisible' => $space->isAdmin(),
        ]));
    }
}
