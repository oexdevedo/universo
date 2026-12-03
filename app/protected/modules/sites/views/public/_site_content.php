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
/* @var $isHomeRender bool */

$standalone = !empty($standalone);
$canEdit = !empty($canEdit);
$isHomeRender = !empty($isHomeRender);
$isGuest = Yii::$app->user->isGuest;
$navItems = $site->getNavItems();
$sections = $site->getSections();
$accent = $site->accent_color ?: '#3d5aff';
$logoUrl = trim((string)$site->logo_url) !== '' ? $site->logo_url : '/uploads/icon/icon.png';

$quickLinks = [
    ['label' => 'Tarefas', 'desc' => 'Quadros, checklists e prazos', 'icon' => 'fa-check-square-o', 'url' => '/tasks', 'show' => Yii::$app->hasModule('tasks')],
    ['label' => 'Agenda', 'desc' => 'Reuniões e eventos da equipe', 'icon' => 'fa-calendar', 'url' => '/calendar', 'show' => Yii::$app->hasModule('calendar')],
    ['label' => 'CRM', 'desc' => 'Pipeline e base de clientes', 'icon' => 'fa-address-book-o', 'url' => '/crm', 'show' => Yii::$app->hasModule('crm')],
    ['label' => 'Chat', 'desc' => 'Interno e WhatsApp', 'icon' => 'fa-comments-o', 'url' => '/chat', 'show' => Yii::$app->hasModule('chat')],
    ['label' => 'Espaços', 'desc' => 'Grupos e times', 'icon' => 'fa-th-large', 'url' => '/spaces', 'show' => true],
    ['label' => 'Cursos', 'desc' => 'Treinamentos internos', 'icon' => 'fa-graduation-cap', 'url' => '/lms', 'show' => Yii::$app->hasModule('lms')],
    ['label' => 'Arquivos', 'desc' => 'Drive compartilhado e mídia', 'icon' => 'fa-folder-open-o', 'url' => '/drive', 'show' => Yii::$app->hasModule('drive')],
];

if (in_array($site->template, [CompanySite::TEMPLATE_ACADEMY, CompanySite::TEMPLATE_STUDIO, CompanySite::TEMPLATE_VIVID], true)) {
    echo $this->render('templates/_' . $site->template, [
        'site' => $site,
        'recentPosts' => $recentPosts,
        'standalone' => $standalone,
        'canEdit' => $canEdit,
        'isHomeRender' => $isHomeRender,
        'quickLinks' => $quickLinks,
    ]);
    return;
}
?>
<div class="cs-portal cs-portal--<?= Html::encode($site->template) ?><?= $standalone ? ' cs-portal--standalone' : ' cs-portal--embedded' ?>"
     style="--cs-accent: <?= Html::encode($accent) ?>;">

    <!-- Site Header / Navbar -->
    <header class="cs-navbar">
        <div class="cs-container cs-navbar-inner">
            <a class="cs-brand" href="<?= Html::encode($site->getPublicUrl(false)) ?>">
                <img class="cs-brand-logo" src="<?= Html::encode($logoUrl) ?>" alt="<?= Html::encode($site->title) ?>">
                <span class="cs-brand-copy">
                    <strong><?= Html::encode($site->title) ?></strong>
                    <?php if (!empty($site->tagline)): ?>
                        <small><?= Html::encode($site->tagline) ?></small>
                    <?php endif; ?>
                </span>
            </a>

            <?php if (!empty($navItems)): ?>
                <nav class="cs-nav" aria-label="Navegação do site">
                    <?php foreach ($navItems as $nav): ?>
                        <a href="<?= Html::encode($nav['url']) ?>"><?= Html::encode($nav['label']) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <div class="cs-nav-actions">
                <?php if ($site->isInternal()): ?>
                    <span class="cs-badge-intranet"><i class="fa fa-lock" aria-hidden="true"></i> Intranet</span>
                <?php endif; ?>

                <?php if ($isGuest): ?>
                    <a class="cs-btn cs-btn--primary" href="<?= Url::to(['/user/auth/login']) ?>" data-pjax-prevent>
                        <i class="fa fa-sign-in" aria-hidden="true"></i> Acessar Sistema
                    </a>
                <?php else: ?>
                    <?php if ($canEdit): ?>
                        <a class="cs-btn cs-btn--ghost" href="<?= Url::to(['/sites/default/company-update', 'id' => $site->id]) ?>">
                            <i class="fa fa-pencil" aria-hidden="true"></i> Editar site
                        </a>
                    <?php endif; ?>
                    <?php if ($standalone): ?>
                        <a class="cs-btn cs-btn--primary" href="<?= Url::to(['/dashboard/dashboard']) ?>">
                            <i class="fa fa-th-large" aria-hidden="true"></i> Acessar Painel
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="cs-hero">
        <div class="cs-container cs-hero-grid<?= !empty($site->hero_image) ? ' has-image' : '' ?>">
            <div class="cs-hero-copy">
                <?php if (!empty($site->hero_badge)): ?>
                    <span class="cs-hero-badge"><?= Html::encode($site->hero_badge) ?></span>
                <?php endif; ?>

                <h1><?= Html::encode($site->hero_title) ?></h1>

                <?php if (!empty($site->hero_subtitle)): ?>
                    <p class="cs-hero-sub"><?= nl2br(Html::encode($site->hero_subtitle)) ?></p>
                <?php endif; ?>

                <?php if (!empty($site->hero_cta_label) || !empty($site->hero_secondary_label)): ?>
                    <div class="cs-hero-ctas">
                        <?php if (!empty($site->hero_cta_label)): ?>
                            <a class="cs-btn cs-btn--hero-primary" href="<?= Html::encode($site->hero_cta_url ?: '#contato') ?>">
                                <?= Html::encode($site->hero_cta_label) ?>
                                <i class="fa fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($site->hero_secondary_label)): ?>
                            <a class="cs-btn cs-btn--hero-secondary" href="<?= Html::encode($site->hero_secondary_url ?: '#secao-1') ?>">
                                <?= Html::encode($site->hero_secondary_label) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($site->hero_image)): ?>
                <div class="cs-hero-media">
                    <img src="<?= Html::encode($site->hero_image) ?>" alt="<?= Html::encode($site->hero_title) ?>">
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Optional Workspace Quick Links (Ideal for Intranet / Home) -->
    <?php if (!empty($site->show_quick_links) && !$isGuest): ?>
        <section class="cs-section cs-quick-section" id="atalhos">
            <div class="cs-container">
                <div class="cs-section-head">
                    <h2>Acesso Rápido</h2>
                    <p>Navegue diretamente para as ferramentas do dia a dia da equipe.</p>
                </div>
                <div class="cs-quick-grid">
                    <?php foreach ($quickLinks as $ql): ?>
                        <?php if (!$ql['show']) continue; ?>
                        <a class="cs-quick-card" href="<?= Html::encode($ql['url']) ?>">
                            <span class="cs-quick-icon"><i class="fa <?= Html::encode($ql['icon']) ?>" aria-hidden="true"></i></span>
                            <span class="cs-quick-copy">
                                <strong><?= Html::encode($ql['label']) ?></strong>
                                <small><?= Html::encode($ql['desc']) ?></small>
                            </span>
                            <i class="fa fa-angle-right cs-quick-arrow" aria-hidden="true"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Modular Content Sections -->
    <?php foreach ($sections as $idx => $sec): ?>
        <?php
        $secNum = $idx + 1;
        $secType = (string)($sec['type'] ?? 'features');
        $secItems = isset($sec['items']) && is_array($sec['items']) ? $sec['items'] : [];
        ?>
        <section class="cs-section cs-section--<?= Html::encode($secType) ?>" id="secao-<?= $secNum ?>">
            <div class="cs-container">
                <?php if ($secType === 'cta'): ?>
                    <div class="cs-cta-banner">
                        <div class="cs-cta-banner-copy">
                            <?php if (!empty($sec['title'])): ?>
                                <h2><?= Html::encode($sec['title']) ?></h2>
                            <?php endif; ?>
                            <?php if (!empty($sec['subtitle']) || !empty($sec['body'])): ?>
                                <p><?= nl2br(Html::encode($sec['subtitle'] ?: $sec['body'])) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($secItems[0]['title'])): ?>
                            <a class="cs-btn cs-btn--hero-primary" href="<?= Html::encode($secItems[0]['url'] ?: '#contato') ?>">
                                <?= Html::encode($secItems[0]['title']) ?>
                                <i class="fa fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                <?php elseif ($secType === 'about'): ?>
                    <div class="cs-about-card">
                        <div class="cs-section-head">
                            <?php if (!empty($sec['title'])): ?>
                                <h2><?= Html::encode($sec['title']) ?></h2>
                            <?php endif; ?>
                            <?php if (!empty($sec['subtitle'])): ?>
                                <p><?= Html::encode($sec['subtitle']) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($sec['body'])): ?>
                            <div class="cs-about-body"><?= nl2br(Html::encode($sec['body'])) ?></div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($secType === 'stats'): ?>
                    <?php if (!empty($sec['title'])): ?>
                        <div class="cs-section-head">
                            <h2><?= Html::encode($sec['title']) ?></h2>
                            <?php if (!empty($sec['subtitle'])): ?>
                                <p><?= Html::encode($sec['subtitle']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="cs-stats-grid">
                        <?php foreach ($secItems as $it): ?>
                            <div class="cs-stat-tile">
                                <span class="cs-stat-tile-icon"><i class="fa <?= Html::encode($it['icon'] ?: 'fa-star') ?>" aria-hidden="true"></i></span>
                                <strong><?= Html::encode($it['title']) ?></strong>
                                <span><?= Html::encode($it['text']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($secType === 'announcements'): ?>
                    <?php if (!empty($sec['title'])): ?>
                        <div class="cs-section-head">
                            <h2><?= Html::encode($sec['title']) ?></h2>
                            <?php if (!empty($sec['subtitle'])): ?>
                                <p><?= Html::encode($sec['subtitle']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="cs-announce-list">
                        <?php foreach ($secItems as $it): ?>
                            <?php $hasUrl = !empty($it['url']); ?>
                            <<?= $hasUrl ? 'a href="' . Html::encode($it['url']) . '"' : 'div' ?> class="cs-announce-card">
                                <span class="cs-announce-icon"><i class="fa <?= Html::encode($it['icon'] ?: 'fa-bullhorn') ?>" aria-hidden="true"></i></span>
                                <div class="cs-announce-body">
                                    <div class="cs-announce-top">
                                        <strong><?= Html::encode($it['title']) ?></strong>
                                        <?php if (!empty($it['badge'])): ?>
                                            <span class="cs-item-badge"><?= Html::encode($it['badge']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($it['text'])): ?>
                                        <p><?= Html::encode($it['text']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($hasUrl): ?>
                                    <i class="fa fa-arrow-right cs-announce-arrow" aria-hidden="true"></i>
                                <?php endif; ?>
                            </<?= $hasUrl ? 'a' : 'div' ?>>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>
                    <!-- Features / Services Cards -->
                    <?php if (!empty($sec['title'])): ?>
                        <div class="cs-section-head">
                            <h2><?= Html::encode($sec['title']) ?></h2>
                            <?php if (!empty($sec['subtitle'])): ?>
                                <p><?= Html::encode($sec['subtitle']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="cs-features-grid">
                        <?php foreach ($secItems as $it): ?>
                            <?php $hasUrl = !empty($it['url']); ?>
                            <<?= $hasUrl ? 'a href="' . Html::encode($it['url']) . '"' : 'div' ?> class="cs-feature-card">
                                <div class="cs-feature-top">
                                    <span class="cs-feature-icon"><i class="fa <?= Html::encode($it['icon'] ?: 'fa-star') ?>" aria-hidden="true"></i></span>
                                    <?php if (!empty($it['badge'])): ?>
                                        <span class="cs-item-badge"><?= Html::encode($it['badge']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3><?= Html::encode($it['title']) ?></h3>
                                <?php if (!empty($it['text'])): ?>
                                    <p><?= Html::encode($it['text']) ?></p>
                                <?php endif; ?>
                                <?php if ($hasUrl): ?>
                                    <span class="cs-feature-more">Acessar <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                                <?php endif; ?>
                            </<?= $hasUrl ? 'a' : 'div' ?>>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <!-- Optional Recent Blog Posts -->
    <?php if (!empty($site->show_blog) && !empty($recentPosts)): ?>
        <section class="cs-section cs-blog-section" id="blog-recente">
            <div class="cs-container">
                <div class="cs-section-head cs-section-head--row">
                    <div>
                        <h2>Últimas Publicações</h2>
                        <p>Notícias, tutoriais e comunicados publicados no Blog.</p>
                    </div>
                    <?php if (!$isGuest): ?>
                        <a class="cs-btn cs-btn--ghost" href="<?= Url::to(['/sites/default/index', 'tab' => 'blog']) ?>">Ver todo o Blog</a>
                    <?php endif; ?>
                </div>

                <div class="cs-blog-grid">
                    <?php foreach ($recentPosts as $post): ?>
                        <?php $postUrl = Url::to(['/blog/default/view', 'id' => $post->id]); ?>
                        <a class="cs-blog-card" href="<?= Html::encode($postUrl) ?>">
                            <span class="cs-blog-tag"><?= Html::encode($post->getTypeLabel()) ?></span>
                            <h3><?= Html::encode($post->title) ?></h3>
                            <p><?= Html::encode($post->getExcerpt(110)) ?></p>
                            <span class="cs-feature-more">Ler publicação <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Lead Capture Form (-> CRM) -->
    <?php if (($activeLeadForm = $site->getActiveLeadForm()) !== null): ?>
        <section class="cs-section cs-lead-section">
            <div class="cs-container">
                <?= $this->render('@sites/views/public/_lead_form_widget', [
                    'form' => $activeLeadForm,
                    'site' => $site,
                    'variant' => $site->template,
                ]) ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Footer & Contact -->
    <footer class="cs-footer" id="contato">
        <div class="cs-container cs-footer-inner">
            <div class="cs-footer-brand">
                <strong><?= Html::encode($site->title) ?></strong>
                <?php if (!empty($site->footer_text)): ?>
                    <p><?= Html::encode($site->footer_text) ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($site->contact_email) || !empty($site->contact_phone) || !empty($site->contact_address)): ?>
                <div class="cs-footer-contact">
                    <?php if (!empty($site->contact_email)): ?>
                        <a href="mailto:<?= Html::encode($site->contact_email) ?>">
                            <i class="fa fa-envelope-o" aria-hidden="true"></i> <?= Html::encode($site->contact_email) ?>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($site->contact_phone)): ?>
                        <span><i class="fa fa-phone" aria-hidden="true"></i> <?= Html::encode($site->contact_phone) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($site->contact_address)): ?>
                        <span><i class="fa fa-map-marker" aria-hidden="true"></i> <?= Html::encode($site->contact_address) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </footer>
</div>
