<?php

namespace humhub\modules\sites\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * A customizable Company Website or Internal Intranet Portal.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $tagline
 * @property string $visibility external|internal
 * @property int $is_home
 * @property string $status published|draft
 * @property string $template corporate|intranet|modern
 * @property string $accent_color
 * @property string|null $logo_url
 * @property string|null $hero_badge
 * @property string $hero_title
 * @property string|null $hero_subtitle
 * @property string|null $hero_image
 * @property string|null $hero_cta_label
 * @property string|null $hero_cta_url
 * @property string|null $hero_secondary_label
 * @property string|null $hero_secondary_url
 * @property string|null $nav_json
 * @property string|null $sections_json
 * @property int $show_blog
 * @property int $show_quick_links
 * @property string|null $footer_text
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property string|null $contact_address
 * @property int $views
 * @property int $created_by
 * @property int $updated_by
 * @property int $created_at
 * @property int $updated_at
 */
class CompanySite extends ActiveRecord
{
    public const VISIBILITY_EXTERNAL = 'external';
    public const VISIBILITY_INTERNAL = 'internal';

    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT = 'draft';

    public const TEMPLATE_CORPORATE = 'corporate';
    public const TEMPLATE_INTRANET = 'intranet';
    public const TEMPLATE_MODERN = 'modern';
    public const TEMPLATE_ACADEMY = 'academy';
    public const TEMPLATE_STUDIO = 'studio';
    public const TEMPLATE_VIVID = 'vivid';

    public const VISIBILITIES = [
        self::VISIBILITY_EXTERNAL => [
            'label' => 'Site Externo (Público)',
            'short' => 'Externo',
            'icon' => 'fa-globe',
            'hint' => 'Qualquer pessoa pode acessar pelo link público /site/<slug>, sem precisar de login.',
        ],
        self::VISIBILITY_INTERNAL => [
            'label' => 'Site Interno (Intranet)',
            'short' => 'Intranet',
            'icon' => 'fa-lock',
            'hint' => 'Acesso restrito a membros autenticados. Integrado ao menu lateral da equipe.',
        ],
    ];

    public const TEMPLATES = [
        self::TEMPLATE_ACADEMY => [
            'label' => 'Academia Editorial',
            'desc' => 'Hero com busca e colagem geométrica, catálogo com filtros, mapa da comunidade e banner CTA roxo.',
            'featured' => true,
            'accent' => '#ff7338',
        ],
        self::TEMPLATE_STUDIO => [
            'label' => 'Estúdio Criativo',
            'desc' => 'Título tipográfico centralizado, galeria em 5 pílulas, 3 planos com destaque azul e citação editorial.',
            'featured' => true,
            'accent' => '#3b82f6',
        ],
        self::TEMPLATE_VIVID => [
            'label' => 'Escola & Produto Vibrante',
            'desc' => 'Hero roxo com botão amarelo, benefícios 2×2 numerados, 4 cards coloridos e formulário CTA.',
            'featured' => true,
            'accent' => '#6355e8',
        ],
        self::TEMPLATE_CORPORATE => [
            'label' => 'Institucional Tutu',
            'desc' => 'Visual corporativo com hero em destaque, cards de serviços e rodapé completo.',
            'featured' => false,
            'accent' => '#3d5aff',
        ],
        self::TEMPLATE_INTRANET => [
            'label' => 'Portal Intranet',
            'desc' => 'Focado em produtividade da equipe com atalhos rápidos, comunicados e blog.',
            'featured' => false,
            'accent' => '#3248c7',
        ],
        self::TEMPLATE_MODERN => [
            'label' => 'Vitrine Moderna',
            'desc' => 'Hero escuro de alto impacto com destaque visual forte para marcas e produtos.',
            'featured' => false,
            'accent' => '#05001a',
        ],
    ];

    public const SECTION_TYPES = [
        'features' => 'Cards de Serviços / Recursos',
        'announcements' => 'Comunicados / Avisos',
        'stats' => 'Números / Métricas',
        'about' => 'Texto Institucional / Sobre',
        'cta' => 'Banner de Chamada (CTA)',
    ];

    public const ACCENT_COLORS = [
        '#3d5aff' => 'Azul Taxa Zero',
        '#ff7338' => 'Laranja Editorial',
        '#6355e8' => 'Roxo Vibrante',
        '#3b82f6' => 'Azul Estúdio',
        '#05001a' => 'Azul Tutu',
        '#16a34a' => 'Verde Esmeralda',
    ];

    /**
     * Returns curated starter presets (title, hero, nav, sections) for the 3 featured visual templates.
     */
    public static function getTemplatePreset(string $template): ?array
    {
        if ($template === self::TEMPLATE_ACADEMY) {
            return [
                'title' => 'Academia Editorial',
                'tagline' => 'Cursos interativos e trilhas práticas',
                'accent_color' => '#ff7338',
                'hero_badge' => 'ENSINO INTERATIVO',
                'hero_title' => 'Cursos práticos com os melhores especialistas.',
                'hero_subtitle' => 'Escolha entre dezenas de trilhas de gestão, finanças, marketing, design e vendas para evoluir no seu ritmo.',
                'hero_cta_label' => 'Começar agora',
                'hero_cta_url' => '#secao-2',
                'hero_secondary_label' => 'Explorar catálogo',
                'hero_secondary_url' => '#secao-3',
                'nav' => [
                    ['label' => 'Programas', 'url' => '#secao-1'],
                    ['label' => 'Gratuitos', 'url' => '#secao-2'],
                    ['label' => 'Catálogo', 'url' => '#secao-3'],
                    ['label' => 'Comunidade', 'url' => '#secao-4'],
                ],
                'sections' => [
                    [
                        'type' => 'stats',
                        'title' => 'Nosso Programa',
                        'subtitle' => 'Metodologia direta ao ponto para acelerar sua evolução.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-lightbulb-o', 'title' => 'Pensamento Criativo', 'text' => 'Transforme ideias em projetos executáveis no dia a dia.', 'url' => '', 'badge' => ''],
                            ['icon' => 'fa-trophy', 'title' => 'Plano de Carreira', 'text' => 'Defina metas claras e conquiste resultados mensuráveis.', 'url' => '', 'badge' => ''],
                            ['icon' => 'fa-comments-o', 'title' => 'Comunicação Forte', 'text' => 'Apresente propostas com segurança e clareza.', 'url' => '', 'badge' => ''],
                        ],
                    ],
                    [
                        'type' => 'features',
                        'title' => 'Comece agora com cursos gratuitos',
                        'subtitle' => 'Aulas abertas para você experimentar a plataforma antes de assinar.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-tablet', 'title' => 'Design & Experiência', 'text' => 'Fundamentos práticos de interface e experiência digital.', 'url' => '/lms', 'badge' => 'Gratuito'],
                            ['icon' => 'fa-bullseye', 'title' => 'Gestão de Projetos', 'text' => 'Organize equipes, prazos e entregas sem sobrecarga.', 'url' => '/lms', 'badge' => 'Gratuito'],
                            ['icon' => 'fa-keyboard-o', 'title' => 'Produtividade Ágil', 'text' => 'Rotinas e checklists para multiplicar sua execução.', 'url' => '/lms', 'badge' => 'Gratuito'],
                            ['icon' => 'fa-rocket', 'title' => 'Marketing & SEO', 'text' => 'Atraia clientes de forma previsível e orgânica.', 'url' => '/lms', 'badge' => 'Gratuito'],
                        ],
                    ],
                    [
                        'type' => 'announcements',
                        'title' => 'Explore nossas trilhas completas',
                        'subtitle' => 'Filtre por área e encontre o próximo passo da sua jornada.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-line-chart', 'title' => 'Finanças Pessoais', 'text' => 'Saia das dívidas e monte sua reserva com método.', 'url' => '/p/metodo-taxa-zero', 'badge' => 'Finanças'],
                            ['icon' => 'fa-paint-brush', 'title' => 'Identidade & Conteúdo', 'text' => 'Crie apresentações, carrosséis e páginas de alta conversão.', 'url' => '/lms', 'badge' => 'Design'],
                            ['icon' => 'fa-cogs', 'title' => 'Processos & CRM', 'text' => 'Estruture seu funil comercial do primeiro contato ao fechamento.', 'url' => '/crm', 'badge' => 'Negócios'],
                            ['icon' => 'fa-compass', 'title' => 'Estratégia Digital', 'text' => 'Planejamento trimestral, métricas e crescimento sustentável.', 'url' => '/tasks', 'badge' => 'Estratégia'],
                        ],
                    ],
                    [
                        'type' => 'about',
                        'title' => 'Participe da maior comunidade de aprendizado',
                        'subtitle' => 'Aprenda, compartilhe experiências e troque feedbacks com membros de todo o Brasil.',
                        'body' => 'Conecte-se em tempo real com colegas, mentores e especialistas para tirar dúvidas e acelerar cada conquista.',
                        'items' => [],
                    ],
                    [
                        'type' => 'cta',
                        'title' => 'Entre agora e conquiste seu certificado oficial',
                        'subtitle' => 'Acesso imediato às aulas, materiais práticos e comunidade exclusiva.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-arrow-right', 'title' => 'Garantir minha vaga', 'text' => '', 'url' => '/p/metodo-taxa-zero', 'badge' => ''],
                        ],
                    ],
                ],
                'footer_text' => 'Academia Editorial · Educação prática para equipes e empreendedores.',
            ];
        }

        if ($template === self::TEMPLATE_STUDIO) {
            return [
                'title' => 'Estúdio Criativo',
                'tagline' => 'Formação e comunidade criativa',
                'accent_color' => '#3b82f6',
                'hero_badge' => 'Comunidade & Aulas',
                'hero_title' => 'Eleve o nível do seu trabalho com nossas trilhas',
                'hero_subtitle' => 'Com mais de 2.000 membros ativos e 500+ aulas práticas passo a passo.',
                'hero_cta_label' => 'Entrar agora',
                'hero_cta_url' => '#secao-1',
                'hero_secondary_label' => 'Fale conosco',
                'hero_secondary_url' => '#contato',
                'nav' => [
                    ['label' => 'Início', 'url' => '#topo'],
                    ['label' => 'Trilhas', 'url' => '#secao-1'],
                    ['label' => 'Manifesto', 'url' => '#secao-2'],
                ],
                'sections' => [
                    [
                        'type' => 'features',
                        'title' => 'Nossas Turmas',
                        'subtitle' => 'Escolha o formato ideal que acompanha o seu momento atual.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-pencil-square-o', 'title' => 'Turma Iniciante', 'text' => 'Para quem está começando do zero e quer construir uma base sólida com exercícios guiados.', 'url' => '/lms', 'badge' => 'Essencial'],
                            ['icon' => 'fa-desktop', 'title' => 'Turma Expert', 'text' => 'Para quem já atua na área e quer dominar técnicas avançadas, portfólio e projetos reais.', 'url' => '/p/metodo-taxa-zero', 'badge' => 'Destaque'],
                            ['icon' => 'fa-briefcase', 'title' => 'Turma Corporativa', 'text' => 'Para profissionais e equipes com rotina corrida que precisam aplicar rápido no trabalho.', 'url' => '/l/tutu', 'badge' => 'Equipes'],
                        ],
                    ],
                    [
                        'type' => 'about',
                        'title' => 'Continue criando até encontrar a sua própria audiência',
                        'subtitle' => 'Direção Criativa · Estúdio Oficial',
                        'body' => 'Constância, repertório visual e clareza na execução transformam ideias comuns em marcas inesquecíveis.',
                        'items' => [],
                    ],
                ],
                'footer_text' => '© ' . date('Y') . ' Estúdio Criativo · Todos os direitos reservados.',
            ];
        }

        if ($template === self::TEMPLATE_VIVID) {
            return [
                'title' => 'Escola & Produto Vibrante',
                'tagline' => 'Formação prática 100% online',
                'accent_color' => '#6355e8',
                'hero_badge' => '100% Online · Ao vivo',
                'hero_title' => 'Formação prática e divertida para acelerar resultados reais',
                'hero_subtitle' => "Aprenda criando projetos reais desde a primeira aula.\nTurmas reduzidas com acompanhamento próximo de mentores.",
                'hero_cta_label' => 'Experimentar grátis',
                'hero_cta_url' => '#secao-2',
                'hero_secondary_label' => 'Ver programas',
                'hero_secondary_url' => '#secao-2',
                'nav' => [
                    ['label' => 'Benefícios', 'url' => '#secao-1'],
                    ['label' => 'Programas', 'url' => '#secao-2'],
                    ['label' => 'Contato', 'url' => '#secao-3'],
                ],
                'sections' => [
                    [
                        'type' => 'stats',
                        'title' => 'Com a gente você evolui em várias frentes',
                        'subtitle' => 'Resultados visíveis já nas primeiras semanas de acompanhamento.',
                        'body' => 'Além de dominar a prática, você constrói um portfólio real pronto para o mercado.',
                        'items' => [
                            ['icon' => 'fa-code', 'title' => 'Aprende na prática', 'text' => 'Nada de teoria parada: cada módulo gera uma entrega concreta e aplicável.', 'url' => '', 'badge' => ''],
                            ['icon' => 'fa-puzzle-piece', 'title' => 'Desenvolve lógica e foco', 'text' => 'Metodologia estruturada para resolver problemas complexos passo a passo.', 'url' => '', 'badge' => ''],
                            ['icon' => 'fa-comments', 'title' => 'Suporte próximo', 'text' => 'Mentores respondendo dúvidas e revisando projetos durante toda a jornada.', 'url' => '', 'badge' => ''],
                            ['icon' => 'fa-line-chart', 'title' => 'Evolução mensurável', 'text' => 'Acompanhamento claro do progresso com metas semanais e certificados.', 'url' => '', 'badge' => ''],
                        ],
                    ],
                    [
                        'type' => 'features',
                        'title' => 'Escolha o programa ideal para o seu momento',
                        'subtitle' => 'Quatro trilhas pensadas do nível inicial ao avançado.',
                        'body' => '',
                        'items' => [
                            ['icon' => 'fa-bolt', 'title' => 'Programa Start', 'text' => 'Primeiros passos práticos para dominar fundamentos e criar seus primeiros projetos.', 'url' => '/p/metodo-taxa-zero', 'badge' => 'R$ 197/mês'],
                            ['icon' => 'fa-fire', 'title' => 'Programa Pro', 'text' => 'Aprofundamento com projetos completos, automações e desafios reais de mercado.', 'url' => '/p/metodo-taxa-zero', 'badge' => 'R$ 297/mês'],
                            ['icon' => 'fa-rocket', 'title' => 'Programa Super', 'text' => 'Mentoria em grupo, revisão individual e aceleração de entregas profissionais.', 'url' => '/p/metodo-taxa-zero', 'badge' => 'R$ 397/mês'],
                            ['icon' => 'fa-diamond', 'title' => 'Programa Expert', 'text' => 'Imersão avançada com arquitetura completa, liderança técnica e consultoria.', 'url' => '/p/metodo-taxa-zero', 'badge' => 'R$ 497/mês'],
                        ],
                    ],
                    [
                        'type' => 'cta',
                        'title' => 'Ainda em dúvida sobre qual trilha escolher?',
                        'subtitle' => 'Fale com nossa equipe para uma orientação gratuita e encontre o plano ideal em poucos minutos.',
                        'body' => 'Tempo médio de resposta: 15 minutos pelo WhatsApp ou e-mail.',
                        'items' => [
                            ['icon' => 'fa-paper-plane', 'title' => 'Solicitar orientação gratuita', 'text' => '', 'url' => '/l/tutu', 'badge' => ''],
                        ],
                    ],
                ],
                'footer_text' => '© ' . date('Y') . ' Escola Digital · Formação prática online.',
            ];
        }

        return null;
    }

    public static function tableName()
    {
        return 'site_page';
    }

    public function rules()
    {
        return [
            [['title', 'hero_title'], 'required', 'message' => 'Preencha este campo obrigatório.'],
            [['title'], 'string', 'max' => 160],
            [['slug'], 'string', 'max' => 120],
            [['tagline'], 'string', 'max' => 255],
            [['visibility'], 'in', 'range' => [self::VISIBILITY_EXTERNAL, self::VISIBILITY_INTERNAL]],
            [['status'], 'in', 'range' => [self::STATUS_PUBLISHED, self::STATUS_DRAFT]],
            [['template'], 'in', 'range' => array_keys(self::TEMPLATES)],
            [['accent_color'], 'string', 'max' => 16],
            [['logo_url', 'hero_image', 'hero_cta_url', 'hero_secondary_url'], 'string', 'max' => 500],
            [['hero_badge'], 'string', 'max' => 100],
            [['hero_title'], 'string', 'max' => 220],
            [['hero_subtitle', 'nav_json', 'sections_json'], 'string'],
            [['hero_cta_label', 'hero_secondary_label', 'contact_phone'], 'string', 'max' => 80],
            [['footer_text'], 'string', 'max' => 300],
            [['contact_email'], 'string', 'max' => 160],
            [['contact_address'], 'string', 'max' => 255],
            [['is_home', 'show_blog', 'show_quick_links', 'show_lead_form', 'lead_form_id', 'views', 'created_by', 'updated_by'], 'integer'],
            [['slug'], 'unique', 'message' => 'Este endereço (slug) já está em uso por outro site.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Nome do site',
            'slug' => 'Endereço (slug)',
            'tagline' => 'Subtítulo / Slogan',
            'visibility' => 'Tipo de acesso',
            'is_home' => 'Definir como página inicial (Home)',
            'status' => 'Status',
            'template' => 'Modelo visual',
            'accent_color' => 'Cor principal',
            'logo_url' => 'Logo do site (URL ou upload)',
            'hero_badge' => 'Selo acima do título',
            'hero_title' => 'Título principal (Hero)',
            'hero_subtitle' => 'Texto de apresentação',
            'hero_image' => 'Imagem principal (Hero)',
            'hero_cta_label' => 'Botão principal — texto',
            'hero_cta_url' => 'Botão principal — link',
            'hero_secondary_label' => 'Botão secundário — texto',
            'hero_secondary_url' => 'Botão secundário — link',
            'show_blog' => 'Exibir últimos posts do Blog',
            'show_quick_links' => 'Exibir barra de atalhos internos (Tarefas, Agenda, CRM, Chat)',
            'show_lead_form' => 'Exibir formulário de captura de leads (CRM)',
            'lead_form_id' => 'Formulário de leads vinculado',
            'footer_text' => 'Texto do rodapé',
            'contact_email' => 'E-mail de contato',
            'contact_phone' => 'Telefone / WhatsApp',
            'contact_address' => 'Endereço / Unidade',
        ];
    }

    public function beforeValidate()
    {
        $this->title = trim((string)$this->title);
        $this->hero_title = trim((string)$this->hero_title) ?: $this->title;

        if (empty($this->visibility) || !isset(self::VISIBILITIES[$this->visibility])) {
            $this->visibility = self::VISIBILITY_EXTERNAL;
        }
        if (empty($this->status) || !in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_DRAFT], true)) {
            $this->status = self::STATUS_PUBLISHED;
        }
        if (empty($this->template) || !isset(self::TEMPLATES[$this->template])) {
            $this->template = self::TEMPLATE_CORPORATE;
        }
        if (empty($this->accent_color) || !preg_match('/^#[0-9a-fA-F]{6}$/', (string)$this->accent_color)) {
            $this->accent_color = '#3d5aff';
        }

        $this->is_home = (int)!empty($this->is_home);
        $this->show_blog = (int)!empty($this->show_blog);
        $this->show_quick_links = (int)!empty($this->show_quick_links);
        if ($this->hasAttribute('show_lead_form')) {
            $this->show_lead_form = (int)!empty($this->show_lead_form);
        }
        if ($this->hasAttribute('lead_form_id') && (int)$this->lead_form_id <= 0) {
            $this->lead_form_id = null;
        }

        if ($this->is_home === 1) {
            $this->status = self::STATUS_PUBLISHED;
        }

        $baseSlug = trim((string)$this->slug) !== '' ? (string)$this->slug : $this->title;
        $this->slug = $this->ensureUniqueSlug(self::slugify($baseSlug));

        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        $uid = (int)(Yii::$app->user->id ?: 1);
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            $this->created_by = $this->created_by ?: $uid;
        }
        $this->updated_at = $now;
        $this->updated_by = $uid;

        // Guarantee at most one active Home site
        if ((int)$this->is_home === 1) {
            $cond = $this->id ? ['<>', 'id', (int)$this->id] : [];
            static::updateAll(['is_home' => 0], $cond);
        }

        return true;
    }

    public static function slugify(string $text): string
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $clean = strtr($lower, $map);
        $clean = (string)preg_replace('/[^a-z0-9]+/', '-', $clean);
        $clean = trim($clean, '-');
        return $clean !== '' ? mb_substr($clean, 0, 96, 'UTF-8') : 'site';
    }

    private function ensureUniqueSlug(string $candidate): string
    {
        $slug = $candidate;
        $n = 2;
        while (true) {
            $q = static::find()->where(['slug' => $slug]);
            if ($this->id) {
                $q->andWhere(['<>', 'id', (int)$this->id]);
            }
            if (!$q->exists()) {
                return $slug;
            }
            $slug = mb_substr($candidate, 0, 90, 'UTF-8') . '-' . $n;
            $n++;
        }
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isExternal(): bool
    {
        return $this->visibility === self::VISIBILITY_EXTERNAL;
    }

    public function isInternal(): bool
    {
        return $this->visibility === self::VISIBILITY_INTERNAL;
    }

    public function isHome(): bool
    {
        return (int)$this->is_home === 1;
    }

    public function getVisibilityMeta(): array
    {
        return self::VISIBILITIES[$this->visibility] ?? self::VISIBILITIES[self::VISIBILITY_EXTERNAL];
    }

    public function getTemplateLabel(): string
    {
        return self::TEMPLATES[$this->template]['label'] ?? 'Institucional Tutu';
    }

    public function getPublicUrl(bool $absolute = false): string
    {
        return Url::to(['/sites/public/view', 'slug' => $this->slug], $absolute);
    }

    /**
     * @return array<int, array{label:string, url:string}>
     */
    public function getNavItems(): array
    {
        if (empty($this->nav_json)) {
            return [];
        }
        $decoded = json_decode((string)$this->nav_json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $label = trim((string)($item['label'] ?? ''));
            $url = trim((string)($item['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $out[] = ['label' => $label, 'url' => $url];
            }
        }
        return $out;
    }

    public function setNavItems(array $items): void
    {
        $clean = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $label = trim((string)($item['label'] ?? ''));
            $url = trim((string)($item['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $clean[] = ['label' => $label, 'url' => $url];
            }
        }
        $this->nav_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSections(): array
    {
        if (empty($this->sections_json)) {
            return [];
        }
        $decoded = json_decode((string)$this->sections_json, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setSections(array $sections): void
    {
        $clean = [];
        foreach ($sections as $sec) {
            if (!is_array($sec)) {
                continue;
            }
            $type = (string)($sec['type'] ?? 'features');
            if (!isset(self::SECTION_TYPES[$type])) {
                $type = 'features';
            }
            $title = trim((string)($sec['title'] ?? ''));
            $subtitle = trim((string)($sec['subtitle'] ?? ''));
            $body = trim((string)($sec['body'] ?? ''));
            $rawItems = isset($sec['items']) && is_array($sec['items']) ? $sec['items'] : [];
            $items = [];
            foreach ($rawItems as $it) {
                if (!is_array($it)) {
                    continue;
                }
                $itTitle = trim((string)($it['title'] ?? ''));
                $itText = trim((string)($it['text'] ?? ''));
                if ($itTitle === '' && $itText === '') {
                    continue;
                }
                $items[] = [
                    'icon' => trim((string)($it['icon'] ?? 'fa-star')) ?: 'fa-star',
                    'title' => $itTitle,
                    'text' => $itText,
                    'url' => trim((string)($it['url'] ?? '')),
                    'badge' => trim((string)($it['badge'] ?? '')),
                ];
            }
            if ($title === '' && $body === '' && empty($items)) {
                continue;
            }
            $clean[] = [
                'type' => $type,
                'title' => $title,
                'subtitle' => $subtitle,
                'body' => $body,
                'items' => $items,
            ];
        }
        $this->sections_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    public function canBeEditedBy(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->created_by === (int)$user->id;
    }

    public function canBeViewedBy(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if (!$this->isPublished()) {
            return $this->canBeEditedBy($user);
        }
        if ($this->isInternal() && $user === null) {
            return false;
        }
        return true;
    }

    /**
     * Returns the currently active published Home site (internal or external).
     */
    public static function findHomeSite(): ?self
    {
        try {
            if (static::getDb()->schema->getTableSchema(static::tableName(), false) === null) {
                return null;
            }
            return static::find()
                ->where(['is_home' => 1, 'status' => self::STATUS_PUBLISHED])
                ->orderBy(['updated_at' => SORT_DESC])
                ->one();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getActiveLeadForm(): ?LeadForm
    {
        return LeadForm::resolveForSite($this);
    }

    /**
     * Returns the public (External + Published) Home site for guests.
     * Prefers the site explicitly marked as Home; otherwise falls back to the
     * primary published External site so visitors always land on the public site
     * before the login screen.
     */
    public static function findPublicHomeSite(): ?self
    {
        $site = static::findHomeSite();
        if ($site !== null && $site->isExternal()) {
            return $site;
        }
        try {
            return static::find()
                ->where([
                    'visibility' => self::VISIBILITY_EXTERNAL,
                    'status' => self::STATUS_PUBLISHED,
                ])
                ->orderBy(['is_home' => SORT_DESC, 'id' => SORT_ASC])
                ->one();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
