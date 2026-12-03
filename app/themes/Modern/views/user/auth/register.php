<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\Invite;
use humhub\widgets\bootstrap\Alert;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\form\CaptchaField;
use yii\helpers\Url;

$this->pageTitle = Yii::t('UserModule.auth', 'Sign Up');

/* @var $this View */
/* @var $invite Invite */

ob_start();
?>
<div id="user-auth-register" class="modern-auth-card-body">
    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <?= Alert::danger(Yii::$app->session->getFlash('error'))->closeButton(false) ?>
    <?php endif; ?>

    <p class="modern-auth-section-label">Cadastro</p>
    <p class="modern-auth-help">Informe seu e-mail para receber o link de ativação da sua conta.</p>

    <?php $form = ActiveForm::begin([
        'id' => 'invite-form',
        'options' => ['class' => 'modern-auth-form'],
    ]) ?>
        <?= $form->field($invite, 'email')->input('email', [
            'id' => 'register-email',
            'class' => 'modern-auth-input',
            'placeholder' => 'seuemail@exemplo.com',
            'aria-label' => $invite->getAttributeLabel('email'),
            'autocomplete' => 'email',
            'autofocus' => true,
        ])->label(false) ?>

        <?php if ($invite->showCaptureInRegisterForm()): ?>
            <?= $form->field($invite, 'captcha')
                ->widget(CaptchaField::class, ['showOnFocusElement' => '#register-email'])
                ->label(false) ?>
        <?php endif; ?>

        <?= Html::submitButton(
            'Enviar link de cadastro',
            ['data-ui-loader' => '', 'class' => 'modern-auth-btn modern-auth-btn--primary']
        ) ?>
    <?php ActiveForm::end() ?>
</div>
<?php
$contentHtml = ob_get_clean();

$footerHtml = '<span>Já possui uma conta? </span>'
    . Html::a('Entrar', Url::to(['/user/auth/login']), [
        'class' => 'modern-auth-link',
        'data-pjax-prevent' => '',
    ]);

echo $this->render('_split_shell', [
    'heading' => 'Criar uma conta',
    'subheading' => '',
    'contentHtml' => $contentHtml,
    'footerHtml' => $footerHtml,
]);

$this->registerJs(<<<JS
(function() {
    var input = document.getElementById('register-email');
    if (input) input.focus();
})();
JS);
?>
