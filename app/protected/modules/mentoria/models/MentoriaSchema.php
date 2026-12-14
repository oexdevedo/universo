<?php

namespace humhub\modules\mentoria\models;

use Yii;

/**
 * Garante a criação idempotente das tabelas do módulo Mentoria EX Devedor
 * caso a migration ainda não tenha sido executada via CLI.
 */
class MentoriaSchema
{
    private static bool $checked = false;

    public static function ensureTables(): void
    {
        if (self::$checked) {
            return;
        }
        self::$checked = true;

        $db = Yii::$app->db;
        if ($db->getTableSchema('mentoria_student', true) !== null
            && $db->getTableSchema('mentoria_encounter', true) !== null
            && $db->getTableSchema('mentoria_document', true) !== null) {
            return;
        }

        $migrationFile = dirname(__DIR__) . '/migrations/m261212_180000_initial_mentoria.php';
        if (!class_exists('m261212_180000_initial_mentoria', false) && is_file($migrationFile)) {
            require_once $migrationFile;
        }
        if (class_exists('m261212_180000_initial_mentoria', false)) {
            $mig = new \m261212_180000_initial_mentoria(['db' => $db]);
            $mig->safeUp();
        }
    }
}
