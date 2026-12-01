<?php

namespace humhub\modules\blog;

use humhub\modules\blog\widgets\ConvertToArticleLink;
use humhub\modules\content\widgets\WallEntryControls;
use humhub\modules\post\models\Post as StreamPost;
use humhub\modules\ui\menu\WidgetMenuEntry;
use yii\base\BaseObject;
use yii\base\Event;

/**
 * Event callbacks for the blog module.
 */
class Events extends BaseObject
{
    /**
     * Adds a "Transformar em artigo" entry to the context menu of feed posts.
     *
     * The entry is only shown to users who are allowed to edit the post
     * (author, space admin or system admin). It opens the blog editor with
     * the post content pre-filled so the user can review it before publishing.
     */
    public static function onWallEntryControlsRun(Event $event): void
    {
        /** @var WallEntryControls $controls */
        $controls = $event->sender;

        if (!$controls->object instanceof StreamPost) {
            return;
        }

        if (!$controls->object->content || !$controls->object->content->canEdit()) {
            return;
        }

        $controls->addEntry(new WidgetMenuEntry([
            'widgetClass' => ConvertToArticleLink::class,
            'widgetOptions' => ['post' => $controls->object],
            'sortOrder' => 250,
        ]));
    }
}
