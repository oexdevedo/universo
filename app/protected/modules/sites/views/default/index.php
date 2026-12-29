<?php

use humhub\helpers\Html;
use humhub\modules\blog\models\Post as BlogPost;
use humhub\modules\blog\Module as BlogModule;
use humhub\modules\crm\Module as CrmModule;
use humhub\modules\landing\models\LandingPage;
use humhub\modules\landing\Module as LandingModule;
use humhub\modules\linkhub\models\LinkHub;
use humhub\modules\linkhub\Module as LinkHubModule;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\sites\models\LeadForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $tab string */
/* @var $q string */
/* @var $visibility string|null */
/* @var $blogType string|null */
/* @var $companySites CompanySite[] */
/* @var $leadForms LeadForm[] */
/* @var $homeSite CompanySite|null */
/* @var $landingPages LandingPage[] */
/* @var $linkHubs LinkHub[] */
/* @var $blogPosts BlogPost[] */
/* @var $flashMsg string */
/* @var $stats array<string, int> */

$leadForms = $leadForms ?? [];
$crmStages = class_exists(CrmModule::class) ? CrmModule::getStages() : [];

$landingTemplates = class_exists(LandingModule::class) ? LandingModule::getTemplates() : [];
$hubThemes = class_exists(LinkHubModule::class) ? LinkHubModule::getThemes() : [];
$blogTypes = class_exists(BlogModule::class) ? BlogModule::getTypes() : [];
$qrRenderBase = Url::to(['/linkhub/default/qr-render']);
$initialQrUrl = !empty($companySites)
    ? $companySites[0]->getPublicUrl(true)
    : (!empty($linkHubs)
        ? $linkHubs[0]->getPublicUrl(true)
        : (!empty($landingPages) ? $landingPages[0]->getPublicUrl(true) : Url::to(['/sites/default/index'], true)));
$initialQrLabel = !empty($companySites)
    ? $companySites[0]->title
    : (!empty($linkHubs)
        ? $linkHubs[0]->title
        : (!empty($landingPages) ? $landingPages[0]->title : 'Sites'));

$flashLabels = [
    'site_created' => 'Site da empresa criado com sucesso!',
    'site_updated' => 'Site da empresa atualizado com sucesso!',
    'site_deleted' => 'Site da empresa excluído.',
    'home_set' => 'Página inicial (Home) atualizada com sucesso!',
    'home_removed' => 'Site removido da Home. A página inicial padrão foi restaurada.',
    'visibility_changed' => 'Tipo de acesso do site (Interno / Externo) alterado com sucesso.',
    'form_created' => 'Formulário de captura de leads criado e conectado ao CRM!',
    'form_updated' => 'Formulário de captura de leads atualizado!',
    'form_deleted' => 'Formulário excluído.',
];
?>
<div class="sites-page">
    <?php if ($flashMsg !== '' && isset($flashLabels[$flashMsg])): ?>
        <div class="tasks-alert tasks-alert--success" role="status">
            <i class="fa fa-check-circle"></i> <?= Html::encode($flashLabels[$flashMsg]) ?>
        </div>
    <?php endif; ?>

    <header class="sites-hero">
        <div class="sites-hero-copy">
            <span class="sites-eyebrow"><i class="fa fa-globe"></i> Presença Digital &amp; Intranet</span>
            <h1>Sites</h1>
            <p>Crie <strong>Sites da Empresa</strong> (públicos externos, <strong>Intranet interna</strong> ou <strong>Home principal</strong>), <strong>Landing Pages</strong>, <strong>Agregador de Links &amp; QR Code</strong> e <strong>Blog</strong> em um só lugar.</p>
        </div>

        <div class="sites-hero-actions">
            <a class="btn btn-primary" href="<?= Url::to(['/sites/default/company-create']) ?>">
                <i class="fa fa-building-o"></i> Novo Site
            </a>
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/sites/default/index', 'tab' => 'published']) ?>">
                <i class="fa fa-check-circle"></i> Ver Sites Publicados (<?= (int)($stats['publishedCount'] ?? 0) ?>)
            </a>
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/sites/default/form-create']) ?>">
                <i class="fa fa-wpforms"></i> Formulário de Leads
            </a>
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/sites/default/company-create', 'visibility' => 'internal']) ?>">
                <i class="fa fa-lock"></i> Nova Intranet
            </a>
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/landing/default/create']) ?>">
                <i class="fa fa-rocket"></i> Landing Page
            </a>
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/linkhub/default/create']) ?>">
                <i class="fa fa-qrcode"></i> Agregador
            </a>
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/blog/default/create']) ?>">
                <i class="fa fa-newspaper-o"></i> Post
            </a>
        </div>
    </header>

    <!-- Active Home Status Banner -->
    <?php $blogIsHome = !empty($blogIsHome); ?>
    <div class="cs-home-status<?= ($homeSite !== null || $blogIsHome) ? ' is-custom' : '' ?>">
        <?php if ($blogIsHome): ?>
            <div class="cs-home-status-copy">
                <span class="cs-home-pill"><i class="fa fa-home" aria-hidden="true"></i> HOME ATIVA</span>
                <strong>Blog — Notícias, Tutoriais e Vídeos</strong>
                <span class="cs-visibility-pill cs-visibility-pill--external">
                    <i class="fa fa-newspaper-o" aria-hidden="true"></i>
                    Página Principal
                </span>
            </div>
            <div class="cs-home-status-actions">
                <a class="btn btn-primary btn-sm" href="<?= Url::to(['/blog/default/index']) ?>">
                    <i class="fa fa-external-link" aria-hidden="true"></i> Ver Blog
                </a>
                <form method="post" action="<?= Url::to(['/sites/default/blog-set-home']) ?>" class="tasks-inline-form">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <?= Html::hiddenInput('unset', '1') ?>
                    <button type="submit" class="btn btn-default btn-sm">
                        <i class="fa fa-undo" aria-hidden="true"></i> Restaurar Home padrão
                    </button>
                </form>
            </div>
        <?php elseif ($homeSite !== null): ?>
            <div class="cs-home-status-copy">
                <span class="cs-home-pill"><i class="fa fa-home" aria-hidden="true"></i> HOME ATIVA</span>
                <strong><?= Html::encode($homeSite->title) ?></strong>
                <span class="cs-visibility-pill cs-visibility-pill--<?= Html::encode($homeSite->visibility) ?>">
                    <i class="fa <?= $homeSite->isInternal() ? 'fa-lock' : 'fa-globe' ?>" aria-hidden="true"></i>
                    <?= Html::encode($homeSite->getVisibilityMeta()['label']) ?>
                </span>
            </div>
            <div class="cs-home-status-actions">
                <a class="btn btn-primary btn-sm" href="<?= Url::to(['/dashboard/dashboard']) ?>">
                    <i class="fa fa-home" aria-hidden="true"></i> Abrir Home
                </a>
                <form method="post" action="<?= Url::to(['/sites/default/company-set-home', 'id' => $homeSite->id]) ?>" class="tasks-inline-form">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <?= Html::hiddenInput('unset', '1') ?>
                    <button type="submit" class="btn btn-default btn-sm">
                        <i class="fa fa-undo" aria-hidden="true"></i> Restaurar Home padrão
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="cs-home-status-copy">
                <span class="cs-home-pill cs-home-pill--muted"><i class="fa fa-home" aria-hidden="true"></i> HOME PADRÃO</span>
                <span>A Home atual exibe o Feed da rede. Clique em <strong>Definir como Home</strong> em qualquer site da empresa (Externo ou Intranet) para ativá-lo como página inicial.</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Unified Stats -->
    <section class="landing-stats">
        <div class="landing-stat">
            <span class="landing-stat-icon landing-stat-icon--lime"><i class="fa fa-building-o"></i></span>
            <div>
                <strong><?= (int)$stats['companyCount'] ?></strong>
                <span>Sites (<?= (int)$stats['externalCount'] ?> ext. · <?= (int)$stats['internalCount'] ?> intranet)</span>
            </div>
        </div>
        <a class="landing-stat landing-stat--link" href="<?= Url::to(['/crm/default/index', 'source' => 'website']) ?>" title="Ver leads capturados no CRM">
            <span class="landing-stat-icon"><i class="fa fa-wpforms"></i></span>
            <div>
                <strong><?= (int)($stats['formsCount'] ?? 0) ?> / <?= (int)($stats['leadsCaptured'] ?? 0) ?></strong>
                <span>Formulários / Leads → CRM</span>
            </div>
        </a>
        <div class="landing-stat">
            <span class="landing-stat-icon"><i class="fa fa-rocket"></i></span>
            <div>
                <strong><?= (int)$stats['landingCount'] ?></strong>
                <span>Landing Pages</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon landing-stat-icon--dark"><i class="fa fa-newspaper-o"></i></span>
            <div>
                <strong><?= (int)$stats['blogCount'] ?> / <?= (int)$stats['totalViews'] ?></strong>
                <span>Posts Blog / Visitas</span>
            </div>
        </div>
    </section>

    <!-- Unified Tabs + Search -->
    <div class="sites-toolbar">
        <nav class="sites-tabs" role="tablist" aria-label="Seções de Sites">
            <a class="sites-tab<?= $tab === 'all' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'all', 'q' => $q]) ?>">
                <i class="fa fa-th-large"></i> Visão Geral
            </a>
            <a class="sites-tab<?= $tab === 'published' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'published', 'q' => $q]) ?>">
                <i class="fa fa-check-circle"></i> Publicados
                <span><?= (int)($stats['publishedCount'] ?? 0) ?></span>
            </a>
            <a class="sites-tab<?= $tab === 'company' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'company', 'q' => $q]) ?>">
                <i class="fa fa-building-o"></i> Sites da Empresa
                <span><?= (int)$stats['companyCount'] ?></span>
            </a>
            <a class="sites-tab<?= $tab === 'forms' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'forms', 'q' => $q]) ?>">
                <i class="fa fa-wpforms"></i> Formulários de Leads
                <span><?= (int)($stats['formsCount'] ?? 0) ?></span>
            </a>
            <a class="sites-tab<?= $tab === 'landing' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'landing', 'q' => $q]) ?>">
                <i class="fa fa-rocket"></i> Landing Pages
                <span><?= (int)$stats['landingCount'] ?></span>
            </a>
            <a class="sites-tab<?= $tab === 'links' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'links', 'q' => $q]) ?>">
                <i class="fa fa-link"></i> Agregador de Links
                <span><?= (int)$stats['hubCount'] ?></span>
            </a>
            <a class="sites-tab<?= $tab === 'blog' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'blog', 'q' => $q]) ?>">
                <i class="fa fa-newspaper-o"></i> Blog
                <span><?= (int)$stats['blogCount'] ?></span>
            </a>
            <a class="sites-tab<?= $tab === 'qrcode' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/sites/default/index', 'tab' => 'qrcode']) ?>">
                <i class="fa fa-qrcode"></i> Gerador QR Code
            </a>
        </nav>

        <?php if ($tab !== 'qrcode'): ?>
            <form method="get" action="<?= Url::to(['/sites/default/index']) ?>" class="sites-search-form">
                <input type="hidden" name="tab" value="<?= Html::encode($tab) ?>">
                <div class="crm-search-input">
                    <i class="fa fa-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="<?= Html::encode($q) ?>" placeholder="Buscar em sites, links e blog...">
                </div>
                <?php if ($q !== ''): ?>
                    <a class="crm-clear-btn" href="<?= Url::to(['/sites/default/index', 'tab' => $tab]) ?>">Limpar</a>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>

    <!-- SECTION PUBLISHED: ALL PUBLISHED SITES & PAGES -->
    <?php if ($tab === 'published'): ?>
        <?php $publishedItems = $publishedItems ?? []; ?>
        <section class="sites-section">
            <div class="sites-section-head">
                <div>
                    <h2><i class="fa fa-check-circle"></i> Sites Publicados no Ar (<?= count($publishedItems) ?>)</h2>
                    <p>Todos os sites da empresa, intranets, landing pages, agregadores de links e formulários atualmente publicados.</p>
                </div>
                <div class="sites-section-actions">
                    <a class="btn btn-primary btn-sm" href="<?= Url::to(['/sites/default/company-create']) ?>">
                        <i class="fa fa-plus"></i> Novo Site
                    </a>
                </div>
            </div>

            <?php if (empty($publishedItems)): ?>
                <div class="sites-empty-row">
                    <span>Nenhum site publicado encontrado no momento.</span>
                    <a href="<?= Url::to(['/sites/default/company-create']) ?>">+ Criar e publicar primeiro site</a>
                </div>
            <?php else: ?>
                <div class="lf-cards-grid">
                    <?php foreach ($publishedItems as $pItem): ?>
                        <article class="lf-card">
                            <div class="lf-card-top">
                                <span class="lf-card-crm-badge">
                                    <i class="fa <?= Html::encode($pItem['icon']) ?>" aria-hidden="true"></i>
                                    <?= Html::encode($pItem['kind']) ?>
                                </span>
                                <span class="landing-status-badge is-published">
                                    <?= !empty($pItem['is_home']) ? 'Home · Publicado' : 'Publicado' ?>
                                </span>
                            </div>

                            <h3 class="lf-card-title"><?= Html::encode($pItem['title']) ?></h3>
                            <?php if ($pItem['subtitle'] !== ''): ?>
                                <p class="lf-card-headline"><?= Html::encode(mb_strimwidth($pItem['subtitle'], 0, 120, '…')) ?></p>
                            <?php endif; ?>

                            <div class="landing-card-url">
                                <code><?= Html::encode($pItem['path']) ?></code>
                                <button type="button" class="landing-copy-btn" data-sites-copy="<?= Html::encode($pItem['url']) ?>">
                                    <i class="fa fa-copy"></i> <span>Copiar link</span>
                                </button>
                            </div>

                            <div class="landing-card-metrics">
                                <span><i class="fa fa-eye"></i> <?= (int)$pItem['views'] ?> visitas</span>
                            </div>

                            <div class="landing-card-actions">
                                <a class="landing-action landing-action--primary"
                                   href="<?= Html::encode($pItem['path']) ?>"
                                   target="_blank" rel="noopener" data-pjax-prevent>
                                    <i class="fa fa-external-link"></i> Abrir site
                                </a>
                                <?php if (!empty($pItem['edit_url'])): ?>
                                    <a class="landing-action" href="<?= Html::encode($pItem['edit_url']) ?>">
                                        <i class="fa fa-pencil"></i> Editar
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- SECTION 0: SITES DA EMPRESA (EXTERNOS, INTRANET & HOME) -->
    <?php if ($tab === 'all' || $tab === 'company'): ?>
        <section class="sites-section">
            <div class="sites-section-head">
                <div>
                    <h2><i class="fa fa-building-o"></i> Sites da Empresa (Externo, Intranet &amp; Home)</h2>
                    <p>Crie portais institucionais públicos ou intranets internas e escolha qualquer um deles como página inicial (Home).</p>
                </div>
                <div class="sites-section-actions">
                    <?php if ($tab === 'company'): ?>
                        <div class="sites-subfilters">
                            <a class="dt-pill<?= $visibility === null ? ' is-active' : '' ?>"
                               href="<?= Url::to(['/sites/default/index', 'tab' => 'company', 'q' => $q]) ?>">Todos</a>
                            <a class="dt-pill<?= $visibility === 'external' ? ' is-active' : '' ?>"
                               href="<?= Url::to(['/sites/default/index', 'tab' => 'company', 'visibility' => 'external', 'q' => $q]) ?>">
                                <i class="fa fa-globe"></i> Externos
                            </a>
                            <a class="dt-pill<?= $visibility === 'internal' ? ' is-active' : '' ?>"
                               href="<?= Url::to(['/sites/default/index', 'tab' => 'company', 'visibility' => 'internal', 'q' => $q]) ?>">
                                <i class="fa fa-lock"></i> Intranet
                            </a>
                        </div>
                    <?php else: ?>
                        <a class="sites-see-all" href="<?= Url::to(['/sites/default/index', 'tab' => 'company']) ?>">Ver aba completa</a>
                    <?php endif; ?>
                    <a class="btn btn-primary btn-sm" href="<?= Url::to(['/sites/default/company-create']) ?>">
                        <i class="fa fa-plus"></i> Criar Site
                    </a>
                </div>
            </div>

            <!-- Featured Visual Templates Strip (3 New Ready-to-Use Site Templates) -->
            <div class="cst-gallery-box">
                <div class="cst-gallery-head">
                    <strong><i class="fa fa-magic" aria-hidden="true"></i> Templates prontos para criar seu site</strong>
                    <span>Escolha um dos 3 modelos visuais — você pode publicar como Externo, Intranet ou Home.</span>
                </div>
                <div class="cst-gallery-grid">
                    <?php
                    $featuredGallery = [
                        ['key' => CompanySite::TEMPLATE_ACADEMY, 'demo' => '/site/modelo-academia', 'tag' => 'Modelo 1 · Cursos & Comunidade'],
                        ['key' => CompanySite::TEMPLATE_STUDIO, 'demo' => '/site/modelo-estudio', 'tag' => 'Modelo 2 · Estúdio & Trilhas'],
                        ['key' => CompanySite::TEMPLATE_VIVID, 'demo' => '/site/modelo-vibrante', 'tag' => 'Modelo 3 · Escola & Produto'],
                    ];
                    ?>
                    <?php foreach ($featuredGallery as $fg): ?>
                        <?php $tMeta = CompanySite::TEMPLATES[$fg['key']]; ?>
                        <div class="cst-tpl-card cst-tpl-card--<?= Html::encode($fg['key']) ?>">
                            <div class="cst-tpl-mini cst-tpl-mini--<?= Html::encode($fg['key']) ?>" aria-hidden="true">
                                <?php if ($fg['key'] === CompanySite::TEMPLATE_ACADEMY): ?>
                                    <div class="cst-mini-nav"><span class="cst-mini-dot"></span><span class="cst-mini-pill-or"></span></div>
                                    <div class="cst-mini-ac-hero">
                                        <div class="cst-mini-lines"><span></span><span></span><i class="cst-mini-search"></i></div>
                                        <div class="cst-mini-geo"><i></i><i></i><i></i><i></i></div>
                                    </div>
                                    <div class="cst-mini-ac-cards"><span></span><span></span><span></span><span></span></div>
                                    <div class="cst-mini-ac-cta"></div>
                                <?php elseif ($fg['key'] === CompanySite::TEMPLATE_STUDIO): ?>
                                    <div class="cst-mini-nav"><span></span><span class="cst-mini-dot"></span><span></span></div>
                                    <div class="cst-mini-st-title"><span></span><i class="cst-mini-bluepill"></i></div>
                                    <div class="cst-mini-st-pills"><i></i><i></i><i></i><i></i><i></i></div>
                                    <div class="cst-mini-st-tiers"><span></span><span class="is-mid"></span><span></span></div>
                                <?php else: ?>
                                    <div class="cst-mini-vv-hero">
                                        <div class="cst-mini-lines"><span></span><span></span><i class="cst-mini-yellow"></i></div>
                                        <span class="cst-mini-vv-char"></span>
                                    </div>
                                    <div class="cst-mini-vv-ben"><span></span><span></span><span></span><span></span></div>
                                    <div class="cst-mini-vv-progs"><i class="c1"></i><i class="c2"></i><i class="c3"></i><i class="c4"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="cst-tpl-body">
                                <span class="cst-tpl-tag"><?= Html::encode($fg['tag']) ?></span>
                                <h3><?= Html::encode($tMeta['label']) ?></h3>
                                <p><?= Html::encode($tMeta['desc']) ?></p>
                                <div class="cst-tpl-actions">
                                    <a class="btn btn-primary btn-sm" href="<?= Url::to(['/sites/default/company-create', 'template' => $fg['key']]) ?>">
                                        <i class="fa fa-plus" aria-hidden="true"></i> Usar template
                                    </a>
                                    <a class="btn btn-default btn-sm" href="<?= Html::encode($fg['demo']) ?>" target="_blank" rel="noopener" data-pjax-prevent>
                                        <i class="fa fa-eye" aria-hidden="true"></i> Ver demo
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($companySites)): ?>
                <div class="sites-empty-row">
                    <span>Nenhum site da empresa encontrado.</span>
                    <a href="<?= Url::to(['/sites/default/company-create']) ?>">+ Criar primeiro site ou intranet</a>
                </div>
            <?php else: ?>
                <div class="cs-cards-grid">
                    <?php foreach ($companySites as $cSite): ?>
                        <?php
                        $sitePath = $cSite->getPublicUrl(false);
                        $siteUrl = $cSite->getPublicUrl(true);
                        $vMeta = $cSite->getVisibilityMeta();
                        $canEdit = $cSite->canBeEditedBy();
                        $accent = $cSite->accent_color ?: '#3d5aff';
                        ?>
                        <article class="cs-site-card<?= $cSite->isHome() ? ' is-home' : '' ?>" style="--cs-accent: <?= Html::encode($accent) ?>;">
                            <div class="cs-site-card-thumb cs-site-card-thumb--<?= Html::encode($cSite->template) ?>">
                                <?php if (!empty($cSite->hero_image)): ?>
                                    <img src="<?= Html::encode($cSite->hero_image) ?>" alt="<?= Html::encode($cSite->title) ?>">
                                <?php else: ?>
                                    <div class="cs-site-thumb-mock">
                                        <span class="cs-site-thumb-badge"><?= Html::encode($cSite->hero_badge ?: $cSite->getTemplateLabel()) ?></span>
                                        <strong><?= Html::encode($cSite->hero_title) ?></strong>
                                    </div>
                                <?php endif; ?>

                                <div class="cs-site-thumb-pills">
                                    <?php if ($cSite->isHome()): ?>
                                        <span class="cs-home-pill"><i class="fa fa-home" aria-hidden="true"></i> Home</span>
                                    <?php endif; ?>
                                    <span class="cs-visibility-pill cs-visibility-pill--<?= Html::encode($cSite->visibility) ?>">
                                        <i class="fa <?= Html::encode($vMeta['icon']) ?>" aria-hidden="true"></i>
                                        <?= Html::encode($vMeta['short']) ?>
                                    </span>
                                    <span class="landing-status-badge cs-inline-status <?= $cSite->isPublished() ? 'is-published' : 'is-draft' ?>">
                                        <?= $cSite->isPublished() ? 'Publicado' : 'Rascunho' ?>
                                    </span>
                                </div>
                            </div>

                            <div class="landing-card-body">
                                <div class="landing-card-top">
                                    <span class="landing-card-template"><?= Html::encode($cSite->getTemplateLabel()) ?></span>
                                    <span class="cs-sections-count"><?= count($cSite->getSections()) ?> seções</span>
                                </div>
                                <h3 class="landing-card-title"><?= Html::encode($cSite->title) ?></h3>
                                <p class="landing-card-headline"><?= Html::encode($cSite->tagline ?: $cSite->hero_title) ?></p>

                                <div class="landing-card-url">
                                    <code><?= Html::encode($sitePath) ?></code>
                                    <button type="button" class="landing-copy-btn" data-sites-copy="<?= Html::encode($siteUrl) ?>">
                                        <i class="fa fa-copy"></i> <span>Copiar</span>
                                    </button>
                                </div>

                                <div class="landing-card-metrics">
                                    <span><i class="fa fa-eye"></i> <?= (int)$cSite->views ?> visitas</span>
                                    <span><i class="fa <?= Html::encode($vMeta['icon']) ?>"></i> <?= Html::encode($vMeta['label']) ?></span>
                                </div>
                            </div>

                            <div class="cs-site-card-controls">
                                <?php if ($canEdit): ?>
                                    <form method="post" action="<?= Url::to(['/sites/default/company-set-home', 'id' => $cSite->id]) ?>" class="cs-ctrl-form">
                                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                        <?php if ($cSite->isHome()): ?>
                                            <?= Html::hiddenInput('unset', '1') ?>
                                            <button type="submit" class="cs-ctrl-btn cs-ctrl-btn--home-active" title="Remover este site da Home">
                                                <i class="fa fa-home"></i> Home ativa (remover)
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="cs-ctrl-btn" title="Definir este site como página inicial (Home)">
                                                <i class="fa fa-home"></i> Definir como Home
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <form method="post" action="<?= Url::to(['/sites/default/company-toggle-visibility', 'id' => $cSite->id]) ?>" class="cs-ctrl-form">
                                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                        <button type="submit" class="cs-ctrl-btn" title="Alternar entre Site Externo (Público) e Interno (Intranet)">
                                            <i class="fa <?= $cSite->isExternal() ? 'fa-lock' : 'fa-globe' ?>"></i>
                                            <?= $cSite->isExternal() ? 'Tornar Intranet' : 'Tornar Externo' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <div class="landing-card-actions">
                                <a class="landing-action landing-action--primary"
                                   href="<?= Html::encode($sitePath) ?>"
                                   <?= $cSite->isExternal() ? 'target="_blank" rel="noopener" data-pjax-prevent' : '' ?>>
                                    <i class="fa fa-external-link"></i> Abrir
                                </a>
                                <a class="landing-action"
                                   href="<?= Url::to(['/linkhub/default/qrcode', 'url' => $siteUrl, 'label' => $cSite->title]) ?>"
                                   title="Gerar QR Code">
                                    <i class="fa fa-qrcode"></i>
                                </a>
                                <?php if ($canEdit): ?>
                                    <a class="landing-action"
                                       href="<?= Url::to(['/sites/default/company-update', 'id' => $cSite->id]) ?>"
                                       title="Editar site">
                                        <i class="fa fa-pencil"></i> Editar
                                    </a>
                                    <form method="post"
                                          action="<?= Url::to(['/sites/default/company-delete', 'id' => $cSite->id]) ?>"
                                          class="tasks-inline-form">
                                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                        <button type="submit"
                                                class="landing-action landing-action--danger cs-del-icon-btn"
                                                data-modern-confirm="Excluir o site &quot;<?= Html::encode($cSite->title) ?>&quot;?"
                                                title="Excluir site">
                                            <i class="fa fa-trash-o"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- SECTION 0B: FORMULÁRIOS DE CAPTURA DE LEADS (-> CRM) -->
    <?php if ($tab === 'all' || $tab === 'forms'): ?>
        <section class="sites-section">
            <div class="sites-section-head">
                <div>
                    <h2><i class="fa fa-wpforms"></i> Formulários de Captura de Leads → CRM</h2>
                    <p>Formulários com campos tradicionais (Nome, E-mail, WhatsApp, Empresa, Cargo, Interesse, Mensagem e LGPD) que encaminham cada lead diretamente para o funil do CRM.</p>
                </div>
                <div class="sites-section-actions">
                    <a class="sites-see-all" href="<?= Url::to(['/crm/default/index', 'source' => 'website']) ?>">
                        <i class="fa fa-address-book-o"></i> Ver leads no CRM
                    </a>
                    <?php if ($tab === 'all'): ?>
                        <a class="sites-see-all" href="<?= Url::to(['/sites/default/index', 'tab' => 'forms']) ?>">Ver aba completa</a>
                    <?php endif; ?>
                    <a class="btn btn-primary btn-sm" href="<?= Url::to(['/sites/default/form-create']) ?>">
                        <i class="fa fa-plus"></i> Criar Formulário
                    </a>
                </div>
            </div>

            <?php if (empty($leadForms)): ?>
                <div class="sites-empty-row">
                    <span>Nenhum formulário de captura de leads encontrado.</span>
                    <a href="<?= Url::to(['/sites/default/form-create']) ?>">+ Criar primeiro formulário conectado ao CRM</a>
                </div>
            <?php else: ?>
                <div class="lf-cards-grid">
                    <?php foreach ($leadForms as $lf): ?>
                        <?php
                        $formPath = $lf->getPublicUrl(false);
                        $formUrl = $lf->getPublicUrl(true);
                        $embedCode = '<iframe src="' . $lf->getEmbedUrl(true) . '" style="width:100%;min-height:680px;border:0;border-radius:16px;" loading="lazy"></iframe>';
                        $stageMeta = $crmStages[$lf->crm_stage] ?? ['label' => 'Novo Lead', 'color' => '#3d5aff'];
                        $enabledFields = $lf->getEnabledFieldLabels();
                        $canEditLf = $lf->canBeEditedBy();
                        $lfAccent = $lf->accent_color ?: '#3d5aff';
                        ?>
                        <article class="lf-card" style="--lf-accent: <?= Html::encode($lfAccent) ?>;">
                            <div class="lf-card-top">
                                <span class="lf-card-crm-badge">
                                    <i class="fa fa-arrow-circle-right" aria-hidden="true"></i>
                                    CRM · <?= Html::encode($stageMeta['label']) ?>
                                </span>
                                <span class="landing-status-badge <?= $lf->isPublished() ? 'is-published' : 'is-draft' ?>">
                                    <?= $lf->isPublished() ? 'Ativo' : 'Rascunho' ?>
                                </span>
                            </div>

                            <h3 class="lf-card-title"><?= Html::encode($lf->title) ?></h3>
                            <p class="lf-card-headline"><?= Html::encode($lf->headline) ?></p>

                            <div class="lf-card-fields">
                                <?php foreach (array_slice($enabledFields, 0, 6) as $fLbl): ?>
                                    <span><?= Html::encode($fLbl) ?></span>
                                <?php endforeach; ?>
                                <?php if (count($enabledFields) > 6): ?>
                                    <span class="is-more">+<?= count($enabledFields) - 6 ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="landing-card-url">
                                <code><?= Html::encode($formPath) ?></code>
                                <button type="button" class="landing-copy-btn" data-sites-copy="<?= Html::encode($formUrl) ?>">
                                    <i class="fa fa-copy"></i> <span>Link</span>
                                </button>
                                <button type="button" class="landing-copy-btn" data-sites-copy="<?= Html::encode($embedCode) ?>" title="Copiar código iframe para incorporar em qualquer página">
                                    <i class="fa fa-code"></i> <span>Embed</span>
                                </button>
                            </div>

                            <div class="landing-card-metrics">
                                <span class="lf-metric-leads"><i class="fa fa-user-plus"></i> <strong><?= (int)$lf->submissions_count ?></strong> lead(s) → CRM</span>
                                <span><i class="fa fa-eye"></i> <?= (int)$lf->views ?> visitas</span>
                                <?php if (!empty($lf->crm_tags)): ?>
                                    <span><i class="fa fa-tag"></i> <?= Html::encode(mb_strimwidth($lf->crm_tags, 0, 26, '…')) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="landing-card-actions">
                                <a class="landing-action landing-action--primary"
                                   href="<?= Html::encode($formPath) ?>"
                                   target="_blank" rel="noopener" data-pjax-prevent>
                                    <i class="fa fa-external-link"></i> Abrir
                                </a>
                                <a class="landing-action"
                                   href="<?= Url::to(['/crm/default/index', 'source' => $lf->crm_source]) ?>"
                                   title="Ver leads no CRM">
                                    <i class="fa fa-address-book-o"></i> CRM
                                </a>
                                <a class="landing-action"
                                   href="<?= Url::to(['/linkhub/default/qrcode', 'url' => $formUrl, 'label' => $lf->title]) ?>"
                                   title="Gerar QR Code do formulário">
                                    <i class="fa fa-qrcode"></i>
                                </a>
                                <?php if ($canEditLf): ?>
                                    <a class="landing-action"
                                       href="<?= Url::to(['/sites/default/form-update', 'id' => $lf->id]) ?>"
                                       title="Editar formulário">
                                        <i class="fa fa-pencil"></i> Editar
                                    </a>
                                    <form method="post"
                                          action="<?= Url::to(['/sites/default/form-delete', 'id' => $lf->id]) ?>"
                                          class="tasks-inline-form">
                                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                        <button type="submit"
                                                class="landing-action landing-action--danger cs-del-icon-btn"
                                                data-modern-confirm="Excluir o formulário &quot;<?= Html::encode($lf->title) ?>&quot;?"
                                                title="Excluir formulário">
                                            <i class="fa fa-trash-o"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- SECTION 1: LANDING PAGES -->
    <?php if ($tab === 'all' || $tab === 'landing'): ?>
        <section class="sites-section">
            <div class="sites-section-head">
                <div>
                    <h2><i class="fa fa-rocket"></i> Landing Pages de Venda</h2>
                    <p>Páginas públicas com imagens, cards de oferta e links diretos de pagamento.</p>
                </div>
                <div class="sites-section-actions">
                    <?php if ($tab === 'all'): ?>
                        <a class="sites-see-all" href="<?= Url::to(['/sites/default/index', 'tab' => 'landing']) ?>">Ver aba completa</a>
                    <?php endif; ?>
                    <a class="btn btn-primary btn-sm" href="<?= Url::to(['/landing/default/create']) ?>">
                        <i class="fa fa-plus"></i> Criar Landing Page
                    </a>
                </div>
            </div>

            <?php if (empty($landingPages)): ?>
                <div class="sites-empty-row">
                    <span>Nenhuma landing page encontrada.</span>
                    <a href="<?= Url::to(['/landing/default/create']) ?>">+ Criar primeira página de vendas</a>
                </div>
            <?php else: ?>
                <div class="landing-grid">
                    <?php foreach ($landingPages as $page): ?>
                        <?php
                        $publicUrl = $page->getPublicUrl(true);
                        $publicPath = $page->getPublicUrl(false);
                        $previewImg = $page->getPreviewImage();
                        $tplLabel = $landingTemplates[$page->template]['label'] ?? 'Estúdio Tutu';
                        ?>
                        <article class="landing-card">
                            <div class="landing-card-thumb landing-card-thumb--<?= Html::encode($page->template) ?>">
                                <?php if ($previewImg !== ''): ?>
                                    <img src="<?= Html::encode($previewImg) ?>" alt="<?= Html::encode($page->title) ?>">
                                <?php else: ?>
                                    <div class="landing-card-thumb-mock">
                                        <span class="landing-mock-pill"><?= Html::encode($page->highlight_badge ?: $tplLabel) ?></span>
                                        <strong><?= Html::encode($page->headline) ?></strong>
                                        <?php if ($page->price_label): ?>
                                            <span class="landing-mock-price"><?= Html::encode($page->price_label) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <span class="landing-status-badge <?= $page->isPublished() ? 'is-published' : 'is-draft' ?>">
                                    <?= $page->isPublished() ? 'Publicada' : 'Rascunho' ?>
                                </span>
                            </div>

                            <div class="landing-card-body">
                                <div class="landing-card-top">
                                    <span class="landing-card-template"><?= Html::encode($tplLabel) ?></span>
                                    <?php if ($page->price_label): ?>
                                        <span class="landing-card-price"><?= Html::encode($page->price_label) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="landing-card-title"><?= Html::encode($page->title) ?></h3>
                                <p class="landing-card-headline"><?= Html::encode($page->headline) ?></p>

                                <div class="landing-card-url">
                                    <code><?= Html::encode($publicPath) ?></code>
                                    <button type="button" class="landing-copy-btn" data-sites-copy="<?= Html::encode($publicUrl) ?>">
                                        <i class="fa fa-copy"></i> <span>Copiar</span>
                                    </button>
                                </div>

                                <div class="landing-card-metrics">
                                    <span><i class="fa fa-eye"></i> <?= (int)$page->views ?> visitas</span>
                                    <span><i class="fa fa-mouse-pointer"></i> <?= (int)$page->clicks ?> cliques</span>
                                </div>
                            </div>

                            <div class="landing-card-actions">
                                <a class="landing-action landing-action--primary"
                                   href="<?= Html::encode($publicPath) ?>"
                                   target="_blank"
                                   rel="noopener"
                                   data-pjax-prevent>
                                    <i class="fa fa-external-link"></i> Abrir
                                </a>
                                <a class="landing-action" href="<?= Url::to(['/linkhub/default/qrcode', 'url' => $publicUrl, 'label' => $page->title]) ?>" title="Gerar QR Code">
                                    <i class="fa fa-qrcode"></i>
                                </a>
                                <a class="landing-action" href="<?= Url::to(['/landing/default/update', 'id' => $page->id]) ?>" title="Editar">
                                    <i class="fa fa-pencil"></i> Editar
                                </a>
                                <a class="landing-action landing-action--danger"
                                   href="<?= Url::to(['/landing/default/delete', 'id' => $page->id]) ?>"
                                   data-method="POST"
                                   data-confirm="Excluir esta landing page?"
                                   title="Excluir">
                                    <i class="fa fa-trash-o"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- SECTION 2: AGREGADOR DE LINKS & QR CODE -->
    <?php if ($tab === 'all' || $tab === 'links'): ?>
        <section class="sites-section">
            <div class="sites-section-head">
                <div>
                    <h2><i class="fa fa-link"></i> Agregador de Links &amp; QR Code</h2>
                    <p>Centrais de links oficiais da empresa (link na bio) com QR Code pronto em SVG e PNG.</p>
                </div>
                <div class="sites-section-actions">
                    <a class="sites-see-all" href="<?= Url::to(['/sites/default/index', 'tab' => 'qrcode']) ?>">
                        <i class="fa fa-qrcode"></i> Estúdio QR
                    </a>
                    <a class="btn btn-primary btn-sm" href="<?= Url::to(['/linkhub/default/create']) ?>">
                        <i class="fa fa-plus"></i> Criar Agregador
                    </a>
                </div>
            </div>

            <?php if (empty($linkHubs)): ?>
                <div class="sites-empty-row">
                    <span>Nenhum agregador de links encontrado.</span>
                    <a href="<?= Url::to(['/linkhub/default/create']) ?>">+ Criar primeiro agregador</a>
                </div>
            <?php else: ?>
                <div class="linkhub-grid">
                    <?php foreach ($linkHubs as $hub): ?>
                        <?php
                        $publicUrl = $hub->getPublicUrl(true);
                        $publicPath = $hub->getPublicUrl(false);
                        $links = $hub->getLinks();
                        $themeLabel = $hubThemes[$hub->theme]['label'] ?? 'Claro Editorial';
                        $qrPreviewUrl = $hub->getQrUrl('svg', '05001a', 'ffffff', false);
                        $qrPngDownload = $hub->getQrUrl('png', '05001a', 'ffffff', true);
                        $qrStudioUrl = Url::to(['/linkhub/default/qrcode', 'url' => $publicUrl, 'label' => $hub->title]);
                        ?>
                        <article class="linkhub-card">
                            <div class="linkhub-card-head">
                                <div class="linkhub-card-identity">
                                    <div class="linkhub-avatar">
                                        <?php if ($hub->avatar_url): ?>
                                            <img src="<?= Html::encode($hub->avatar_url) ?>" alt="<?= Html::encode($hub->title) ?>">
                                        <?php else: ?>
                                            <span><?= Html::encode(mb_strtoupper(mb_substr($hub->title, 0, 1))) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="linkhub-card-titles">
                                        <span class="landing-card-template"><?= Html::encode($themeLabel) ?></span>
                                        <h3><?= Html::encode($hub->title) ?></h3>
                                        <?php if ($hub->handle): ?>
                                            <span class="linkhub-handle"><?= Html::encode($hub->handle) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="linkhub-card-qrbox">
                                    <img src="<?= Html::encode($qrPreviewUrl) ?>" alt="QR Code <?= Html::encode($hub->title) ?>" loading="lazy">
                                    <span class="linkhub-status-pill <?= $hub->isPublished() ? 'is-published' : 'is-draft' ?>">
                                        <?= $hub->isPublished() ? 'Ativo' : 'Rascunho' ?>
                                    </span>
                                </div>
                            </div>

                            <div class="landing-card-url">
                                <code><?= Html::encode($publicPath) ?></code>
                                <button type="button" class="landing-copy-btn" data-sites-copy="<?= Html::encode($publicUrl) ?>">
                                    <i class="fa fa-copy"></i> <span>Copiar</span>
                                </button>
                            </div>

                            <div class="landing-card-metrics">
                                <span><i class="fa fa-link"></i> <?= count($links) ?> links</span>
                                <span><i class="fa fa-eye"></i> <?= (int)$hub->views ?> visitas</span>
                                <span><i class="fa fa-mouse-pointer"></i> <?= (int)$hub->total_clicks ?> cliques</span>
                            </div>

                            <div class="landing-card-actions">
                                <a class="landing-action landing-action--primary"
                                   href="<?= Html::encode($publicPath) ?>"
                                   target="_blank"
                                   rel="noopener"
                                   data-pjax-prevent>
                                    <i class="fa fa-external-link"></i> Abrir
                                </a>
                                <a class="landing-action" href="<?= Html::encode($qrStudioUrl) ?>" title="Personalizar QR Code">
                                    <i class="fa fa-qrcode"></i> QR
                                </a>
                                <a class="landing-action" href="<?= Html::encode($qrPngDownload) ?>" data-pjax-prevent title="Baixar PNG">
                                    <i class="fa fa-download"></i>
                                </a>
                                <a class="landing-action" href="<?= Url::to(['/linkhub/default/update', 'id' => $hub->id]) ?>" title="Editar">
                                    <i class="fa fa-pencil"></i> Editar
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- SECTION 3: BLOG -->
    <?php if ($tab === 'all' || $tab === 'blog'): ?>
        <section class="sites-section">
            <div class="sites-section-head">
                <div>
                    <h2><i class="fa fa-newspaper-o"></i> Blog — Notícias, Tutoriais e Vídeos</h2>
                    <p>Conteúdos editoriais, comunicados e guias publicados pela equipe.</p>
                </div>
                <div class="sites-section-actions">
                    <?php if ($tab === 'blog' && !empty($blogTypes)): ?>
                        <div class="sites-subfilters">
                            <a class="dt-pill<?= $blogType === null ? ' is-active' : '' ?>"
                               href="<?= Url::to(['/sites/default/index', 'tab' => 'blog', 'q' => $q]) ?>">Todos</a>
                            <?php foreach ($blogTypes as $btKey => $btLabel): ?>
                                <a class="dt-pill<?= $blogType === $btKey ? ' is-active' : '' ?>"
                                   href="<?= Url::to(['/sites/default/index', 'tab' => 'blog', 'blogType' => $btKey, 'q' => $q]) ?>">
                                    <?= Html::encode($btLabel) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <a class="btn btn-default btn-sm" href="<?= Url::to(['/blog/default/index']) ?>" target="_blank" rel="noopener">
                        <i class="fa fa-external-link"></i> Ver Blog
                    </a>
                    <form method="post" action="<?= Url::to(['/sites/default/blog-set-home']) ?>" class="tasks-inline-form">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                        <?php if ($blogIsHome): ?>
                            <?= Html::hiddenInput('unset', '1') ?>
                            <button type="submit" class="btn btn-success btn-sm" title="Clique para remover o Blog como página principal">
                                <i class="fa fa-home"></i> Blog é Home
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-default btn-sm" title="Definir o Blog como página principal do sistema">
                                <i class="fa fa-home"></i> Definir como Home
                            </button>
                        <?php endif; ?>
                    </form>
                    <a class="btn btn-primary btn-sm" href="<?= Url::to(['/blog/default/create']) ?>">
                        <i class="fa fa-plus"></i> Novo Post
                    </a>
                </div>
            </div>

            <?php if (empty($blogPosts)): ?>
                <div class="sites-empty-row">
                    <span>Nenhuma publicação encontrada no blog.</span>
                    <a href="<?= Url::to(['/blog/default/create']) ?>">+ Publicar primeiro conteúdo</a>
                </div>
            <?php else: ?>
                <div class="sites-blog-grid">
                    <?php foreach ($blogPosts as $post): ?>
                        <?php
                        $coverUrl = $post->getCardImageUrl();
                        $postUrl = Url::to(['/blog/default/view', 'id' => $post->id]);
                        ?>
                        <article class="sites-blog-card">
                            <a class="sites-blog-media" href="<?= Html::encode($postUrl) ?>">
                                <?php if ($coverUrl): ?>
                                    <img src="<?= Html::encode($coverUrl) ?>" alt="<?= Html::encode($post->title) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="sites-blog-placeholder">
                                        <i class="fa <?= Html::encode($post->getTypeIcon()) ?>"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="sites-blog-type">
                                    <i class="fa <?= Html::encode($post->getTypeIcon()) ?>"></i>
                                    <?= Html::encode($post->getTypeLabel()) ?>
                                </span>
                            </a>

                            <div class="sites-blog-body">
                                <a class="sites-blog-title" href="<?= Html::encode($postUrl) ?>">
                                    <?= Html::encode($post->title) ?>
                                </a>
                                <p class="sites-blog-excerpt"><?= Html::encode($post->getExcerpt(120)) ?></p>

                                <div class="sites-blog-meta">
                                    <span><?= Html::encode($post->getAuthorName()) ?></span>
                                    <span>·</span>
                                    <span><i class="fa fa-eye"></i> <?= (int)$post->views ?></span>
                                    <?php if ($post->isPrivate()): ?>
                                        <span>· <i class="fa fa-lock"></i> Privado</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="landing-card-actions">
                                <a class="landing-action landing-action--primary" href="<?= Html::encode($postUrl) ?>">
                                    <i class="fa fa-book"></i> Ler post
                                </a>
                                <?php if ($post->isOwnedBy()): ?>
                                    <a class="landing-action" href="<?= Url::to(['/blog/default/update', 'id' => $post->id]) ?>" title="Editar post">
                                        <i class="fa fa-pencil"></i> Editar
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- SECTION 4: EMBEDDED QR CODE STUDIO -->
    <?php if ($tab === 'qrcode'): ?>
        <section class="sites-section">
            <div class="qr-studio-grid" id="qr-studio" data-render-base="<?= Html::encode($qrRenderBase) ?>">
                <div class="landing-section-card qr-studio-controls">
                    <div class="landing-section-head">
                        <span class="landing-step-num"><i class="fa fa-qrcode"></i></span>
                        <div>
                            <h2>Gerador de QR Code</h2>
                            <p>Escolha qualquer Site da Empresa, Landing Page, Agregador ou URL livre.</p>
                        </div>
                    </div>

                    <div class="landing-field">
                        <label for="qr-preset-select">Selecionar site / link cadastrado</label>
                        <select id="qr-preset-select">
                            <option value="">— Escolha um item —</option>
                            <?php if (!empty($companySites)): ?>
                                <optgroup label="Sites da Empresa">
                                    <?php foreach ($companySites as $cs): ?>
                                        <option value="<?= Html::encode($cs->getPublicUrl(true)) ?>" data-label="<?= Html::encode($cs->title) ?>">
                                            <?= Html::encode($cs->title) ?> (/site/<?= Html::encode($cs->slug) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($linkHubs)): ?>
                                <optgroup label="Agregadores de Links">
                                    <?php foreach ($linkHubs as $h): ?>
                                        <option value="<?= Html::encode($h->getPublicUrl(true)) ?>" data-label="<?= Html::encode($h->title) ?>">
                                            <?= Html::encode($h->title) ?> (/l/<?= Html::encode($h->slug) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($landingPages)): ?>
                                <optgroup label="Landing Pages">
                                    <?php foreach ($landingPages as $lp): ?>
                                        <option value="<?= Html::encode($lp->getPublicUrl(true)) ?>" data-label="<?= Html::encode($lp->title) ?>">
                                            <?= Html::encode($lp->title) ?> (/p/<?= Html::encode($lp->slug) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="landing-field">
                        <label for="qr-url-input">URL de destino *</label>
                        <input id="qr-url-input" type="url" value="<?= Html::encode($initialQrUrl) ?>" placeholder="https://...">
                    </div>

                    <div class="landing-field">
                        <label for="qr-caption-input">Legenda opcional (SVG)</label>
                        <input id="qr-caption-input" type="text" value="<?= Html::encode($initialQrLabel) ?>">
                    </div>

                    <div class="landing-field">
                        <label>Paleta rápida</label>
                        <div class="qr-presets">
                            <button type="button" class="qr-preset-btn is-active" data-fg="#05001a" data-bg="#ffffff">
                                <span class="qr-swatch" style="background:#05001a"></span> Azul Tutu
                            </button>
                            <button type="button" class="qr-preset-btn" data-fg="#3d5aff" data-bg="#fffaf5">
                                <span class="qr-swatch" style="background:#3d5aff"></span> Taxa Zero
                            </button>
                            <button type="button" class="qr-preset-btn" data-fg="#05001a" data-bg="#d0ff00">
                                <span class="qr-swatch" style="background:#d0ff00"></span> Verdinho
                            </button>
                            <button type="button" class="qr-preset-btn" data-fg="#3248c7" data-bg="#ffffff">
                                <span class="qr-swatch" style="background:#3248c7"></span> Zero Dívidas
                            </button>
                        </div>
                    </div>

                    <div class="landing-field-row">
                        <div class="landing-field">
                            <label for="qr-fg-input">Cor do código</label>
                            <input id="qr-fg-input" type="color" value="#05001a" class="qr-color-input">
                        </div>
                        <div class="landing-field">
                            <label for="qr-bg-input">Cor do fundo</label>
                            <input id="qr-bg-input" type="color" value="#ffffff" class="qr-color-input">
                        </div>
                    </div>
                </div>

                <div class="landing-section-card qr-studio-output">
                    <div class="qr-preview-frame">
                        <img id="qr-preview-img" src="" alt="Pré-visualização QR Code">
                    </div>
                    <div class="qr-preview-meta"><code id="qr-target-display"></code></div>
                    <div class="qr-download-actions">
                        <a id="qr-dl-png" class="btn btn-primary" href="#" data-pjax-prevent>
                            <i class="fa fa-download"></i> Baixar PNG
                        </a>
                        <a id="qr-dl-svg" class="btn btn-default" href="#" data-pjax-prevent>
                            <i class="fa fa-file-code-o"></i> Baixar SVG
                        </a>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    if (!window.__sitesCopyBound) {
        window.__sitesCopyBound = true;
        document.addEventListener('click', function (evt) {
            var btn = evt.target.closest('[data-sites-copy]');
            if (!btn) return;
            evt.preventDefault();
            var url = btn.getAttribute('data-sites-copy') || '';
            if (!url) return;
            var span = btn.querySelector('span');
            var done = function () {
                if (span) {
                    var prev = span.textContent;
                    span.textContent = 'Copiado!';
                    setTimeout(function () { span.textContent = prev; }, 1600);
                }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done).catch(done);
            } else {
                var ta = document.createElement('textarea');
                ta.value = url;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
                done();
            }
        });
    }

    var root = document.getElementById('qr-studio');
    if (root && !root.dataset.qrInit) {
        root.dataset.qrInit = '1';
        var base = root.getAttribute('data-render-base');
        var presetSel = document.getElementById('qr-preset-select');
        var urlInp = document.getElementById('qr-url-input');
        var capInp = document.getElementById('qr-caption-input');
        var fgInp = document.getElementById('qr-fg-input');
        var bgInp = document.getElementById('qr-bg-input');
        var img = document.getElementById('qr-preview-img');
        var disp = document.getElementById('qr-target-display');
        var dlPng = document.getElementById('qr-dl-png');
        var dlSvg = document.getElementById('qr-dl-svg');

        function buildUrl(format, download) {
            var params = new URLSearchParams({
                url: (urlInp.value || '').trim(),
                format: format,
                fg: (fgInp.value || '#05001a').replace('#', ''),
                bg: (bgInp.value || '#ffffff').replace('#', ''),
                caption: (capInp.value || '').trim(),
                size: format === 'png' ? '1024' : '480',
                download: download ? '1' : '0'
            });
            return base + '?' + params.toString();
        }

        function updateQr() {
            var t = (urlInp.value || '').trim();
            disp.textContent = t || 'Informe uma URL válida';
            if (!t) return;
            img.src = buildUrl('svg', false);
            dlPng.href = buildUrl('png', true);
            dlSvg.href = buildUrl('svg', true);
        }

        if (presetSel) {
            presetSel.addEventListener('change', function () {
                if (!presetSel.value) return;
                urlInp.value = presetSel.value;
                var opt = presetSel.options[presetSel.selectedIndex];
                if (opt && opt.getAttribute('data-label')) capInp.value = opt.getAttribute('data-label');
                updateQr();
            });
        }

        root.addEventListener('click', function (evt) {
            var btn = evt.target.closest('.qr-preset-btn');
            if (!btn) return;
            root.querySelectorAll('.qr-preset-btn').forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            fgInp.value = btn.getAttribute('data-fg');
            bgInp.value = btn.getAttribute('data-bg');
            updateQr();
        });

        [urlInp, capInp, fgInp, bgInp].forEach(function (el) {
            el.addEventListener('input', updateQr);
            el.addEventListener('change', updateQr);
        });
        updateQr();
    }
})();
JS);
?>
