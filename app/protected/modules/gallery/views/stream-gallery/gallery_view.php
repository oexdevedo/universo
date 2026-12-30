<?php

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\file\models\File;
use humhub\modules\gallery\assets\Assets;
use humhub\modules\gallery\helpers\Url;
use humhub\modules\gallery\models\StreamGallery;
use humhub\modules\gallery\permissions\WriteAccess;
use humhub\modules\gallery\widgets\GalleryList;
use humhub\modules\space\models\Space;

/* @var $files File[] */
/* @var $gallery StreamGallery */
/* @var $showMore boolean */
/* @var $container ContentActiveRecord */

$bundle = Assets::register($this);
$canWrite = $container->can(WriteAccess::class);
$isAdmin = Yii::$app->user->identity !== null && Yii::$app->user->identity->isSystemAdmin();

$description = ($container instanceof Space)
    ? 'Mídias publicadas no feed do espaço'
    : 'Mídias publicadas no feed do perfil';

$heroCover = '';
if (!empty($files)) {
    $first = $files[0];
    $firstFile = $first instanceof File ? $first : File::findOne($first['id'] ?? 0);
    if ($firstFile !== null) {
        $heroCover = (string)$firstFile->getUrl();
    }
}
?>

<div id="gallery-container" class="gal-shell">
    <?= $this->render('/_editorial_hero', [
        'container' => $container,
        'heroTitle' => 'Mídias do Feed',
        'heroSubtitle' => $description,
        'heroCover' => $heroCover,
        'heroMetaLabel' => count($files) === 1 ? 'arquivo' : 'arquivos',
        'activeNav' => 'stream',
        'itemsCount' => count($files),
        'canWrite' => $canWrite,
        'isAdmin' => $isAdmin,
        'backUrl' => Url::toGalleryOverview($container),
    ]) ?>

    <div class="gal-stage">
        <?= GalleryList::widget([
            'entryList' => $files,
            'parentGallery' => $gallery,
            'showMore' => $showMore,
        ]) ?>
    </div>

    <footer class="gal-footer">
        <span>Publique, descubra e compartilhe fotos e memórias com sua equipe e espaços.</span>
        <i class="fa fa-camera-retro" aria-hidden="true"></i>
    </footer>
</div>
