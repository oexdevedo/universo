<?php

namespace humhub\modules\tasks\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\tasks\models\Task;
use Yii;

class TaskOverloadLimit extends BaseNotification
{
    /**
     * @var Task
     */
    public $source;

    /**
     * @var array<string, mixed>
     */
    public $stats = [];

    /**
     * @inheritdoc
     */
    public $moduleId = 'tasks';

    /**
     * @inheritdoc
     */
    protected function category()
    {
        return new TasksNotificationCategory();
    }

    public function html()
    {
        $stats = $this->resolveStats();
        $load = (int)($stats['load'] ?? 0);
        $capacity = (int)($stats['capacity'] ?? Task::capacityPoints());
        $active = (int)($stats['active'] ?? 0);
        $percent = (int)($stats['loadPercent'] ?? 0);

        return Yii::t('TasksModule.base', 'Você está no limite de tarefas: {active} tarefas ativas somam {load} de {capacity} pontos ({percent}%).', [
            'active' => $active,
            'load' => $load,
            'capacity' => $capacity,
            'percent' => $percent,
        ]) . ' ' . Yii::t('TasksModule.base', 'Priorize o que é urgente, conclua o que já está em andamento ou delegue tarefas para outra pessoa.');
    }

    /**
     * Carries the workload snapshot through the queue. The default serializer
     * only keeps the source and originator references, so without this the
     * snapshot would be lost before the notification is stored.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return parent::__serialize() + ['payload' => $this->payload];
    }

    /**
     * @param array<string, mixed> $arr
     */
    public function __unserialize($arr)
    {
        parent::__unserialize($arr);

        if (!empty($arr['payload'])) {
            $this->payload = $arr['payload'];
        }
    }

    /**
     * Uses the workload snapshot persisted with the notification, falling back
     * to the live numbers when the payload is not available.
     *
     * @return array<string, mixed>
     */
    protected function resolveStats(): array
    {
        if (!empty($this->stats)) {
            return $this->stats;
        }

        if (is_array($this->payload) && !empty($this->payload['stats'])) {
            return $this->payload['stats'];
        }

        return $this->source !== null ? Task::statsFor($this->source->assignee) : [];
    }

    public function getMailSubject()
    {
        return Yii::t('TasksModule.base', 'Você está no limite de tarefas');
    }

    public function getUrl()
    {
        return $this->source->getUrl(true);
    }
}
