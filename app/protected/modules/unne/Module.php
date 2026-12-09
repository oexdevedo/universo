<?php

namespace humhub\modules\unne;

use humhub\components\Module as BaseModule;

class Module extends BaseModule
{
    public function getName(): string
    {
        return 'Unne Marketing & WhatsApp';
    }

    public function getDescription(): string
    {
        return 'Central de integração com o servidor Unne (WhatsApp QR Code, sincronização com CRM e disparos em massa).';
    }
}
