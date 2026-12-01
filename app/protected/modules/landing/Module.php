<?php

/**
 * Landing Pages module.
 *
 * Allows users to create clean, high-converting sales pages with uploaded
 * images, offer cards, action buttons, and payment/checkout links.
 */

namespace humhub\modules\landing;

use Yii;

class Module extends \humhub\components\Module
{
    public const TEMPLATE_STUDIO = 'studio';
    public const TEMPLATE_EDITORIAL = 'editorial';
    public const TEMPLATE_CLEAN = 'clean';

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function getTemplates(): array
    {
        return [
            self::TEMPLATE_STUDIO => [
                'label' => 'Estúdio Tutu',
                'description' => 'Título centralizado, selo em destaque, faixa de imagens e cards com oferta central em azul.',
            ],
            self::TEMPLATE_EDITORIAL => [
                'label' => 'Editorial Bold',
                'description' => 'Hero em 2 colunas com imagem lateral, cards em alto contraste (branco/escuro) e banner de conversão.',
            ],
            self::TEMPLATE_CLEAN => [
                'label' => 'Vitrine Clean',
                'description' => 'Visual minimalista centralizado com vitrine de imagens, 3 planos e bloco final de garantia.',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function getButtonStyles(): array
    {
        return [
            'primary' => 'Azul Taxa Zero (Principal)',
            'lime' => 'Verdinho do Tutu (Destaque)',
            'dark' => 'Azul Tutu (Escuro)',
            'outline' => 'Contorno limpo',
        ];
    }

    /**
     * Absolute directory for uploaded landing page images.
     */
    public function getUploadPath(): string
    {
        return Yii::getAlias('@webroot') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'landing';
    }

    /**
     * Public URL prefix for uploaded images.
     */
    public function getUploadUrlPrefix(): string
    {
        return '/uploads/landing/';
    }

    /**
     * @return string[]
     */
    public function getAllowedImageExtensions(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    }
}
