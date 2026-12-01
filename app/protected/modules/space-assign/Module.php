<?php

/**
 * Space assign module.
 *
 * Lets global administrators and space administrators associate people and
 * user groups with a space. People become members with an assignable role and
 * groups become default groups of the space.
 */

namespace humhub\modules\spaceAssign;

use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    /**
     * @var string icon used in the administration menu
     */
    public $icon = 'users';

    public function getName()
    {
        return 'Pessoas e grupos';
    }

    public function getDescription()
    {
        return 'Associa pessoas e grupos de usuários a um espaço.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/space-assign/admin/index']);
    }
}
