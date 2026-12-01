<?php

/**
 * Tasks module.
 *
 * Personal and delegated tasks with a kanban board, priority-aware
 * efficiency meter and workload alerts. Everything is stored locally in the
 * task table; no external service is required.
 */

namespace humhub\modules\tasks;

use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    /**
     * @var string icon used in navigation entries
     */
    public $icon = 'check-square-o';

    /**
     * @var int load points a single person can carry before being considered
     * overloaded. Priorities weigh 1 (low), 2 (normal), 3 (high) and 4
     * (urgent) points while the task is active.
     */
    public $capacityPoints = 12;

    public function getName()
    {
        return 'Tarefas';
    }

    public function getDescription()
    {
        return 'Tarefas pessoais e delegadas com quadro kanban, prioridades e medidor de eficiência.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/tasks/default/index']);
    }
}
