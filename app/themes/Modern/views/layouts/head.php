<?php
/**
 * Modern theme — extra <head> resources.
 *
 * Loaded after the registered HumHub assets, so the Font Awesome 7 files below
 * win over the Font Awesome 4 bundle shipped with the core.
 *
 * @var \humhub\components\View $this
 */

use humhub\components\Theme;
use humhub\helpers\Html;

$theme = Yii::$app->view->theme;
$themeBaseUrl = $theme instanceof Theme ? rtrim($theme->getBaseUrl(), '/') : '';

$siteName = trim((string) Yii::$app->settings->get('name', 'HumHub'));
$brandInitial = $siteName !== '' ? mb_strtoupper(mb_substr($siteName, 0, 1)) : 'H';

$accountName = '';
if (!Yii::$app->user->isGuest) {
    $identity = Yii::$app->user->identity;
    $accountName = trim((string) ($identity->profile->firstname ?? '')) ?: trim((string) $identity->displayName);
}
$accountInitial = $accountName !== '' ? mb_strtoupper(mb_substr($accountName, 0, 1)) : 'U';

if ($themeBaseUrl !== ''):
    $resources = $themeBaseUrl . '/resources';
?>
    <meta name="theme-color" content="#a9bffc" id="modern-theme-color-meta">
    <meta name="color-scheme" content="light dark">

    <?= Html::script("(function(){try{var t=localStorage.getItem('modern-theme');if(t==='dark'){document.documentElement.setAttribute('data-modern-theme','dark');var m=document.getElementById('modern-theme-color-meta');if(m)m.setAttribute('content','#3248c7');}}catch(e){}})();") ?>

    <style>:root { --modern-brand-initial: <?= json_encode($brandInitial, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>; --modern-account-initial: <?= json_encode($accountInitial, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>; }</style>

    <link rel="preload" href="<?= $resources ?>/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= $resources ?>/fonts/jakarta-latin.woff2" as="font" type="font/woff2" crossorigin>

    <link rel="stylesheet" href="<?= $resources ?>/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= $resources ?>/fontawesome/css/v4-shims.min.css">
<?php endif; ?>
