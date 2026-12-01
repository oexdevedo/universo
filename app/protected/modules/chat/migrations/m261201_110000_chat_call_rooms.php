<?php

use yii\db\Migration;

class m261201_110000_chat_call_rooms extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('chat_call_room', true) !== null) {
            return true;
        }

        $this->createTable('chat_call_room', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'provider' => $this->string(16)->notNull()->defaultValue('meet'),
            'title' => $this->string(160)->notNull(),
            'url' => $this->string(500)->notNull(),
            'scope' => $this->string(16)->notNull()->defaultValue('team'),
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_chat_call_room_user', 'chat_call_room', ['user_id']);
        $this->createIndex('idx_chat_call_room_provider', 'chat_call_room', ['provider']);

        return true;
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('chat_call_room', true) !== null) {
            $this->dropTable('chat_call_room');
        }
        return true;
    }
}
