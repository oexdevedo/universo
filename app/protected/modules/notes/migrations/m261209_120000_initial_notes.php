<?php

use yii\db\Migration;

class m261209_120000_initial_notes extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('note_entry', true) !== null) {
            return;
        }

        $this->createTable('note_entry', [
            'id' => $this->primaryKey(),
            'space_id' => $this->integer()->null(),
            'owner_id' => $this->integer()->notNull(),
            'updated_by' => $this->integer()->null(),
            'title' => $this->string(190)->notNull(),
            'folder' => $this->string(80)->notNull()->defaultValue('Geral'),
            'tags' => $this->string(255)->null(),
            'color' => $this->string(20)->notNull()->defaultValue('blue'),
            'content_md' => 'MEDIUMTEXT NOT NULL',
            'is_pinned' => $this->boolean()->notNull()->defaultValue(0),
            'is_archived' => $this->boolean()->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_note_entry_space', 'note_entry', ['space_id', 'is_archived']);
        $this->createIndex('idx_note_entry_owner', 'note_entry', ['owner_id', 'is_archived']);
        $this->createIndex('idx_note_entry_updated', 'note_entry', ['is_pinned', 'updated_at']);
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('note_entry', true) !== null) {
            $this->dropTable('note_entry');
        }
    }
}
