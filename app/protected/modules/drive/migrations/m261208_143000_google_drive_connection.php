<?php

use yii\db\Migration;

class m261208_143000_google_drive_connection extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('drive_google_connection', true) === null) {
            $this->createTable('drive_google_connection', [
                'id' => $this->primaryKey(),
                'user_id' => $this->integer()->notNull(),
                'scope' => $this->string(16)->notNull()->defaultValue('personal'),
                'label' => $this->string(120)->notNull()->defaultValue('Google Drive'),
                'google_email' => $this->string(190)->null(),
                'client_id' => $this->string(255)->notNull(),
                'client_secret_enc' => $this->text()->notNull(),
                'access_token_enc' => $this->text()->null(),
                'refresh_token_enc' => $this->text()->null(),
                'token_expires_at' => $this->integer()->null(),
                'root_folder_id' => $this->string(128)->notNull()->defaultValue('root'),
                'status' => $this->string(16)->notNull()->defaultValue('pending'),
                'last_error' => $this->string(500)->null(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_drive_google_user', 'drive_google_connection', ['user_id']);
            $this->createIndex('idx_drive_google_scope', 'drive_google_connection', ['scope']);
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('drive_google_connection', true) !== null) {
            $this->dropTable('drive_google_connection');
        }
    }
}
