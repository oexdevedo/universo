<?php

use humhub\helpers\Html;
use humhub\modules\gallery\helpers\Url;
use humhub\modules\gallery\models\BaseGallery;
use humhub\modules\gallery\models\Media;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image as UserImage;
use humhub\widgets\bootstrap\Link;

/* @var $this \humhub\components\View */
/* @var $container \humhub\modules\content\components\ContentContainerActiveRecord */
/* @var $heroTitle string */
/* @var $heroSubtitle string */
/* @var $heroCover string */
/* @var $heroMetaLabel string */
/* @var $activeNav string overview|stream|custom */
/* @var $itemsCount int */
/* @var $canWrite bool */
/* @var $isAdmin bool */
/* @var $backUrl string|null */
/* @var $extraActionsHtml string */

$me = Yii::$app->user->identity;
$heroCover = trim((string)($heroCover ?? ''));
$backUrl = $backUrl ?? null;
$extraActionsHtml = $extraActionsHtml ?? '';
$containerName = ($container instanceof Space)
    ? $container->name
    : ($container instanceof User ? $container->displayName : 'Galeria');
$overviewUrl = Url::toGalleryOverview($container);
$createUrl = Url::toCreateCustomGallery($container);
$configUrl = Url::toModuleConfig($container);

// Fetch up to 4 recent members for the hero avatar stack
$stackUsers = [];
if ($container instanceof Space) {
    try {
        foreach ($container->getMembershipUser()->limit(4)->all() as $u) {
            $stackUsers[] = $u;
        }
    } catch (\Throwable $e) {
    }
}
if (empty($stackUsers) && $me !== null) {
    $stackUsers[] = $me;
}
?>

<section class="gal-hero-split">
    <div class="gal-hero-banner<?= $heroCover !== '' ? ' has-cover' : '' ?>"
         <?php if ($heroCover !== ''): ?>style="--gal-hero-bg: url('<?= Html::encode($heroCover) ?>');"<?php endif; ?>>
        <div class="gal-hero-scrim"></div>

        <div class="gal-hero-top">
            <div class="gal-hero-brand">
                <span class="gal-hero-brand-ico"><i class="fa fa-camera-retro" aria-hidden="true"></i></span>
                <span><?= Html::encode($containerName) ?></span>
            </div>

            <div class="gal-hero-actions">
                <?php if ($backUrl): ?>
                    <a class="gal-icon-circle" href="<?= Html::encode($backUrl) ?>" title="Voltar para álbuns" aria-label="Voltar">
                        <i class="fa fa-arrow-left" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>

                <button type="button" class="gal-icon-circle" id="gal-copy-link-btn" title="Copiar link da galeria" aria-label="Copiar link">
                    <i class="fa fa-link" aria-hidden="true"></i>
                </button>

                <?php if ($canWrite && $activeNav === 'overview'): ?>
                    <?= Link::modal('')
                        ->load($createUrl)
                        ->icon('plus')
                        ->cssClass('gal-icon-circle gal-icon-circle--lime')
                        ->options(['title' => 'Nova Galeria / Álbum', 'aria-label' => 'Nova Galeria']) ?>
                <?php endif; ?>

                <?php if ($extraActionsHtml !== ''): ?>
                    <div class="gal-hero-extra-menu"><?= $extraActionsHtml ?></div>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                    <a class="gal-icon-circle" href="<?= Html::encode($configUrl) ?>" title="Configurações da Galeria" aria-label="Configurações">
                        <i class="fa fa-cog" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="gal-hero-center">
            <h1 class="gal-hero-title"><?= Html::encode($heroTitle) ?></h1>
            <div class="gal-hero-meta-row">
                <span class="gal-hero-pill">
                    <i class="fa fa-play-circle" aria-hidden="true"></i>
                    <?= Html::encode($heroSubtitle) ?>
                </span>
                <span class="gal-hero-pill gal-hero-pill--soft">
                    <i class="fa fa-dot-circle-o" aria-hidden="true"></i>
                    <?= (int)$itemsCount ?> <?= Html::encode($heroMetaLabel) ?>
                </span>
            </div>
        </div>

        <div class="gal-hero-bottom">
            <div class="gal-avatar-stack" aria-label="Participantes">
                <?php foreach ($stackUsers as $su): ?>
                    <span class="gal-stack-item" title="<?= Html::encode($su->displayName) ?>">
                        <?= UserImage::widget([
                            'user' => $su,
                            'width' => 30,
                            'height' => 30,
                            'link' => false,
                            'hideOnlineStatus' => true,
                        ]) ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <div class="gal-hero-location">
                <span><?= Html::encode(mb_strtoupper($containerName)) ?></span>
                <span class="gal-loc-pin"><i class="fa fa-map-marker" aria-hidden="true"></i></span>
            </div>
        </div>
    </div>
</section>

<!-- Fullscreen Slide Viewer / Lightbox with Filmstrip, Zoom & Slideshow -->
<div class="gal-lightbox" id="gal-lightbox" hidden role="dialog" aria-modal="true" aria-label="Visualizador de fotos">
    <div class="gal-lb-top">
        <span class="gal-lb-counter" id="gal-lb-counter">1 / 1</span>
        <strong class="gal-lb-title" id="gal-lb-title"></strong>
        <div class="gal-lb-actions">
            <button type="button" class="gal-lb-btn gal-lb-btn--ghost" id="gal-lb-play" title="Apresentação automática (Play/Pause)">
                <i class="fa fa-play" aria-hidden="true"></i> <span>Slideshow</span>
            </button>
            <button type="button" class="gal-lb-btn gal-lb-btn--ghost" id="gal-lb-zoom" title="Aumentar/diminuir zoom">
                <i class="fa fa-search-plus" aria-hidden="true"></i>
            </button>
            <a class="gal-lb-btn" id="gal-lb-dl" href="#" download data-pjax-prevent title="Baixar foto original">
                <i class="fa fa-download" aria-hidden="true"></i> Baixar
            </a>
            <button type="button" class="gal-lb-btn gal-lb-btn--close" id="gal-lb-close" aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <button type="button" class="gal-lb-nav gal-lb-prev" id="gal-lb-prev" aria-label="Foto anterior">
        <i class="fa fa-chevron-left" aria-hidden="true"></i>
    </button>

    <div class="gal-lb-stage" id="gal-lb-stage">
        <img id="gal-lb-img" src="" alt="" hidden>
        <video id="gal-lb-video" controls playsinline hidden></video>
    </div>

    <button type="button" class="gal-lb-nav gal-lb-next" id="gal-lb-next" aria-label="Próxima foto">
        <i class="fa fa-chevron-right" aria-hidden="true"></i>
    </button>

    <div class="gal-lb-strip" id="gal-lb-strip" aria-label="Miniaturas"></div>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    // Copy gallery link button
    var copyBtn = document.getElementById('gal-copy-link-btn');
    if (copyBtn && copyBtn.dataset.galCopyBound !== '1') {
        copyBtn.dataset.galCopyBound = '1';
        copyBtn.addEventListener('click', function () {
            var url = window.location.href;
            var done = function () {
                var ic = copyBtn.querySelector('i');
                if (ic) ic.className = 'fa fa-check';
                copyBtn.classList.add('gal-icon-circle--lime');
                window.setTimeout(function () {
                    if (ic) ic.className = 'fa fa-link';
                    copyBtn.classList.remove('gal-icon-circle--lime');
                }, 1600);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done).catch(done);
            } else {
                done();
            }
        });
    }

    var lb = document.getElementById('gal-lightbox');
    if (!lb || lb.dataset.galLbBound === '1') return;
    lb.dataset.galLbBound = '1';

    var imgEl = document.getElementById('gal-lb-img');
    var vidEl = document.getElementById('gal-lb-video');
    var titleEl = document.getElementById('gal-lb-title');
    var counterEl = document.getElementById('gal-lb-counter');
    var dlEl = document.getElementById('gal-lb-dl');
    var prevBtn = document.getElementById('gal-lb-prev');
    var nextBtn = document.getElementById('gal-lb-next');
    var closeBtn = document.getElementById('gal-lb-close');
    var zoomBtn = document.getElementById('gal-lb-zoom');
    var playBtn = document.getElementById('gal-lb-play');
    var stripEl = document.getElementById('gal-lb-strip');
    var stageEl = document.getElementById('gal-lb-stage');

    var slides = [];
    var currentIdx = 0;
    var touchStartX = 0;
    var isZoomed = false;
    var playTimer = null;

    function collectSlides() {
        return Array.prototype.slice.call(document.querySelectorAll('#gallery-media-container a[data-gal-slide="1"]'));
    }

    function setZoom(z) {
        isZoomed = !!z;
        if (imgEl) imgEl.classList.toggle('is-zoomed', isZoomed);
        if (stageEl) stageEl.classList.toggle('is-zoomed', isZoomed);
        if (zoomBtn) {
            var ic = zoomBtn.querySelector('i');
            if (ic) ic.className = isZoomed ? 'fa fa-search-minus' : 'fa fa-search-plus';
        }
    }

    function stopSlideshow() {
        if (playTimer) {
            window.clearInterval(playTimer);
            playTimer = null;
        }
        if (playBtn) {
            playBtn.classList.remove('is-playing');
            playBtn.innerHTML = '<i class="fa fa-play" aria-hidden="true"></i> <span>Slideshow</span>';
        }
    }

    function toggleSlideshow() {
        if (playTimer) {
            stopSlideshow();
            return;
        }
        if (slides.length <= 1) return;
        if (playBtn) {
            playBtn.classList.add('is-playing');
            playBtn.innerHTML = '<i class="fa fa-pause" aria-hidden="true"></i> <span>Pausar</span>';
        }
        playTimer = window.setInterval(function () {
            showSlide(currentIdx + 1);
        }, 3500);
    }

    function buildStrip() {
        if (!stripEl) return;
        stripEl.innerHTML = '';
        if (slides.length <= 1) {
            stripEl.hidden = true;
            return;
        }
        stripEl.hidden = false;
        slides.forEach(function (a, i) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'gal-lb-thumb';
            btn.setAttribute('data-lb-idx', String(i));
            var thumb = a.getAttribute('data-gal-thumb') || a.getAttribute('data-gal-src') || '';
            btn.innerHTML = '<img src="' + thumb.replace(/"/g, '&quot;') + '" alt="">';
            btn.addEventListener('click', function () { showSlide(i); });
            stripEl.appendChild(btn);
        });
    }

    function showSlide(idx) {
        if (!slides.length) return;
        setZoom(false);
        currentIdx = (idx + slides.length) % slides.length;
        var a = slides[currentIdx];
        var src = a.getAttribute('data-gal-src') || a.getAttribute('href') || '';
        var dl = a.getAttribute('data-gal-dl') || src;
        var title = a.getAttribute('data-gal-title') || '';
        var isVideo = a.getAttribute('data-gal-video') === '1';

        if (titleEl) titleEl.textContent = title;
        if (counterEl) counterEl.textContent = (currentIdx + 1) + ' / ' + slides.length;
        if (dlEl) dlEl.href = dl;

        if (isVideo) {
            if (imgEl) { imgEl.hidden = true; imgEl.src = ''; }
            if (vidEl) { vidEl.hidden = false; vidEl.src = src; }
        } else {
            if (vidEl) { vidEl.pause(); vidEl.hidden = true; vidEl.src = ''; }
            if (imgEl) { imgEl.hidden = false; imgEl.src = src; imgEl.alt = title; }
        }

        var single = slides.length <= 1;
        if (prevBtn) prevBtn.hidden = single;
        if (nextBtn) nextBtn.hidden = single;

        if (stripEl) {
            stripEl.querySelectorAll('.gal-lb-thumb').forEach(function (t, i) {
                var act = (i === currentIdx);
                t.classList.toggle('is-active', act);
                if (act && t.scrollIntoView) {
                    t.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                }
            });
        }
    }

    function openLightbox(clickedLink) {
        slides = collectSlides();
        buildStrip();
        var idx = slides.indexOf(clickedLink);
        if (idx < 0) idx = 0;
        showSlide(idx);
        lb.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        stopSlideshow();
        setZoom(false);
        lb.hidden = true;
        document.body.style.overflow = '';
        if (vidEl) { vidEl.pause(); vidEl.src = ''; }
    }

    document.addEventListener('click', function (e) {
        var shell = document.getElementById('gallery-container');
        if (shell && shell.classList.contains('is-select-mode')) return;
        var link = e.target && e.target.closest ? e.target.closest('a[data-gal-slide="1"]') : null;
        if (link) {
            e.preventDefault();
            e.stopPropagation();
            openLightbox(link);
        }
    });

    if (prevBtn) prevBtn.addEventListener('click', function () { stopSlideshow(); showSlide(currentIdx - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { stopSlideshow(); showSlide(currentIdx + 1); });
    if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
    if (zoomBtn) zoomBtn.addEventListener('click', function () { setZoom(!isZoomed); });
    if (playBtn) playBtn.addEventListener('click', toggleSlideshow);
    if (imgEl) imgEl.addEventListener('click', function () { setZoom(!isZoomed); });

    if (stageEl) {
        stageEl.addEventListener('click', function (e) {
            if (e.target === stageEl) closeLightbox();
        });
        stageEl.addEventListener('touchstart', function (e) {
            if (e.touches && e.touches.length) touchStartX = e.touches[0].clientX;
        }, { passive: true });
        stageEl.addEventListener('touchend', function (e) {
            if (!e.changedTouches || !e.changedTouches.length) return;
            var dx = e.changedTouches[0].clientX - touchStartX;
            if (Math.abs(dx) > 45) {
                stopSlideshow();
                showSlide(dx < 0 ? currentIdx + 1 : currentIdx - 1);
            }
        }, { passive: true });
    }

    document.addEventListener('keydown', function (e) {
        if (lb.hidden) return;
        if (e.key === 'Escape') { closeLightbox(); }
        else if (e.key === 'ArrowRight') { stopSlideshow(); showSlide(currentIdx + 1); }
        else if (e.key === 'ArrowLeft') { stopSlideshow(); showSlide(currentIdx - 1); }
        else if (e.key === ' ') { e.preventDefault(); toggleSlideshow(); }
    });
})();
JS, \humhub\components\View::POS_END);
?>
