<?php

use yii\db\Migration;

class m261203_150000_initial_finance extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('finance_transaction', true) === null) {
            $this->createTable('finance_transaction', [
                'id' => $this->primaryKey(),
                'type' => $this->string(16)->notNull()->defaultValue('income'),
                'title' => $this->string(190)->notNull(),
                'category' => $this->string(64)->notNull()->defaultValue('Outros'),
                'amount_cents' => $this->bigInteger()->notNull()->defaultValue(0),
                'status' => $this->string(16)->notNull()->defaultValue('paid'),
                'due_date' => $this->date()->notNull(),
                'paid_at' => $this->integer()->null(),
                'is_recurring' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'crm_customer_id' => $this->integer()->null(),
                'notes' => $this->text()->null(),
                'created_by' => $this->integer()->notNull(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_fin_tx_type_date', 'finance_transaction', ['type', 'due_date']);
            $this->createIndex('idx_fin_tx_status', 'finance_transaction', ['status']);
            $this->createIndex('idx_fin_tx_crm', 'finance_transaction', ['crm_customer_id']);
        }

        if ($this->db->getTableSchema('finance_setting', true) === null) {
            $this->createTable('finance_setting', [
                'id' => $this->primaryKey(),
                'key_name' => $this->string(64)->notNull()->unique(),
                'value_text' => $this->string(255)->notNull()->defaultValue('0'),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->insert('finance_setting', [
                'key_name' => 'initial_cash_cents',
                'value_text' => '15000000', // R$ 150.000,00 default starting runway seed
                'updated_at' => time(),
            ]);
        }

        return true;
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('finance_transaction', true) !== null) {
            $this->dropTable('finance_transaction');
        }
        if ($this->db->getTableSchema('finance_setting', true) !== null) {
            $this->dropTable('finance_setting');
        }
        return true;
    }
}
