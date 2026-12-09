<?php

use yii\db\Migration;

class m261209_100000_crm_shares extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('crm_share', true) !== null) {
            return true;
        }

        $this->createTable('crm_share', [
            'id' => $this->primaryKey(),
            'owner_id' => $this->integer()->notNull(),
            'shared_with_user_id' => $this->integer()->notNull()->defaultValue(0), // 0 = toda a equipe
            'customer_id' => $this->integer()->null(), // NULL = toda a base de clientes
            'permission' => $this->string(16)->notNull()->defaultValue('view'), // view | edit
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_crm_share_owner', 'crm_share', ['owner_id']);
        $this->createIndex('idx_crm_share_recipient', 'crm_share', ['shared_with_user_id']);
        $this->createIndex('idx_crm_share_customer', 'crm_share', ['customer_id']);

        return true;
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('crm_share', true) !== null) {
            $this->dropTable('crm_share');
        }
        return true;
    }
}
