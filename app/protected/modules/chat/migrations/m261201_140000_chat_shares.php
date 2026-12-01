<?php

use yii\db\Migration;

class m261201_140000_chat_shares extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('chat_share', true) !== null) {
            return true;
        }

        $this->createTable('chat_share', [
            'id' => $this->primaryKey(),
            'owner_id' => $this->integer()->notNull(),
            'shared_with_user_id' => $this->integer()->notNull()->defaultValue(0),
            'target_type' => $this->string(32)->notNull(),
            'target_id' => $this->string(64)->notNull()->defaultValue(''),
            'target_label' => $this->string(180)->notNull()->defaultValue(''),
            'permission' => $this->string(16)->notNull()->defaultValue('view'),
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_chat_share_recipient', 'chat_share', ['shared_with_user_id', 'target_type']);
        $this->createIndex('idx_chat_share_owner', 'chat_share', ['owner_id']);
        $this->createIndex(
            'uq_chat_share_target_recipient',
            'chat_share',
            ['target_type', 'target_id', 'shared_with_user_id'],
            true
        );

        return true;
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('chat_share', true) !== null) {
            $this->dropTable('chat_share');
        }
        return true;
    }
}
