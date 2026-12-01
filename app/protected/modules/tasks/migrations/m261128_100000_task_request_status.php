<?php

use humhub\components\Migration;

/**
 * Adds task request tracking (`request_status`) to the `task` table
 * and repairs any double-encoded UTF-8 titles from legacy seed data.
 */
class m261128_100000_task_request_status extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->schema->getTableSchema('task', true);
        if ($schema === null) {
            return;
        }

        if ($schema->getColumn('request_status') === null) {
            $this->addColumn(
                'task',
                'request_status',
                $this->string(16)->notNull()->defaultValue('none')->after('priority')
            );
            $this->createIndex('idx_task_request', 'task', ['assignee_id', 'request_status']);

            // Mark active tasks delegated by another user as pending requests
            $this->execute(
                "UPDATE `task` SET `request_status` = 'pending'
                 WHERE `creator_id` <> `assignee_id` AND `status` <> 'done'"
            );
        }

        // Fix legacy double-encoded UTF-8 strings (e.g. "formulÃ¡rio" -> "formulário")
        $rows = (new \yii\db\Query())
            ->select(['id', 'title', 'description'])
            ->from('task')
            ->all($this->db);

        foreach ($rows as $row) {
            $updates = [];
            foreach (['title', 'description'] as $col) {
                $val = $row[$col];
                if (!is_string($val) || $val === '') {
                    continue;
                }
                if (preg_match('/(?:Ã|Â)[\x{0080}-\x{00BF}]/u', $val)) {
                    $fixed = @mb_convert_encoding($val, 'ISO-8859-1', 'UTF-8');
                    if (is_string($fixed) && $fixed !== '' && mb_check_encoding($fixed, 'UTF-8')) {
                        $updates[$col] = $fixed;
                    }
                }
            }
            if (!empty($updates)) {
                $this->update('task', $updates, ['id' => (int)$row['id']]);
            }
        }
    }

    public function safeDown()
    {
        $schema = $this->db->schema->getTableSchema('task', true);
        if ($schema !== null && $schema->getColumn('request_status') !== null) {
            $this->dropIndex('idx_task_request', 'task');
            $this->dropColumn('task', 'request_status');
        }
    }
}
