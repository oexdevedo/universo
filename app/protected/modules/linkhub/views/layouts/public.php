<?php

use humhub\components\Theme;
use humhub\helpers\Html;

/* @var $this \humhub\components\View */
/* @var $content string */

$theme = Yii::$app->view->theme;
$themeBaseUrl = $theme instanceof Theme ? rtrim($theme->getBaseUrl(), '/') : '';
$resources = $themeBaseUrl !== '' ? $themeBaseUrl . '/resources' : '';
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#05001a">
    <link rel="icon" type="image/png" href="/uploads/icon/icon.png">
    <link rel="apple-touch-icon" href="/uploads/icon/icon.png">
    <title><?= Html::encode($this->pageTitle) ?></title>
    <?php if ($resources !== ''): ?>
        <link rel="preload" href="<?= $resources ?>/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="<?= $resources ?>/fonts/jakarta-latin.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="<?= $resources ?>/fontawesome/css/all.min.css">
        <link rel="stylesheet" href="<?= $resources ?>/fontawesome/css/v4-shims.min.css">
        <link rel="stylesheet" href="<?= $resources ?>/css/theme.css">
    <?php endif; ?>
    <?php $this->head() ?>
</head>
<body class="lh-public-body">
<?php $this->beginBody() ?>
<?= $content ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
