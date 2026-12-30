<?php

use humhub\modules\gallery\assets\Assets;
use humhub\modules\gallery\models\BaseGallery;
use humhub\modules\gallery\widgets\GalleryList;

/* @var BaseGallery[] $galleries */
/* @var boolean $canWrite */
/* @var boolean $isAdmin */
/* @var boolean $showMore */

$bundle = Assets::register($this);
$container = Yii::$app->controller->contentContainer;

$heroCover = '';
foreach ($galleries as $g) {
    if ($g instanceof BaseGallery) {
        $meta = $g->getMetaData();
        $thumb = (string)($meta['thumbnailUrl'] ?? '');
        if ($thumb !== '' && stripos($thumb, '.svg') === false) {
            $heroCover = $thumb;
            break;
        }
    }
}
?>

<div id="gallery-container" class="gal-shell">
    <?= $this->render('/_editorial_hero', [
        'container' => $container,
        'heroTitle' => 'Galeria de Mídias',
        'heroSubtitle' => 'Visão Geral',
        'heroCover' => $heroCover,
        'heroMetaLabel' => count($galleries) === 1 ? 'álbum' : 'álbuns',
        'activeNav' => 'overview',
        'itemsCount' => count($galleries),
        'canWrite' => $canWrite,
        'isAdmin' => $isAdmin,
        'backUrl' => null,
    ]) ?>

    <div class="gal-stage">
        <?= GalleryList::widget(['entryList' => $galleries, 'showMore' => $showMore]) ?>
    </div>

    <footer class="gal-footer">
        <span>Publique, descubra e compartilhe fotos e memórias com sua equipe e espaços.</span>
        <i class="fa fa-camera-retro" aria-hidden="true"></i>
    </footer>
</div>
