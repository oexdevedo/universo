<?php

use humhub\helpers\Html;
use humhub\modules\blog\models\Post as BlogPost;
use humhub\modules\sites\models\CompanySite;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $site CompanySite */
/* @var $recentPosts BlogPost[] */
/* @var $standalone bool */
/* @var $canEdit bool */
/* @var $quickLinks array */

$isGuest = Yii::$app->user->isGuest;
$navItems = $site->getNavItems();
$sections = $site->getSections();
$logoUrl = trim((string)$site->logo_url) !== '' ? $site->logo_url : '/uploads/icon/icon.png';

$benefitsSec = null;
$programsSec = null;
$ctaSec = null;
$extraSections = [];

foreach ($sections as $sec) {
    $t = (string)($sec['type'] ?? 'features');
    if ($t === 'stats' && $benefitsSec === null) {
        $benefitsSec = $sec;
    } elseif (($t === 'features' || $t === 'announcements') && $programsSec === null) {
        $programsSec = $sec;
    } elseif ($t === 'cta' && $ctaSec === null) {
        $ctaSec = $sec;
    } else {
        $extraSections[] = $sec;
    }
}

$heroBullets = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$site->hero_subtitle) ?: [])));
$cardTones = ['purple', 'coral', 'green', 'orchid'];
?>
<div class="cs-portal cst-vivid<?= $standalone ? ' cs-portal--standalone' : ' cs-portal--embedded' ?>">
    <!-- 1. Clean Top Bar -->
    <header class="cst-vv-nav">
        <div class="cs-container cst-vv-nav-inner">
            <a class="cst-vv-brand" href="<?= Html::encode($site->getPublicUrl(false)) ?>">
                <img src="<?= Html::encode($logoUrl) ?>" alt="<?= Html::encode($site->title) ?>">
                <strong><?= Html::encode($site->title) ?></strong>
            </a>

            <?php if (!empty($navItems)): ?>
                <nav class="cst-vv-links" aria-label="Navegação">
                    <?php foreach ($navItems as $nav): ?>
                        <a href="<?= Html::encode($nav['url']) ?>"><?= Html::encode($nav['label']) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <div class="cst-vv-nav-right">
                <?php if (!empty($site->contact_phone)): ?>
                    <span class="cst-vv-phone">
                        <span class="cst-vv-phone-ico"><i class="fa fa-phone" aria-hidden="true"></i></span>
                        <?= Html::encode($site->contact_phone) ?>
                    </span>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <a class="cst-vv-edit-link" href="<?= Url::to(['/sites/default/company-update', 'id' => $site->id]) ?>">
                        <i class="fa fa-pencil"></i> Editar
                    </a>
                <?php endif; ?>
                <?php if ($isGuest): ?>
                    <a class="cs-btn cs-btn--primary" href="<?= Url::to(['/user/auth/login']) ?>" data-pjax-prevent>
                        <i class="fa fa-sign-in" aria-hidden="true"></i> Acessar Sistema
                    </a>
                <?php elseif ($standalone): ?>
                    <a class="cs-btn cs-btn--primary" href="<?= Url::to(['/dashboard/dashboard']) ?>">
                        <i class="fa fa-th-large" aria-hidden="true"></i> Acessar Painel
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- 2. Rounded Vibrant Purple Hero Card -->
    <section class="cst-vv-hero-wrap">
        <div class="cs-container">
            <div class="cst-vv-hero">
                <div class="cst-vv-hero-copy">
                    <?php if (!empty($site->hero_badge)): ?>
                        <span class="cst-vv-badge">
                            <i class="fa fa-wifi" aria-hidden="true"></i>
                            <?= Html::encode($site->hero_badge) ?>
                        </span>
                    <?php endif; ?>

                    <h1><?= Html::encode($site->hero_title) ?></h1>

                    <?php if (!empty($heroBullets)): ?>
                        <div class="cst-vv-bullets">
                            <?php foreach (array_slice($heroBullets, 0, 2) as $bullet): ?>
                                <span><strong>+</strong> <?= Html::encode($bullet) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($site->hero_cta_label)): ?>
                        <a class="cst-vv-yellow-btn" href="<?= Html::encode($site->hero_cta_url ?: '#secao-2') ?>">
                            <?= Html::encode($site->hero_cta_label) ?>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="cst-vv-hero-visual">
                    <?php if (!empty($site->hero_image)): ?>
                        <img class="cst-vv-hero-img" src="<?= Html::encode($site->hero_image) ?>" alt="<?= Html::encode($site->hero_title) ?>">
                    <?php else: ?>
                        <div class="cst-vv-mascot-card">
                            <img src="<?= Html::encode($logoUrl) ?>" alt="<?= Html::encode($site->title) ?>">
                            <span class="cst-vv-bubble">Vem começar! 🚀</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Optional Intranet Quick Shortcuts -->
    <?php if (!empty($site->show_quick_links) && !$isGuest && !empty($quickLinks)): ?>
        <section class="cst-vv-section" id="atalhos">
            <div class="cs-container">
                <div class="cs-quick-grid">
                    <?php foreach ($quickLinks as $ql): ?>
                        <?php if (!$ql['show']) continue; ?>
                        <a class="cs-quick-card" href="<?= Html::encode($ql['url']) ?>">
                            <span class="cs-quick-icon"><i class="fa <?= Html::encode($ql['icon']) ?>"></i></span>
                            <span class="cs-quick-copy">
                                <strong><?= Html::encode($ql['label']) ?></strong>
                                <small><?= Html::encode($ql['desc']) ?></small>
                            </span>
                            <i class="fa fa-angle-right cs-quick-arrow"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 3. Numbered 2x2 Benefits Grid + Trophy Bonus Strip -->
    <?php if ($benefitsSec !== null): ?>
        <section class="cst-vv-section" id="secao-1">
            <div class="cs-container">
                <h2 class="cst-vv-heading"><?= Html::encode($benefitsSec['title']) ?></h2>

                <div class="cst-vv-benefits-grid">
                    <?php foreach ($benefitsSec['items'] ?? [] as $bi => $bItem): ?>
                        <div class="cst-vv-benefit-card">
                            <div class="cst-vv-benefit-copy">
                                <div class="cst-vv-benefit-title">
                                    <span class="cst-vv-num"><?= $bi + 1 ?></span>
                                    <h3><?= Html::encode($bItem['title']) ?></h3>
                                </div>
                                <p><?= Html::encode($bItem['text']) ?></p>
                            </div>
                            <span class="cst-vv-benefit-art cst-vv-benefit-art--<?= $bi % 4 ?>">
                                <i class="fa <?= Html::encode($bItem['icon'] ?: 'fa-star') ?>" aria-hidden="true"></i>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($benefitsSec['body']) || !empty($benefitsSec['subtitle'])): ?>
                    <div class="cst-vv-trophy-bar">
                        <span class="cst-vv-trophy-ico"><i class="fa fa-trophy" aria-hidden="true"></i></span>
                        <strong><?= Html::encode($benefitsSec['subtitle'] ?: 'Evolução garantida na prática') ?></strong>
                        <?php if (!empty($benefitsSec['body'])): ?>
                            <p><?= Html::encode($benefitsSec['body']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 4. Vibrant 2x2 4-Color Program Cards Grid -->
    <?php if ($programsSec !== null): ?>
        <section class="cst-vv-section" id="secao-2">
            <div class="cs-container">
                <h2 class="cst-vv-heading"><?= Html::encode($programsSec['title']) ?></h2>

                <div class="cst-vv-programs-grid">
                    <?php foreach ($programsSec['items'] ?? [] as $pi => $pItem): ?>
                        <?php $tone = $cardTones[$pi % 4]; $hasUrl = !empty($pItem['url']); ?>
                        <article class="cst-vv-prog-card cst-vv-prog-card--<?= $tone ?>">
                            <div class="cst-vv-prog-copy">
                                <div class="cst-vv-prog-tags">
                                    <span>Módulo <?= $pi + 1 ?></span>
                                    <span>Online</span>
                                </div>
                                <h3><?= Html::encode($pItem['title']) ?></h3>
                                <p><?= Html::encode($pItem['text']) ?></p>
                                <div class="cst-vv-prog-foot">
                                    <?php if (!empty($pItem['badge'])): ?>
                                        <span class="cst-vv-price-pill"><?= Html::encode($pItem['badge']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($hasUrl): ?>
                                        <a class="cst-vv-prog-more" href="<?= Html::encode($pItem['url']) ?>">
                                            Saiba mais <i class="fa fa-long-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="cst-vv-prog-art" aria-hidden="true">
                                <i class="fa <?= Html::encode($pItem['icon'] ?: 'fa-rocket') ?>"></i>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 5. Lead Capture Form (-> CRM) / Bottom CTA -->
    <?php if (($activeLeadForm = $site->getActiveLeadForm()) !== null): ?>
        <section class="cst-vv-section" id="secao-3">
            <div class="cs-container">
                <?= $this->render('@sites/views/public/_lead_form_widget', [
                    'form' => $activeLeadForm,
                    'site' => $site,
                    'variant' => 'vivid',
                ]) ?>
            </div>
        </section>
    <?php elseif ($ctaSec !== null): ?>
        <?php
        $ctaBtnTitle = $ctaSec['items'][0]['title'] ?? ($site->hero_cta_label ?: 'Quero saber mais');
        $ctaBtnUrl = $ctaSec['items'][0]['url'] ?? ($site->hero_cta_url ?: '#contato');
        ?>
        <section class="cst-vv-section" id="secao-3">
            <div class="cs-container">
                <div class="cst-vv-cta-card">
                    <div class="cst-vv-cta-copy">
                        <h2><?= Html::encode($ctaSec['title']) ?></h2>
                        <?php if (!empty($ctaSec['subtitle'])): ?>
                            <p><?= Html::encode($ctaSec['subtitle']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($ctaSec['body'])): ?>
                            <span class="cst-vv-cta-note"><i class="fa fa-clock-o"></i> <?= Html::encode($ctaSec['body']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="cst-vv-cta-panel">
                        <?php if (!empty($site->contact_email)): ?>
                            <a class="cst-vv-cta-pillinfo" href="mailto:<?= Html::encode($site->contact_email) ?>">
                                <i class="fa fa-envelope-o"></i> <?= Html::encode($site->contact_email) ?>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($site->contact_phone)): ?>
                            <div class="cst-vv-cta-pillinfo">
                                <i class="fa fa-whatsapp"></i> <?= Html::encode($site->contact_phone) ?>
                            </div>
                        <?php endif; ?>
                        <a class="cst-vv-yellow-btn cst-vv-yellow-btn--full" href="<?= Html::encode($ctaBtnUrl) ?>">
                            <?= Html::encode($ctaBtnTitle) ?>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Optional Recent Blog Posts -->
    <?php if (!empty($site->show_blog) && !empty($recentPosts)): ?>
        <section class="cst-vv-section" id="blog-recente">
            <div class="cs-container">
                <h2 class="cst-vv-heading">Últimas publicações</h2>
                <div class="cs-blog-grid">
                    <?php foreach ($recentPosts as $post): ?>
                        <a class="cs-blog-card" href="<?= Html::encode(Url::to(['/blog/default/view', 'id' => $post->id])) ?>">
                            <span class="cs-blog-tag"><?= Html::encode($post->getTypeLabel()) ?></span>
                            <h3><?= Html::encode($post->title) ?></h3>
                            <p><?= Html::encode($post->getExcerpt(105)) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Clean Footer -->
    <footer class="cst-vv-footer" id="contato">
        <div class="cs-container cst-vv-footer-inner">
            <strong><?= Html::encode($site->title) ?></strong>
            <span><?= Html::encode($site->footer_text ?: '© ' . date('Y') . ' · Todos os direitos reservados.') ?></span>
        </div>
    </footer>
</div>
