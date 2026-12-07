<?php

use yii\db\Migration;

class m261205_120000_lms_course_shares extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('lms_course_share', true) !== null) {
            return true;
        }

        $this->createTable('lms_course_share', [
            'id' => $this->primaryKey(),
            'course_id' => $this->integer()->notNull(),
            'target_type' => $this->string(16)->notNull(), // space | group
            'target_id' => $this->integer()->notNull(),
            'shared_by' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'uq_lms_course_share',
            'lms_course_share',
            ['course_id', 'target_type', 'target_id'],
            true
        );
        $this->createIndex('idx_lms_course_share_course', 'lms_course_share', ['course_id']);
        $this->createIndex('idx_lms_course_share_target', 'lms_course_share', ['target_type', 'target_id']);

        return true;
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('lms_course_share', true) !== null) {
            $this->dropTable('lms_course_share');
        }
        return true;
    }
}
