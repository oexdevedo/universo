<?php

use humhub\components\Migration;

/**
 * Creates `site_page` table for company websites (External public sites,
 * Internal Intranet portals, and configurable Home site).
 */
class m261130_080000_company_sites extends Migration
{
    public function safeUp()
    {
        if ($this->db->schema->getTableSchema('site_page', true) === null) {
            $this->createTable('site_page', [
                'id' => $this->primaryKey(),
                'title' => $this->string(160)->notNull(),
                'slug' => $this->string(120)->notNull()->unique(),
                'tagline' => $this->string(255),
                'visibility' => $this->string(16)->notNull()->defaultValue('external'),
                'is_home' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'status' => $this->string(16)->notNull()->defaultValue('published'),
                'template' => $this->string(32)->notNull()->defaultValue('corporate'),
                'accent_color' => $this->string(16)->notNull()->defaultValue('#3d5aff'),
                'logo_url' => $this->string(500),
                'hero_badge' => $this->string(100),
                'hero_title' => $this->string(220)->notNull(),
                'hero_subtitle' => $this->text(),
                'hero_image' => $this->string(500),
                'hero_cta_label' => $this->string(80),
                'hero_cta_url' => $this->string(500),
                'hero_secondary_label' => $this->string(80),
                'hero_secondary_url' => $this->string(500),
                'nav_json' => $this->text(),
                'sections_json' => 'LONGTEXT',
                'show_blog' => $this->tinyInteger(1)->notNull()->defaultValue(1),
                'show_quick_links' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'footer_text' => $this->string(300),
                'contact_email' => $this->string(160),
                'contact_phone' => $this->string(80),
                'contact_address' => $this->string(255),
                'views' => $this->integer()->notNull()->defaultValue(0),
                'created_by' => $this->integer()->notNull(),
                'updated_by' => $this->integer()->notNull(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_site_page_visibility', 'site_page', ['visibility', 'status']);
            $this->createIndex('idx_site_page_home', 'site_page', ['is_home', 'status']);
        }

        $count = (int)(new \yii\db\Query())->from('site_page')->count('*', $this->db);
        if ($count === 0) {
            $now = time();
            $ownerId = (int)((new \yii\db\Query())->select('id')->from('user')->orderBy(['id' => SORT_ASC])->scalar($this->db) ?: 1);

            // 1. Starter External Company Website
            $this->insert('site_page', [
                'title' => 'Ex Devedor — Site Institucional',
                'slug' => 'empresa',
                'tagline' => 'Educação financeira e soluções sem juros abusivos',
                'visibility' => 'external',
                'is_home' => 0,
                'status' => 'published',
                'template' => 'corporate',
                'accent_color' => '#3d5aff',
                'logo_url' => '/uploads/icon/icon.png',
                'hero_badge' => 'Site Oficial',
                'hero_title' => 'Liberdade financeira com método, clareza e tecnologia.',
                'hero_subtitle' => 'Ajudamos pessoas e empreendedores a saírem das dívidas, organizarem o caixa e retomarem a paz de espírito.',
                'hero_image' => '',
                'hero_cta_label' => 'Conhecer soluções',
                'hero_cta_url' => '/p/metodo-taxa-zero',
                'hero_secondary_label' => 'Links oficiais',
                'hero_secondary_url' => '/l/tutu',
                'nav_json' => json_encode([
                    ['label' => 'Soluções', 'url' => '#secao-1'],
                    ['label' => 'Resultados', 'url' => '#secao-2'],
                    ['label' => 'Sobre nós', 'url' => '#secao-3'],
                    ['label' => 'Contato', 'url' => '#contato'],
                ], JSON_UNESCAPED_UNICODE),
                'sections_json' => json_encode([
                    [
                        'type' => 'features',
                        'title' => 'Nossas Soluções',
                        'subtitle' => 'Ferramentas práticas para reorganizar finanças pessoais e empresariais.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-shield', 'title' => 'Diagnóstico Financeiro', 'text' => 'Mapeamento completo das dívidas e plano de negociação realista.', 'url' => '/p/metodo-taxa-zero', 'badge' => 'Popular'],
                            ['icon' => 'fa-line-chart', 'title' => 'Gestão para Empreendedores', 'text' => 'Separação entre conta pessoal e caixa da empresa sem complicação.', 'url' => '/l/tutu', 'badge' => 'PJ'],
                            ['icon' => 'fa-graduation-cap', 'title' => 'Trilhas & Mentorias', 'text' => 'Aulas práticas e acompanhamento contínuo com especialistas.', 'url' => '/l/tutu', 'badge' => 'Educação'],
                        ],
                    ],
                    [
                        'type' => 'stats',
                        'title' => 'Impacto Real',
                        'subtitle' => 'Números construídos junto aos nossos clientes.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-users', 'title' => '+15 mil', 'text' => 'Pessoas impactadas pelos nossos conteúdos e métodos', 'url' => '', 'badge' => ''],
                            ['icon' => 'fa-check-circle', 'title' => '98%', 'text' => 'Índice de satisfação nos acompanhamentos', 'url' => '', 'badge' => ''],
                            ['icon' => 'fa-bolt', 'title' => '100% digital', 'text' => 'Atendimento ágil via plataforma e WhatsApp', 'url' => '', 'badge' => ''],
                        ],
                    ],
                    [
                        'type' => 'about',
                        'title' => 'Sobre a Empresa',
                        'subtitle' => 'Nossa missão é devolver tranquilidade financeira para quem quer virar o jogo.',
                        'body' => "Acreditamos que sair das dívidas não precisa ser um processo solitário nem confuso.\n\nCombinamos tecnologia, atendimento humano e educação financeira direta ao ponto para transformar vidas e negócios.",
                        'items' => [],
                    ],
                ], JSON_UNESCAPED_UNICODE),
                'show_blog' => 1,
                'show_quick_links' => 0,
                'footer_text' => '© ' . date('Y') . ' Ex Devedor · Todos os direitos reservados.',
                'contact_email' => 'contato@exdevedor.com.br',
                'contact_phone' => '(11) 99999-0000',
                'contact_address' => 'São Paulo — SP · Atendimento em todo o Brasil',
                'views' => 0,
                'created_by' => $ownerId,
                'updated_by' => $ownerId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // 2. Starter Internal Intranet Portal
            $this->insert('site_page', [
                'title' => 'Intranet da Equipe',
                'slug' => 'intranet',
                'tagline' => 'Central interna de comunicados, processos e atalhos',
                'visibility' => 'internal',
                'is_home' => 0,
                'status' => 'published',
                'template' => 'intranet',
                'accent_color' => '#3d5aff',
                'logo_url' => '/uploads/icon/icon.png',
                'hero_badge' => 'Intranet · Acesso Restrito',
                'hero_title' => 'Bem-vindo ao Portal Interno da Equipe',
                'hero_subtitle' => 'Acesso rápido às rotinas diárias, comunicados oficiais, projetos em andamento e canais de atendimento.',
                'hero_image' => '',
                'hero_cta_label' => 'Abrir Tarefas',
                'hero_cta_url' => '/tasks',
                'hero_secondary_label' => 'Ver Agenda',
                'hero_secondary_url' => '/calendar',
                'nav_json' => json_encode([
                    ['label' => 'Atalhos', 'url' => '#atalhos'],
                    ['label' => 'Comunicados', 'url' => '#secao-1'],
                    ['label' => 'Processos', 'url' => '#secao-2'],
                    ['label' => 'Blog Interno', 'url' => '#blog-recente'],
                ], JSON_UNESCAPED_UNICODE),
                'sections_json' => json_encode([
                    [
                        'type' => 'announcements',
                        'title' => 'Comunicados da Semana',
                        'subtitle' => 'Fique por dentro das prioridades e avisos importantes do time.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-bullhorn', 'title' => 'Alinhamento semanal toda segunda às 09h', 'text' => 'Confira a pauta atualizada na Agenda da Equipe antes da reunião.', 'url' => '/calendar', 'badge' => 'Importante'],
                            ['icon' => 'fa-rocket', 'title' => 'Novo fluxo de CRM e WhatsApp ativo', 'text' => 'Todas as conversas comerciais já podem ser acompanhadas direto no módulo Chat + CRM.', 'url' => '/crm', 'badge' => 'Novidade'],
                        ],
                    ],
                    [
                        'type' => 'features',
                        'title' => 'Manuais e Áreas Internas',
                        'subtitle' => 'Links úteis para o dia a dia da operação.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-check-square-o', 'title' => 'Projetos & Checklists', 'text' => 'Acompanhe os quadros Kanban e checklists de rotina.', 'url' => '/tasks', 'badge' => 'Operação'],
                            ['icon' => 'fa-address-book-o', 'title' => 'Base de Clientes (CRM)', 'text' => 'Pipeline comercial, histórico e exportação de leads.', 'url' => '/crm', 'badge' => 'Comercial'],
                            ['icon' => 'fa-graduation-cap', 'title' => 'Universidade Interna', 'text' => 'Treinamentos, onboarding e trilhas de capacitação.', 'url' => '/lms', 'badge' => 'Cursos'],
                        ],
                    ],
                ], JSON_UNESCAPED_UNICODE),
                'show_blog' => 1,
                'show_quick_links' => 1,
                'footer_text' => 'Intranet Corporativa · Uso exclusivo de membros autenticados.',
                'contact_email' => 'suporte@empresa.local',
                'contact_phone' => 'Ramal interno / Chat da equipe',
                'contact_address' => '',
                'views' => 0,
                'created_by' => $ownerId,
                'updated_by' => $ownerId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('site_page', true) !== null) {
            $this->dropTable('site_page');
        }
    }
}
