<?php

use humhub\modules\blog\models\Post;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $post Post */
?>
<div class="blog-page blog-editor">
    <a class="blog-back" href="<?= Url::to(['/blog/default/view', 'id' => $post->id]) ?>">
        <i class="fa fa-angle-left"></i> Voltar para a publicação
    </a>

    <header class="blog-editor-head">
        <span class="blog-eyebrow"><i class="fa fa-pencil"></i> Editar publicação</span>
        <h1><?= \humhub\helpers\Html::encode($post->title) ?></h1>
        <p>Atualize o conteúdo, o resumo ou o vídeo desta publicação.</p>
    </header>

    <?= $this->render('_form', ['model' => $post, 'isNew' => false]) ?>
</div>
