<?php

/* @var $this \humhub\components\View */
/* @var $hub \humhub\modules\linkhub\models\LinkHub */
/* @var $landingPages array */

echo $this->render('_form', [
    'hub' => $hub,
    'isCreate' => false,
    'landingPages' => $landingPages,
]);
