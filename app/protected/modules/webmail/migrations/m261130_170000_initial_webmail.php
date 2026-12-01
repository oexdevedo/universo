<?php

use yii\db\Migration;

class m261130_170000_initial_webmail extends Migration
{
    public function safeUp()
    {
        $tableOptions = $this->db->driverName === 'mysql'
            ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB'
            : null;

        if ($this->db->schema->getTableSchema('webmail_account', true) === null) {
            $this->createTable('webmail_account', [
                'id' => $this->primaryKey(),
                'user_id' => $this->integer()->notNull(),
                'provider' => $this->string(32)->notNull()->defaultValue('custom'),
                'label' => $this->string(120)->notNull(),
                'sender_name' => $this->string(140)->null(),
                'email' => $this->string(190)->notNull(),
                'username' => $this->string(190)->notNull(),
                'password_enc' => $this->text()->notNull(),
                'imap_host' => $this->string(190)->notNull(),
                'imap_port' => $this->integer()->notNull()->defaultValue(993),
                'imap_encryption' => $this->string(10)->notNull()->defaultValue('ssl'),
                'smtp_host' => $this->string(190)->notNull(),
                'smtp_port' => $this->integer()->notNull()->defaultValue(465),
                'smtp_encryption' => $this->string(10)->notNull()->defaultValue('ssl'),
                'signature' => $this->text()->null(),
                'color' => $this->string(16)->notNull()->defaultValue('#3d5aff'),
                'is_default' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'status' => $this->string(20)->notNull()->defaultValue('active'),
                'last_sync_at' => $this->integer()->null(),
                'last_error' => $this->string(500)->null(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_webmail_account_user', 'webmail_account', ['user_id']);
            $this->createIndex('idx_webmail_account_email', 'webmail_account', ['user_id', 'email']);
        }

        if ($this->db->schema->getTableSchema('webmail_message', true) === null) {
            $this->createTable('webmail_message', [
                'id' => $this->primaryKey(),
                'account_id' => $this->integer()->notNull(),
                'user_id' => $this->integer()->notNull(),
                'folder' => $this->string(24)->notNull()->defaultValue('INBOX'),
                'remote_folder' => $this->string(120)->notNull()->defaultValue('INBOX'),
                'remote_uid' => $this->string(120)->notNull(),
                'message_id_header' => $this->string(255)->null(),
                'in_reply_to' => $this->string(255)->null(),
                'from_name' => $this->string(180)->null(),
                'from_email' => $this->string(190)->notNull()->defaultValue(''),
                'to_list' => $this->text()->null(),
                'cc_list' => $this->text()->null(),
                'subject' => $this->string(500)->notNull()->defaultValue('(Sem assunto)'),
                'snippet' => $this->string(320)->null(),
                'body_text' => 'MEDIUMTEXT NULL',
                'body_html' => 'MEDIUMTEXT NULL',
                'attachments_json' => $this->text()->null(),
                'is_read' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'is_starred' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'has_attachments' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'sent_at' => $this->integer()->notNull(),
                'created_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_webmail_msg_user_folder', 'webmail_message', ['user_id', 'folder', 'sent_at']);
            $this->createIndex('idx_webmail_msg_account_folder', 'webmail_message', ['account_id', 'folder', 'sent_at']);
            $this->createIndex('uq_webmail_msg_uid', 'webmail_message', ['account_id', 'remote_folder', 'remote_uid'], true);
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('webmail_message', true) !== null) {
            $this->dropTable('webmail_message');
        }
        if ($this->db->schema->getTableSchema('webmail_account', true) !== null) {
            $this->dropTable('webmail_account');
        }
    }
}
