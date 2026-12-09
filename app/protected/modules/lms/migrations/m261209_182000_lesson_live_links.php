<?php

use yii\db\Migration;

class m261209_182000_lesson_live_links extends Migration
{
    public function safeUp()
    {
        $table = $this->db->getTableSchema('lms_lesson', true);
        if ($table === null) {
            return;
        }
        if (!isset($table->columns['live_url'])) {
            $this->addColumn('lms_lesson', 'live_url', $this->string(500)->null()->after('video_poster'));
        }
        if (!isset($table->columns['live_scheduled_at'])) {
            $this->addColumn('lms_lesson', 'live_scheduled_at', $this->string(40)->null()->after('live_url'));
        }
    }

    public function safeDown()
    {
        $table = $this->db->getTableSchema('lms_lesson', true);
        if ($table === null) {
            return;
        }
        if (isset($table->columns['live_scheduled_at'])) {
            $this->dropColumn('lms_lesson', 'live_scheduled_at');
        }
        if (isset($table->columns['live_url'])) {
            $this->dropColumn('lms_lesson', 'live_url');
        }
    }
}
