<?php

use humhub\helpers\Html;
use humhub\modules\linkhub\models\LinkHub;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $hubs LinkHub[] */
/* @var $landingPages array<int, array{title: string, url: string}> */
/* @var $initialUrl string */
/* @var $initialLabel string */

$renderBase = Url::to(['/linkhub/default/qr-render']);
?>
<div class="linkhub-page">
    <header class="landing-form-header">
        <div>
            <a class="landing-back" href="<?= Url::to(['/sites/default/index', 'tab' => 'links']) ?>">
                <i class="fa fa-arrow-left"></i> Voltar para Sites
            </a>
            <h1>Gerador de QR Code</h1>
            <p>Gere QR Codes escaneáveis em SVG (vetorial para impressão) ou PNG (alta resolução) apontando para qualquer link da empresa.</p>
        </div>
    </header>

    <div class="qr-studio-grid" id="qr-studio" data-render-base="<?= Html::encode($renderBase) ?>">
        <div class="landing-section-card qr-studio-controls">
            <div class="landing-section-head">
                <span class="landing-step-num"><i class="fa fa-link"></i></span>
                <div>
                    <h2>Destino do QR Code</h2>
                    <p>Escolha um link cadastrado ou digite qualquer endereço.</p>
                </div>
            </div>

            <?php if (!empty($hubs) || !empty($landingPages)): ?>
                <div class="landing-field">
                    <label for="qr-preset-select">Escolher link existente da empresa</label>
                    <select id="qr-preset-select">
                        <option value="">— Selecione um agregador, link ou landing page —</option>
                        <?php foreach ($hubs as $h): ?>
                            <optgroup label="Agregador: <?= Html::encode($h->title) ?>">
                                <option value="<?= Html::encode($h->getPublicUrl(true)) ?>" data-label="<?= Html::encode($h->title) ?>">
                                    Página completa: /l/<?= Html::encode($h->slug) ?>
                                </option>
                                <?php foreach ($h->getLinks() as $lnk): ?>
                                    <option value="<?= Html::encode($lnk['url']) ?>" data-label="<?= Html::encode($lnk['label']) ?>">
                                        Link: <?= Html::encode($lnk['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                        <?php if (!empty($landingPages)): ?>
                            <optgroup label="Landing Pages">
                                <?php foreach ($landingPages as $lp): ?>
                                    <option value="<?= Html::encode($lp['url']) ?>" data-label="<?= Html::encode($lp['title']) ?>">
                                        <?= Html::encode($lp['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="landing-field">
                <label for="qr-url-input">URL de destino *</label>
                <input id="qr-url-input"
                       type="url"
                       value="<?= Html::encode($initialUrl ?: 'http://localhost:8080/l/tutu') ?>"
                       placeholder="https://...">
            </div>

            <div class="landing-field">
                <label for="qr-caption-input">Legenda opcional (aparece no SVG)</label>
                <input id="qr-caption-input"
                       type="text"
                       value="<?= Html::encode($initialLabel) ?>"
                       placeholder="Ex.: Escaneie e acesse nossos links">
            </div>

            <div class="landing-field">
                <label>Paleta pronta</label>
                <div class="qr-presets">
                    <button type="button" class="qr-preset-btn is-active" data-fg="#05001a" data-bg="#ffffff">
                        <span class="qr-swatch" style="background:#05001a;border-color:#d5dff7"></span> Azul Tutu
                    </button>
                    <button type="button" class="qr-preset-btn" data-fg="#3d5aff" data-bg="#fffaf5">
                        <span class="qr-swatch" style="background:#3d5aff;border-color:#fffaf5"></span> Taxa Zero
                    </button>
                    <button type="button" class="qr-preset-btn" data-fg="#05001a" data-bg="#d0ff00">
                        <span class="qr-swatch" style="background:#d0ff00;border-color:#05001a"></span> Verdinho
                    </button>
                    <button type="button" class="qr-preset-btn" data-fg="#3248c7" data-bg="#ffffff">
                        <span class="qr-swatch" style="background:#3248c7;border-color:#d5dff7"></span> Zero Dívidas
                    </button>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="qr-fg-input">Cor do código</label>
                    <input id="qr-fg-input" type="color" value="#05001a" class="qr-color-input">
                </div>
                <div class="landing-field">
                    <label for="qr-bg-input">Cor do fundo</label>
                    <input id="qr-bg-input" type="color" value="#ffffff" class="qr-color-input">
                </div>
            </div>
        </div>

        <div class="landing-section-card qr-studio-output">
            <div class="qr-preview-frame" id="qr-preview-frame">
                <img id="qr-preview-img" src="" alt="Pré-visualização do QR Code">
            </div>
            <div class="qr-preview-meta">
                <code id="qr-target-display"></code>
            </div>
            <div class="qr-download-actions">
                <a id="qr-dl-png" class="btn btn-primary" href="#" data-pjax-prevent>
                    <i class="fa fa-download"></i> Baixar PNG (Alta Res.)
                </a>
                <a id="qr-dl-svg" class="btn btn-default" href="#" data-pjax-prevent>
                    <i class="fa fa-file-code-o"></i> Baixar SVG (Vetorial)
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    var root = document.getElementById('qr-studio');
    if (!root || root.dataset.qrInit) return;
    root.dataset.qrInit = '1';

    var base = root.getAttribute('data-render-base');
    var presetSel = document.getElementById('qr-preset-select');
    var urlInp = document.getElementById('qr-url-input');
    var capInp = document.getElementById('qr-caption-input');
    var fgInp = document.getElementById('qr-fg-input');
    var bgInp = document.getElementById('qr-bg-input');
    var img = document.getElementById('qr-preview-img');
    var disp = document.getElementById('qr-target-display');
    var dlPng = document.getElementById('qr-dl-png');
    var dlSvg = document.getElementById('qr-dl-svg');

    function buildUrl(format, download) {
        var target = (urlInp.value || '').trim();
        var fg = (fgInp.value || '#05001a').replace('#', '');
        var bg = (bgInp.value || '#ffffff').replace('#', '');
        var cap = (capInp.value || '').trim();
        var params = new URLSearchParams({
            url: target,
            format: format,
            fg: fg,
            bg: bg,
            caption: cap,
            size: format === 'png' ? '1024' : '480',
            download: download ? '1' : '0'
        });
        return base + '?' + params.toString();
    }

    function update() {
        var target = (urlInp.value || '').trim();
        disp.textContent = target || 'Informe uma URL válida';
        if (!target) return;
        img.src = buildUrl('svg', false);
        dlPng.href = buildUrl('png', true);
        dlSvg.href = buildUrl('svg', true);
    }

    if (presetSel) {
        presetSel.addEventListener('change', function () {
            if (!presetSel.value) return;
            urlInp.value = presetSel.value;
            var opt = presetSel.options[presetSel.selectedIndex];
            if (opt && opt.getAttribute('data-label')) {
                capInp.value = opt.getAttribute('data-label');
            }
            update();
        });
    }

    root.addEventListener('click', function (evt) {
        var btn = evt.target.closest('.qr-preset-btn');
        if (!btn) return;
        root.querySelectorAll('.qr-preset-btn').forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        fgInp.value = btn.getAttribute('data-fg');
        bgInp.value = btn.getAttribute('data-bg');
        update();
    });

    [urlInp, capInp, fgInp, bgInp].forEach(function (el) {
        el.addEventListener('input', update);
        el.addEventListener('change', update);
    });

    update();
})();
JS);
?>
