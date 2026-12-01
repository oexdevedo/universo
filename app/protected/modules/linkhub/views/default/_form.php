<?php

use humhub\helpers\Html;
use humhub\modules\linkhub\models\LinkHub;
use humhub\modules\linkhub\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $hub LinkHub */
/* @var $isCreate bool */
/* @var $landingPages array<int, array{title: string, url: string}> */

$themes = Module::getThemes();
$icons = Module::getLinkIcons();
$socialsMeta = Module::getSocialNetworks();
$links = $hub->getLinks();
$socials = $hub->getSocials();
$uploadUrl = Url::to(['/linkhub/default/upload-avatar']);
$qrStudioBase = Url::to(['/linkhub/default/qrcode']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

if ($isCreate && empty($links)) {
    $links = [
        [
            'id' => 'lnk-1',
            'label' => 'Site Oficial',
            'subtitle' => 'Conheça nossos produtos e serviços',
            'url' => 'https://',
            'icon' => 'fa-globe',
            'featured' => true,
            'clicks' => 0,
        ],
        [
            'id' => 'lnk-2',
            'label' => 'Atendimento no WhatsApp',
            'subtitle' => 'Fale agora com a nossa equipe',
            'url' => 'https://wa.me/55',
            'icon' => 'fa-whatsapp',
            'featured' => false,
            'clicks' => 0,
        ],
    ];
}
?>
<div class="linkhub-page">
    <header class="landing-form-header">
        <div>
            <a class="landing-back" href="<?= Url::to(['/sites/default/index', 'tab' => 'links']) ?>">
                <i class="fa fa-arrow-left"></i> Voltar para Sites (Agregador de Links)
            </a>
            <h1><?= $isCreate ? 'Criar Agregador de Links' : 'Editar Agregador de Links' ?></h1>
            <p>Monte a central de links da empresa. O link público e o QR Code são gerados automaticamente.</p>
        </div>

        <?php if (!$isCreate): ?>
            <div class="linkhub-header-btns">
                <a class="btn btn-default"
                   href="<?= Url::to(['/linkhub/default/qrcode', 'url' => $hub->getPublicUrl(true), 'label' => $hub->title]) ?>">
                    <i class="fa fa-qrcode"></i> QR Code
                </a>
                <a class="btn btn-default"
                   href="<?= Html::encode($hub->getPublicUrl(false)) ?>"
                   target="_blank"
                   rel="noopener"
                   data-pjax-prevent>
                    <i class="fa fa-external-link"></i> Ver página pública
                </a>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($hub->hasErrors()): ?>
        <div class="landing-alert landing-alert--error" role="alert">
            <strong>Corrija os campos abaixo:</strong>
            <ul>
                <?php foreach ($hub->getFirstErrors() as $err): ?>
                    <li><?= Html::encode($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post"
          class="landing-builder-grid"
          id="linkhub-builder-form"
          data-upload-url="<?= Html::encode($uploadUrl) ?>"
          data-qr-studio="<?= Html::encode($qrStudioBase) ?>"
          data-csrf-param="<?= Html::encode($csrfParam) ?>"
          data-csrf-token="<?= Html::encode($csrfToken) ?>">
        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">

        <div class="landing-builder-editor">
            <!-- 1. Perfil da Empresa -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">1</span>
                    <div>
                        <h2>Perfil da Empresa</h2>
                        <p>Nome, logo, descrição e endereço público do agregador.</p>
                    </div>
                </div>

                <div class="landing-field-row">
                    <div class="landing-field">
                        <label for="lh-title">Nome da empresa / página *</label>
                        <input id="lh-title"
                               type="text"
                               name="LinkHub[title]"
                               value="<?= Html::encode($hub->title) ?>"
                               placeholder="Ex.: Tutu — Links Oficiais"
                               required
                               data-lh-sync="title">
                    </div>

                    <div class="landing-field">
                        <label for="lh-slug">Endereço público (/l/...)</label>
                        <div class="landing-slug-wrap">
                            <span>/l/</span>
                            <input id="lh-slug"
                                   type="text"
                                   name="LinkHub[slug]"
                                   value="<?= Html::encode($hub->slug) ?>"
                                   placeholder="sua-empresa"
                                   data-lh-sync="slug">
                        </div>
                    </div>
                </div>

                <div class="landing-field-row">
                    <div class="landing-field">
                        <label for="lh-handle">Arroba ou subtítulo</label>
                        <input id="lh-handle"
                               type="text"
                               name="LinkHub[handle]"
                               value="<?= Html::encode($hub->handle) ?>"
                               placeholder="Ex.: @suaempresa"
                               data-lh-sync="handle">
                    </div>

                    <div class="landing-field">
                        <label for="lh-status">Visibilidade</label>
                        <select id="lh-status" name="LinkHub[status]">
                            <?php foreach (LinkHub::getStatusOptions() as $val => $lbl): ?>
                                <option value="<?= Html::encode($val) ?>"<?= $hub->status === $val ? ' selected' : '' ?>>
                                    <?= Html::encode($lbl) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="landing-field">
                    <label for="lh-bio">Bio / descrição curta</label>
                    <textarea id="lh-bio"
                              name="LinkHub[bio]"
                              rows="2"
                              placeholder="Apresente sua empresa em 1 ou 2 linhas."
                              data-lh-sync="bio"><?= Html::encode($hub->bio) ?></textarea>
                </div>

                <div class="landing-field">
                    <label for="lh-avatar">Logo / Avatar (envie do computador ou cole uma URL)</label>
                    <div class="landing-media-input">
                        <input id="lh-avatar"
                               type="text"
                               name="LinkHub[avatar_url]"
                               value="<?= Html::encode($hub->avatar_url) ?>"
                               placeholder="https://... ou clique em Enviar"
                               data-lh-sync="avatar_url">
                        <label class="landing-upload-btn">
                            <i class="fa fa-upload"></i> Enviar logo
                            <input type="file" accept="image/*" class="lh-upload-trigger" hidden>
                        </label>
                    </div>
                </div>

                <div class="landing-field">
                    <label>Tema visual da página</label>
                    <div class="landing-template-picker">
                        <?php foreach ($themes as $tId => $tMeta): ?>
                            <label class="landing-template-opt<?= $hub->theme === $tId ? ' is-selected' : '' ?>">
                                <input type="radio"
                                       name="LinkHub[theme]"
                                       value="<?= Html::encode($tId) ?>"
                                       <?= $hub->theme === $tId ? 'checked' : '' ?>
                                       data-lh-sync="theme">
                                <strong><?= Html::encode($tMeta['label']) ?></strong>
                                <span><?= Html::encode($tMeta['description']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- 2. Links da Empresa -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">2</span>
                    <div>
                        <h2>Links da Empresa</h2>
                        <p>Adicione quantos botões quiser (site, WhatsApp, checkout, landing pages, catálogo).</p>
                    </div>
                    <button type="button" class="landing-add-btn" id="lh-add-link">
                        <i class="fa fa-plus"></i> Adicionar link
                    </button>
                </div>

                <?php if (!empty($landingPages)): ?>
                    <div class="linkhub-quick-insert">
                        <span><i class="fa fa-rocket"></i> Inserir rapidamente uma Landing Page:</span>
                        <div class="linkhub-quick-chips">
                            <?php foreach ($landingPages as $lp): ?>
                                <button type="button"
                                        class="linkhub-quick-chip"
                                        data-lh-insert-title="<?= Html::encode($lp['title']) ?>"
                                        data-lh-insert-url="<?= Html::encode($lp['url']) ?>">
                                    <i class="fa fa-plus-circle"></i> <?= Html::encode($lp['title']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="landing-repeater" id="lh-links-list">
                    <?php foreach ($links as $idx => $lnk): ?>
                        <div class="landing-repeater-item" data-lh-link-item>
                            <input type="hidden" name="Links[<?= $idx ?>][id]" value="<?= Html::encode($lnk['id']) ?>">
                            <div class="landing-field-row">
                                <div class="landing-field">
                                    <label>Título do link *</label>
                                    <input type="text"
                                           name="Links[<?= $idx ?>][label]"
                                           value="<?= Html::encode($lnk['label']) ?>"
                                           placeholder="Ex.: Falar no WhatsApp"
                                           data-lh-link-field="label">
                                </div>
                                <div class="landing-field">
                                    <label>Ícone</label>
                                    <select name="Links[<?= $idx ?>][icon]" data-lh-link-field="icon">
                                        <?php foreach ($icons as $icClass => $icName): ?>
                                            <option value="<?= Html::encode($icClass) ?>"<?= $lnk['icon'] === $icClass ? ' selected' : '' ?>>
                                                <?= Html::encode($icName) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="landing-field-row">
                                <div class="landing-field">
                                    <label>URL de destino *</label>
                                    <input type="text"
                                           name="Links[<?= $idx ?>][url]"
                                           value="<?= Html::encode($lnk['url']) ?>"
                                           placeholder="https://..."
                                           data-lh-link-field="url">
                                </div>
                                <div class="landing-field">
                                    <label>Subtítulo (opcional)</label>
                                    <input type="text"
                                           name="Links[<?= $idx ?>][subtitle]"
                                           value="<?= Html::encode($lnk['subtitle']) ?>"
                                           placeholder="Ex.: Resposta em minutos"
                                           data-lh-link-field="subtitle">
                                </div>
                            </div>

                            <div class="linkhub-item-foot">
                                <label class="landing-check">
                                    <input type="checkbox"
                                           name="Links[<?= $idx ?>][featured]"
                                           value="1"
                                           <?= !empty($lnk['featured']) ? 'checked' : '' ?>
                                           data-lh-link-field="featured">
                                    <span>Destacar botão (cor principal)</span>
                                </label>

                                <?php if (!empty($lnk['url']) && $lnk['url'] !== 'https://'): ?>
                                    <a class="linkhub-inline-qr-btn"
                                       href="<?= Url::to(['/linkhub/default/qrcode', 'url' => $lnk['url'], 'label' => $lnk['label']]) ?>"
                                       target="_blank"
                                       data-pjax-prevent>
                                        <i class="fa fa-qrcode"></i> QR deste link
                                    </a>
                                <?php endif; ?>
                            </div>

                            <button type="button" class="landing-remove-btn" data-lh-remove title="Remover link">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 3. Redes Sociais & Rodapé -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">3</span>
                    <div>
                        <h2>Ícones de Redes Sociais e Rodapé</h2>
                        <p>Preencha apenas os canais que desejar exibir como atalhos circulares.</p>
                    </div>
                </div>

                <div class="landing-field-row">
                    <?php foreach ($socialsMeta as $sKey => $sMeta): ?>
                        <div class="landing-field">
                            <label><i class="fa <?= Html::encode($sMeta['icon']) ?>"></i> <?= Html::encode($sMeta['label']) ?></label>
                            <input type="text"
                                   name="Socials[<?= Html::encode($sKey) ?>]"
                                   value="<?= Html::encode($socials[$sKey] ?? '') ?>"
                                   placeholder="<?= Html::encode($sMeta['placeholder']) ?>"
                                   data-lh-social="<?= Html::encode($sKey) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="landing-field">
                    <label for="lh-footer">Texto do rodapé</label>
                    <input id="lh-footer"
                           type="text"
                           name="LinkHub[footer_note]"
                           value="<?= Html::encode($hub->footer_note) ?>"
                           placeholder="Ex.: Sua Empresa · Canais oficiais"
                           data-lh-sync="footer_note">
                </div>
            </section>

            <div class="landing-submit-bar">
                <a class="btn btn-default" href="<?= Url::to(['/linkhub/default/index']) ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary landing-submit-btn">
                    <i class="fa fa-check"></i> <?= $isCreate ? 'Criar Agregador de Links' : 'Salvar alterações' ?>
                </button>
            </div>
        </div>

        <!-- Sticky Mobile Live Preview -->
        <aside class="landing-builder-preview" aria-label="Pré-visualização mobile em tempo real">
            <div class="landing-preview-chrome">
                <div class="landing-preview-dots"><span></span><span></span><span></span></div>
                <div class="landing-preview-url" id="lh-preview-url">/l/<?= Html::encode($hub->slug ?: 'sua-empresa') ?></div>
                <span class="landing-preview-tag">Ao vivo</span>
            </div>
            <div class="landing-preview-viewport linkhub-phone-stage">
                <div id="lh-live-preview" class="lh-phone lh-theme-<?= Html::encode($hub->theme) ?>"></div>
            </div>
        </aside>
    </form>
</div>

<?php
$iconsJson = json_encode($icons, JSON_UNESCAPED_UNICODE);
$socialsJson = json_encode($socialsMeta, JSON_UNESCAPED_UNICODE);
$this->registerJs(<<<JS
(function () {
    var form = document.getElementById('linkhub-builder-form');
    if (!form || form.dataset.lhInit) return;
    form.dataset.lhInit = '1';

    var iconsMap = {$iconsJson};
    var socialsMeta = {$socialsJson};
    var uploadUrl = form.getAttribute('data-upload-url');
    var csrfParam = form.getAttribute('data-csrf-param');
    var csrfToken = form.getAttribute('data-csrf-token');

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    function safeImg(url) {
        url = (url || '').trim();
        if (!url) return '';
        if (url.indexOf('/uploads/linkhub/') === 0 || /^https?:\/\//i.test(url)) return url;
        return '';
    }

    function addLinkRow(preset) {
        preset = preset || {};
        var list = document.getElementById('lh-links-list');
        var idx = list.children.length + Math.floor(Math.random() * 1000) + 1;
        var opts = Object.keys(iconsMap).map(function (k) {
            var sel = (preset.icon || 'fa-globe') === k ? ' selected' : '';
            return '<option value="' + esc(k) + '"' + sel + '>' + esc(iconsMap[k]) + '</option>';
        }).join('');
        var div = document.createElement('div');
        div.className = 'landing-repeater-item';
        div.setAttribute('data-lh-link-item', '');
        div.innerHTML =
            '<input type="hidden" name="Links[' + idx + '][id]" value="lnk-' + idx + '">' +
            '<div class="landing-field-row">' +
                '<div class="landing-field"><label>Título do link *</label><input type="text" name="Links[' + idx + '][label]" value="' + esc(preset.label || '') + '" placeholder="Ex.: Nosso catálogo" data-lh-link-field="label"></div>' +
                '<div class="landing-field"><label>Ícone</label><select name="Links[' + idx + '][icon]" data-lh-link-field="icon">' + opts + '</select></div>' +
            '</div>' +
            '<div class="landing-field-row">' +
                '<div class="landing-field"><label>URL de destino *</label><input type="text" name="Links[' + idx + '][url]" value="' + esc(preset.url || 'https://') + '" placeholder="https://..." data-lh-link-field="url"></div>' +
                '<div class="landing-field"><label>Subtítulo (opcional)</label><input type="text" name="Links[' + idx + '][subtitle]" value="' + esc(preset.subtitle || '') + '" placeholder="Descrição breve" data-lh-link-field="subtitle"></div>' +
            '</div>' +
            '<div class="linkhub-item-foot">' +
                '<label class="landing-check"><input type="checkbox" name="Links[' + idx + '][featured]" value="1"' + (preset.featured ? ' checked' : '') + ' data-lh-link-field="featured"><span>Destacar botão (cor principal)</span></label>' +
            '</div>' +
            '<button type="button" class="landing-remove-btn" data-lh-remove title="Remover link"><i class="fa fa-times"></i></button>';
        list.appendChild(div);
        renderPreview();
    }

    function getVal(name) {
        var el = form.querySelector('[data-lh-sync="' + name + '"]');
        if (!el) return '';
        if (el.type === 'radio') {
            var checked = form.querySelector('[data-lh-sync="' + name + '"]:checked');
            return checked ? checked.value : 'tutu-light';
        }
        return el.value || '';
    }

    function renderPreview() {
        var box = document.getElementById('lh-live-preview');
        if (!box) return;

        var title = getVal('title') || 'Sua Empresa';
        var slug = getVal('slug') || 'sua-empresa';
        var handle = getVal('handle');
        var bio = getVal('bio');
        var avatar = safeImg(getVal('avatar_url'));
        var theme = getVal('theme') || 'tutu-light';
        var footer = getVal('footer_note');

        var urlBar = document.getElementById('lh-preview-url');
        if (urlBar) urlBar.textContent = '/l/' + slug;

        box.className = 'lh-phone lh-theme-' + theme;

        var links = [];
        form.querySelectorAll('[data-lh-link-item]').forEach(function (row) {
            var lbl = ((row.querySelector('[data-lh-link-field="label"]') || {}).value || '').trim();
            if (!lbl) return;
            links.push({
                label: lbl,
                subtitle: ((row.querySelector('[data-lh-link-field="subtitle"]') || {}).value || '').trim(),
                icon: ((row.querySelector('[data-lh-link-field="icon"]') || {}).value || 'fa-globe'),
                featured: !!(row.querySelector('[data-lh-link-field="featured"]') || {}).checked
            });
        });

        var socials = [];
        form.querySelectorAll('[data-lh-social]').forEach(function (inp) {
            var v = (inp.value || '').trim();
            var k = inp.getAttribute('data-lh-social');
            if (v && socialsMeta[k]) {
                socials.push(socialsMeta[k].icon);
            }
        });

        var html = '<div class="lh-profile">';
        html += '<div class="lh-avatar">' + (avatar ? '<img src="' + esc(avatar) + '" alt="">' : '<span>' + esc(title.charAt(0).toUpperCase()) + '</span>') + '</div>';
        html += '<h2>' + esc(title) + '</h2>';
        if (handle) html += '<span class="lh-handle">' + esc(handle) + '</span>';
        if (bio) html += '<p class="lh-bio">' + esc(bio) + '</p>';
        html += '</div>';

        html += '<div class="lh-links">';
        if (!links.length) {
            html += '<div class="lh-link-item"><span class="lh-link-icon"><i class="fa fa-link"></i></span><span class="lh-link-text"><strong>Seu primeiro link</strong><small>Adicione links no formulário ao lado</small></span><span class="lh-link-arrow"><i class="fa fa-arrow-right"></i></span></div>';
        } else {
            links.forEach(function (l) {
                html += '<div class="lh-link-item' + (l.featured ? ' is-featured' : '') + '">';
                html += '<span class="lh-link-icon"><i class="fa ' + esc(l.icon) + '"></i></span>';
                html += '<span class="lh-link-text"><strong>' + esc(l.label) + '</strong>' + (l.subtitle ? '<small>' + esc(l.subtitle) + '</small>' : '') + '</span>';
                html += '<span class="lh-link-arrow"><i class="fa fa-arrow-right"></i></span>';
                html += '</div>';
            });
        }
        html += '</div>';

        if (socials.length) {
            html += '<div class="lh-socials">';
            socials.forEach(function (ic) {
                html += '<span class="lh-social-btn"><i class="fa ' + esc(ic) + '"></i></span>';
            });
            html += '</div>';
        }

        if (footer) {
            html += '<div class="lh-footer">' + esc(footer) + '</div>';
        }

        box.innerHTML = html;
    }

    document.getElementById('lh-add-link').addEventListener('click', function () { addLinkRow(); });

    form.addEventListener('click', function (evt) {
        var rm = evt.target.closest('[data-lh-remove]');
        if (rm) {
            var row = rm.closest('.landing-repeater-item');
            if (row) row.remove();
            renderPreview();
            return;
        }
        var chip = evt.target.closest('[data-lh-insert-url]');
        if (chip) {
            addLinkRow({
                label: chip.getAttribute('data-lh-insert-title') || 'Página de Vendas',
                subtitle: 'Oferta oficial',
                url: chip.getAttribute('data-lh-insert-url') || '',
                icon: 'fa-rocket',
                featured: true
            });
        }
    });

    form.addEventListener('input', renderPreview);
    form.addEventListener('change', function (evt) {
        if (evt.target.name === 'LinkHub[theme]') {
            form.querySelectorAll('.landing-template-opt').forEach(function (lbl) {
                lbl.classList.toggle('is-selected', lbl.querySelector('input').checked);
            });
        }
        if (evt.target.classList.contains('lh-upload-trigger') && evt.target.files && evt.target.files[0]) {
            var fileInput = evt.target;
            var btn = fileInput.closest('.landing-upload-btn');
            var textInput = document.getElementById('lh-avatar');
            var fd = new FormData();
            fd.append('image', fileInput.files[0]);
            fd.append(csrfParam, csrfToken);
            btn.classList.add('is-loading');
            fetch(uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.ok && res.url && textInput) {
                        textInput.value = res.url;
                        renderPreview();
                    } else {
                        alert((res && res.error) ? res.error : 'Falha ao enviar logo.');
                    }
                })
                .catch(function () { alert('Erro de rede ao enviar logo.'); })
                .finally(function () { btn.classList.remove('is-loading'); fileInput.value = ''; });
            return;
        }
        renderPreview();
    });

    renderPreview();
})();
JS);
?>
