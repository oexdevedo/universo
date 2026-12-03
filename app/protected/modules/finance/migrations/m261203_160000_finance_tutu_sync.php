<?php

use yii\db\Migration;

class m261203_160000_finance_tutu_sync extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->getTableSchema('finance_transaction', true);
        if ($schema === null) {
            return true;
        }
        if ($schema->getColumn('source') === null) {
            $this->addColumn('finance_transaction', 'source', $this->string(24)->notNull()->defaultValue('manual')->after('type'));
        }
        if ($schema->getColumn('external_id') === null) {
            $this->addColumn('finance_transaction', 'external_id', $this->string(120)->null()->after('source'));
            $this->createIndex('idx_fin_tx_source_ext', 'finance_transaction', ['source', 'external_id']);
        }
        return true;
    }

    public function safeDown()
    {
        $schema = $this->db->getTableSchema('finance_transaction', true);
        if ($schema !== null) {
            if ($schema->getColumn('external_id') !== null) {
                $this->dropIndex('idx_fin_tx_source_ext', 'finance_transaction');
                $this->dropColumn('finance_transaction', 'external_id');
            }
            if ($schema->getColumn('source') !== null) {
                $this->dropColumn('finance_transaction', 'source');
            }
        }
        return true;
    }
}
