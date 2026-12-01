<?php

use humhub\modules\space\models\Space;
use humhub\modules\space\modules\manage\widgets\DefaultMenu;

/* @var $this \humhub\components\View */
/* @var $space Space */
/* @var $assignments array */
?>

<div class="panel panel-default space-assign-panel">
    <div class="panel-heading">
        <strong>Pessoas e grupos</strong>
    </div>

    <?= DefaultMenu::widget(['space' => $space]) ?>

    <div class="panel-body">
        <?= $this->render('_assignments', $assignments) ?>
    </div>
</div>
