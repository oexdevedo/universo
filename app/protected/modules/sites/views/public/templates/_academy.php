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

// Map sections cleanly into the Academy Editorial rhythm
$programSec = null;
$featuredSec = null;
$catalogSec = null;
$communitySec = null;
$ctaSec = null;
$extraSections = [];

foreach ($sections as $sec) {
    $t = (string)($sec['type'] ?? 'features');
    if ($t === 'stats' && $programSec === null) {
        $programSec = $sec;
    } elseif ($t === 'features' && $featuredSec === null) {
        $featuredSec = $sec;
    } elseif ($t === 'announcements' && $catalogSec === null) {
        $catalogSec = $sec;
    } elseif ($t === 'about' && $communitySec === null) {
        $communitySec = $sec;
    } elseif ($t === 'cta' && $ctaSec === null) {
        $ctaSec = $sec;
    } else {
        $extraSections[] = $sec;
    }
}

$catalogItems = ($catalogSec && !empty($catalogSec['items'])) ? $catalogSec['items'] : [];
$catalogCats = [];
foreach ($catalogItems as $ci) {
    $b = trim((string)($ci['badge'] ?? ''));
    if ($b !== '' && !in_array($b, $catalogCats, true)) {
        $catalogCats[] = $b;
    }
}
$geoThemes = ['coral', 'lilac', 'plum', 'peach'];
?>
<div class="cs-portal cst-academy<?= $standalone ? ' cs-portal--standalone' : ' cs-portal--embedded' ?>" data-cst-academy>
    <!-- Top Editorial Navbar -->
    <header class="cst-ac-nav">
        <div class="cs-container cst-ac-nav-inner">
            <a class="cst-ac-brand" href="<?= Html::encode($site->getPublicUrl(false)) ?>">
                <img src="<?= Html::encode($logoUrl) ?>" alt="<?= Html::encode($site->title) ?>">
                <span><?= Html::encode($site->title) ?></span>
            </a>

            <?php if (!empty($navItems)): ?>
                <nav class="cst-ac-links" aria-label="Navegação">
                    <?php foreach ($navItems as $nav): ?>
                        <a href="<?= Html::encode($nav['url']) ?>"><?= Html::encode($nav['label']) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <div class="cst-ac-actions">
                <?php if ($site->isInternal()): ?>
                    <span class="cs-badge-intranet"><i class="fa fa-lock"></i> Intranet</span>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <a class="cst-ac-ghost" href="<?= Url::to(['/sites/default/company-update', 'id' => $site->id]) ?>">
                        <i class="fa fa-pencil"></i> Editar
                    </a>
                <?php endif; ?>
                <?php if ($isGuest): ?>
                    <a class="cst-ac-cta-pill" href="<?= Url::to(['/user/auth/login']) ?>" data-pjax-prevent>
                        <i class="fa fa-sign-in" aria-hidden="true"></i> Acessar Sistema
                    </a>
                <?php elseif ($standalone): ?>
                    <a class="cst-ac-cta-pill" href="<?= Url::to(['/dashboard/dashboard']) ?>">
                        <i class="fa fa-th-large" aria-hidden="true"></i> Acessar Painel
                    </a>
                <?php elseif (!empty($site->hero_cta_label)): ?>
                    <a class="cst-ac-cta-pill" href="<?= Html::encode($site->hero_cta_url ?: '#secao-2') ?>">
                        <?= Html::encode($site->hero_cta_label) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- 1. Editorial Hero with Search Bar + Geometric Collage -->
    <section class="cst-ac-hero">
        <div class="cs-container cst-ac-hero-grid">
            <div class="cst-ac-hero-copy">
                <?php if (!empty($site->hero_badge)): ?>
                    <span class="cst-ac-eyebrow"><?= Html::encode($site->hero_badge) ?></span>
                <?php endif; ?>
                <h1><?= Html::encode($site->hero_title) ?></h1>
                <?php if (!empty($site->hero_subtitle)): ?>
                    <p><?= nl2br(Html::encode($site->hero_subtitle)) ?></p>
                <?php endif; ?>

                <div class="cst-ac-searchbar">
                    <input type="search" placeholder="Buscar curso, tema ou solução..." data-cst-ac-search autocomplete="off">
                    <button type="button" class="cst-ac-searchbtn" aria-label="Buscar">
                        <i class="fa fa-search" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="cst-ac-collage">
                <?php if (!empty($site->hero_image)): ?>
                    <div class="cst-ac-hero-photo">
                        <img src="<?= Html::encode($site->hero_image) ?>" alt="<?= Html::encode($site->hero_title) ?>">
                    </div>
                <?php else: ?>
                    <div class="cst-ac-geo-scene" aria-hidden="true">
                        <span class="cst-ac-spark cst-ac-spark--1">✦</span>
                        <span class="cst-ac-spark cst-ac-spark--2">✦</span>
                        <div class="cst-ac-geo-tile cst-ac-geo-tile--top">
                            <i class="fa fa-compass"></i>
                        </div>
                        <div class="cst-ac-geo-tile cst-ac-geo-tile--mid">
                            <i class="fa fa-tablet"></i>
                        </div>
                        <div class="cst-ac-geo-tile cst-ac-geo-tile--right">
                            <i class="fa fa-paint-brush"></i>
                        </div>
                        <div class="cst-ac-geo-tile cst-ac-geo-tile--bot">
                            <i class="fa fa-cog"></i>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Optional Intranet Quick Shortcuts -->
    <?php if (!empty($site->show_quick_links) && !$isGuest && !empty($quickLinks)): ?>
        <section class="cs-section cs-quick-section" id="atalhos">
            <div class="cs-container">
                <div class="cs-section-head">
                    <h2>Acesso Rápido da Equipe</h2>
                </div>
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

    <!-- 2. Program Strip ("Our Program") -->
    <?php if ($programSec !== null): ?>
        <section class="cst-ac-program" id="secao-1">
            <div class="cs-container cst-ac-program-grid">
                <div class="cst-ac-program-lead">
                    <h2><?= Html::encode($programSec['title'] ?: 'Nosso Programa') ?></h2>
                    <?php if (!empty($programSec['subtitle'])): ?>
                        <p><?= Html::encode($programSec['subtitle']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="cst-ac-program-items">
                    <?php foreach (array_slice($programSec['items'] ?? [], 0, 3) as $pi => $pItem): ?>
                        <div class="cst-ac-pillar">
                            <span class="cst-ac-pillar-icon cst-ac-pillar-icon--<?= $pi % 3 ?>">
                                <i class="fa <?= Html::encode($pItem['icon'] ?: 'fa-star') ?>" aria-hidden="true"></i>
                            </span>
                            <h3><?= Html::encode($pItem['title']) ?></h3>
                            <p><?= Html::encode($pItem['text']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 3. 4-Column Geometric Illustrated Cards ("Start learning with free courses") -->
    <?php if ($featuredSec !== null): ?>
        <section class="cst-ac-section" id="secao-2">
            <div class="cs-container">
                <div class="cst-ac-head">
                    <span class="cst-ac-eyebrow">100% PRÁTICO</span>
                    <h2><?= Html::encode($featuredSec['title']) ?></h2>
                    <?php if (!empty($featuredSec['subtitle'])): ?>
                        <p><?= Html::encode($featuredSec['subtitle']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="cst-ac-cards4">
                    <?php foreach ($featuredSec['items'] ?? [] as $fi => $fItem): ?>
                        <?php $hasUrl = !empty($fItem['url']); $gt = $geoThemes[$fi % 4]; ?>
                        <<?= $hasUrl ? 'a href="' . Html::encode($fItem['url']) . '"' : 'div' ?> class="cst-ac-card" data-cst-searchable>
                            <div class="cst-ac-card-art cst-ac-card-art--<?= $gt ?>">
                                <span class="cst-ac-art-badge"><i class="fa <?= Html::encode($fItem['icon'] ?: 'fa-rocket') ?>"></i></span>
                                <?php if (!empty($fItem['badge'])): ?>
                                    <span class="cst-ac-card-tag"><?= Html::encode($fItem['badge']) ?></span>
                                <?php endif; ?>
                            </div>
                            <h3><?= Html::encode($fItem['title']) ?></h3>
                            <p><?= Html::encode($fItem['text']) ?></p>
                        </<?= $hasUrl ? 'a' : 'div' ?>>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 4. Rounded Cream Catalog Container with Interactive Category Filter Pills -->
    <?php if ($catalogSec !== null): ?>
        <section class="cst-ac-section" id="secao-3">
            <div class="cs-container">
                <div class="cst-ac-catalog-box">
                    <div class="cst-ac-head cst-ac-head--center">
                        <span class="cst-ac-eyebrow">TRILHAS &amp; OFERTAS</span>
                        <h2><?= Html::encode($catalogSec['title']) ?></h2>
                        <?php if (!empty($catalogSec['subtitle'])): ?>
                            <p><?= Html::encode($catalogSec['subtitle']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($catalogCats)): ?>
                        <div class="cst-ac-catpills" role="tablist" aria-label="Filtrar trilhas">
                            <button type="button" class="cst-ac-catpill is-active" data-cst-cat="all">Todos</button>
                            <?php foreach ($catalogCats as $cat): ?>
                                <button type="button" class="cst-ac-catpill" data-cst-cat="<?= Html::encode(mb_strtolower($cat, 'UTF-8')) ?>">
                                    <?= Html::encode($cat) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="cst-ac-cards4">
                        <?php foreach ($catalogItems as $ci => $cItem): ?>
                            <?php
                            $hasUrl = !empty($cItem['url']);
                            $gt = $geoThemes[($ci + 2) % 4];
                            $catKey = mb_strtolower(trim((string)($cItem['badge'] ?? '')), 'UTF-8');
                            ?>
                            <<?= $hasUrl ? 'a href="' . Html::encode($cItem['url']) . '"' : 'div' ?>
                                class="cst-ac-card"
                                data-cst-searchable
                                data-cst-cat-item="<?= Html::encode($catKey) ?>">
                                <div class="cst-ac-card-art cst-ac-card-art--<?= $gt ?>">
                                    <span class="cst-ac-art-badge"><i class="fa <?= Html::encode($cItem['icon'] ?: 'fa-book') ?>"></i></span>
                                    <?php if (!empty($cItem['badge'])): ?>
                                        <span class="cst-ac-card-tag"><?= Html::encode($cItem['badge']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3><?= Html::encode($cItem['title']) ?></h3>
                                <p><?= Html::encode($cItem['text']) ?></p>
                            </<?= $hasUrl ? 'a' : 'div' ?>>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 5. Community Section with Stylized Dotted Map -->
    <?php if ($communitySec !== null): ?>
        <section class="cst-ac-section cst-ac-community" id="secao-4">
            <div class="cs-container">
                <div class="cst-ac-head cst-ac-head--center">
                    <span class="cst-ac-eyebrow">COMUNIDADE ATIVA</span>
                    <h2><?= Html::encode($communitySec['title']) ?></h2>
                    <?php if (!empty($communitySec['subtitle'])): ?>
                        <p><?= Html::encode($communitySec['subtitle']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="cst-ac-map">
                    <div class="cst-ac-map-dots" aria-hidden="true"></div>
                    <div class="cst-ac-map-hub">
                        <span class="cst-ac-map-node cst-ac-map-node--a"><i class="fa fa-user"></i></span>
                        <span class="cst-ac-map-node cst-ac-map-node--b"><i class="fa fa-graduation-cap"></i></span>
                        <div class="cst-ac-map-center">
                            <span class="cst-ac-map-avatar"><i class="fa fa-users"></i></span>
                            <strong>Comunidade Conectada</strong>
                            <small><?= Html::encode($communitySec['body'] ?: 'Aprendizado colaborativo em tempo real') ?></small>
                        </div>
                        <span class="cst-ac-map-node cst-ac-map-node--c"><i class="fa fa-lightbulb-o"></i></span>
                        <span class="cst-ac-map-node cst-ac-map-node--d"><i class="fa fa-trophy"></i></span>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Extra Sections (if user added more) -->
    <?php foreach ($extraSections as $es): ?>
        <section class="cst-ac-section">
            <div class="cs-container">
                <?php if (!empty($es['title'])): ?>
                    <div class="cst-ac-head">
                        <h2><?= Html::encode($es['title']) ?></h2>
                        <?php if (!empty($es['subtitle'])): ?><p><?= Html::encode($es['subtitle']) ?></p><?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($es['items'])): ?>
                    <div class="cst-ac-cards4">
                        <?php foreach ($es['items'] as $ei => $eItem): ?>
                            <div class="cst-ac-card" data-cst-searchable>
                                <div class="cst-ac-card-art cst-ac-card-art--<?= $geoThemes[$ei % 4] ?>">
                                    <span class="cst-ac-art-badge"><i class="fa <?= Html::encode($eItem['icon'] ?: 'fa-star') ?>"></i></span>
                                </div>
                                <h3><?= Html::encode($eItem['title']) ?></h3>
                                <p><?= Html::encode($eItem['text']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif (!empty($es['body'])): ?>
                    <p><?= nl2br(Html::encode($es['body'])) ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <!-- 6. Deep Purple Pill CTA Banner -->
    <?php if ($ctaSec !== null): ?>
        <section class="cst-ac-section">
            <div class="cs-container">
                <div class="cst-ac-cta-pillbox">
                    <div class="cst-ac-cta-copy">
                        <h2><?= Html::encode($ctaSec['title']) ?></h2>
                        <?php if (!empty($ctaSec['subtitle'])): ?>
                            <p><?= Html::encode($ctaSec['subtitle']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php
                    $ctaBtnTitle = $ctaSec['items'][0]['title'] ?? ($site->hero_cta_label ?: 'Começar agora');
                    $ctaBtnUrl = $ctaSec['items'][0]['url'] ?? ($site->hero_cta_url ?: '#contato');
                    ?>
                    <a class="cst-ac-cta-white" href="<?= Html::encode($ctaBtnUrl) ?>">
                        <span><?= Html::encode($ctaBtnTitle) ?></span>
                        <span class="cst-ac-cta-circle"><i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                    </a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Optional Recent Blog Posts -->
    <?php if (!empty($site->show_blog) && !empty($recentPosts)): ?>
        <section class="cst-ac-section" id="blog-recente">
            <div class="cs-container">
                <div class="cst-ac-head">
                    <span class="cst-ac-eyebrow">BLOG</span>
                    <h2>Últimas publicações</h2>
                </div>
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

    <!-- Lead Capture Form (-> CRM) -->
    <?php if (($activeLeadForm = $site->getActiveLeadForm()) !== null): ?>
        <section class="cst-ac-section">
            <div class="cs-container">
                <?= $this->render('@sites/views/public/_lead_form_widget', [
                    'form' => $activeLeadForm,
                    'site' => $site,
                    'variant' => 'academy',
                ]) ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 7. Light Editorial Footer -->
    <footer class="cst-ac-footer" id="contato">
        <div class="cs-container cst-ac-footer-inner">
            <div>
                <strong class="cst-ac-footer-brand"><?= Html::encode($site->title) ?></strong>
                <?php if (!empty($site->footer_text)): ?>
                    <p><?= Html::encode($site->footer_text) ?></p>
                <?php endif; ?>
            </div>
            <div class="cst-ac-footer-contact">
                <?php if (!empty($site->contact_email)): ?>
                    <a href="mailto:<?= Html::encode($site->contact_email) ?>"><i class="fa fa-envelope-o"></i> <?= Html::encode($site->contact_email) ?></a>
                <?php endif; ?>
                <?php if (!empty($site->contact_phone)): ?>
                    <span><i class="fa fa-phone"></i> <?= Html::encode($site->contact_phone) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </footer>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    document.querySelectorAll('[data-cst-academy]').forEach(function (root) {
        if (root.dataset.cstAcInit) return;
        root.dataset.cstAcInit = '1';

        var search = root.querySelector('[data-cst-ac-search]');
        if (search) {
            search.addEventListener('input', function () {
                var q = search.value.trim().toLowerCase();
                root.querySelectorAll('[data-cst-searchable]').forEach(function (el) {
                    el.style.display = (!q || (el.textContent || '').toLowerCase().indexOf(q) !== -1) ? '' : 'none';
                });
            });
        }

        root.addEventListener('click', function (evt) {
            var pill = evt.target.closest('[data-cst-cat]');
            if (!pill) return;
            var cat = pill.getAttribute('data-cst-cat');
            root.querySelectorAll('[data-cst-cat]').forEach(function (p) { p.classList.remove('is-active'); });
            pill.classList.add('is-active');
            root.querySelectorAll('[data-cst-cat-item]').forEach(function (card) {
                var itemCat = card.getAttribute('data-cst-cat-item') || '';
                card.style.display = (cat === 'all' || itemCat === cat) ? '' : 'none';
            });
        });
    });
})();
JS);
?>
