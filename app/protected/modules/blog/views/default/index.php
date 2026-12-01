<?php

use humhub\helpers\Html;
use humhub\modules\blog\models\Post;
use humhub\modules\user\widgets\Image as UserImage;
use yii\bootstrap5\LinkPager;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $posts Post[] */
/* @var $pagination \yii\data\Pagination */
/* @var $currentType string|null */
/* @var $types array<string, string> */
/* @var $counts array<string, int> */
/* @var $featuredPost Post|null */
/* @var $latestPosts Post[] */
/* @var $deleted bool */
/* @var $created bool */

$counts = $counts ?? [];
$latestPosts = $latestPosts ?? [];
$total = array_sum($counts);
$filterUrl = static fn(?string $type): string => Url::to($type === null
    ? ['/blog/default/index']
    : ['/blog/default/index', 'type' => $type]);
?>
<div class="blog-page">
    <header class="blog-hero">
        <div class="blog-hero-copy">
            <span class="blog-eyebrow"><i class="fa fa-rss"></i> Blog</span>
            <h1>Notícias, tutoriais e vídeos</h1>
            <p>Compartilhe novidades com a comunidade, ensine o que você sabe e publique vídeos.</p>
        </div>

        <?php if (!Yii::$app->user->isGuest): ?>
            <a class="btn btn-primary blog-hero-cta" href="<?= Url::to(['/blog/default/create']) ?>">
                <i class="fa fa-plus"></i> Novo post
            </a>
        <?php endif; ?>
    </header>

    <?php if (!empty($created)): ?>
        <div class="blog-alert blog-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Publicação criada com sucesso.
        </div>
    <?php endif; ?>

    <?php if (!empty($deleted)): ?>
        <div class="blog-alert blog-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Publicação excluída.
        </div>
    <?php endif; ?>

    <nav class="blog-filters" aria-label="Filtrar publicações">
        <a class="blog-filter<?= $currentType === null ? ' is-active' : '' ?>" href="<?= $filterUrl(null) ?>">
            Todas <span class="blog-filter-count"><?= (int)$total ?></span>
        </a>

        <?php foreach ($types as $typeId => $label): ?>
            <a class="blog-filter<?= $currentType === $typeId ? ' is-active' : '' ?>"
               href="<?= $filterUrl($typeId) ?>">
                <i class="fa <?= Html::encode(\humhub\modules\blog\Module::getTypeIcon($typeId)) ?>"></i>
                <?= Html::encode($label) ?>
                <span class="blog-filter-count"><?= (int)($counts[$typeId] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($featuredPost !== null): ?>
        <?php
        $featuredUrl = Url::to(['/blog/default/view', 'id' => $featuredPost->id]);
        $featuredImage = $featuredPost->getCoverImageUrl() ?? $featuredPost->getThumbnailUrl();
        ?>
        <section class="blog-spotlight" aria-label="Publicação em destaque">
            <article class="blog-spotlight-main blog-spotlight-main--<?= Html::encode($featuredPost->type) ?>">
                <a class="blog-spotlight-link" href="<?= $featuredUrl ?>">
                    <span class="blog-spotlight-media">
                        <span class="blog-spotlight-icon">
                            <i class="fa <?= Html::encode($featuredPost->getTypeIcon()) ?>"></i>
                        </span>

                        <?php if ($featuredImage !== null): ?>
                            <img class="blog-spotlight-img"
                                 src="<?= Html::encode($featuredImage) ?>"
                                 alt="<?= Html::encode($featuredPost->title) ?>"
                                 loading="lazy">
                        <?php endif; ?>

                        <span class="blog-spotlight-shade"></span>
                    </span>

                    <span class="blog-spotlight-copy">
                        <span class="blog-spotlight-tags">
                            <span class="blog-spotlight-category">
                                <i class="fa <?= Html::encode($featuredPost->getTypeIcon()) ?>"></i>
                                <?= Html::encode($featuredPost->getTypeLabel()) ?>
                            </span>

                            <?php if ($featuredPost->isPrivate()): ?>
                                <span class="blog-spotlight-private">
                                    <i class="fa fa-lock"></i> Privado
                                </span>
                            <?php endif; ?>
                        </span>

                        <h2><?= Html::encode($featuredPost->title) ?></h2>

                        <span class="blog-spotlight-meta">
                            <time datetime="<?= date('c', (int)$featuredPost->created_at) ?>">
                                <?= Html::encode(Yii::$app->formatter->asDate($featuredPost->created_at, 'medium')) ?>
                            </time>
                            <span aria-hidden="true">·</span>
                            <span><?= (int)$featuredPost->getReadingTime() ?> min de leitura</span>
                        </span>
                    </span>
                </a>

                <?php if ($featuredPost->isOwnedBy()): ?>
                    <form class="blog-spotlight-unfeature"
                          action="<?= Url::to(['/blog/default/feature', 'id' => $featuredPost->id]) ?>"
                          method="post">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                        <button type="submit" title="Remover destaque">
                            <i class="fa fa-star"></i> Em destaque
                        </button>
                    </form>
                <?php endif; ?>
            </article>

            <?php if (!empty($latestPosts)): ?>
                <aside class="blog-latest" aria-label="Últimas publicações">
                    <h2>Últimas</h2>

                    <ul>
                        <?php foreach ($latestPosts as $latest): ?>
                            <?php
                            $latestUrl = Url::to(['/blog/default/view', 'id' => $latest->id]);
                            $latestImage = $latest->getCardImageUrl();
                            ?>
                            <li class="blog-latest-item">
                                <a href="<?= $latestUrl ?>">
                                    <span class="blog-latest-thumb blog-latest-thumb--<?= Html::encode($latest->type) ?>">
                                        <i class="fa <?= Html::encode($latest->getTypeIcon()) ?>"></i>
                                        <?php if ($latestImage !== null): ?>
                                            <img src="<?= Html::encode($latestImage) ?>" alt="" loading="lazy">
                                        <?php endif; ?>
                                    </span>

                                    <span class="blog-latest-body">
                                        <span class="blog-latest-title"><?= Html::encode($latest->title) ?></span>
                                        <span class="blog-latest-meta">
                                            <?php if ($latest->isPrivate()): ?>
                                                <span class="blog-latest-private" title="Publicação privada">
                                                    <i class="fa fa-lock"></i> Privado
                                                </span>
                                                <span aria-hidden="true">·</span>
                                            <?php endif; ?>
                                            <?= Html::encode(Yii::$app->formatter->asDate($latest->created_at, 'medium')) ?>
                                            <span aria-hidden="true">·</span>
                                            <?= (int)$latest->getReadingTime() ?> min
                                        </span>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </aside>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (empty($posts) && $featuredPost === null): ?>
        <div class="blog-empty">
            <span class="blog-empty-icon"><i class="fa fa-pencil-square-o"></i></span>
            <h2>Nenhuma publicação por aqui ainda</h2>
            <p>Seja a primeira pessoa a escrever uma notícia, montar um tutorial ou publicar um vídeo.</p>
            <?php if (!Yii::$app->user->isGuest): ?>
                <a class="btn btn-primary" href="<?= Url::to(['/blog/default/create']) ?>">
                    <i class="fa fa-plus"></i> Criar a primeira publicação
                </a>
            <?php endif; ?>
        </div>
    <?php elseif (!empty($posts)): ?>
        <?php if ($featuredPost !== null): ?>
            <div class="blog-section-head">
                <h2>Mais publicações</h2>
            </div>
        <?php endif; ?>

        <div class="blog-grid">
            <?php foreach ($posts as $post): ?>
                <?php
                $url = Url::to(['/blog/default/view', 'id' => $post->id]);
                $image = $post->getCardImageUrl();
                ?>
                <article class="blog-card blog-card--<?= Html::encode($post->type) ?>">
                    <a class="blog-card-media" href="<?= $url ?>" tabindex="-1" aria-hidden="true">
                        <span class="blog-card-icon"><i class="fa <?= Html::encode($post->getTypeIcon()) ?>"></i></span>

                        <?php if ($image !== null): ?>
                            <img class="blog-card-thumb" src="<?= Html::encode($image) ?>" alt="" loading="lazy">
                        <?php endif; ?>

                        <span class="blog-card-type"><?= Html::encode($post->getTypeLabel()) ?></span>

                        <?php if ($post->isPrivate()): ?>
                            <span class="blog-card-visibility" title="Publicação privada">
                                <i class="fa fa-lock"></i>
                            </span>
                        <?php endif; ?>
                    </a>

                    <div class="blog-card-body">
                        <h2 class="blog-card-title">
                            <a href="<?= $url ?>"><?= Html::encode($post->title) ?></a>
                        </h2>

                        <?php if ($post->getExcerpt() !== ''): ?>
                            <p class="blog-card-excerpt"><?= Html::encode($post->getExcerpt()) ?></p>
                        <?php endif; ?>

                        <div class="blog-card-meta">
                            <span class="blog-card-author">
                                <?php if ($post->createdBy !== null): ?>
                                    <?= UserImage::widget([
                                        'user' => $post->createdBy,
                                        'width' => 28,
                                        'height' => 28,
                                        'link' => false,
                                        'htmlOptions' => ['class' => 'blog-card-avatar'],
                                        'hideOnlineStatus' => true,
                                    ]) ?>
                                <?php endif; ?>
                                <span><?= Html::encode($post->getAuthorName()) ?></span>
                            </span>

                            <span class="blog-card-dot" aria-hidden="true">·</span>
                            <time datetime="<?= date('c', (int)$post->created_at) ?>">
                                <?= Html::encode(Yii::$app->formatter->asDate($post->created_at, 'medium')) ?>
                            </time>

                            <span class="blog-card-views" title="Visualizações">
                                <i class="fa fa-eye"></i> <?= (int)$post->views ?>
                            </span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($pagination->getPageCount() > 1): ?>
            <div class="blog-pagination">
                <?= LinkPager::widget([
                    'pagination' => $pagination,
                    'prevPageLabel' => '<i class="fa fa-angle-left"></i>',
                    'nextPageLabel' => '<i class="fa fa-angle-right"></i>',
                ]) ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php $this->registerJs(<<<'JS'
(function () {
    document.querySelectorAll('.blog-card-thumb, .blog-spotlight-img, .blog-latest-thumb img').forEach(function (img) {
        var hide = function () { img.classList.add('is-broken'); };
        if (img.complete && img.naturalWidth === 0) { hide(); return; }
        img.addEventListener('error', hide);
    });
})();
JS); ?>
