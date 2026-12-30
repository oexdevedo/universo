<?php

use humhub\modules\comment\widgets\CommentLink;
use humhub\modules\content\widgets\ContentObjectLinks;
use humhub\modules\gallery\assets\Assets;
use humhub\widgets\bootstrap\Link;
use yii\helpers\Html;

/* @var $fileUrl string */
/* @var $uiGalleryId string */
/* @var $imagePadding string */
/* @var $thumbnailUrl string */
/* @var $footerOverwrite string */
/* @var $contentObject \humhub\modules\gallery\models\Media */
/* @var $alwaysShowHeading boolean */
/* @var $showTooltip boolean */
/* @var $creatorUrl string */
/* @var $creatorThumbnailUrl string */
/* @var $creatorName string */
/* @var $likesCount int */
/* @var $commentsCount int */
/* @var $isVideo bool */

$bundle = Assets::register($this);
$isVideo = !empty($isVideo);
$mediaId = (int)($mediaId ?? 0);
$setCoverUrl = (string)($setCoverUrl ?? '');
$displayTitle = array_key_exists('displayTitle', get_defined_vars()) ? (string)$displayTitle : (string)$title;
$hasMenu = ($wallUrl || $downloadUrl || $setCoverUrl !== '' || ($writeAccess && ($deleteUrl || $editUrl)));
$searchBlob = trim((string)$title . ' ' . (string)$creatorName);
?>

<article class="gallery-list-entry gal-card"
         data-gal-search="<?= Html::encode(mb_strtolower($searchBlob)) ?>"
         <?php if ($mediaId > 0): ?>data-gal-media-id="<?= $mediaId ?>"<?php endif; ?>>
    <a class="gal-card-media"
       href="<?= Html::encode($fileUrl) ?>"
       <?php if ($uiGalleryId): ?>
           data-gal-slide="1"
           data-gal-src="<?= Html::encode($fileUrl) ?>"
           data-gal-thumb="<?= Html::encode($thumbnailUrl) ?>"
           data-gal-dl="<?= Html::encode($downloadUrl ?: $fileUrl) ?>"
           data-gal-title="<?= Html::encode($displayTitle !== '' ? $displayTitle : ($title ?: 'Foto')) ?>"
           data-gal-video="<?= $isVideo ? '1' : '0' ?>"
           data-pjax-prevent
       <?php endif; ?>>
        <img class="gal-card-img <?= $imagePadding ? 'is-padded' : '' ?>"
             src="<?= Html::encode($thumbnailUrl) ?>"
             alt="<?= Html::encode($title) ?>" />
        <span class="gal-card-gradient<?= $displayTitle === '' && empty($footerOverwrite) ? ' is-minimal' : '' ?>" aria-hidden="true"></span>
        <?php if ($isVideo): ?>
            <span class="gal-play-badge" aria-hidden="true"><i class="fa fa-play"></i></span>
        <?php endif; ?>
    </a>

    <!-- Top Overlay: Multi-select checkbox (left) + Download & Options (right) -->
    <div class="gal-card-top">
        <?php if ($mediaId > 0): ?>
            <label class="gal-select-check" title="Selecionar foto">
                <input type="checkbox" class="gal-select-input" value="<?= $mediaId ?>" aria-label="Selecionar foto">
                <span class="gal-select-box"><i class="fa fa-check" aria-hidden="true"></i></span>
            </label>
        <?php else: ?>
            <span></span>
        <?php endif; ?>

        <div class="gal-card-top-right">
            <?php if ($downloadUrl): ?>
                <a class="gal-card-gear gal-card-dl"
                   href="<?= Html::encode($downloadUrl) ?>"
                   download
                   data-pjax-prevent
                   title="Baixar imagem original"
                   aria-label="Baixar imagem original">
                    <i class="fa fa-download" aria-hidden="true"></i>
                </a>
            <?php endif; ?>

            <?php if ($hasMenu): ?>
                <div class="dropdown gal-card-menu">
                    <button type="button"
                            class="gal-card-gear dropdown-toggle"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            title="Opções"
                            aria-label="Opções">
                        <i class="fa fa-cog" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end gal-popover-menu">
                        <?php if ($setCoverUrl !== ''): ?>
                            <li>
                                <button type="button"
                                        class="dropdown-item"
                                        data-gal-set-cover="<?= Html::encode($setCoverUrl) ?>">
                                    <i class="fa fa-picture-o" aria-hidden="true"></i> Definir como capa do álbum
                                </button>
                            </li>
                        <?php endif; ?>
                        <?php if ($wallUrl): ?>
                            <li>
                                <?= Link::to('Abrir publicação', $wallUrl)
                                    ->icon('link')
                                    ->cssClass('dropdown-item') ?>
                            </li>
                        <?php endif; ?>
                        <?php if ($writeAccess && $editUrl): ?>
                            <li>
                                <?= Link::modal('Editar legenda')
                                    ->load($editUrl)
                                    ->icon('edit')
                                    ->cssClass('dropdown-item') ?>
                            </li>
                        <?php endif; ?>
                        <?php if ($downloadUrl): ?>
                            <li>
                                <?= Link::to('Baixar original', $downloadUrl)
                                    ->pjax(false)
                                    ->icon('download')
                                    ->cssClass('dropdown-item') ?>
                            </li>
                        <?php endif; ?>
                        <?php if ($writeAccess && $deleteUrl): ?>
                            <li>
                                <?= Link::modal('Excluir')
                                    ->post($deleteUrl)
                                    ->confirm(
                                        Yii::t('GalleryModule.base', '<strong>Confirm</strong> delete item'),
                                        Yii::t('GalleryModule.base', 'Do you really want to delete this item with all related content?')
                                    )
                                    ->icon('trash')
                                    ->cssClass('dropdown-item text-danger') ?>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($creatorThumbnailUrl): ?>
                <a class="gal-card-avatar"
                   href="<?= Html::encode($creatorUrl ?: '#') ?>"
                   title="<?= Html::encode($creatorName ?: 'Autor') ?>">
                    <img src="<?= Html::encode($creatorThumbnailUrl) ?>" alt="<?= Html::encode($creatorName) ?>">
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom Overlay: Only shown for album cards or photos with custom caption -->
    <?php if ($displayTitle !== '' || !empty($footerOverwrite)): ?>
        <div class="gal-card-bottom">
            <?php if ($displayTitle !== ''): ?>
                <div class="gal-card-title" title="<?= Html::encode($displayTitle) ?>">
                    <?= Html::encode($displayTitle) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($footerOverwrite)): ?>
                <div class="gal-card-meta-row">
                    <span class="gal-card-sub"><?= $footerOverwrite ?></span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</article>
