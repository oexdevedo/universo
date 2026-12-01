<?php

use humhub\components\Migration;

class m261127_120000_initial_blog_post extends Migration
{
    public function safeUp()
    {
        $this->createTable('blog_post', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'type' => $this->string(20)->notNull()->defaultValue('news'),
            'summary' => $this->text(),
            'body' => $this->text(),
            'video_url' => $this->string(500),
            'video_file' => $this->string(255),
            'created_by' => $this->integer(),
            'updated_by' => $this->integer(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
            'views' => $this->integer()->notNull()->defaultValue(0),
        ]);

        $this->createIndex('idx_blog_post_type', 'blog_post', 'type');
        $this->createIndex('idx_blog_post_created_at', 'blog_post', 'created_at');
        $this->createIndex('idx_blog_post_created_by', 'blog_post', 'created_by');
    }

    public function safeDown()
    {
        $this->dropTable('blog_post');
    }
}
