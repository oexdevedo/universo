<?php

use yii\db\Migration;

/**
 * Adds video_url and video_poster columns to lms_lesson and repairs
 * legacy double-encoded UTF-8 text in lms_course and lms_lesson rows.
 */
class m261130_110000_lesson_videos extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->getTableSchema('lms_lesson', true);

        if ($schema !== null) {
            if (!isset($schema->columns['video_url'])) {
                $this->addColumn('lms_lesson', 'video_url', $this->string(500)->null()->after('summary'));
            }

            if (!isset($schema->columns['video_poster'])) {
                $this->addColumn('lms_lesson', 'video_poster', $this->string(500)->null()->after('video_url'));
            }
        }

        $this->repairTableEncoding('lms_course', ['title', 'summary', 'description']);
        $this->repairTableEncoding('lms_lesson', ['title', 'summary', 'content', 'check_question', 'check_options']);
    }

    public function safeDown()
    {
        $schema = $this->db->getTableSchema('lms_lesson', true);

        if ($schema !== null) {
            if (isset($schema->columns['video_poster'])) {
                $this->dropColumn('lms_lesson', 'video_poster');
            }

            if (isset($schema->columns['video_url'])) {
                $this->dropColumn('lms_lesson', 'video_url');
            }
        }
    }

    /**
     * Repairs double-encoded UTF-8 mojibake (e.g. "ComunicaÃ§Ã£o" -> "Comunicação")
     * without altering rows that are already clean UTF-8.
     */
    private function repairTableEncoding(string $table, array $columns): void
    {
        if ($this->db->getTableSchema($table, true) === null) {
            return;
        }

        $selectCols = array_merge(['id'], $columns);
        $rows = (new \yii\db\Query())
            ->select($selectCols)
            ->from($table)
            ->all($this->db);

        foreach ($rows as $row) {
            $updates = [];

            foreach ($columns as $column) {
                $original = $row[$column] ?? null;

                if (!is_string($original) || $original === '') {
                    continue;
                }

                $fixed = $this->repairMojibake($original);

                if ($fixed !== $original) {
                    if ($column === 'check_options') {
                        $decoded = json_decode($fixed, true);
                        if (!is_array($decoded)) {
                            continue;
                        }
                    }
                    $updates[$column] = $fixed;
                }
            }

            if (!empty($updates)) {
                $this->update($table, $updates, ['id' => (int)$row['id']]);
            }
        }
    }

    private function repairMojibake(string $value): string
    {
        if (!preg_match('/(?:Ã|Â)[\x{0080}-\x{00BF}]/u', $value)) {
            return $value;
        }

        $converted = mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8');

        return mb_check_encoding($converted, 'UTF-8') ? $converted : $value;
    }
}
