<?php

namespace humhub\modules\mentoria;

use humhub\modules\mentoria\components\TutuSupabaseAuthClient;
use humhub\modules\user\authclient\Collection;

class Events
{
    /**
     * Registra o AuthClient do Tutu (Supabase Auth) na coleção de login do HumHub,
     * permitindo que alunos entrem na plataforma usando a mesma senha do Tutu.
     */
    public static function onAuthClientCollectionInit($event): void
    {
        /** @var Collection $collection */
        $collection = $event->sender;
        if (!$collection->hasClient(TutuSupabaseAuthClient::ID)) {
            $collection->setClient(TutuSupabaseAuthClient::ID, [
                'class' => TutuSupabaseAuthClient::class,
            ]);
        }
    }
}
