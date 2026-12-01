<?php

/**
 * LinkHub module — Company Link Aggregator & Offline QR Code Generator.
 */

namespace humhub\modules\linkhub;

use Yii;

class Module extends \humhub\components\Module
{
    public const THEME_LIGHT = 'tutu-light';
    public const THEME_DARK = 'tutu-dark';
    public const THEME_BLUE = 'tutu-blue';

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function getThemes(): array
    {
        return [
            self::THEME_LIGHT => [
                'label' => 'Claro Editorial',
                'description' => 'Cartão Branco Paz de Espírito, botões limpos e destaque em Azul Taxa Zero / Verdinho.',
            ],
            self::THEME_DARK => [
                'label' => 'Azul Tutu Escuro',
                'description' => 'Visual premium escuro (#05001a) com destaque luminoso em Verdinho do Tutu (#d0ff00).',
            ],
            self::THEME_BLUE => [
                'label' => 'Azul Zero Dívidas',
                'description' => 'Fundo vibrante #3248c7 com cartões brancos de alto contraste.',
            ],
        ];
    }

    /**
     * @return array<string, string> icon class => Portuguese label
     */
    public static function getLinkIcons(): array
    {
        return [
            'fa-globe' => 'Site / Link',
            'fa-rocket' => 'Landing Page / Oferta',
            'fa-credit-card' => 'Link de Pagamento / Pix',
            'fa-whatsapp' => 'WhatsApp',
            'fa-instagram' => 'Instagram',
            'fa-shopping-bag' => 'Loja / Catálogo',
            'fa-calendar' => 'Agendar Reunião',
            'fa-youtube-play' => 'YouTube / Vídeo',
            'fa-linkedin' => 'LinkedIn',
            'fa-envelope-o' => 'E-mail',
            'fa-phone' => 'Telefone',
            'fa-map-marker' => 'Endereço / Mapa',
            'fa-file-text-o' => 'Documento / PDF',
            'fa-download' => 'Download',
            'fa-star' => 'Destaque',
        ];
    }

    /**
     * @return array<string, array{label: string, icon: string, placeholder: string}>
     */
    public static function getSocialNetworks(): array
    {
        return [
            'instagram' => ['label' => 'Instagram', 'icon' => 'fa-instagram', 'placeholder' => 'https://instagram.com/suaempresa'],
            'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'fa-whatsapp', 'placeholder' => 'https://wa.me/5511999999999'],
            'linkedin' => ['label' => 'LinkedIn', 'icon' => 'fa-linkedin', 'placeholder' => 'https://linkedin.com/company/suaempresa'],
            'youtube' => ['label' => 'YouTube', 'icon' => 'fa-youtube-play', 'placeholder' => 'https://youtube.com/@suaempresa'],
            'website' => ['label' => 'Site Oficial', 'icon' => 'fa-globe', 'placeholder' => 'https://suaempresa.com.br'],
            'email' => ['label' => 'E-mail', 'icon' => 'fa-envelope-o', 'placeholder' => 'mailto:contato@suaempresa.com.br'],
        ];
    }

    public function getUploadPath(): string
    {
        return Yii::getAlias('@webroot') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'linkhub';
    }

    public function getUploadUrlPrefix(): string
    {
        return '/uploads/linkhub/';
    }

    /**
     * @return string[]
     */
    public function getAllowedImageExtensions(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    }
}
