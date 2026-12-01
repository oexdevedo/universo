<?php

use humhub\components\Migration;
use humhub\modules\sites\models\CompanySite;

require_once dirname(__DIR__) . '/models/CompanySite.php';

/**
 * Seeds 3 ready-to-preview Company Site demos showcasing the 3 visual templates:
 * 1) Academia Editorial (`academy`)
 * 2) Estúdio Criativo (`studio`)
 * 3) Escola & Produto Vibrante (`vivid`)
 */
class m261130_100000_seed_three_site_templates extends Migration
{
    public function safeUp()
    {
        if ($this->db->schema->getTableSchema('site_page', true) === null) {
            return;
        }

        $now = time();
        $ownerId = (int)((new \yii\db\Query())->select('id')->from('user')->orderBy(['id' => SORT_ASC])->scalar($this->db) ?: 1);

        $demos = [
            ['template' => CompanySite::TEMPLATE_ACADEMY, 'slug' => 'modelo-academia', 'phone' => '(11) 98888-1001', 'email' => 'academia@empresa.com.br'],
            ['template' => CompanySite::TEMPLATE_STUDIO, 'slug' => 'modelo-estudio', 'phone' => '(11) 98888-2002', 'email' => 'estudio@empresa.com.br'],
            ['template' => CompanySite::TEMPLATE_VIVID, 'slug' => 'modelo-vibrante', 'phone' => '(11) 98888-3003', 'email' => 'escola@empresa.com.br'],
        ];

        foreach ($demos as $idx => $cfg) {
            $exists = (new \yii\db\Query())->from('site_page')->where(['slug' => $cfg['slug']])->exists($this->db);
            if ($exists) {
                continue;
            }
            $preset = CompanySite::getTemplatePreset($cfg['template']);
            if ($preset === null) {
                continue;
            }
            $this->insert('site_page', [
                'title' => $preset['title'],
                'slug' => $cfg['slug'],
                'tagline' => $preset['tagline'],
                'visibility' => CompanySite::VISIBILITY_EXTERNAL,
                'is_home' => 0,
                'status' => CompanySite::STATUS_PUBLISHED,
                'template' => $cfg['template'],
                'accent_color' => $preset['accent_color'],
                'logo_url' => '/uploads/icon/icon.png',
                'hero_badge' => $preset['hero_badge'],
                'hero_title' => $preset['hero_title'],
                'hero_subtitle' => $preset['hero_subtitle'],
                'hero_image' => '',
                'hero_cta_label' => $preset['hero_cta_label'],
                'hero_cta_url' => $preset['hero_cta_url'],
                'hero_secondary_label' => $preset['hero_secondary_label'],
                'hero_secondary_url' => $preset['hero_secondary_url'],
                'nav_json' => json_encode($preset['nav'], JSON_UNESCAPED_UNICODE),
                'sections_json' => json_encode($preset['sections'], JSON_UNESCAPED_UNICODE),
                'show_blog' => 0,
                'show_quick_links' => 0,
                'footer_text' => $preset['footer_text'],
                'contact_email' => $cfg['email'],
                'contact_phone' => $cfg['phone'],
                'contact_address' => 'São Paulo — SP · 100% Online',
                'views' => 0,
                'created_by' => $ownerId,
                'updated_by' => $ownerId,
                'created_at' => $now + $idx,
                'updated_at' => $now + $idx,
            ]);
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('site_page', true) !== null) {
            $this->delete('site_page', ['slug' => ['modelo-academia', 'modelo-estudio', 'modelo-vibrante']]);
        }
    }
}
