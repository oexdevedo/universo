<?php

/**
 * CRM module — Customer management, Kanban sales pipeline, interaction timeline & CSV export.
 */

namespace humhub\modules\crm;

class Module extends \humhub\components\Module
{
    public const STAGE_LEAD = 'lead';
    public const STAGE_CONTACTED = 'contacted';
    public const STAGE_PROPOSAL = 'proposal';
    public const STAGE_NEGOTIATION = 'negotiation';
    public const STAGE_WON = 'won';
    public const STAGE_LOST = 'lost';

    /**
     * @return array<string, array{label: string, short: string, color: string, icon: string}>
     */
    public static function getStages(): array
    {
        return [
            self::STAGE_LEAD => [
                'label' => 'Novo Lead',
                'short' => 'Lead',
                'color' => '#3d5aff',
                'icon' => 'fa-bolt',
            ],
            self::STAGE_CONTACTED => [
                'label' => 'Em Contato',
                'short' => 'Contato',
                'color' => '#0ea5e9',
                'icon' => 'fa-comments-o',
            ],
            self::STAGE_PROPOSAL => [
                'label' => 'Proposta Enviada',
                'short' => 'Proposta',
                'color' => '#8b5cf6',
                'icon' => 'fa-file-text-o',
            ],
            self::STAGE_NEGOTIATION => [
                'label' => 'Negociação',
                'short' => 'Negociação',
                'color' => '#d97706',
                'icon' => 'fa-handshake-o',
            ],
            self::STAGE_WON => [
                'label' => 'Cliente / Ganho',
                'short' => 'Ganho',
                'color' => '#16a34a',
                'icon' => 'fa-check-circle',
            ],
            self::STAGE_LOST => [
                'label' => 'Perdido',
                'short' => 'Perdido',
                'color' => '#dc2626',
                'icon' => 'fa-times-circle',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function getAccountTypes(): array
    {
        return [
            'personal' => 'Conta Pessoal (PF)',
            'business' => 'Empreendedor (PJ/MEI)',
        ];
    }

    /**
     * @return array<string, array{label: string, icon: string}>
     */
    public static function getSources(): array
    {
        return [
            'tutu' => ['label' => 'App Tutu (API)', 'icon' => 'fa-plug'],
            'whatsapp' => ['label' => 'WhatsApp / Chatwoot', 'icon' => 'fa-whatsapp'],
            'landing' => ['label' => 'Landing Page', 'icon' => 'fa-rocket'],
            'instagram' => ['label' => 'Instagram', 'icon' => 'fa-instagram'],
            'referral' => ['label' => 'Indicação', 'icon' => 'fa-users'],
            'website' => ['label' => 'Site / QR Code', 'icon' => 'fa-globe'],
            'manual' => ['label' => 'Cadastro manual', 'icon' => 'fa-pencil'],
        ];
    }

    /**
     * @return array<string, array{label: string, icon: string}>
     */
    public static function getInteractionTypes(): array
    {
        return [
            'note' => ['label' => 'Nota interna', 'icon' => 'fa-sticky-note-o'],
            'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'fa-whatsapp'],
            'call' => ['label' => 'Ligação', 'icon' => 'fa-phone'],
            'meeting' => ['label' => 'Reunião', 'icon' => 'fa-video-camera'],
            'proposal' => ['label' => 'Proposta / Pagamento', 'icon' => 'fa-credit-card'],
            'email' => ['label' => 'E-mail', 'icon' => 'fa-envelope-o'],
            'stage' => ['label' => 'Mudança de etapa', 'icon' => 'fa-exchange'],
        ];
    }
}
