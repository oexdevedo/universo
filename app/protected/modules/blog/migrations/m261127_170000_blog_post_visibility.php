<?php

use humhub\components\Migration;

/**
 * Adds per-post visibility to the blog.
 *
 * `public`  - visible to every logged-in user (and guests when guest access is enabled)
 * `private` - visible only to the author and system administrators
 */
class m261127_170000_blog_post_visibility extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->schema->getTableSchema('blog_post', true);

        if ($schema === null) {
            return;
        }

        if (!$schema->getColumn('visibility')) {
            $this->addColumn('blog_post', 'visibility', $this->string(16)->notNull()->defaultValue('public'));
        }

        try {
            $this->createIndex('idx_blog_post_visibility', 'blog_post', 'visibility');
        } catch (\Throwable $e) {
            // Index already exists on an idempotent re-run.
        }
    }

    public function safeDown()
    {
        $schema = $this->db->schema->getTableSchema('blog_post', true);

        if ($schema === null) {
            return;
        }

        try {
            $this->dropIndex('idx_blog_post_visibility', 'blog_post');
        } catch (\Throwable $e) {
            // Index already removed.
        }

        if ($schema->getColumn('visibility')) {
            $this->dropColumn('blog_post', 'visibility');
        }
    }
}
