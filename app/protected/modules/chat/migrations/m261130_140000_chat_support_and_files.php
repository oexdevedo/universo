<?php

use yii\db\Migration;

/**
 * Creates chat_support_ticket to track human-support requests detected
 * from WhatsApp (Chatwoot) and Internal Chat messages, and expands
 * chat_message.attachment_path length to support long external URLs.
 */
class m261130_140000_chat_support_and_files extends Migration
{
    public function safeUp()
    {
        $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        $msgSchema = $this->db->getTableSchema('chat_message', true);
        if ($msgSchema !== null && isset($msgSchema->columns['attachment_path'])) {
            $this->alterColumn('chat_message', 'attachment_path', $this->string(500)->null());
        }

        if ($this->db->getTableSchema('chat_support_ticket', true) === null) {
            $this->createTable('chat_support_ticket', [
                'id' => $this->primaryKey(),
                'channel' => $this->string(20)->notNull(), // whatsapp | internal
                'external_id' => $this->integer()->notNull(), // chatwoot conversation_id or HumHub user_id
                'contact_name' => $this->string(180)->notNull(),
                'contact_meta' => $this->string(180)->null(),
                'contact_avatar' => $this->string(500)->null(),
                'trigger_message' => $this->string(500)->notNull(),
                'trigger_at' => $this->integer()->notNull(),
                'status' => $this->string(20)->notNull()->defaultValue('open'), // open | resolved
                'resolved_by' => $this->integer()->null(),
                'resolved_at' => $this->integer()->null(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('uq_chat_support_channel_ext', 'chat_support_ticket', ['channel', 'external_id'], true);
            $this->createIndex('idx_chat_support_status', 'chat_support_ticket', ['status', 'trigger_at']);
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('chat_support_ticket', true) !== null) {
            $this->dropTable('chat_support_ticket');
        }
    }
}
