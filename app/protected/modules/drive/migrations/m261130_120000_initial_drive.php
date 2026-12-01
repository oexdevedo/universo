<?php

use yii\db\Migration;

/**
 * Creates drive_folder, drive_file and drive_share tables and seeds starter
 * folders for Cursos, Sites and Team documents.
 */
class m261130_120000_initial_drive extends Migration
{
    public function safeUp()
    {
        $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        if ($this->db->getTableSchema('drive_folder', true) === null) {
            $this->createTable('drive_folder', [
                'id' => $this->primaryKey(),
                'parent_id' => $this->integer()->null(),
                'owner_id' => $this->integer()->notNull(),
                'name' => $this->string(180)->notNull(),
                'color' => $this->string(16)->notNull()->defaultValue('#3d5aff'),
                'visibility' => $this->string(20)->notNull()->defaultValue('private'),
                'is_starred' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'is_trashed' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'trashed_at' => $this->integer()->null(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_drive_folder_parent', 'drive_folder', ['parent_id']);
            $this->createIndex('idx_drive_folder_owner', 'drive_folder', ['owner_id']);
            $this->createIndex('idx_drive_folder_visibility', 'drive_folder', ['visibility', 'is_trashed']);
        }

        if ($this->db->getTableSchema('drive_file', true) === null) {
            $this->createTable('drive_file', [
                'id' => $this->primaryKey(),
                'folder_id' => $this->integer()->null(),
                'owner_id' => $this->integer()->notNull(),
                'name' => $this->string(220)->notNull(),
                'original_name' => $this->string(255)->notNull(),
                'stored_name' => $this->string(255)->notNull(),
                'mime_type' => $this->string(120)->notNull()->defaultValue('application/octet-stream'),
                'extension' => $this->string(20)->notNull()->defaultValue(''),
                'media_type' => $this->string(20)->notNull()->defaultValue('other'),
                'size_bytes' => $this->bigInteger()->unsigned()->notNull()->defaultValue(0),
                'description' => $this->string(500)->null(),
                'visibility' => $this->string(20)->notNull()->defaultValue('private'),
                'use_in_courses' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'use_in_sites' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'usage_notes' => $this->string(300)->null(),
                'is_starred' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'is_trashed' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'trashed_at' => $this->integer()->null(),
                'downloads' => $this->integer()->unsigned()->notNull()->defaultValue(0),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_drive_file_folder', 'drive_file', ['folder_id']);
            $this->createIndex('idx_drive_file_owner', 'drive_file', ['owner_id']);
            $this->createIndex('idx_drive_file_media', 'drive_file', ['media_type', 'is_trashed']);
            $this->createIndex('idx_drive_file_usage', 'drive_file', ['use_in_courses', 'use_in_sites', 'is_trashed']);
            $this->createIndex('idx_drive_file_visibility', 'drive_file', ['visibility', 'is_trashed']);
        }

        if ($this->db->getTableSchema('drive_share', true) === null) {
            $this->createTable('drive_share', [
                'id' => $this->primaryKey(),
                'item_type' => $this->string(16)->notNull(),
                'item_id' => $this->integer()->notNull(),
                'user_id' => $this->integer()->notNull(),
                'permission' => $this->string(16)->notNull()->defaultValue('view'),
                'shared_by' => $this->integer()->notNull(),
                'created_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('uq_drive_share_item_user', 'drive_share', ['item_type', 'item_id', 'user_id'], true);
            $this->createIndex('idx_drive_share_user', 'drive_share', ['user_id', 'item_type']);
        }

        // Seed starter folders when empty
        $existingCount = (int)(new \yii\db\Query())->from('drive_folder')->count('*', $this->db);
        if ($existingCount === 0) {
            $ownerId = (int)(new \yii\db\Query())
                ->select('id')
                ->from('user')
                ->orderBy(['id' => SORT_ASC])
                ->scalar($this->db);

            if ($ownerId <= 0) {
                $ownerId = 1;
            }

            $now = time();
            $this->batchInsert('drive_folder', [
                'parent_id', 'owner_id', 'name', 'color', 'visibility',
                'is_starred', 'is_trashed', 'created_at', 'updated_at',
            ], [
                [null, $ownerId, 'Vídeos dos Cursos', '#3d5aff', 'team', 1, 0, $now, $now],
                [null, $ownerId, 'Imagens dos Sites', '#ff7338', 'team', 1, 0, $now, $now],
                [null, $ownerId, 'Documentos da Equipe', '#16a34a', 'team', 0, 0, $now, $now],
            ]);
        }
    }

    public function safeDown()
    {
        $this->dropTable('drive_share');
        $this->dropTable('drive_file');
        $this->dropTable('drive_folder');
    }
}
