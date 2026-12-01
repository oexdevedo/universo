<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\spaceAssign\models\SpaceSelectForm;
use humhub\modules\spaceAssign\widgets\SpacePickerField;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;

/* @var $this \humhub\components\View */
/* @var $space Space|null */
/* @var $selectForm SpaceSelectForm */
/* @var $assignments array|null */
?>

<?php if ($space === null) : ?>
    <div class="space-assign-chooser">
        <div class="space-assign-chooser-icon"><i class="fa fa-users"></i></div>
        <h4>Escolha um espaço</h4>
        <p>Selecione o espaço em que você quer associar pessoas e grupos de usuários.</p>

        <?php $form = ActiveForm::begin(['action' => ['select']]); ?>
        <div class="space-assign-chooser-field">
            <?= $form->field($selectForm, 'spaceGuid')->widget(SpacePickerField::class, [
                'maxSelection' => 1,
                'placeholder' => 'Selecione o espaço',
            ])->label('Espaço') ?>
        </div>
        <?= Button::primary('Continuar')->icon('arrow-right')->submit() ?>
        <?php ActiveForm::end(); ?>
    </div>
<?php else : ?>
    <div class="space-assign-toolbar">
        <div class="space-assign-toolbar-space">
            <span class="space-assign-eyebrow">Espaço selecionado</span>
            <strong class="space-assign-space-name"><i class="fa fa-users"></i> <?= Html::encode($space->name) ?></strong>
        </div>
        <div class="space-assign-toolbar-actions">
            <?= Button::light('Trocar espaço')->icon('exchange')->link(['index'])->sm() ?>
            <?= Button::light('Ver espaço')->icon('external-link')->link($space->getUrl())->pjax(false)->sm() ?>
        </div>
    </div>

    <?= $this->render('_assignments', $assignments) ?>
<?php endif; ?>
