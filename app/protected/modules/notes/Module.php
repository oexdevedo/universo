<?php

namespace humhub\modules\notes;

use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public $icon = 'sticky-note-o';

    public function getName()
    {
        return 'Bloco de Notas';
    }

    public function getDescription()
    {
        return 'Bloco de notas em Markdown utilizável globalmente e dentro de qualquer Espaço.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/notes/default/index']);
    }
}
