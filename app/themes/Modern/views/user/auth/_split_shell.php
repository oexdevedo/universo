<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $heading string */
/* @var $subheading string */
/* @var $contentHtml string */
/* @var $footerHtml string */

$siteName = Yii::$app->name ?: 'Universo';
$artUrl = Yii::$app->view->theme->getBaseUrl() . '/resources/img/login-art.jpg';
?>

<div class="modern-auth-split">
    <!-- Left Column: Brand + Form -->
    <div class="modern-auth-left">
        <header class="modern-auth-brandbar">
            <a class="modern-auth-brand" href="<?= Url::to(['/']) ?>" data-pjax-prevent>
                <?php if (Yii::$app->img->icon->exists()): ?>
                    <img class="modern-auth-brand-icon"
                         src="<?= Html::encode(Yii::$app->img->icon->getUrl(['width' => 72, 'height' => 72])) ?>"
                         alt="<?= Html::encode($siteName) ?>">
                <?php else: ?>
                    <span class="modern-auth-brand-dot" aria-hidden="true"></span>
                <?php endif; ?>
                <strong><?= Html::encode($siteName) ?></strong>
            </a>

            <a class="modern-auth-backsite" href="<?= Url::to(['/']) ?>" data-pjax-prevent>
                <i class="fa fa-arrow-left" aria-hidden="true"></i>
                <span>Voltar ao site</span>
            </a>
        </header>

        <div class="modern-auth-form-wrap">
            <h1 class="modern-auth-heading"><?= Html::encode($heading) ?></h1>
            <?php if (!empty($subheading)): ?>
                <p class="modern-auth-subheading"><?= Html::encode($subheading) ?></p>
            <?php endif; ?>

            <?= $contentHtml ?>

            <?php if (!empty($footerHtml)): ?>
                <div class="modern-auth-footer">
                    <?= $footerHtml ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Rounded Notched Tutu Illustration Card -->
    <aside class="modern-auth-right" aria-hidden="true">
        <div class="modern-auth-art-frame">
            <span class="modern-auth-notch modern-auth-notch--top"></span>
            <span class="modern-auth-notch modern-auth-notch--bottom"></span>
            <img class="modern-auth-art-img" src="<?= Html::encode($artUrl) ?>" alt="">
        </div>
    </aside>
</div>
