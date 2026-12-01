<?php

use humhub\modules\blog\models\Post;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $post Post */
/* @var $sourcePost \humhub\modules\post\models\Post|null */

$sourcePost = $sourcePost ?? null;
?>
<div class="blog-page blog-editor">
    <a class="blog-back" href="<?= Url::to(['/blog/default/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar ao blog
    </a>

    <header class="blog-editor-head">
        <span class="blog-eyebrow"><i class="fa fa-pencil"></i> Nova publicação</span>
        <h1><?= $sourcePost !== null ? 'Transformar em artigo' : 'O que você quer compartilhar?' ?></h1>
        <p><?= $sourcePost !== null
            ? 'Revise o conteúdo importado do feed, ajuste o que precisar e publique como artigo do blog.'
            : 'Publique uma notícia, escreva um tutorial ou envie um vídeo para a comunidade.' ?></p>
    </header>

    <?php if ($sourcePost !== null): ?>
        <div class="blog-convert-note">
            <i class="fa fa-newspaper-o"></i>
            <div>
                <strong>Conteúdo importado do post do feed.</strong>
                O título, o resumo e o texto abaixo foram preenchidos automaticamente.
                Revise antes de publicar — o post original continua no feed.
            </div>
        </div>
    <?php endif; ?>

    <?= $this->render('_form', ['model' => $post, 'isNew' => true]) ?>
</div>
