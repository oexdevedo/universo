<?php

use humhub\helpers\Html;
use humhub\modules\blog\models\Post;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $post Post */
/* @var $created bool */
/* @var $updated bool */

$video = $post->getVideoData();
$canEdit = $post->isOwnedBy();
$editUrl = Url::to(['/blog/default/update', 'id' => $post->id]);
$deleteUrl = Url::to(['/blog/default/delete', 'id' => $post->id]);
$featureUrl = Url::to(['/blog/default/feature', 'id' => $post->id]);
$coverImageUrl = $post->getCoverImageUrl();
?>
<div class="blog-page blog-single">
    <a class="blog-back" href="<?= Url::to(['/blog/default/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar ao blog
    </a>

    <?php if (!empty($created)): ?>
        <div class="blog-alert blog-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Publicação criada com sucesso.
        </div>
    <?php endif; ?>

    <?php if (!empty($updated)): ?>
        <div class="blog-alert blog-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Publicação atualizada.
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->request->get('featured') === '1'): ?>
        <div class="blog-alert blog-alert--success" role="status">
            <i class="fa fa-star"></i> Publicação colocada em destaque.
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->request->get('unfeatured') === '1'): ?>
        <div class="blog-alert blog-alert--success" role="status">
            <i class="fa fa-star-o"></i> Publicação removida do destaque.
        </div>
    <?php endif; ?>

    <article class="blog-single-card blog-card--<?= Html::encode($post->type) ?>">
        <header class="blog-single-head">
            <div class="blog-single-topline">
                <div class="blog-single-badges">
                    <span class="blog-badge blog-badge--<?= Html::encode($post->type) ?>">
                        <i class="fa <?= Html::encode($post->getTypeIcon()) ?>"></i>
                        <?= Html::encode($post->getTypeLabel()) ?>
                    </span>

                    <span class="blog-badge blog-badge--<?= $post->isPrivate() ? 'private' : 'public' ?>">
                        <i class="fa fa-<?= Html::encode($post->getVisibilityIcon()) ?>"></i>
                        <?= Html::encode($post->getVisibilityLabel()) ?>
                    </span>

                    <?php if ($post->featured): ?>
                        <span class="blog-badge blog-badge--featured">
                            <i class="fa fa-star"></i> Em destaque
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($canEdit): ?>
                    <div class="blog-single-actions">
                        <form action="<?= $featureUrl ?>" method="post" class="blog-feature-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <button type="submit" class="btn btn-light btn-sm">
                                <i class="fa <?= $post->featured ? 'fa-star' : 'fa-star-o' ?>"></i>
                                <?= $post->featured ? 'Remover destaque' : 'Destacar' ?>
                            </button>
                        </form>
                        <a class="btn btn-light btn-sm" href="<?= $editUrl ?>">
                            <i class="fa fa-pencil"></i> Editar
                        </a>
                        <form action="<?= $deleteUrl ?>" method="post" class="blog-delete-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fa fa-trash-o"></i> Excluir
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <h1><?= Html::encode($post->title) ?></h1>

            <div class="blog-single-meta">
                <?php if ($post->createdBy !== null): ?>
                    <?= UserImage::widget([
                        'user' => $post->createdBy,
                        'width' => 36,
                        'height' => 36,
                        'link' => false,
                        'htmlOptions' => ['class' => 'blog-single-avatar'],
                        'hideOnlineStatus' => true,
                    ]) ?>
                <?php endif; ?>

                <span class="blog-single-author"><?= Html::encode($post->getAuthorName()) ?></span>
                <span class="blog-card-dot" aria-hidden="true">·</span>
                <time datetime="<?= date('c', (int)$post->created_at) ?>">
                    <?= Html::encode(Yii::$app->formatter->asDate($post->created_at, 'long')) ?>
                </time>
                <span class="blog-card-dot" aria-hidden="true">·</span>
                <span class="blog-card-views"><i class="fa fa-eye"></i> <?= (int)$post->views ?> visualizações</span>
            </div>
        </header>

        <?php if ($coverImageUrl !== null && $video === null): ?>
            <img class="blog-single-cover"
                 src="<?= Html::encode($coverImageUrl) ?>"
                 alt="<?= Html::encode($post->title) ?>"
                 loading="lazy">
        <?php endif; ?>

        <?php if ($video !== null): ?>
            <div class="blog-video">
                <?php if ($video['type'] === 'file'): ?>
                    <video controls preload="metadata" playsinline
                        <?= $video['poster'] ? 'poster="' . Html::encode($video['poster']) . '"' : '' ?>>
                        <source src="<?= Html::encode($video['src']) ?>">
                        Seu navegador não suporta a reprodução de vídeo HTML5.
                    </video>
                <?php else: ?>
                    <div class="blog-video-frame">
                        <iframe src="<?= Html::encode($video['src']) ?>"
                                title="<?= Html::encode($post->title) ?>"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen
                                loading="lazy"></iframe>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (trim((string)$post->summary) !== ''): ?>
            <p class="blog-single-summary"><?= Html::encode($post->summary) ?></p>
        <?php endif; ?>

        <?php if (trim((string)$post->body) !== ''): ?>
            <div class="blog-body">
                <?= Post::renderBody((string)$post->body) ?>
            </div>
        <?php endif; ?>
    </article>
</div>

<?php $this->registerJs(<<<'JS'
document.querySelectorAll('.blog-delete-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm('Excluir esta publicação? Esta ação não pode ser desfeita.')) {
            event.preventDefault();
        }
    });
});
JS); ?>
