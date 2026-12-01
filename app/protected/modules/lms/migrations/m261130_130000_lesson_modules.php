<?php

use yii\db\Migration;

/**
 * Adds optional module_title column to lms_lesson so instructors can group
 * lessons into collapsible studio modules in the right-hand course playlist.
 */
class m261130_130000_lesson_modules extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->getTableSchema('lms_lesson', true);

        if ($schema !== null && !isset($schema->columns['module_title'])) {
            $this->addColumn('lms_lesson', 'module_title', $this->string(140)->null()->after('title'));
        }
    }

    public function safeDown()
    {
        $schema = $this->db->getTableSchema('lms_lesson', true);

        if ($schema !== null && isset($schema->columns['module_title'])) {
            $this->dropColumn('lms_lesson', 'module_title');
        }
    }
}
