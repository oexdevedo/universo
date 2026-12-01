<?php

use humhub\components\Migration;

class m261127_220000_initial_lms extends Migration
{
    public function safeUp()
    {
        if ($this->db->schema->getTableSchema('lms_course', true) === null) {
            $this->createTable('lms_course', [
                'id' => $this->primaryKey(),
                'title' => $this->string(180)->notNull(),
                'summary' => $this->string(300)->notNull()->defaultValue(''),
                'description' => $this->text(),
                'category' => $this->string(40)->notNull()->defaultValue('comunicacao'),
                'level' => $this->string(20)->notNull()->defaultValue('iniciante'),
                'duration_minutes' => $this->integer()->notNull()->defaultValue(0),
                'instructor_id' => $this->integer()->notNull(),
                'status' => $this->string(16)->notNull()->defaultValue('published'),
                'position' => $this->integer()->notNull()->defaultValue(0),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_lms_course_status', 'lms_course', ['status']);
            $this->createIndex('idx_lms_course_category', 'lms_course', ['category']);
            $this->createIndex('idx_lms_course_instructor', 'lms_course', ['instructor_id']);
        }

        if ($this->db->schema->getTableSchema('lms_lesson', true) === null) {
            $this->createTable('lms_lesson', [
                'id' => $this->primaryKey(),
                'course_id' => $this->integer()->notNull(),
                'title' => $this->string(180)->notNull(),
                'summary' => $this->string(300)->notNull()->defaultValue(''),
                'content' => $this->text(),
                'duration_minutes' => $this->integer()->notNull()->defaultValue(10),
                'position' => $this->integer()->notNull()->defaultValue(0),
                'check_question' => $this->string(300),
                'check_options' => $this->text(),
                'check_answer' => $this->integer(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_lms_lesson_course', 'lms_lesson', ['course_id', 'position']);
        }

        if ($this->db->schema->getTableSchema('lms_enrollment', true) === null) {
            $this->createTable('lms_enrollment', [
                'id' => $this->primaryKey(),
                'course_id' => $this->integer()->notNull(),
                'user_id' => $this->integer()->notNull(),
                'status' => $this->string(16)->notNull()->defaultValue('active'),
                'certificate_code' => $this->string(40),
                'last_lesson_id' => $this->integer(),
                'enrolled_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
                'completed_at' => $this->integer(),
            ]);

            $this->createIndex('idx_lms_enrollment_unique', 'lms_enrollment', ['course_id', 'user_id'], true);
            $this->createIndex('idx_lms_enrollment_user', 'lms_enrollment', ['user_id', 'status']);
            $this->createIndex('idx_lms_enrollment_course', 'lms_enrollment', ['course_id']);
        }

        if ($this->db->schema->getTableSchema('lms_lesson_completion', true) === null) {
            $this->createTable('lms_lesson_completion', [
                'id' => $this->primaryKey(),
                'lesson_id' => $this->integer()->notNull(),
                'user_id' => $this->integer()->notNull(),
                'completed_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_lms_completion_unique', 'lms_lesson_completion', ['lesson_id', 'user_id'], true);
            $this->createIndex('idx_lms_completion_user', 'lms_lesson_completion', ['user_id']);
        }
    }

    public function safeDown()
    {
        foreach (['lms_lesson_completion', 'lms_enrollment', 'lms_lesson', 'lms_course'] as $table) {
            if ($this->db->schema->getTableSchema($table, true) !== null) {
                $this->dropTable($table);
            }
        }
    }
}
