<?php

use humhub\components\Migration;

class m261127_150000_initial_chat_message extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->schema->getTableSchema('chat_message', true);

        if ($schema === null) {
            $this->createTable('chat_message', [
                'id' => $this->primaryKey(),
                'sender_id' => $this->integer()->notNull(),
                'recipient_id' => $this->integer()->notNull(),
                'message' => $this->text()->notNull(),
                'created_at' => $this->integer()->notNull(),
                'read_at' => $this->integer(),
            ]);

            $schema = $this->db->schema->getTableSchema('chat_message', true);
        }

        if ($schema === null) {
            return;
        }

        $existingIndexes = [];
        foreach ($this->db->schema->getTableIndexes('chat_message', true) as $index) {
            if (!empty($index->name)) {
                $existingIndexes[$index->name] = true;
            }
        }

        if (!isset($existingIndexes['idx_chat_message_sender'])) {
            $this->createIndex('idx_chat_message_sender', 'chat_message', ['sender_id', 'id']);
        }

        if (!isset($existingIndexes['idx_chat_message_recipient'])) {
            $this->createIndex('idx_chat_message_recipient', 'chat_message', ['recipient_id', 'read_at']);
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('chat_message', true) !== null) {
            $this->dropTable('chat_message');
        }
    }
}
