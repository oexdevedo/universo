<?php

use yii\db\Migration;

class m261212_180000_initial_mentoria extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('mentoria_student', true) === null) {
            $this->createTable('mentoria_student', [
                'id' => $this->primaryKey(),
                'name' => $this->string(160)->notNull(),
                'email' => $this->string(160)->null(),
                'phone' => $this->string(60)->null(),
                'whatsapp' => $this->string(60)->null(),
                'cpf_cnpj' => $this->string(40)->null(),
                'profession' => $this->string(120)->null(),
                'city' => $this->string(100)->null(),
                'state' => $this->string(30)->null(),
                'mentor_id' => $this->integer()->null(),
                'crm_customer_id' => $this->integer()->null(),
                'status' => $this->string(32)->notNull()->defaultValue('ativo'),
                'start_date' => $this->date()->notNull(),
                'contract_end_date' => $this->date()->notNull(),
                'contract_months' => $this->integer()->notNull()->defaultValue(10),
                'contract_value' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'contract_notes' => $this->text()->null(),
                'monthly_income' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'monthly_expenses' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'initial_debt_total' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'current_debt_total' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'settled_debt_total' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'negotiated_savings_total' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'emergency_reserve' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'monthly_investment' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'total_invested' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'score_planning' => $this->integer()->notNull()->defaultValue(0),
                'score_debts' => $this->integer()->notNull()->defaultValue(0),
                'score_negotiation' => $this->integer()->notNull()->defaultValue(0),
                'score_investments' => $this->integer()->notNull()->defaultValue(0),
                'mentor_notes' => 'MEDIUMTEXT NULL',
                'questionnaire_json' => 'MEDIUMTEXT NULL',
                'created_by' => $this->integer()->null(),
                'updated_by' => $this->integer()->null(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_mentoria_student_status', 'mentoria_student', 'status');
            $this->createIndex('idx_mentoria_student_contract_end', 'mentoria_student', 'contract_end_date');
            $this->createIndex('idx_mentoria_student_mentor', 'mentoria_student', 'mentor_id');
        }

        if ($this->db->getTableSchema('mentoria_encounter', true) === null) {
            $this->createTable('mentoria_encounter', [
                'id' => $this->primaryKey(),
                'student_id' => $this->integer()->notNull(),
                'encounter_number' => $this->integer()->notNull(),
                'month_number' => $this->integer()->notNull(),
                'phase' => $this->string(32)->notNull()->defaultValue('fase1_dividas'),
                'protocol_code' => $this->string(32)->null(),
                'title' => $this->string(190)->notNull(),
                'status' => $this->string(32)->notNull()->defaultValue('pendente'),
                'scheduled_at' => $this->date()->null(),
                'completed_at' => $this->date()->null(),
                'mentor_protocol' => 'MEDIUMTEXT NULL',
                'attention_points' => 'MEDIUMTEXT NULL',
                'action_plan' => 'MEDIUMTEXT NULL',
                'action_plan_sent' => $this->boolean()->notNull()->defaultValue(0),
                'action_plan_sent_at' => $this->integer()->null(),
                'mentor_notes' => 'MEDIUMTEXT NULL',
                'practical_result' => 'MEDIUMTEXT NULL',
                'debt_settled_in_session' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'savings_in_session' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'knowledge_rating' => $this->integer()->notNull()->defaultValue(0),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_mentoria_enc_student', 'mentoria_encounter', ['student_id', 'encounter_number']);
            $this->createIndex('idx_mentoria_enc_status', 'mentoria_encounter', 'status');
        }

        if ($this->db->getTableSchema('mentoria_document', true) === null) {
            $this->createTable('mentoria_document', [
                'id' => $this->primaryKey(),
                'student_id' => $this->integer()->notNull(),
                'encounter_id' => $this->integer()->null(),
                'category' => $this->string(40)->notNull()->defaultValue('outros'),
                'title' => $this->string(190)->notNull(),
                'description' => $this->text()->null(),
                'file_name' => $this->string(255)->notNull(),
                'file_path' => $this->string(500)->notNull(),
                'file_size' => $this->integer()->notNull()->defaultValue(0),
                'mime_type' => $this->string(120)->null(),
                'impact_debt_settled' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'impact_savings' => $this->decimal(12, 2)->notNull()->defaultValue(0),
                'uploaded_by' => $this->integer()->null(),
                'created_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_mentoria_doc_student', 'mentoria_document', ['student_id', 'category']);
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('mentoria_document', true) !== null) {
            $this->dropTable('mentoria_document');
        }
        if ($this->db->getTableSchema('mentoria_encounter', true) !== null) {
            $this->dropTable('mentoria_encounter');
        }
        if ($this->db->getTableSchema('mentoria_student', true) !== null) {
            $this->dropTable('mentoria_student');
        }
    }
}
