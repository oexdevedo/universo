<?php

use yii\db\Migration;

class m261130_160000_lead_forms extends Migration
{
    public function safeUp()
    {
        $tableOptions = $this->db->driverName === 'mysql'
            ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB'
            : null;

        if ($this->db->schema->getTableSchema('site_lead_form', true) === null) {
            $this->createTable('site_lead_form', [
                'id' => $this->primaryKey(),
                'title' => $this->string(160)->notNull(),
                'slug' => $this->string(120)->notNull()->unique(),
                'site_id' => $this->integer()->null(),
                'status' => $this->string(20)->notNull()->defaultValue('published'),
                'headline' => $this->string(220)->notNull(),
                'description' => $this->text()->null(),
                'button_label' => $this->string(80)->notNull()->defaultValue('Enviar dados'),
                'success_message' => $this->string(300)->notNull()->defaultValue('Recebemos seus dados! Nossa equipe entrará em contato em breve.'),
                'accent_color' => $this->string(16)->notNull()->defaultValue('#3d5aff'),
                'fields_json' => $this->text()->null(),
                'interest_options' => $this->string(500)->null(),
                'crm_stage' => $this->string(32)->notNull()->defaultValue('lead'),
                'crm_source' => $this->string(32)->notNull()->defaultValue('website'),
                'crm_tags' => $this->string(255)->null(),
                'crm_owner_id' => $this->integer()->null(),
                'submissions_count' => $this->integer()->notNull()->defaultValue(0),
                'views' => $this->integer()->notNull()->defaultValue(0),
                'created_by' => $this->integer()->notNull()->defaultValue(1),
                'updated_by' => $this->integer()->notNull()->defaultValue(1),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_site_lead_form_site', 'site_lead_form', ['site_id']);
            $this->createIndex('idx_site_lead_form_status', 'site_lead_form', ['status']);
        }

        $siteTable = $this->db->schema->getTableSchema('site_page', true);
        if ($siteTable !== null) {
            if (!isset($siteTable->columns['show_lead_form'])) {
                $this->addColumn('site_page', 'show_lead_form', $this->tinyInteger(1)->notNull()->defaultValue(1)->after('show_quick_links'));
            }
            if (!isset($siteTable->columns['lead_form_id'])) {
                $this->addColumn('site_page', 'lead_form_id', $this->integer()->null()->after('show_lead_form'));
            }
        }

        // Seed 3 curated ready-to-use lead capture forms wired directly to CRM
        $now = time();
        $defaultFieldsFull = json_encode([
            'name' => ['enabled' => true, 'required' => true],
            'email' => ['enabled' => true, 'required' => true],
            'whatsapp' => ['enabled' => true, 'required' => true],
            'company' => ['enabled' => true, 'required' => false],
            'role_title' => ['enabled' => true, 'required' => false],
            'account_type' => ['enabled' => false, 'required' => false],
            'city_state' => ['enabled' => false, 'required' => false],
            'interest' => ['enabled' => true, 'required' => false],
            'message' => ['enabled' => true, 'required' => false],
            'lgpd_consent' => ['enabled' => true, 'required' => true],
        ], JSON_UNESCAPED_UNICODE);

        $defaultFieldsDemo = json_encode([
            'name' => ['enabled' => true, 'required' => true],
            'email' => ['enabled' => true, 'required' => true],
            'whatsapp' => ['enabled' => true, 'required' => true],
            'company' => ['enabled' => true, 'required' => false],
            'role_title' => ['enabled' => false, 'required' => false],
            'account_type' => ['enabled' => true, 'required' => false],
            'city_state' => ['enabled' => true, 'required' => false],
            'interest' => ['enabled' => true, 'required' => true],
            'message' => ['enabled' => true, 'required' => false],
            'lgpd_consent' => ['enabled' => true, 'required' => true],
        ], JSON_UNESCAPED_UNICODE);

        $defaultFieldsQuick = json_encode([
            'name' => ['enabled' => true, 'required' => true],
            'email' => ['enabled' => true, 'required' => true],
            'whatsapp' => ['enabled' => true, 'required' => true],
            'company' => ['enabled' => false, 'required' => false],
            'role_title' => ['enabled' => false, 'required' => false],
            'account_type' => ['enabled' => false, 'required' => false],
            'city_state' => ['enabled' => false, 'required' => false],
            'interest' => ['enabled' => true, 'required' => false],
            'message' => ['enabled' => false, 'required' => false],
            'lgpd_consent' => ['enabled' => true, 'required' => true],
        ], JSON_UNESCAPED_UNICODE);

        $seeds = [
            [
                'title' => 'Contato & Orçamento Comercial',
                'slug' => 'contato-comercial',
                'headline' => 'Fale com nossa equipe comercial',
                'description' => 'Preencha seus dados abaixo e receba um atendimento personalizado pelo WhatsApp ou e-mail em poucos minutos.',
                'button_label' => 'Solicitar contato',
                'success_message' => 'Obrigado! Seus dados foram recebidos e nossa equipe comercial já vai falar com você.',
                'accent_color' => '#3d5aff',
                'fields_json' => $defaultFieldsFull,
                'interest_options' => 'Solicitar orçamento, Conhecer planos, Consultoria personalizada, Parceria comercial, Outro assunto',
                'crm_stage' => 'lead',
                'crm_source' => 'website',
                'crm_tags' => 'Site, Contato Comercial',
            ],
            [
                'title' => 'Agendar Demonstração Gratuita',
                'slug' => 'demonstracao-gratuita',
                'headline' => 'Agende sua demonstração gratuita',
                'description' => 'Veja na prática como nossas soluções podem acelerar seus resultados. Sem compromisso.',
                'button_label' => 'Quero minha demonstração',
                'success_message' => 'Demonstração solicitada! Em instantes entraremos em contato para confirmar o melhor horário.',
                'accent_color' => '#6355e8',
                'fields_json' => $defaultFieldsDemo,
                'interest_options' => 'Demonstração ao vivo, Trilha para equipes, Consultoria individual, Plano empresarial',
                'crm_stage' => 'lead',
                'crm_source' => 'website',
                'crm_tags' => 'Site, Demonstração',
            ],
            [
                'title' => 'Captação Rápida & Lista VIP',
                'slug' => 'lista-vip',
                'headline' => 'Entre na lista VIP e receba conteúdos exclusivos',
                'description' => 'Cadastre-se em 30 segundos para receber novidades, aulas abertas e condições especiais.',
                'button_label' => 'Garantir meu acesso',
                'success_message' => 'Cadastro confirmado! Você já está na nossa lista VIP.',
                'accent_color' => '#ff7338',
                'fields_json' => $defaultFieldsQuick,
                'interest_options' => 'Cursos gratuitos, Finanças pessoais, Gestão e produtividade, Novidades da comunidade',
                'crm_stage' => 'lead',
                'crm_source' => 'website',
                'crm_tags' => 'Site, Lista VIP',
            ],
        ];

        $insertedIds = [];
        foreach ($seeds as $seed) {
            $exists = (new \yii\db\Query())->from('site_lead_form')->where(['slug' => $seed['slug']])->scalar($this->db);
            if ($exists) {
                $insertedIds[$seed['slug']] = (int)$exists;
                continue;
            }
            $this->insert('site_lead_form', array_merge($seed, [
                'site_id' => null,
                'status' => 'published',
                'crm_owner_id' => 1,
                'submissions_count' => 0,
                'views' => 0,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
            $insertedIds[$seed['slug']] = (int)$this->db->getLastInsertID();
        }

        // Link the 3 seeded visual demo sites to matching forms so lead capture works out of the box
        if ($siteTable !== null) {
            $siteMap = [
                'modelo-academia' => $insertedIds['lista-vip'] ?? null,
                'modelo-estudio' => $insertedIds['contato-comercial'] ?? null,
                'modelo-vibrante' => $insertedIds['demonstracao-gratuita'] ?? null,
            ];
            foreach ($siteMap as $siteSlug => $formId) {
                if ($formId) {
                    $this->update('site_page', ['show_lead_form' => 1, 'lead_form_id' => $formId], ['slug' => $siteSlug]);
                }
            }
        }
    }

    public function safeDown()
    {
        $siteTable = $this->db->schema->getTableSchema('site_page', true);
        if ($siteTable !== null) {
            if (isset($siteTable->columns['lead_form_id'])) {
                $this->dropColumn('site_page', 'lead_form_id');
            }
            if (isset($siteTable->columns['show_lead_form'])) {
                $this->dropColumn('site_page', 'show_lead_form');
            }
        }
        if ($this->db->schema->getTableSchema('site_lead_form', true) !== null) {
            $this->dropTable('site_lead_form');
        }
    }
}
