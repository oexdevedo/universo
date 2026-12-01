<?php

use humhub\components\Migration;

class m261127_210000_initial_landing_page extends Migration
{
    public function safeUp()
    {
        $this->createTable('landing_page', [
            'id' => $this->primaryKey(),
            'slug' => $this->string(160)->notNull()->unique(),
            'title' => $this->string(255)->notNull(),
            'template' => $this->string(32)->notNull()->defaultValue('studio'),
            'status' => $this->string(20)->notNull()->defaultValue('published'),
            'headline' => $this->string(255)->notNull(),
            'highlight_badge' => $this->string(120),
            'subheadline' => $this->text(),
            'proof_text' => $this->string(255),
            'price_label' => $this->string(80),
            'compare_price' => $this->string(80),
            'primary_cta_label' => $this->string(120),
            'primary_cta_url' => $this->string(500),
            'hero_image' => $this->string(500),
            'gallery_json' => $this->text(),
            'cards_json' => $this->text(),
            'buttons_json' => $this->text(),
            'footer_headline' => $this->string(255),
            'footer_body' => $this->text(),
            'footer_cta_label' => $this->string(120),
            'footer_cta_url' => $this->string(500),
            'footer_note' => $this->string(255),
            'views' => $this->integer()->notNull()->defaultValue(0),
            'clicks' => $this->integer()->notNull()->defaultValue(0),
            'created_by' => $this->integer(),
            'updated_by' => $this->integer(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        $this->createIndex('idx_landing_page_status', 'landing_page', 'status');
        $this->createIndex('idx_landing_page_created_by', 'landing_page', 'created_by');
        $this->createIndex('idx_landing_page_created_at', 'landing_page', 'created_at');

        $now = time();
        $this->insert('landing_page', [
            'slug' => 'metodo-taxa-zero',
            'title' => 'Tutu Academy',
            'template' => 'studio',
            'status' => 'published',
            'headline' => 'Transforme suas finanças e saia das dívidas em 30 dias',
            'highlight_badge' => 'OFERTA DE LANÇAMENTO',
            'subheadline' => 'Um plano prático com planilhas prontas, aulas diretas ao ponto e comunidade ativa para organizar seu dinheiro sem complicação.',
            'proof_text' => '+2.000 alunos ativos · Acesso imediato · Garantia de 7 dias',
            'price_label' => 'R$ 197,00',
            'compare_price' => 'R$ 397,00',
            'primary_cta_label' => 'Garantir minha vaga agora',
            'primary_cta_url' => 'https://pay.exemplo.com/metodo-taxa-zero',
            'hero_image' => '',
            'gallery_json' => json_encode([], JSON_UNESCAPED_UNICODE),
            'cards_json' => json_encode([
                [
                    'title' => 'Plano Essencial',
                    'price' => 'R$ 97,00',
                    'description' => 'Acesso completo às aulas gravadas, planilhas de controle mensal e checklist de quitação.',
                    'image' => '',
                    'cta_label' => 'Começar no Essencial',
                    'cta_url' => 'https://pay.exemplo.com/essencial',
                    'featured' => false,
                ],
                [
                    'title' => 'Plano Completo + Comunidade',
                    'price' => 'R$ 197,00',
                    'description' => 'Tudo do Essencial + encontros mensais ao vivo, suporte na comunidade e bônus exclusivos.',
                    'image' => '',
                    'cta_label' => 'Quero o Plano Completo',
                    'cta_url' => 'https://pay.exemplo.com/completo',
                    'featured' => true,
                ],
                [
                    'title' => 'Mentoria VIP 1:1',
                    'price' => 'R$ 497,00',
                    'description' => 'Diagnóstico individual das suas finanças com plano personalizado de 90 dias.',
                    'image' => '',
                    'cta_label' => 'Agendar Mentoria VIP',
                    'cta_url' => 'https://pay.exemplo.com/vip',
                    'featured' => false,
                ],
            ], JSON_UNESCAPED_UNICODE),
            'buttons_json' => json_encode([
                [
                    'label' => 'Pagar via Pix com 10% OFF',
                    'url' => 'https://pay.exemplo.com/pix',
                    'style' => 'lime',
                ],
                [
                    'label' => 'Falar no WhatsApp antes de comprar',
                    'url' => 'https://wa.me/5511999999999',
                    'style' => 'outline',
                ],
            ], JSON_UNESCAPED_UNICODE),
            'footer_headline' => 'Garantia incondicional de 7 dias',
            'footer_body' => 'Teste o material completo sem risco. Se não fizer sentido para você, devolvemos 100% do seu investimento.',
            'footer_cta_label' => 'Quero garantir meu acesso',
            'footer_cta_url' => 'https://pay.exemplo.com/metodo-taxa-zero',
            'footer_note' => 'Pagamento 100% seguro · Acesso imediato após confirmação',
            'views' => 0,
            'clicks' => 0,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('landing_page');
    }
}
