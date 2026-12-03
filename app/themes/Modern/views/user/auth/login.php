<?php

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\user\models\forms\LoginIdentity;
use humhub\modules\user\widgets\AuthChoice;
use humhub\widgets\bootstrap\Alert;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

$this->pageTitle = Yii::t('UserModule.auth', 'Sign In');

/* @var $this View */
/* @var $model LoginIdentity */
/* @var $signUpAllowed bool */
/* @var $showLoginForm bool */

ob_start();
?>
<div id="user-auth-login" class="modern-auth-card-body">
    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <?= Alert::danger(Yii::$app->session->getFlash('error'))->closeButton(false) ?>
    <?php endif; ?>

    <?php if ($showLoginForm): ?>
        <p class="modern-auth-section-label">Entrar</p>
        <?php $form = ActiveForm::begin([
            'id' => 'account-login-form',
            'enableClientValidation' => false,
            'options' => ['class' => 'modern-auth-form'],
        ]) ?>
            <?= $form->field($model, 'username')->textInput([
                'id' => 'login_username',
                'class' => 'modern-auth-input',
                'placeholder' => 'Usuário ou e-mail',
                'aria-label' => $model->getAttributeLabel('username'),
                'autocomplete' => 'username',
                'autofocus' => true,
            ])->label(false) ?>

            <?= Html::submitButton(
                'Continuar',
                ['id' => 'continue-button', 'data-ui-loader' => '', 'class' => 'modern-auth-btn modern-auth-btn--primary']
            ) ?>
        <?php ActiveForm::end() ?>
    <?php endif; ?>

    <?php if (AuthChoice::hasClients()): ?>
        <?php if ($showLoginForm): ?>
            <div class="modern-auth-divider"><span>Ou</span></div>
        <?php endif; ?>
        <div class="modern-auth-oauth" id="auth-choice-panel">
            <?= AuthChoice::widget() ?>
        </div>
    <?php endif; ?>
</div>
<?php
$contentHtml = ob_get_clean();

$footerHtml = '';
if ($signUpAllowed) {
    $footerHtml = '<span>Ainda não tem uma conta? </span>'
        . Html::a('Criar conta', Url::to(['/user/auth/register']), [
            'id' => 'register-button',
            'class' => 'modern-auth-link',
            'data-pjax-prevent' => '',
        ]);
}

echo $this->render('_split_shell', [
    'heading' => 'Acesse sua conta',
    'subheading' => '',
    'contentHtml' => $contentHtml,
    'footerHtml' => $footerHtml,
]);

$this->registerJs(<<<JS
(function() {
    var input = document.getElementById('login_username');
    if (input) input.focus();
})();
JS);
?>
