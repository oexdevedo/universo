<?php

use humhub\components\Migration;

class m261127_160000_chat_attachments extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->schema->getTableSchema('chat_message', true);

        if ($schema === null) {
            return;
        }

        $columns = [
            'attachment_path' => $this->string(255),
            'attachment_type' => $this->string(16),
            'attachment_name' => $this->string(255),
            'attachment_mime' => $this->string(100),
            'attachment_size' => $this->integer(),
            'attachment_meta' => $this->string(255),
        ];

        foreach ($columns as $name => $definition) {
            if (!$schema->getColumn($name)) {
                $this->addColumn('chat_message', $name, $definition);
            }
        }
    }

    public function safeDown()
    {
        $schema = $this->db->schema->getTableSchema('chat_message', true);

        if ($schema === null) {
            return;
        }

        $names = [
            'attachment_meta',
            'attachment_size',
            'attachment_mime',
            'attachment_name',
            'attachment_type',
            'attachment_path',
        ];

        foreach ($names as $name) {
            if ($schema->getColumn($name)) {
                $this->dropColumn('chat_message', $name);
            }
        }
    }
}
