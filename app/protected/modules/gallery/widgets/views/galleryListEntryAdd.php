<?php

use humhub\helpers\Html;
use humhub\modules\gallery\assets\Assets;

$bundle = Assets::register($this);
?>
<div class="gallery-list-entry add-entry gal-card gal-card--add">
    <a class="gal-add-trigger" <?= Html::renderTagAttributes($htmlOptions) ?> href="<?= $addActionUrl ?>">
        <span class="gal-add-plus"><i class="fa fa-plus" aria-hidden="true"></i></span>
        <strong><?= Html::encode($title) ?></strong>
        <small>Clique para adicionar</small>
    </a>
</div>
