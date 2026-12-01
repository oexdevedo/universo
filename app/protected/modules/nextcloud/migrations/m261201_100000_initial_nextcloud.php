<?php

use yii\db\Migration;

class m261201_100000_initial_nextcloud extends Migration
{
    public function safeUp()
    {
        $tableOptions = $this->db->driverName === 'mysql'
            ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB'
            : null;

        if ($this->db->schema->getTableSchema('nextcloud_connection', true) === null) {
            $this->createTable('nextcloud_connection', [
                'id' => $this->primaryKey(),
                'user_id' => $this->integer()->notNull(),
                'scope' => $this->string(16)->notNull()->defaultValue('personal'),
                'label' => $this->string(120)->notNull(),
                'base_url' => $this->string(300)->notNull(),
                'username' => $this->string(160)->notNull(),
                'password_enc' => $this->text()->notNull(),
                'root_path' => $this->string(255)->notNull()->defaultValue('/'),
                'verify_ssl' => $this->tinyInteger(1)->notNull()->defaultValue(1),
                'is_default' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'status' => $this->string(20)->notNull()->defaultValue('active'),
                'server_version' => $this->string(60)->null(),
                'quota_used' => $this->bigInteger()->null(),
                'quota_total' => $this->bigInteger()->null(),
                'last_checked_at' => $this->integer()->null(),
                'last_error' => $this->string(500)->null(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_nc_conn_user', 'nextcloud_connection', ['user_id']);
            $this->createIndex('idx_nc_conn_scope', 'nextcloud_connection', ['scope']);
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('nextcloud_connection', true) !== null) {
            $this->dropTable('nextcloud_connection');
        }
    }
}
