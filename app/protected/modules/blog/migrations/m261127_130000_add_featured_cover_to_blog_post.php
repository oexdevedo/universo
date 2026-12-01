<?php

use humhub\components\Migration;

class m261127_130000_add_featured_cover_to_blog_post extends Migration
{
    public function safeUp()
    {
        $this->addColumn('blog_post', 'featured', $this->boolean()->notNull()->defaultValue(false));
        $this->addColumn('blog_post', 'cover_image', $this->string(255));
        $this->createIndex('idx_blog_post_featured', 'blog_post', 'featured');
    }

    public function safeDown()
    {
        $this->dropIndex('idx_blog_post_featured', 'blog_post');
        $this->dropColumn('blog_post', 'cover_image');
        $this->dropColumn('blog_post', 'featured');
    }
}
