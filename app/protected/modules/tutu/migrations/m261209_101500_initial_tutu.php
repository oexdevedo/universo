<?php

use yii\db\Migration;

class m261209_101500_initial_tutu extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('tutu_admin_config', true) !== null) {
            return true;
        }

        $this->createTable('tutu_admin_config', [
            'id' => $this->primaryKey(),
            'admin_url' => $this->string(500)->notNull()->defaultValue(''),
            'api_url' => $this->string(500)->notNull()->defaultValue(''),
            'api_token_enc' => $this->text()->null(),
            'embed_mode' => $this->string(16)->notNull()->defaultValue('iframe'),
            'updated_by' => $this->integer()->null(),
            'updated_at' => $this->integer()->notNull(),
        ]);

        return true;
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('tutu_admin_config', true) !== null) {
            $this->dropTable('tutu_admin_config');
        }
        return true;
    }
}
