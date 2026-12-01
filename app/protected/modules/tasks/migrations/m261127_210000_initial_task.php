<?php

use humhub\components\Migration;

class m261127_210000_initial_task extends Migration
{
    public function safeUp()
    {
        if ($this->db->schema->getTableSchema('task', true) === null) {
            $this->createTable('task', [
                'id' => $this->primaryKey(),
                'title' => $this->string(180)->notNull(),
                'description' => $this->text(),
                'status' => $this->string(16)->notNull()->defaultValue('todo'),
                'priority' => $this->string(16)->notNull()->defaultValue('normal'),
                'creator_id' => $this->integer()->notNull(),
                'assignee_id' => $this->integer()->notNull(),
                'due_at' => $this->integer(),
                'completed_at' => $this->integer(),
                'position' => $this->integer()->notNull()->defaultValue(0),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_task_assignee', 'task', ['assignee_id', 'status']);
            $this->createIndex('idx_task_creator', 'task', ['creator_id']);
            $this->createIndex('idx_task_status', 'task', ['status']);
            $this->createIndex('idx_task_due', 'task', ['due_at']);
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('task', true) !== null) {
            $this->dropTable('task');
        }
    }
}
