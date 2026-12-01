<?php

use humhub\helpers\ThemeHelper;

/* @var $content string */
?>
<div class="<?= ThemeHelper::isFluid() ? 'container-fluid' : 'container' ?> calendar-layout">
    <?= $content ?>
</div>
