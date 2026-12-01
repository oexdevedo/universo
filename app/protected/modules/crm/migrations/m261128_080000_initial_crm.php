<?php

use humhub\components\Migration;

class m261128_080000_initial_crm extends Migration
{
    public function safeUp()
    {
        $this->createTable('crm_customer', [
            'id' => $this->primaryKey(),
            'name' => $this->string(180)->notNull(),
            'company' => $this->string(180),
            'role_title' => $this->string(120),
            'account_type' => $this->string(20)->notNull()->defaultValue('personal'),
            'document' => $this->string(40),
            'email' => $this->string(180),
            'phone' => $this->string(40),
            'whatsapp' => $this->string(40),
            'instagram' => $this->string(120),
            'website' => $this->string(255),
            'city' => $this->string(100),
            'state' => $this->string(10),
            'stage' => $this->string(30)->notNull()->defaultValue('lead'),
            'source' => $this->string(30)->notNull()->defaultValue('whatsapp'),
            'deal_value' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'tags' => $this->string(255),
            'next_followup' => $this->date(),
            'notes' => $this->text(),
            'chatwoot_conversation_id' => $this->integer(),
            'owner_id' => $this->integer(),
            'created_by' => $this->integer(),
            'updated_by' => $this->integer(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        $this->createIndex('idx_crm_customer_stage', 'crm_customer', 'stage');
        $this->createIndex('idx_crm_customer_account_type', 'crm_customer', 'account_type');
        $this->createIndex('idx_crm_customer_owner', 'crm_customer', 'owner_id');
        $this->createIndex('idx_crm_customer_followup', 'crm_customer', 'next_followup');

        $this->createTable('crm_interaction', [
            'id' => $this->primaryKey(),
            'customer_id' => $this->integer()->notNull(),
            'type' => $this->string(30)->notNull()->defaultValue('note'),
            'body' => $this->text()->notNull(),
            'created_by' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_crm_interaction_customer', 'crm_interaction', 'customer_id');
        $this->createIndex('idx_crm_interaction_created', 'crm_interaction', 'created_at');

        $now = time();
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', $now + 86400);
        $in3Days = date('Y-m-d', $now + 86400 * 3);

        $seeds = [
            [
                'name' => 'Fernanda Oliveira',
                'company' => 'Ateliê Fernanda',
                'role_title' => 'Fundadora',
                'account_type' => 'business',
                'document' => '34.512.890/0001-12',
                'email' => 'fernanda@ateliefernanda.com.br',
                'phone' => '(11) 98421-3310',
                'whatsapp' => '5511984213310',
                'instagram' => '@ateliefernanda',
                'website' => 'https://ateliefernanda.com.br',
                'city' => 'São Paulo',
                'state' => 'SP',
                'stage' => 'negotiation',
                'source' => 'whatsapp',
                'deal_value' => 197.00,
                'tags' => 'pix, plano-completo, quente',
                'next_followup' => $today,
                'notes' => 'Demonstrou interesse imediato no Plano Completo + Comunidade via WhatsApp.',
                'chatwoot_conversation_id' => 9001,
                'owner_id' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now - 7200,
                'updated_at' => $now - 1800,
            ],
            [
                'name' => 'Carlos Eduardo',
                'company' => 'CE Soluções Digitais MEI',
                'role_title' => 'Empreendedor',
                'account_type' => 'business',
                'document' => '41.209.331/0001-88',
                'email' => 'carlos@cesolucoes.com.br',
                'phone' => '(21) 97112-8840',
                'whatsapp' => '5521971128840',
                'instagram' => '@cedigital',
                'website' => '',
                'city' => 'Rio de Janeiro',
                'state' => 'RJ',
                'stage' => 'contacted',
                'source' => 'whatsapp',
                'deal_value' => 497.00,
                'tags' => 'mei, mentoria-vip, conta-empreendedor',
                'next_followup' => $tomorrow,
                'notes' => 'Já usa a conta pessoal e quer migrar para Empreendedor + Mentoria VIP.',
                'chatwoot_conversation_id' => 9002,
                'owner_id' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now - 14400,
                'updated_at' => $now - 3600,
            ],
            [
                'name' => 'Mariana Silveira',
                'company' => '',
                'role_title' => 'Analista Financeira',
                'account_type' => 'personal',
                'document' => '',
                'email' => 'mariana.silveira@exemplo.com.br',
                'phone' => '(31) 99812-4405',
                'whatsapp' => '5531998124405',
                'instagram' => '@marisilveira',
                'website' => '',
                'city' => 'Belo Horizonte',
                'state' => 'MG',
                'stage' => 'lead',
                'source' => 'landing',
                'deal_value' => 97.00,
                'tags' => 'landing-taxa-zero, pf',
                'next_followup' => $tomorrow,
                'notes' => 'Chegou pela Landing Page Método Taxa Zero buscando o Plano Essencial.',
                'chatwoot_conversation_id' => null,
                'owner_id' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now - 28800,
                'updated_at' => $now - 28800,
            ],
            [
                'name' => 'Ricardo Almeida',
                'company' => 'Almeida Café & Padaria',
                'role_title' => 'Sócio-diretor',
                'account_type' => 'business',
                'document' => '19.882.104/0001-50',
                'email' => 'ricardo@almeidacafe.com.br',
                'phone' => '(41) 99123-7741',
                'whatsapp' => '5541991237741',
                'instagram' => '@almeidacafe',
                'website' => 'https://almeidacafe.com.br',
                'city' => 'Curitiba',
                'state' => 'PR',
                'stage' => 'proposal',
                'source' => 'referral',
                'deal_value' => 1200.00,
                'tags' => 'b2b, pacote-equipe',
                'next_followup' => $in3Days,
                'notes' => 'Enviamos proposta para 5 acessos corporativos e consultoria de fluxo de caixa.',
                'chatwoot_conversation_id' => null,
                'owner_id' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now - 86400 * 2,
                'updated_at' => $now - 43200,
            ],
            [
                'name' => 'Juliana Mendes',
                'company' => 'Studio JM Estética',
                'role_title' => 'Proprietária',
                'account_type' => 'business',
                'document' => '28.441.902/0001-33',
                'email' => 'juliana@studiojm.com.br',
                'phone' => '(31) 99204-1102',
                'whatsapp' => '5531992041102',
                'instagram' => '@studiojm',
                'website' => '',
                'city' => 'Belo Horizonte',
                'state' => 'MG',
                'stage' => 'won',
                'source' => 'instagram',
                'deal_value' => 497.00,
                'tags' => 'cliente-ativo, mentoria-vip',
                'next_followup' => null,
                'notes' => 'Pagamento confirmado via Pix. Já concluiu o curso e emitiu o certificado.',
                'chatwoot_conversation_id' => 9003,
                'owner_id' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now - 86400 * 6,
                'updated_at' => $now - 86400,
            ],
        ];

        foreach ($seeds as $row) {
            $this->insert('crm_customer', $row);
        }

        $this->insert('crm_interaction', [
            'customer_id' => 1,
            'type' => 'whatsapp',
            'body' => 'Cliente pediu o link de pagamento Pix para o Plano Completo + Comunidade.',
            'created_by' => 1,
            'created_at' => $now - 1800,
        ]);
        $this->insert('crm_interaction', [
            'customer_id' => 4,
            'type' => 'proposal',
            'body' => 'Proposta enviada por e-mail e WhatsApp no valor de R$ 1.200,00 (5 licenças).',
            'created_by' => 1,
            'created_at' => $now - 43200,
        ]);
        $this->insert('crm_interaction', [
            'customer_id' => 5,
            'type' => 'stage',
            'body' => 'Etapa alterada para Cliente / Ganho após confirmação do Pix.',
            'created_by' => 1,
            'created_at' => $now - 86400,
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('crm_interaction');
        $this->dropTable('crm_customer');
    }
}
