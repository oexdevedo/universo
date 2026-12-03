<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\forms\LoginPassword;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

$this->pageTitle = Yii::t('UserModule.auth', 'Sign In');

/* @var $this View */
/* @var $model LoginPassword */
/* @var $passwordRecoveryRoute string|array|null */
/* @var $signUpAllowed bool */

ob_start();
?>
<div id="user-auth-login" class="modern-auth-card-body">
    <p class="modern-auth-section-label">Digite sua senha</p>
    <?php $form = ActiveForm::begin([
        'id' => 'account-login-form',
        'enableClientValidation' => false,
        'options' => ['class' => 'modern-auth-form'],
    ]) ?>
        <div class="modern-auth-identity-pill">
            <i class="fa fa-user-circle-o" aria-hidden="true"></i>
            <?= Html::textInput('Login[username]', $model->username, [
                'id' => 'login_username',
                'autocomplete' => 'username',
                'readonly' => true,
                'tabindex' => -1,
                'title' => $model->username,
                'aria-label' => $model->getAttributeLabel('username'),
                'class' => 'modern-auth-identity-input',
            ]) ?>
            <a class="modern-auth-change-user"
               href="<?= Url::to(['/user/auth/login', 'forget' => 1]) ?>"
               data-pjax-prevent>Trocar</a>
        </div>

        <div class="modern-auth-pass-wrap">
            <?= $form->field($model, 'password')->passwordInput([
                'id' => 'login_password',
                'class' => 'modern-auth-input modern-auth-input--pass',
                'placeholder' => 'Sua senha',
                'aria-label' => $model->getAttributeLabel('password'),
                'autocomplete' => 'current-password',
                'autofocus' => true,
            ])->label(false) ?>
        </div>

        <?php if (!$model->hideRememberMe): ?>
            <div class="modern-auth-remember">
                <?= $form->field($model, 'rememberMe')->checkbox() ?>
            </div>
        <?php endif; ?>

        <?= Html::submitButton(
            'Entrar',
            ['id' => 'login-button', 'data-ui-loader' => '', 'class' => 'modern-auth-btn modern-auth-btn--primary']
        ) ?>

        <a class="modern-auth-btn modern-auth-btn--outline"
           href="<?= Url::to(['/user/auth/login', 'forget' => 1]) ?>"
           data-pjax-prevent>
            Voltar
        </a>
    <?php ActiveForm::end() ?>
</div>
<?php
$contentHtml = ob_get_clean();

$footerParts = [];
if ($passwordRecoveryRoute) {
    $footerParts[] = Html::a('Esqueceu sua senha?', $passwordRecoveryRoute, [
        'id' => 'password-recovery-link',
        'class' => 'modern-auth-link',
        'target' => is_array($passwordRecoveryRoute) ? '_self' : '_blank',
        'data-pjax-prevent' => '',
    ]);
}
if ($signUpAllowed) {
    $footerParts[] = '<span>Não tem conta? </span>' . Html::a('Criar conta', Url::to(['/user/auth/register']), [
        'id' => 'register-link',
        'class' => 'modern-auth-link',
        'data-pjax-prevent' => '',
    ]);
}

echo $this->render('_split_shell', [
    'heading' => 'Bem-vindo de volta',
    'subheading' => '',
    'contentHtml' => $contentHtml,
    'footerHtml' => implode('<span class="modern-auth-dot-sep">•</span>', $footerParts),
]);

$this->registerJs(<<<JS
(function() {
    var pass = document.getElementById('login_password');
    if (pass) pass.focus();
})();
JS);
?>
