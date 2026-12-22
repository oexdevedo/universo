<?php

use humhub\helpers\Html;
use humhub\modules\linkhub\models\LinkHub;
use humhub\modules\linkhub\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $hub LinkHub */
/* @var $canEdit bool */

$links = $hub->getLinks();
$socials = $hub->getSocials();
$socialsMeta = Module::getSocialNetworks();
$clickUrl = Url::to(['/linkhub/default/click', 'slug' => $hub->slug]);
$qrSvgUrl = $hub->getQrUrl('svg', '05001a', 'ffffff', false);
$qrPngUrl = $hub->getQrUrl('png', '05001a', 'ffffff', true);
?>

<?php if ($canEdit): ?>
    <div class="lp-owner-bar">
        <div class="lp-owner-bar-inner">
            <span class="lp-owner-status">
                <i class="fa <?= $hub->isPublished() ? 'fa-globe' : 'fa-pencil' ?>"></i>
                <?= $hub->isPublished() ? 'Agregador publicado' : 'Visualizando rascunho' ?>
            </span>
            <div class="lp-owner-actions">
                <a href="<?= Url::to(['/linkhub/default/index']) ?>" data-pjax-prevent>
                    <i class="fa fa-arrow-left"></i> Painel
                </a>
                <a href="<?= Url::to(['/linkhub/default/qrcode', 'url' => $hub->getPublicUrl(true), 'label' => $hub->title]) ?>" data-pjax-prevent>
                    <i class="fa fa-qrcode"></i> Estúdio QR
                </a>
                <a class="is-primary" href="<?= Url::to(['/linkhub/default/update', 'id' => $hub->id]) ?>" data-pjax-prevent>
                    <i class="fa fa-pencil"></i> Editar
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="lh-public-shell lh-bg-<?= Html::encode($hub->theme) ?>">
    <main class="lh-phone lh-phone--public lh-theme-<?= Html::encode($hub->theme) ?>" data-lh-click-url="<?= Html::encode($clickUrl) ?>">
        <div class="lh-top-actions">
            <button type="button" class="lh-share-qr-btn" id="lh-open-qr" title="Mostrar QR Code desta página">
                <i class="fa fa-qrcode"></i> QR Code
            </button>
        </div>

        <header class="lh-profile">
            <div class="lh-avatar">
                <?php if ($hub->avatar_url): ?>
                    <img src="<?= Html::encode($hub->avatar_url) ?>" alt="<?= Html::encode($hub->title) ?>">
                <?php else: ?>
                    <span><?= Html::encode(mb_strtoupper(mb_substr($hub->title, 0, 1))) ?></span>
                <?php endif; ?>
            </div>
            <h1><?= Html::encode($hub->title) ?></h1>
            <?php if ($hub->handle): ?>
                <span class="lh-handle"><?= Html::encode($hub->handle) ?></span>
            <?php endif; ?>
            <?php if ($hub->bio): ?>
                <p class="lh-bio"><?= nl2br(Html::encode($hub->bio)) ?></p>
            <?php endif; ?>
        </header>

        <section class="lh-links" aria-label="Links oficiais">
            <?php foreach ($links as $lnk): ?>
                <a class="lh-link-item<?= $lnk['featured'] ? ' is-featured' : '' ?>"
                   href="<?= Html::encode($lnk['url']) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   data-lh-link-id="<?= Html::encode($lnk['id']) ?>">
                    <span class="lh-link-icon"><i class="fa <?= Html::encode($lnk['icon']) ?>"></i></span>
                    <span class="lh-link-text">
                        <strong><?= Html::encode($lnk['label']) ?></strong>
                        <?php if ($lnk['subtitle'] !== ''): ?>
                            <small><?= Html::encode($lnk['subtitle']) ?></small>
                        <?php endif; ?>
                    </span>
                    <span class="lh-link-arrow"><i class="fa fa-arrow-right"></i></span>
                </a>
            <?php endforeach; ?>
        </section>

        <?php if (!empty($socials)): ?>
            <nav class="lh-socials" aria-label="Redes sociais">
                <?php foreach ($socials as $sKey => $sUrl): ?>
                    <?php $meta = $socialsMeta[$sKey] ?? null; ?>
                    <?php if ($meta): ?>
                        <a class="lh-social-btn"
                           href="<?= Html::encode($sUrl) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           title="<?= Html::encode($meta['label']) ?>"
                           aria-label="<?= Html::encode($meta['label']) ?>">
                            <i class="fa <?= Html::encode($meta['icon']) ?>"></i>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <footer class="lh-footer">
            <?= Html::encode($hub->footer_note ?: ('© ' . date('Y') . ' ' . $hub->title)) ?>
        </footer>
    </main>
</div>

<!-- On-page QR Code Dialog -->
<div class="lh-qr-modal" id="lh-qr-modal" hidden>
    <div class="lh-qr-dialog">
        <button type="button" class="lh-qr-close" id="lh-close-qr" aria-label="Fechar"><i class="fa fa-times"></i></button>
        <h3>QR Code — <?= Html::encode($hub->title) ?></h3>
        <p>Aponte a câmera do celular para acessar todos os links.</p>
        <div class="lh-qr-dialog-img">
            <img src="<?= Html::encode($qrSvgUrl) ?>" alt="QR Code <?= Html::encode($hub->title) ?>">
        </div>
        <a class="lp-btn lp-btn--primary" href="<?= Html::encode($qrPngUrl) ?>">
            <i class="fa fa-download"></i> Baixar PNG
        </a>
    </div>
</div>

<script nonce="<?= Html::nonce() ?>">
(function () {
    var root = document.querySelector('[data-lh-click-url]');
    var clickUrl = root ? root.getAttribute('data-lh-click-url') : '';
    document.addEventListener('click', function (evt) {
        var link = evt.target.closest('a[data-lh-link-id]');
        if (link && clickUrl) {
            var fd = new FormData();
            fd.append('link_id', link.getAttribute('data-lh-link-id') || '');
            try {
                if (navigator.sendBeacon) {
                    navigator.sendBeacon(clickUrl, fd);
                } else {
                    fetch(clickUrl, { method: 'POST', body: fd, keepalive: true });
                }
            } catch (e) {}
        }
    });

    var modal = document.getElementById('lh-qr-modal');
    var openBtn = document.getElementById('lh-open-qr');
    var closeBtn = document.getElementById('lh-close-qr');
    if (openBtn && modal) {
        openBtn.addEventListener('click', function () { modal.hidden = false; });
        closeBtn.addEventListener('click', function () { modal.hidden = true; });
        modal.addEventListener('click', function (evt) {
            if (evt.target === modal) modal.hidden = true;
        });
    }
})();
</script>
