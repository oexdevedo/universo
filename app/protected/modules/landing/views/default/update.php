<?php

/* @var $this \humhub\components\View */
/* @var $page \humhub\modules\landing\models\LandingPage */

echo $this->render('_form', [
    'page' => $page,
    'isCreate' => false,
]);
