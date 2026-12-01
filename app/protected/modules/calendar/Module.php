<?php

/**
 * Agenda module.
 *
 * A self-contained calendar for the community: local events, video meeting
 * rooms and read-only synchronisation with external .ics calendars.
 */

namespace humhub\modules\calendar;

class Module extends \humhub\components\Module
{
    public const PROVIDER_GOOGLE = 'google';
    public const PROVIDER_ICALL = 'icall';
    public const PROVIDER_CANDARY = 'candary';
    public const PROVIDER_CALL_COM = 'call_com';
    public const PROVIDER_GOOGLE_MEET = 'google_meet';

    /**
     * Providers that can be connected on the admin page.
     *
     * Each provider may expose a read-only .ics agenda and/or a video room
     * link template. `google` is primarily an agenda source; the other three
     * are primarily video room providers that can also expose an agenda.
     *
     * @return array<string, array{label: string, icon: string, description: string, agenda: bool, conference: bool}>
     */
    public static function getConnections(): array
    {
        return [
            self::PROVIDER_GOOGLE => [
                'label' => 'Google Agenda',
                'icon' => 'fa-google',
                'description' => 'Importe os eventos de uma agenda do Google por endereço .ics (somente leitura).',
                'agenda' => true,
                'conference' => false,
            ],
            self::PROVIDER_ICALL => [
                'label' => 'iCall',
                'icon' => 'fa-phone',
                'description' => 'Gere links de sala do iCall para os eventos e, se desejar, importe a agenda .ics.',
                'agenda' => true,
                'conference' => true,
            ],
            self::PROVIDER_CANDARY => [
                'label' => 'Candary',
                'icon' => 'fa-calendar-check-o',
                'description' => 'Conecte o Candary para criar salas de reunião e importar a agenda .ics.',
                'agenda' => true,
                'conference' => true,
            ],
            self::PROVIDER_CALL_COM => [
                'label' => 'Call.com',
                'icon' => 'fa-phone-square',
                'description' => 'Use o Call.com como sala de conferência dos eventos e como agenda externa.',
                'agenda' => true,
                'conference' => true,
            ],
        ];
    }

    /**
     * Providers that can be attached to an event as a video room.
     *
     * @return array<string, string> provider id => label
     */
    public static function getConferenceProviders(): array
    {
        $providers = [];

        foreach (self::getConnections() as $id => $meta) {
            if ($meta['conference']) {
                $providers[$id] = $meta['label'];
            }
        }

        $providers[self::PROVIDER_GOOGLE_MEET] = 'Google Meet';

        return $providers;
    }

    /**
     * @return array{label: string, icon: string, description: string, agenda: bool, conference: bool}|null
     */
    public static function getProviderMeta(string $provider): ?array
    {
        if ($provider === self::PROVIDER_GOOGLE_MEET) {
            return [
                'label' => 'Google Meet',
                'icon' => 'fa-video-camera',
                'description' => 'Sala de vídeo importada do Google Agenda.',
                'agenda' => false,
                'conference' => true,
            ];
        }

        return self::getConnections()[$provider] ?? null;
    }
}
