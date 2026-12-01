<?php

use humhub\helpers\Html;
use humhub\modules\landing\models\LandingPage;
use humhub\modules\landing\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $pages LandingPage[] */
/* @var $filter string */
/* @var $totalCount int */
/* @var $publishedCount int */
/* @var $draftCount int */
/* @var $totalViews int */
/* @var $totalClicks int */
/* @var $created bool */
/* @var $updated bool */
/* @var $deleted bool */

$templates = Module::getTemplates();
?>
<div class="landing-page">
    <header class="landing-hero">
        <div class="landing-hero-copy">
            <span class="landing-eyebrow"><i class="fa fa-rocket"></i> Páginas de Venda</span>
            <h1>Landing Pages</h1>
            <p>Crie páginas de venda simples e prontas para converter com imagens, cards de oferta, botões e links diretos de pagamento.</p>
        </div>

        <div class="landing-hero-actions">
            <a class="btn btn-primary landing-hero-cta" href="<?= Url::to(['/landing/default/create']) ?>">
                <i class="fa fa-plus"></i> Nova Landing Page
            </a>
        </div>
    </header>

    <?php if (!empty($created)): ?>
        <div class="landing-alert landing-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Landing page criada com sucesso! Já pode compartilhar o link público.
        </div>
    <?php endif; ?>
    <?php if (!empty($updated)): ?>
        <div class="landing-alert landing-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Alterações salvas com sucesso.
        </div>
    <?php endif; ?>
    <?php if (!empty($deleted)): ?>
        <div class="landing-alert landing-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Landing page excluída.
        </div>
    <?php endif; ?>

    <section class="landing-stats">
        <div class="landing-stat">
            <span class="landing-stat-icon"><i class="fa fa-file-text-o"></i></span>
            <div>
                <strong><?= (int)$totalCount ?></strong>
                <span>Páginas criadas</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon landing-stat-icon--lime"><i class="fa fa-globe"></i></span>
            <div>
                <strong><?= (int)$publishedCount ?></strong>
                <span>Publicadas</span>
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
            <span class="landing-stat-icon landing-stat-icon--dark"><i class="fa fa-credit-card"></i></span>
            <div>
                <strong><?= (int)$totalClicks ?></strong>
                <span>Cliques em pagamento</span>
            </div>
        </div>
    </section>

    <div class="landing-toolbar">
        <nav class="landing-filters" aria-label="Filtrar landing pages">
            <a class="landing-filter<?= $filter === 'all' ? ' is-active' : '' ?>" href="<?= Url::to(['/landing/default/index', 'filter' => 'all']) ?>">
                Todas <span class="landing-filter-count"><?= (int)$totalCount ?></span>
            </a>
            <a class="landing-filter<?= $filter === 'published' ? ' is-active' : '' ?>" href="<?= Url::to(['/landing/default/index', 'filter' => 'published']) ?>">
                Publicadas <span class="landing-filter-count"><?= (int)$publishedCount ?></span>
            </a>
            <a class="landing-filter<?= $filter === 'draft' ? ' is-active' : '' ?>" href="<?= Url::to(['/landing/default/index', 'filter' => 'draft']) ?>">
                Rascunhos <span class="landing-filter-count"><?= (int)$draftCount ?></span>
            </a>
        </nav>
    </div>

    <?php if (empty($pages)): ?>
        <div class="landing-empty">
            <div class="landing-empty-icon"><i class="fa fa-rocket"></i></div>
            <h2>Crie sua primeira página de vendas</h2>
            <p>Escolha um modelo visual, adicione imagens, botões e seu link de checkout (Pix, Stripe, Mercado Pago, Hotmart, Kiwify ou WhatsApp).</p>
            <a class="btn btn-primary" href="<?= Url::to(['/landing/default/create']) ?>">
                <i class="fa fa-plus"></i> Criar Landing Page
            </a>
        </div>
    <?php else: ?>
        <section class="landing-grid">
            <?php foreach ($pages as $page): ?>
                <?php
                $publicUrl = $page->getPublicUrl(true);
                $publicPath = $page->getPublicUrl(false);
                $previewImg = $page->getPreviewImage();
                $tplLabel = $templates[$page->template]['label'] ?? 'Estúdio Tutu';
                $cardsCount = count($page->getCards());
                $buttonsCount = count($page->getButtons()) + ($page->primary_cta_url ? 1 : 0);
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
                            <i class="fa <?= $page->isPublished() ? 'fa-check-circle' : 'fa-pencil' ?>"></i>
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

                        <h2 class="landing-card-title"><?= Html::encode($page->title) ?></h2>
                        <p class="landing-card-headline"><?= Html::encode($page->headline) ?></p>

                        <div class="landing-card-url">
                            <code><?= Html::encode($publicPath) ?></code>
                            <button type="button"
                                    class="landing-copy-btn"
                                    data-copy-url="<?= Html::encode($publicUrl) ?>"
                                    title="Copiar link público">
                                <i class="fa fa-copy"></i> <span>Copiar</span>
                            </button>
                        </div>

                        <div class="landing-card-metrics">
                            <span><i class="fa fa-eye"></i> <?= (int)$page->views ?> visitas</span>
                            <span><i class="fa fa-mouse-pointer"></i> <?= (int)$page->clicks ?> cliques</span>
                            <span><i class="fa fa-th-large"></i> <?= $cardsCount ?> ofertas</span>
                            <span><i class="fa fa-link"></i> <?= $buttonsCount ?> links</span>
                        </div>
                    </div>

                    <div class="landing-card-actions">
                        <a class="landing-action landing-action--primary"
                           href="<?= Html::encode($publicPath) ?>"
                           target="_blank"
                           rel="noopener"
                           data-pjax-prevent>
                            <i class="fa fa-external-link"></i> Abrir página
                        </a>
                        <a class="landing-action" href="<?= Url::to(['/landing/default/update', 'id' => $page->id]) ?>">
                            <i class="fa fa-pencil"></i> Editar
                        </a>
                        <a class="landing-action"
                           href="<?= Url::to(['/landing/default/duplicate', 'id' => $page->id]) ?>"
                           data-method="POST"
                           title="Duplicar página">
                            <i class="fa fa-clone"></i>
                        </a>
                        <a class="landing-action"
                           href="<?= Url::to(['/landing/default/toggle-publish', 'id' => $page->id]) ?>"
                           data-method="POST"
                           title="<?= $page->isPublished() ? 'Mover para rascunho' : 'Publicar página' ?>">
                            <i class="fa <?= $page->isPublished() ? 'fa-eye-slash' : 'fa-globe' ?>"></i>
                        </a>
                        <a class="landing-action landing-action--danger"
                           href="<?= Url::to(['/landing/default/delete', 'id' => $page->id]) ?>"
                           data-method="POST"
                           data-confirm="Tem certeza que deseja excluir esta landing page?"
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
    if (window.__landingIndexBound) return;
    window.__landingIndexBound = true;
    document.addEventListener('click', function (evt) {
        var btn = evt.target.closest('.landing-copy-btn');
        if (!btn) return;
        evt.preventDefault();
        var url = btn.getAttribute('data-copy-url') || '';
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
