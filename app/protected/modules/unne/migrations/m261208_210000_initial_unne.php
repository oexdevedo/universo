<?php

use yii\db\Migration;

class m261208_210000_initial_unne extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('unne_connection', true) === null) {
            $this->createTable('unne_connection', [
                'id' => $this->primaryKey(),
                'base_url' => $this->string(255)->notNull(),
                'identifier' => $this->string(190)->notNull(),
                'password_enc' => $this->text()->notNull(),
                'jwt_token_enc' => $this->text()->null(),
                'workspace_id' => $this->integer()->notNull()->defaultValue(1),
                'verify_ssl' => $this->boolean()->notNull()->defaultValue(1),
                'status' => $this->string(24)->notNull()->defaultValue('disconnected'),
                'last_error' => $this->string(500)->null(),
                'updated_by' => $this->integer()->null(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('unne_connection', true) !== null) {
            $this->dropTable('unne_connection');
        }
    }
}
