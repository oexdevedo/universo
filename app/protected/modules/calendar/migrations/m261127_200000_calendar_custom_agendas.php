<?php

use humhub\components\Migration;

/**
 * Adds a display name so any external .ics agenda can be configured, beyond
 * the built-in providers.
 */
class m261127_200000_calendar_custom_agendas extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->schema->getTableSchema('calendar_connection', true);

        if ($schema !== null && !isset($schema->columns['label'])) {
            $this->addColumn('calendar_connection', 'label', $this->string(120)->after('provider'));
        }
    }

    public function safeDown()
    {
        $schema = $this->db->schema->getTableSchema('calendar_connection', true);

        if ($schema !== null && isset($schema->columns['label'])) {
            $this->dropColumn('calendar_connection', 'label');
        }
    }
}
