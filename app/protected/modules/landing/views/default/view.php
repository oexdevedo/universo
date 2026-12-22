<?php

use humhub\helpers\Html;
use humhub\modules\landing\models\LandingPage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $page LandingPage */
/* @var $canEdit bool */

$gallery = $page->getGallery();
$cards = $page->getCards();
$buttons = $page->getButtons();
$clickUrl = Url::to(['/landing/default/click', 'slug' => $page->slug]);
$primaryHref = $page->primary_cta_url ?: ($cards[0]['cta_url'] ?? '#ofertas');
$footerHref = $page->footer_cta_url ?: $primaryHref;
?>

<?php if ($canEdit): ?>
    <div class="lp-owner-bar">
        <div class="lp-owner-bar-inner">
            <span class="lp-owner-status">
                <i class="fa <?= $page->isPublished() ? 'fa-globe' : 'fa-pencil' ?>"></i>
                <?= $page->isPublished() ? 'Página publicada' : 'Visualizando rascunho (só você vê)' ?>
            </span>
            <div class="lp-owner-actions">
                <a href="<?= Url::to(['/landing/default/index']) ?>" data-pjax-prevent>
                    <i class="fa fa-arrow-left"></i> Painel
                </a>
                <a class="is-primary" href="<?= Url::to(['/landing/default/update', 'id' => $page->id]) ?>" data-pjax-prevent>
                    <i class="fa fa-pencil"></i> Editar página
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="lp-public-shell">
    <main class="lp-canvas lp-tpl-<?= Html::encode($page->template) ?>" data-lp-click-url="<?= Html::encode($clickUrl) ?>">
        <header class="lp-nav">
            <a class="lp-brand" href="#topo">
                <span class="lp-brand-mark"><i class="fa fa-bolt"></i></span>
                <span><?= Html::encode($page->title) ?></span>
            </a>

            <div class="lp-nav-links">
                <?php if (!empty($gallery)): ?>
                    <a href="#vitrine">Galeria</a>
                <?php endif; ?>
                <?php if (!empty($cards)): ?>
                    <a href="#ofertas">Ofertas</a>
                <?php endif; ?>
                <?php if ($page->primary_cta_label && $primaryHref): ?>
                    <a class="lp-nav-cta"
                       href="<?= Html::encode($primaryHref) ?>"
                       <?= str_starts_with($primaryHref, '#') ? '' : 'target="_blank" rel="noopener noreferrer" data-lp-track' ?>>
                        <?= Html::encode($page->primary_cta_label) ?> <i class="fa fa-arrow-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <section class="lp-hero" id="topo">
            <div class="lp-hero-copy">
                <?php if ($page->highlight_badge): ?>
                    <span class="lp-badge"><?= Html::encode($page->highlight_badge) ?></span>
                <?php endif; ?>

                <h1><?= Html::encode($page->headline) ?></h1>

                <?php if ($page->subheadline): ?>
                    <p class="lp-sub"><?= nl2br(Html::encode($page->subheadline)) ?></p>
                <?php endif; ?>

                <?php if ($page->price_label || $page->compare_price): ?>
                    <div class="lp-price-row">
                        <?php if ($page->compare_price): ?>
                            <span class="lp-compare">de <?= Html::encode($page->compare_price) ?></span>
                        <?php endif; ?>
                        <?php if ($page->price_label): ?>
                            <strong class="lp-price"><?= Html::encode($page->price_label) ?></strong>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="lp-hero-cta-row">
                    <?php if ($page->primary_cta_label): ?>
                        <a class="lp-btn lp-btn--primary"
                           href="<?= Html::encode($primaryHref) ?>"
                           <?= str_starts_with($primaryHref, '#') ? '' : 'target="_blank" rel="noopener noreferrer" data-lp-track' ?>>
                            <span><?= Html::encode($page->primary_cta_label) ?></span>
                            <span class="lp-btn-dot"><i class="fa fa-arrow-right"></i></span>
                        </a>
                    <?php endif; ?>

                    <?php if ($page->proof_text): ?>
                        <span class="lp-proof"><i class="fa fa-shield"></i> <?= Html::encode($page->proof_text) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($page->hero_image): ?>
                <div class="lp-hero-media">
                    <img src="<?= Html::encode($page->hero_image) ?>" alt="<?= Html::encode($page->title) ?>">
                </div>
            <?php endif; ?>
        </section>

        <?php if (!empty($gallery)): ?>
            <section class="lp-gallery" id="vitrine" aria-label="Galeria de imagens">
                <?php foreach ($gallery as $gItem): ?>
                    <figure class="lp-gallery-item">
                        <img src="<?= Html::encode($gItem['url']) ?>" alt="<?= Html::encode($gItem['caption'] ?: $page->title) ?>">
                        <?php if ($gItem['caption'] !== ''): ?>
                            <figcaption><?= Html::encode($gItem['caption']) ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if (!empty($cards)): ?>
            <section class="lp-cards-section" id="ofertas">
                <div class="lp-section-head">
                    <span class="lp-section-pill">Escolha sua opção</span>
                    <p>Selecione o plano ideal e finalize seu pagamento com segurança.</p>
                </div>

                <div class="lp-cards-grid lp-cards-grid--<?= min(count($cards), 3) ?>">
                    <?php foreach ($cards as $card): ?>
                        <?php $cardHref = $card['cta_url'] ?: $primaryHref; ?>
                        <article class="lp-offer-card<?= $card['featured'] ? ' is-featured' : '' ?>">
                            <div class="lp-offer-top">
                                <h3><?= Html::encode($card['title']) ?></h3>
                                <?php if ($cardHref): ?>
                                    <a class="lp-offer-arrow"
                                       href="<?= Html::encode($cardHref) ?>"
                                       <?= str_starts_with($cardHref, '#') ? '' : 'target="_blank" rel="noopener noreferrer" data-lp-track' ?>
                                       aria-label="<?= Html::encode($card['cta_label'] ?: $card['title']) ?>">
                                        <i class="fa fa-arrow-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <?php if ($card['price'] !== ''): ?>
                                <div class="lp-offer-price"><?= Html::encode($card['price']) ?></div>
                            <?php endif; ?>

                            <?php if ($card['description'] !== ''): ?>
                                <p><?= nl2br(Html::encode($card['description'])) ?></p>
                            <?php endif; ?>

                            <?php if ($card['image'] !== ''): ?>
                                <div class="lp-offer-img">
                                    <img src="<?= Html::encode($card['image']) ?>" alt="<?= Html::encode($card['title']) ?>">
                                </div>
                            <?php endif; ?>

                            <?php if ($card['cta_label'] !== '' && $cardHref): ?>
                                <a class="lp-offer-cta"
                                   href="<?= Html::encode($cardHref) ?>"
                                   <?= str_starts_with($cardHref, '#') ? '' : 'target="_blank" rel="noopener noreferrer" data-lp-track' ?>>
                                    <span><?= Html::encode($card['cta_label']) ?></span>
                                    <i class="fa fa-arrow-right"></i>
                                </a>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($buttons)): ?>
            <section class="lp-extra-buttons" aria-label="Links e formas de pagamento">
                <?php foreach ($buttons as $btn): ?>
                    <a class="lp-btn lp-btn--<?= Html::encode($btn['style']) ?>"
                       href="<?= Html::encode($btn['url']) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       data-lp-track>
                        <span><?= Html::encode($btn['label']) ?></span>
                        <i class="fa fa-external-link"></i>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($page->footer_headline || $page->footer_body || $page->footer_cta_label): ?>
            <section class="lp-footer-cta">
                <div class="lp-footer-cta-copy">
                    <?php if ($page->footer_headline): ?>
                        <h2><?= Html::encode($page->footer_headline) ?></h2>
                    <?php endif; ?>
                    <?php if ($page->footer_body): ?>
                        <p><?= nl2br(Html::encode($page->footer_body)) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($page->footer_cta_label && $footerHref): ?>
                    <a class="lp-btn lp-btn--lime"
                       href="<?= Html::encode($footerHref) ?>"
                       <?= str_starts_with($footerHref, '#') ? '' : 'target="_blank" rel="noopener noreferrer" data-lp-track' ?>>
                        <span><?= Html::encode($page->footer_cta_label) ?></span>
                        <i class="fa fa-arrow-right"></i>
                    </a>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <footer class="lp-foot">
            <span><?= Html::encode($page->footer_note ?: ('© ' . date('Y') . ' ' . $page->title)) ?></span>
        </footer>
    </main>
</div>

<script nonce="<?= Html::nonce() ?>">
(function () {
    var root = document.querySelector('[data-lp-click-url]');
    if (!root) return;
    var clickUrl = root.getAttribute('data-lp-click-url');
    document.addEventListener('click', function (evt) {
        var link = evt.target.closest('a[data-lp-track]');
        if (!link || !clickUrl) return;
        try {
            if (navigator.sendBeacon) {
                navigator.sendBeacon(clickUrl, '');
            } else {
                fetch(clickUrl, { method: 'POST', keepalive: true });
            }
        } catch (e) {}
    });
})();
</script>
