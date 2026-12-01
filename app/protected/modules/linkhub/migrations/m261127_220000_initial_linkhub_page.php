<?php

use humhub\components\Migration;

class m261127_220000_initial_linkhub_page extends Migration
{
    public function safeUp()
    {
        $this->createTable('linkhub_page', [
            'id' => $this->primaryKey(),
            'slug' => $this->string(160)->notNull()->unique(),
            'title' => $this->string(255)->notNull(),
            'handle' => $this->string(120),
            'bio' => $this->text(),
            'avatar_url' => $this->string(500),
            'theme' => $this->string(32)->notNull()->defaultValue('tutu-light'),
            'status' => $this->string(20)->notNull()->defaultValue('published'),
            'links_json' => $this->text(),
            'socials_json' => $this->text(),
            'footer_note' => $this->string(255),
            'views' => $this->integer()->notNull()->defaultValue(0),
            'total_clicks' => $this->integer()->notNull()->defaultValue(0),
            'created_by' => $this->integer(),
            'updated_by' => $this->integer(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        $this->createIndex('idx_linkhub_page_status', 'linkhub_page', 'status');
        $this->createIndex('idx_linkhub_page_created_by', 'linkhub_page', 'created_by');
        $this->createIndex('idx_linkhub_page_created_at', 'linkhub_page', 'created_at');

        $now = time();
        $this->insert('linkhub_page', [
            'slug' => 'tutu',
            'title' => 'Tutu — Links Oficiais',
            'handle' => '@tutuoficial',
            'bio' => 'Central oficial de links, ofertas, atendimento e materiais da nossa empresa.',
            'avatar_url' => '',
            'theme' => 'tutu-light',
            'status' => 'published',
            'links_json' => json_encode([
                [
                    'id' => 'lnk-oferta',
                    'label' => 'Oferta Especial — Método Taxa Zero',
                    'subtitle' => 'Acesse nossa página de vendas com condição de lançamento',
                    'url' => 'http://localhost:8080/p/metodo-taxa-zero',
                    'icon' => 'fa-rocket',
                    'featured' => true,
                    'clicks' => 0,
                ],
                [
                    'id' => 'lnk-whatsapp',
                    'label' => 'Atendimento via WhatsApp',
                    'subtitle' => 'Tire dúvidas direto com o nosso time comercial',
                    'url' => 'https://wa.me/5511999999999',
                    'icon' => 'fa-whatsapp',
                    'featured' => false,
                    'clicks' => 0,
                ],
                [
                    'id' => 'lnk-site',
                    'label' => 'Site Oficial da Empresa',
                    'subtitle' => 'Conheça todos os nossos produtos e soluções',
                    'url' => 'https://exemplo.com.br',
                    'icon' => 'fa-globe',
                    'featured' => false,
                    'clicks' => 0,
                ],
                [
                    'id' => 'lnk-reuniao',
                    'label' => 'Agendar Demonstração',
                    'subtitle' => 'Escolha o melhor horário na nossa agenda',
                    'url' => 'https://cal.exemplo.com.br/demo',
                    'icon' => 'fa-calendar',
                    'featured' => false,
                    'clicks' => 0,
                ],
            ], JSON_UNESCAPED_UNICODE),
            'socials_json' => json_encode([
                'instagram' => 'https://instagram.com/tutuoficial',
                'whatsapp' => 'https://wa.me/5511999999999',
                'linkedin' => 'https://linkedin.com/company/tutu',
                'website' => 'https://exemplo.com.br',
            ], JSON_UNESCAPED_UNICODE),
            'footer_note' => 'Tutu · Todos os canais oficiais em um só lugar',
            'views' => 0,
            'total_clicks' => 0,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('linkhub_page');
    }
}
