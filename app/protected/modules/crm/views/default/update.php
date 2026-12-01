<?php

/* @var $this \humhub\components\View */
/* @var $customer \humhub\modules\crm\models\Customer */
/* @var $owners \humhub\modules\user\models\User[] */

echo $this->render('_form', [
    'customer' => $customer,
    'owners' => $owners,
    'isCreate' => false,
]);
