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

$classesSec = null;
$quoteSec = null;
$extraSections = [];

foreach ($sections as $sec) {
    $t = (string)($sec['type'] ?? 'features');
    if (($t === 'features' || $t === 'announcements' || $t === 'stats') && $classesSec === null) {
        $classesSec = $sec;
    } elseif ($t === 'about' && $quoteSec === null) {
        $quoteSec = $sec;
    } else {
        $extraSections[] = $sec;
    }
}

$heroWords = preg_split('/\s+/', trim((string)$site->hero_title)) ?: [];
$splitAt = max(1, (int)ceil(count($heroWords) * 0.45));
$heroPart1 = implode(' ', array_slice($heroWords, 0, $splitAt));
$heroPart2 = implode(' ', array_slice($heroWords, $splitAt));

$pillVisuals = [
    ['icon' => 'fa-cog', 'tone' => 'slate', 'label' => 'Processos'],
    ['icon' => 'fa-mobile', 'tone' => 'cobalt', 'label' => 'Digital'],
    ['icon' => 'fa-magic', 'tone' => 'tall', 'label' => 'Criação'],
    ['icon' => 'fa-instagram', 'tone' => 'cobalt', 'label' => 'Conteúdo'],
    ['icon' => 'fa-layers', 'tone' => 'slate', 'label' => 'Projetos'],
];
?>
<div class="cs-portal cst-studio<?= $standalone ? ' cs-portal--standalone' : ' cs-portal--embedded' ?>" id="topo">
    <div class="cst-st-sheet">
        <!-- 1. Centered-Brand Split Navbar -->
        <header class="cst-st-nav">
            <nav class="cst-st-nav-left" aria-label="Navegação principal">
                <?php foreach (array_slice($navItems, 0, 3) as $nav): ?>
                    <a href="<?= Html::encode($nav['url']) ?>"><?= Html::encode($nav['label']) ?></a>
                <?php endforeach; ?>
            </nav>

            <a class="cst-st-brand" href="<?= Html::encode($site->getPublicUrl(false)) ?>">
                <img src="<?= Html::encode($logoUrl) ?>" alt="<?= Html::encode($site->title) ?>">
                <strong><?= Html::encode($site->title) ?></strong>
            </a>

            <div class="cst-st-nav-right">
                <?php if ($canEdit): ?>
                    <a class="cst-st-link" href="<?= Url::to(['/sites/default/company-update', 'id' => $site->id]) ?>">Editar</a>
                <?php endif; ?>
                <?php if ($isGuest): ?>
                    <a class="cst-st-pill-outline" href="<?= Url::to(['/user/auth/login']) ?>" data-pjax-prevent>
                        <i class="fa fa-sign-in" aria-hidden="true"></i> Acessar Sistema <i class="fa fa-arrow-up cst-st-diag" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <a class="cst-st-pill-outline" href="<?= Url::to(['/dashboard/dashboard']) ?>">
                        Acessar Painel
                        <i class="fa fa-arrow-up cst-st-diag" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <!-- 2. Monumental Centered Typographic Hero -->
        <section class="cst-st-hero">
            <span class="cst-st-sparkle" aria-hidden="true">✦</span>
            <h1 class="cst-st-headline">
                <span><?= Html::encode($heroPart1) ?></span>
                <span class="cst-st-arrow-pill" aria-hidden="true"><i class="fa fa-long-arrow-right"></i></span>
                <?php if ($heroPart2 !== ''): ?>
                    <span><?= Html::encode($heroPart2) ?></span>
                <?php endif; ?>
            </h1>

            <div class="cst-st-hero-subrow">
                <div class="cst-st-hero-metric">
                    <span><?= Html::encode($site->hero_badge ?: 'Comunidade Oficial') ?></span>
                    <strong><?= Html::encode($site->hero_subtitle ?: $site->tagline ?: 'Conteúdos e trilhas práticas') ?></strong>
                </div>

                <?php if (!empty($site->hero_cta_label)): ?>
                    <a class="cst-st-join" href="<?= Html::encode($site->hero_cta_url ?: '#secao-1') ?>">
                        <span class="cst-st-join-text"><?= Html::encode($site->hero_cta_label) ?></span>
                        <span class="cst-st-join-circle"><i class="fa fa-arrow-up cst-st-diag" aria-hidden="true"></i></span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- 3. Signature 5-Pill Staggered Visual Gallery -->
            <div class="cst-st-pills5">
                <?php foreach ($pillVisuals as $idx => $pv): ?>
                    <div class="cst-st-pill-slot cst-st-pill-slot--<?= $idx ?> cst-st-pill-slot--<?= $pv['tone'] ?>">
                        <?php if ($idx === 2 && !empty($site->hero_image)): ?>
                            <img src="<?= Html::encode($site->hero_image) ?>" alt="<?= Html::encode($site->title) ?>">
                        <?php else: ?>
                            <span class="cst-st-pill-icon">
                                <i class="fa <?= $pv['icon'] === 'fa-layers' ? 'fa-cubes' : Html::encode($pv['icon']) ?>" aria-hidden="true"></i>
                            </span>
                            <small><?= Html::encode($pv['label']) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Optional Intranet Quick Shortcuts -->
        <?php if (!empty($site->show_quick_links) && !$isGuest && !empty($quickLinks)): ?>
            <section class="cst-st-quick" id="atalhos">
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
            </section>
        <?php endif; ?>

        <!-- 4. Rounded Bordered Showcase Frame with 3-Column Highlighted Middle Tier -->
        <?php if ($classesSec !== null): ?>
            <section class="cst-st-frame" id="secao-1">
                <div class="cst-st-frame-head">
                    <h2><?= Html::encode($classesSec['title'] ?: 'Nossas Trilhas') ?></h2>
                    <?php if (!empty($classesSec['subtitle'])): ?>
                        <p><?= Html::encode($classesSec['subtitle']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="cst-st-tier-grid">
                    <?php foreach ($classesSec['items'] ?? [] as $ti => $tItem): ?>
                        <?php
                        $isFeatured = ($ti === 1);
                        $hasUrl = !empty($tItem['url']);
                        ?>
                        <<?= $hasUrl ? 'a href="' . Html::encode($tItem['url']) . '"' : 'div' ?>
                            class="cst-st-tier<?= $isFeatured ? ' is-featured' : '' ?>">
                            <div class="cst-st-tier-top">
                                <h3><?= Html::encode($tItem['title']) ?></h3>
                                <span class="cst-st-tier-arrow"><i class="fa fa-arrow-up cst-st-diag" aria-hidden="true"></i></span>
                            </div>
                            <hr class="cst-st-tier-hr">
                            <p><?= Html::encode($tItem['text']) ?></p>
                            <div class="cst-st-tier-art">
                                <span class="cst-st-tier-art-icon">
                                    <i class="fa <?= Html::encode($tItem['icon'] ?: 'fa-star') ?>" aria-hidden="true"></i>
                                </span>
                                <?php if (!empty($tItem['badge'])): ?>
                                    <span class="cst-st-tier-badge"><?= Html::encode($tItem['badge']) ?></span>
                                <?php endif; ?>
                            </div>
                        </<?= $hasUrl ? 'a' : 'div' ?>>
                    <?php endforeach; ?>
                </div>

                <!-- 5. Editorial Manifesto Quote Inside Frame -->
                <?php if ($quoteSec !== null): ?>
                    <?php
                    $qWords = preg_split('/\s+/', trim((string)$quoteSec['title'])) ?: [];
                    $hiIdx = min(1, max(0, count($qWords) - 1));
                    $lastIdx = max(0, count($qWords) - 1);
                    ?>
                    <div class="cst-st-quote" id="secao-2">
                        <span class="cst-st-sparkle cst-st-sparkle--sm" aria-hidden="true">✦</span>
                        <blockquote>
                            <?php foreach ($qWords as $wi => $w): ?>
                                <?php if ($wi === $hiIdx): ?>
                                    <span class="cst-st-quote-pill"><?= Html::encode($w) ?></span>
                                <?php elseif ($wi === $lastIdx && $lastIdx !== $hiIdx): ?>
                                    <span class="cst-st-quote-accent"><?= Html::encode($w) ?></span>
                                <?php else: ?>
                                    <?= Html::encode($w) ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </blockquote>
                        <?php if (!empty($quoteSec['subtitle'])): ?>
                            <cite><?= Html::encode($quoteSec['subtitle']) ?></cite>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Lead Capture Form (-> CRM) -->
                <?php if (($activeLeadForm = $site->getActiveLeadForm()) !== null): ?>
                    <div class="cst-st-lead-box">
                        <?= $this->render('@sites/views/public/_lead_form_widget', [
                            'form' => $activeLeadForm,
                            'site' => $site,
                            'variant' => 'studio',
                        ]) ?>
                    </div>
                <?php endif; ?>

                <!-- Minimal Framed Footer -->
                <footer class="cst-st-footer" id="contato">
                    <span><?= Html::encode($site->footer_text ?: '© ' . date('Y') . ' ' . $site->title) ?></span>
                    <div class="cst-st-footer-right">
                        <?php if (!empty($site->contact_email)): ?>
                            <a href="mailto:<?= Html::encode($site->contact_email) ?>"><?= Html::encode($site->contact_email) ?></a>
                        <?php endif; ?>
                        <?php if (!empty($site->contact_phone)): ?>
                            <span><?= Html::encode($site->contact_phone) ?></span>
                        <?php endif; ?>
                    </div>
                </footer>
            </section>
        <?php endif; ?>

        <!-- Optional Extra Sections + Blog -->
        <?php if (!empty($site->show_blog) && !empty($recentPosts)): ?>
            <section class="cst-st-blog" id="blog-recente">
                <h3>Últimas publicações</h3>
                <div class="cs-blog-grid">
                    <?php foreach ($recentPosts as $post): ?>
                        <a class="cs-blog-card" href="<?= Html::encode(Url::to(['/blog/default/view', 'id' => $post->id])) ?>">
                            <span class="cs-blog-tag"><?= Html::encode($post->getTypeLabel()) ?></span>
                            <h3><?= Html::encode($post->title) ?></h3>
                            <p><?= Html::encode($post->getExcerpt(100)) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
