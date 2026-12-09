<?php

use yii\db\Migration;

class m261209_123000_note_shares extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('note_share', true) !== null) {
            return;
        }

        $this->createTable('note_share', [
            'id' => $this->primaryKey(),
            'note_id' => $this->integer()->notNull(),
            'owner_id' => $this->integer()->notNull(),
            'shared_with_user_id' => $this->integer()->null(), // 0 = toda a equipe, >0 = usuário específico, NULL = compartilhado com Espaço
            'shared_with_space_id' => $this->integer()->null(),
            'permission' => $this->string(16)->notNull()->defaultValue('view'), // view | edit
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_note_share_note', 'note_share', ['note_id']);
        $this->createIndex('idx_note_share_user', 'note_share', ['shared_with_user_id']);
        $this->createIndex('idx_note_share_space', 'note_share', ['shared_with_space_id']);
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('note_share', true) !== null) {
            $this->dropTable('note_share');
        }
    }
}
