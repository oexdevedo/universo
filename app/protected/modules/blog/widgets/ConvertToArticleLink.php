<?php

namespace humhub\modules\blog\widgets;

use humhub\components\Widget;
use humhub\helpers\Html;
use humhub\modules\post\models\Post as StreamPost;
use humhub\modules\ui\icon\widgets\Icon;
use yii\helpers\Url;

/**
 * Renders the "Transformar em artigo" entry inside the stream post menu.
 */
class ConvertToArticleLink extends Widget
{
    /**
     * @var StreamPost the feed post being converted
     */
    public $post;

    /**
     * @inheritdoc
     */
    public function run()
    {
        return '<li>' . Html::a(
            Icon::get('newspaper-o') . ' Transformar em artigo',
            Url::to(['/blog/default/create', 'fromPost' => $this->post->id]),
            ['class' => 'dropdown-item blog-convert-link']
        ) . '</li>';
    }
}
