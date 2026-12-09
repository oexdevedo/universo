<?php

namespace humhub\modules\notes;

use humhub\helpers\ControllerHelper;
use humhub\modules\ui\menu\MenuLink;
use Yii;

class Events
{
    /**
     * Adds "Notas" tab inside every Space's main navigation menu.
     */
    public static function onSpaceMenuInit($event): void
    {
        /** @var \humhub\modules\space\widgets\Menu $menu */
        $menu = $event->sender;
        $space = $menu->space ?? null;

        if ($space === null || Yii::$app->user->isGuest) {
            return;
        }

        if (!$space->isMember() && !(Yii::$app->user->identity && Yii::$app->user->identity->isSystemAdmin())) {
            return;
        }

        $menu->addEntry(new MenuLink([
            'id' => 'notes-space-tab',
            'label' => 'Notas',
            'url' => $space->createUrl('/notes/space/index'),
            'icon' => 'sticky-note-o',
            'sortOrder' => 260,
            'isActive' => ControllerHelper::isActivePath('notes', 'space'),
            'isVisible' => true,
        ]));
    }
}
