<?php

use humhub\helpers\Html;
use humhub\modules\linkhub\models\LinkHub;
use humhub\modules\linkhub\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $hubs LinkHub[] */
/* @var $filter string */
/* @var $totalCount int */
/* @var $publishedCount int */
/* @var $draftCount int */
/* @var $totalLinks int */
/* @var $totalViews int */
/* @var $totalClicks int */
/* @var $created bool */
/* @var $updated bool */
/* @var $deleted bool */

$themes = Module::getThemes();
?>
<div class="linkhub-page">
    <header class="linkhub-hero">
        <div class="linkhub-hero-copy">
            <span class="linkhub-eyebrow"><i class="fa fa-qrcode"></i> Central da Empresa</span>
            <h1>Agregador de Links &amp; QR Code</h1>
            <p>Reúna todos os links oficiais da empresa em uma página única (link na bio) e gere QR Codes prontos para impressão e divulgação.</p>
        </div>

        <div class="linkhub-hero-actions">
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/linkhub/default/qrcode']) ?>">
                <i class="fa fa-qrcode"></i> Gerador de QR Code
            </a>
            <a class="btn btn-primary linkhub-hero-cta" href="<?= Url::to(['/linkhub/default/create']) ?>">
                <i class="fa fa-plus"></i> Novo Agregador
            </a>
        </div>
    </header>

    <?php if (!empty($created)): ?>
        <div class="landing-alert landing-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Agregador de links criado! O link público e o QR Code já estão prontos.
        </div>
    <?php endif; ?>
    <?php if (!empty($updated)): ?>
        <div class="landing-alert landing-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Alterações salvas com sucesso.
        </div>
    <?php endif; ?>
    <?php if (!empty($deleted)): ?>
        <div class="landing-alert landing-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Agregador excluído.
        </div>
    <?php endif; ?>

    <section class="landing-stats">
        <div class="landing-stat">
            <span class="landing-stat-icon"><i class="fa fa-sitemap"></i></span>
            <div>
                <strong><?= (int)$totalCount ?></strong>
                <span>Páginas de links</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon landing-stat-icon--lime"><i class="fa fa-link"></i></span>
            <div>
                <strong><?= (int)$totalLinks ?></strong>
                <span>Links ativos</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon"><i class="fa fa-eye"></i></span>
            <div>
                <strong><?= (int)$totalViews ?></strong>
                <span>Visualizações</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon landing-stat-icon--dark"><i class="fa fa-mouse-pointer"></i></span>
            <div>
                <strong><?= (int)$totalClicks ?></strong>
                <span>Cliques nos links</span>
            </div>
        </div>
    </section>

    <div class="landing-toolbar">
        <nav class="landing-filters" aria-label="Filtrar agregadores">
            <a class="landing-filter<?= $filter === 'all' ? ' is-active' : '' ?>" href="<?= Url::to(['/linkhub/default/index', 'filter' => 'all']) ?>">
                Todos <span class="landing-filter-count"><?= (int)$totalCount ?></span>
            </a>
            <a class="landing-filter<?= $filter === 'published' ? ' is-active' : '' ?>" href="<?= Url::to(['/linkhub/default/index', 'filter' => 'published']) ?>">
                Publicados <span class="landing-filter-count"><?= (int)$publishedCount ?></span>
            </a>
            <a class="landing-filter<?= $filter === 'draft' ? ' is-active' : '' ?>" href="<?= Url::to(['/linkhub/default/index', 'filter' => 'draft']) ?>">
                Rascunhos <span class="landing-filter-count"><?= (int)$draftCount ?></span>
            </a>
        </nav>
    </div>

    <?php if (empty($hubs)): ?>
        <div class="landing-empty">
            <div class="landing-empty-icon"><i class="fa fa-qrcode"></i></div>
            <h2>Crie o agregador de links da sua empresa</h2>
            <p>Organize site, WhatsApp, redes sociais, páginas de venda e gere QR Codes em PNG ou SVG com um clique.</p>
            <a class="btn btn-primary" href="<?= Url::to(['/linkhub/default/create']) ?>">
                <i class="fa fa-plus"></i> Criar Agregador de Links
            </a>
        </div>
    <?php else: ?>
        <section class="linkhub-grid">
            <?php foreach ($hubs as $hub): ?>
                <?php
                $publicUrl = $hub->getPublicUrl(true);
                $publicPath = $hub->getPublicUrl(false);
                $links = $hub->getLinks();
                $themeLabel = $themes[$hub->theme]['label'] ?? 'Claro Editorial';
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
                                <h2><?= Html::encode($hub->title) ?></h2>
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

                    <?php if ($hub->bio): ?>
                        <p class="linkhub-card-bio"><?= Html::encode($hub->bio) ?></p>
                    <?php endif; ?>

                    <div class="landing-card-url">
                        <code><?= Html::encode($publicPath) ?></code>
                        <button type="button"
                                class="landing-copy-btn"
                                data-lh-copy="<?= Html::encode($publicUrl) ?>"
                                title="Copiar link público">
                            <i class="fa fa-copy"></i> <span>Copiar</span>
                        </button>
                    </div>

                    <?php if (!empty($links)): ?>
                        <ul class="linkhub-mini-links">
                            <?php foreach (array_slice($links, 0, 3) as $lnk): ?>
                                <li>
                                    <span class="linkhub-mini-link-label">
                                        <i class="fa <?= Html::encode($lnk['icon']) ?>"></i>
                                        <?= Html::encode($lnk['label']) ?>
                                    </span>
                                    <a class="linkhub-mini-qr"
                                       href="<?= Url::to(['/linkhub/default/qrcode', 'url' => $lnk['url'], 'label' => $lnk['label']]) ?>"
                                       title="Gerar QR Code deste link">
                                        <i class="fa fa-qrcode"></i>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                            <?php if (count($links) > 3): ?>
                                <li class="linkhub-mini-more">+ <?= count($links) - 3 ?> link(s) cadastrados</li>
                            <?php endif; ?>
                        </ul>
                    <?php endif; ?>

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
                        <a class="landing-action" href="<?= Html::encode($qrStudioUrl) ?>" title="Personalizar e baixar QR Code">
                            <i class="fa fa-qrcode"></i> QR
                        </a>
                        <a class="landing-action"
                           href="<?= Html::encode($qrPngDownload) ?>"
                           data-pjax-prevent
                           title="Baixar QR Code em PNG">
                            <i class="fa fa-download"></i>
                        </a>
                        <a class="landing-action" href="<?= Url::to(['/linkhub/default/update', 'id' => $hub->id]) ?>" title="Editar">
                            <i class="fa fa-pencil"></i>
                        </a>
                        <a class="landing-action"
                           href="<?= Url::to(['/linkhub/default/duplicate', 'id' => $hub->id]) ?>"
                           data-method="POST"
                           title="Duplicar">
                            <i class="fa fa-clone"></i>
                        </a>
                        <a class="landing-action landing-action--danger"
                           href="<?= Url::to(['/linkhub/default/delete', 'id' => $hub->id]) ?>"
                           data-method="POST"
                           data-confirm="Tem certeza que deseja excluir este agregador de links?"
                           title="Excluir">
                            <i class="fa fa-trash-o"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    if (window.__linkhubIndexBound) return;
    window.__linkhubIndexBound = true;
    document.addEventListener('click', function (evt) {
        var btn = evt.target.closest('[data-lh-copy]');
        if (!btn) return;
        evt.preventDefault();
        var url = btn.getAttribute('data-lh-copy') || '';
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
})();
JS);
?>
