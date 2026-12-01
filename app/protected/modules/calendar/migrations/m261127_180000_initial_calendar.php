<?php

use humhub\components\Migration;

class m261127_180000_initial_calendar extends Migration
{
    public function safeUp()
    {
        $eventSchema = $this->db->schema->getTableSchema('calendar_event', true);

        if ($eventSchema === null) {
            $this->createTable('calendar_event', [
                'id' => $this->primaryKey(),
                'title' => $this->string(255)->notNull(),
                'description' => $this->text(),
                'location' => $this->string(255),
                'start_at' => $this->integer()->notNull(),
                'end_at' => $this->integer()->notNull(),
                'all_day' => $this->smallInteger()->notNull()->defaultValue(0),
                'visibility' => $this->string(16)->notNull()->defaultValue('public'),
                'conference_provider' => $this->string(32),
                'conference_url' => $this->string(500),
                'source' => $this->string(32)->notNull()->defaultValue('local'),
                'external_uid' => $this->string(191),
                'external_url' => $this->string(500),
                'created_by' => $this->integer(),
                'updated_by' => $this->integer(),
                'created_at' => $this->integer(),
                'updated_at' => $this->integer(),
            ]);

            $eventSchema = $this->db->schema->getTableSchema('calendar_event', true);
        }

        if ($eventSchema !== null) {
            $indexes = $this->getIndexNames('calendar_event');

            if (!isset($indexes['idx_calendar_event_start'])) {
                $this->createIndex('idx_calendar_event_start', 'calendar_event', ['start_at']);
            }

            if (!isset($indexes['idx_calendar_event_end'])) {
                $this->createIndex('idx_calendar_event_end', 'calendar_event', ['end_at']);
            }

            if (!isset($indexes['idx_calendar_event_author'])) {
                $this->createIndex('idx_calendar_event_author', 'calendar_event', ['created_by']);
            }

            if (!isset($indexes['idx_calendar_event_external'])) {
                $this->createIndex('idx_calendar_event_external', 'calendar_event', ['source', 'external_uid'], true);
            }
        }

        $connectionSchema = $this->db->schema->getTableSchema('calendar_connection', true);

        if ($connectionSchema === null) {
            $this->createTable('calendar_connection', [
                'id' => $this->primaryKey(),
                'provider' => $this->string(32)->notNull(),
                'ics_url' => $this->string(1000),
                'conference_url_template' => $this->string(500),
                'api_key' => $this->string(255),
                'enabled' => $this->smallInteger()->notNull()->defaultValue(1),
                'last_synced_at' => $this->integer(),
                'last_status' => $this->string(500),
                'last_event_count' => $this->integer(),
                'created_by' => $this->integer(),
                'updated_by' => $this->integer(),
                'created_at' => $this->integer(),
                'updated_at' => $this->integer(),
            ]);

            $connectionSchema = $this->db->schema->getTableSchema('calendar_connection', true);
        }

        if ($connectionSchema !== null) {
            $indexes = $this->getIndexNames('calendar_connection');

            if (!isset($indexes['idx_calendar_connection_provider'])) {
                $this->createIndex('idx_calendar_connection_provider', 'calendar_connection', ['provider'], true);
            }
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('calendar_event', true) !== null) {
            $this->dropTable('calendar_event');
        }

        if ($this->db->schema->getTableSchema('calendar_connection', true) !== null) {
            $this->dropTable('calendar_connection');
        }
    }

    /**
     * @return array<string, bool> index names for the given table
     */
    private function getIndexNames(string $table): array
    {
        $names = [];

        foreach ($this->db->schema->getTableIndexes($table, true) as $index) {
            if (!empty($index->name)) {
                $names[$index->name] = true;
            }
        }

        return $names;
    }
}
