<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\space\modules\manage\models\DeleteForm;
use humhub\modules\space\modules\manage\widgets\DefaultMenu;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;

/* @var $this View
 * @var $model DeleteForm
 */

?>

<div class="panel panel-default">
    <div class="panel-heading">
        <?= Yii::t('SpaceModule.manage', '<strong>Space</strong> settings'); ?>
    </div>

    <?= DefaultMenu::widget(['space' => $space]); ?>

    <div class="panel-body">
        <div class="alert alert-danger" role="alert">
            <strong><?= Yii::t('SpaceModule.manage', 'Are you sure, that you want to delete this space? All published content will be removed!'); ?></strong>
        </div>
        <p>
            <?= Yii::t('SpaceModule.manage', 'Please type the name of the space to proceed.'); ?>
            <strong><code><?= Html::encode($space->name) ?></code></strong>
        </p>

        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'confirmSpaceName')->textInput(['placeholder' => $space->name, 'autocomplete' => 'off']); ?>

        <hr>
        <div class="d-flex justify-content-between align-items-center">
            <?= Button::light(Yii::t('base', 'Cancel'))->link($space->getUrl()) ?>
            <?= Button::danger(Yii::t('SpaceModule.manage', 'Excluir espaço'))->icon('trash')->confirm()->submit() ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
