<?php

namespace humhub\modules\tasks\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\tasks\models\Task;
use Yii;

class AssigneeOverloaded extends BaseNotification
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
    public $suppressSendToOriginator = false;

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

        return Yii::t('TasksModule.base', '{assignee} está sobrecarregado(a): {active} tarefas ativas somam {load} de {capacity} pontos de carga.', [
            'assignee' => '<strong>' . Html::encode($this->source->assignee->displayName) . '</strong>',
            'active' => $active,
            'load' => $load,
            'capacity' => $capacity,
        ]) . ' ' . Yii::t('TasksModule.base', 'A tarefa {title} pode atrasar. Considere repriorizar ou delegar para outra pessoa.', [
            'title' => '<strong>' . Html::encode($this->source->title) . '</strong>',
        ]);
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
        return Yii::t('TasksModule.base', '{assignee} está sobrecarregado(a) de tarefas', [
            'assignee' => $this->source->assignee->displayName,
        ]);
    }

    public function getUrl()
    {
        return $this->source->getUrl(true);
    }
}
