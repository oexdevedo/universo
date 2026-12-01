<?php

namespace humhub\modules\drive\widgets;

use humhub\helpers\Html;
use humhub\modules\drive\assets\DrivePickerAsset;
use yii\base\Widget;
use yii\helpers\Url;

/**
 * Reusable Drive Media Picker modal rendered inside Cursos (LMS),
 * Sites da Empresa, and Landing Pages so users can pick videos and images
 * stored in Arquivos (Drive).
 */
class DrivePickerModal extends Widget
{
    public function run()
    {
        DrivePickerAsset::register($this->view);

        $libraryUrl = Url::to(['/drive/default/library']);
        $driveUrl = Url::to(['/drive/default/index']);

        return <<<HTML
<div class="drv-modal drv-picker-modal"
     id="drv-picker-modal"
     data-drv-picker-modal="1"
     data-library-url="{$this->enc($libraryUrl)}"
     data-drive-url="{$this->enc($driveUrl)}"
     aria-hidden="true">
    <div class="drv-modal-backdrop" data-drv-picker-close="1"></div>
    <div class="drv-modal-dialog drv-modal-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="drv-picker-title">
        <header class="drv-modal-head">
            <div>
                <h2 id="drv-picker-title" data-drv-picker-title="1"><i class="fa fa-folder-open-o"></i> Escolher mídia do Drive</h2>
                <p data-drv-picker-subtitle="1">Selecione um arquivo disponível na central de Arquivos.</p>
            </div>
            <button type="button" class="drv-modal-close" data-drv-picker-close="1" aria-label="Fechar"><i class="fa fa-times"></i></button>
        </header>

        <div class="drv-modal-body">
            <div class="drv-picker-toolbar">
                <div class="drv-search-box">
                    <i class="fa fa-search"></i>
                    <input type="search" placeholder="Buscar por nome ou nota de uso..." data-drv-picker-search="1">
                </div>
                <div class="drv-picker-scope" role="group">
                    <button type="button" class="drv-chip is-active" data-drv-picker-scope="tagged">
                        <i class="fa fa-tag"></i> <span data-drv-picker-scope-label="1">Marcados</span>
                    </button>
                    <button type="button" class="drv-chip" data-drv-picker-scope="all">
                        <i class="fa fa-hdd-o"></i> Todos do Drive
                    </button>
                </div>
            </div>

            <div class="drv-picker-grid" data-drv-picker-grid="1"></div>
        </div>

        <footer class="drv-modal-foot drv-picker-foot">
            <a class="btn btn-light btn-sm" href="{$this->enc($driveUrl)}" target="_blank" rel="noopener" data-drv-picker-open-drive="1" data-pjax-prevent>
                <i class="fa fa-external-link"></i> Abrir Arquivos (Drive)
            </a>
            <button type="button" class="btn btn-light" data-drv-picker-close="1">Cancelar</button>
        </footer>
    </div>
</div>
HTML;
    }

    private function enc(string $val): string
    {
        return Html::encode($val);
    }
}
