<?php

use humhub\helpers\Html;
use humhub\modules\drive\widgets\DrivePickerModal;
use humhub\modules\landing\models\LandingPage;
use humhub\modules\landing\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $page LandingPage */
/* @var $isCreate bool */

$templates = Module::getTemplates();
$buttonStyles = Module::getButtonStyles();
$gallery = $page->getGallery();
$cards = $page->getCards();
$buttons = $page->getButtons();
$uploadUrl = Url::to(['/landing/default/upload-image']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$hasDrive = Yii::$app->hasModule('drive');

if ($isCreate && empty($cards)) {
    $cards = [
        [
            'title' => 'Oferta Essencial',
            'price' => 'R$ 97,00',
            'description' => 'Descreva o que está incluído neste produto ou plano.',
            'image' => '',
            'cta_label' => 'Comprar agora',
            'cta_url' => '',
            'featured' => false,
        ],
        [
            'title' => 'Oferta Mais Vendida',
            'price' => 'R$ 197,00',
            'description' => 'Destaque aqui o seu pacote principal com os melhores bônus.',
            'image' => '',
            'cta_label' => 'Quero esta oferta',
            'cta_url' => '',
            'featured' => true,
        ],
    ];
}
?>
<div class="landing-page landing-builder-page">
    <header class="landing-form-header">
        <div>
            <a class="landing-back" href="<?= Url::to(['/sites/default/index', 'tab' => 'landing']) ?>">
                <i class="fa fa-arrow-left"></i> Voltar para Sites (Landing Pages)
            </a>
            <h1><?= $isCreate ? 'Criar Landing Page' : 'Editar Landing Page' ?></h1>
            <p>Preencha os blocos abaixo para montar sua página de vendas com imagens, cards de oferta e links de pagamento.</p>
        </div>

        <?php if (!$isCreate): ?>
            <a class="btn btn-default"
               href="<?= Html::encode($page->getPublicUrl(false)) ?>"
               target="_blank"
               rel="noopener"
               data-pjax-prevent>
                <i class="fa fa-external-link"></i> Ver página pública
            </a>
        <?php endif; ?>
    </header>

    <?php if ($page->hasErrors()): ?>
        <div class="landing-alert landing-alert--error" role="alert">
            <strong>Corrija os campos abaixo:</strong>
            <ul>
                <?php foreach ($page->getFirstErrors() as $err): ?>
                    <li><?= Html::encode($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post"
          class="landing-builder-grid"
          id="landing-builder-form"
          data-upload-url="<?= Html::encode($uploadUrl) ?>"
          data-csrf-param="<?= Html::encode($csrfParam) ?>"
          data-csrf-token="<?= Html::encode($csrfToken) ?>">
        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">

        <div class="landing-builder-editor">
            <!-- 1. Identidade & Modelo -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">1</span>
                    <div>
                        <h2>Identidade e Modelo Visual</h2>
                        <p>Escolha o visual da página de vendas e o endereço público.</p>
                    </div>
                </div>

                <div class="landing-field-row">
                    <div class="landing-field">
                        <label for="lp-title">Nome da marca / página *</label>
                        <input id="lp-title"
                               type="text"
                               name="LandingPage[title]"
                               value="<?= Html::encode($page->title) ?>"
                               placeholder="Ex.: Tutu Academy"
                               required
                               data-lp-sync="title">
                    </div>

                    <div class="landing-field">
                        <label for="lp-slug">Endereço público (/p/...)</label>
                        <div class="landing-slug-wrap">
                            <span>/p/</span>
                            <input id="lp-slug"
                                   type="text"
                                   name="LandingPage[slug]"
                                   value="<?= Html::encode($page->slug) ?>"
                                   placeholder="gerado-automaticamente"
                                   data-lp-sync="slug">
                        </div>
                    </div>
                </div>

                <div class="landing-field">
                    <label>Modelo visual</label>
                    <div class="landing-template-picker">
                        <?php foreach ($templates as $tplId => $tplMeta): ?>
                            <label class="landing-template-opt<?= $page->template === $tplId ? ' is-selected' : '' ?>">
                                <input type="radio"
                                       name="LandingPage[template]"
                                       value="<?= Html::encode($tplId) ?>"
                                       <?= $page->template === $tplId ? 'checked' : '' ?>
                                       data-lp-sync="template">
                                <strong><?= Html::encode($tplMeta['label']) ?></strong>
                                <span><?= Html::encode($tplMeta['description']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="landing-field">
                    <label for="lp-status">Visibilidade</label>
                    <select id="lp-status" name="LandingPage[status]">
                        <?php foreach (LandingPage::getStatusOptions() as $stVal => $stLabel): ?>
                            <option value="<?= Html::encode($stVal) ?>"<?= $page->status === $stVal ? ' selected' : '' ?>>
                                <?= Html::encode($stLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </section>

            <!-- 2. Hero & Pagamento Principal -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">2</span>
                    <div>
                        <h2>Destaque Principal e Link de Pagamento</h2>
                        <p>Primeira dobra da página: promessa, preço, imagem principal e botão de compra.</p>
                    </div>
                </div>

                <div class="landing-field-row">
                    <div class="landing-field">
                        <label for="lp-badge">Selo em destaque (pílula)</label>
                        <input id="lp-badge"
                               type="text"
                               name="LandingPage[highlight_badge]"
                               value="<?= Html::encode($page->highlight_badge) ?>"
                               placeholder="Ex.: OFERTA ESPECIAL · 50% OFF"
                               data-lp-sync="highlight_badge">
                    </div>

                    <div class="landing-field">
                        <label for="lp-proof">Prova social / subtítulo curto</label>
                        <input id="lp-proof"
                               type="text"
                               name="LandingPage[proof_text]"
                               value="<?= Html::encode($page->proof_text) ?>"
                               placeholder="Ex.: +2.000 clientes · Acesso imediato"
                               data-lp-sync="proof_text">
                    </div>
                </div>

                <div class="landing-field">
                    <label for="lp-headline">Título principal (Headline) *</label>
                    <input id="lp-headline"
                           type="text"
                           name="LandingPage[headline]"
                           value="<?= Html::encode($page->headline) ?>"
                           placeholder="Ex.: Transforme seus resultados com o método completo"
                           required
                           data-lp-sync="headline">
                </div>

                <div class="landing-field">
                    <label for="lp-subheadline">Descrição da oferta</label>
                    <textarea id="lp-subheadline"
                              name="LandingPage[subheadline]"
                              rows="3"
                              placeholder="Explique em 2 frases o benefício principal do produto ou serviço."
                              data-lp-sync="subheadline"><?= Html::encode($page->subheadline) ?></textarea>
                </div>

                <div class="landing-field-row">
                    <div class="landing-field">
                        <label for="lp-price">Preço principal</label>
                        <input id="lp-price"
                               type="text"
                               name="LandingPage[price_label]"
                               value="<?= Html::encode($page->price_label) ?>"
                               placeholder="Ex.: R$ 197,00 ou 12x de R$ 19,70"
                               data-lp-sync="price_label">
                    </div>

                    <div class="landing-field">
                        <label for="lp-compare">Preço anterior riscado (opcional)</label>
                        <input id="lp-compare"
                               type="text"
                               name="LandingPage[compare_price]"
                               value="<?= Html::encode($page->compare_price) ?>"
                               placeholder="Ex.: R$ 397,00"
                               data-lp-sync="compare_price">
                    </div>
                </div>

                <div class="landing-field-row">
                    <div class="landing-field">
                        <label for="lp-cta-label">Texto do botão principal</label>
                        <input id="lp-cta-label"
                               type="text"
                               name="LandingPage[primary_cta_label]"
                               value="<?= Html::encode($page->primary_cta_label) ?>"
                               placeholder="Ex.: Comprar agora"
                               data-lp-sync="primary_cta_label">
                    </div>

                    <div class="landing-field">
                        <label for="lp-cta-url">Link de pagamento principal</label>
                        <input id="lp-cta-url"
                               type="url"
                               name="LandingPage[primary_cta_url]"
                               value="<?= Html::encode($page->primary_cta_url) ?>"
                               placeholder="https://pay.kiwify.com.br/... ou link Pix/Stripe/Mercado Pago"
                               data-lp-sync="primary_cta_url">
                    </div>
                </div>

                <div class="landing-field">
                    <label for="lp-hero-img">Imagem principal (envie do computador ou cole uma URL)</label>
                    <div class="landing-media-input">
                        <input id="lp-hero-img"
                               type="text"
                               name="LandingPage[hero_image]"
                               value="<?= Html::encode($page->hero_image) ?>"
                               placeholder="https://... ou clique em Enviar imagem"
                               data-lp-sync="hero_image">
                        <label class="landing-upload-btn">
                            <i class="fa fa-upload"></i> Enviar imagem
                            <input type="file" accept="image/*" class="lp-upload-trigger" data-target-input="#lp-hero-img" hidden>
                        </label>
                        <?php if ($hasDrive): ?>
                            <button type="button"
                                    class="landing-upload-btn"
                                    data-drv-picker-trigger="1"
                                    data-drv-picker-usage="sites"
                                    data-drv-picker-type="image"
                                    data-drv-picker-target="#lp-hero-img"
                                    data-drv-picker-title="Escolher imagem do Drive">
                                <i class="fa fa-folder-open-o"></i> Do Drive
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- 3. Galeria / Vitrine de Imagens -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">3</span>
                    <div>
                        <h2>Galeria de Imagens (Vitrine)</h2>
                        <p>Adicione fotos do produto, capturas de tela ou artes que aparecem na vitrine visual.</p>
                    </div>
                    <button type="button" class="landing-add-btn" id="lp-add-gallery">
                        <i class="fa fa-plus"></i> Adicionar imagem
                    </button>
                </div>

                <div class="landing-repeater" id="lp-gallery-list">
                    <?php foreach ($gallery as $idx => $gItem): ?>
                        <div class="landing-repeater-item" data-lp-gallery-item>
                            <div class="landing-field-row">
                                <div class="landing-field">
                                    <label>Imagem (URL ou upload)</label>
                                    <div class="landing-media-input">
                                        <input type="text"
                                               name="Gallery[<?= $idx ?>][url]"
                                               value="<?= Html::encode($gItem['url']) ?>"
                                               placeholder="https://..."
                                               data-lp-gallery-url>
                                        <label class="landing-upload-btn">
                                            <i class="fa fa-upload"></i> Enviar
                                            <input type="file" accept="image/*" class="lp-upload-trigger" hidden>
                                        </label>
                                    </div>
                                </div>
                                <div class="landing-field">
                                    <label>Legenda (opcional)</label>
                                    <input type="text"
                                           name="Gallery[<?= $idx ?>][caption]"
                                           value="<?= Html::encode($gItem['caption']) ?>"
                                           placeholder="Ex.: Área de membros"
                                           data-lp-gallery-caption>
                                </div>
                            </div>
                            <button type="button" class="landing-remove-btn" data-lp-remove title="Remover imagem">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 4. Cards de Oferta / Planos com Links de Pagamento -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">4</span>
                    <div>
                        <h2>Cards de Oferta, Produtos ou Planos</h2>
                        <p>Cada card pode ter imagem própria, preço e seu link individual de checkout.</p>
                    </div>
                    <button type="button" class="landing-add-btn" id="lp-add-card">
                        <i class="fa fa-plus"></i> Adicionar oferta
                    </button>
                </div>

                <div class="landing-repeater" id="lp-cards-list">
                    <?php foreach ($cards as $idx => $card): ?>
                        <div class="landing-repeater-item landing-repeater-item--card" data-lp-card-item>
                            <div class="landing-field-row">
                                <div class="landing-field">
                                    <label>Título do card / plano</label>
                                    <input type="text"
                                           name="Cards[<?= $idx ?>][title]"
                                           value="<?= Html::encode($card['title']) ?>"
                                           placeholder="Ex.: Plano Completo"
                                           data-lp-card-field="title">
                                </div>
                                <div class="landing-field">
                                    <label>Preço</label>
                                    <input type="text"
                                           name="Cards[<?= $idx ?>][price]"
                                           value="<?= Html::encode($card['price']) ?>"
                                           placeholder="Ex.: R$ 197,00"
                                           data-lp-card-field="price">
                                </div>
                            </div>

                            <div class="landing-field">
                                <label>Descrição</label>
                                <textarea name="Cards[<?= $idx ?>][description]"
                                          rows="2"
                                          placeholder="O que o cliente recebe nesta opção?"
                                          data-lp-card-field="description"><?= Html::encode($card['description']) ?></textarea>
                            </div>

                            <div class="landing-field">
                                <label>Imagem do card (opcional)</label>
                                <div class="landing-media-input">
                                    <input type="text"
                                           name="Cards[<?= $idx ?>][image]"
                                           value="<?= Html::encode($card['image']) ?>"
                                           placeholder="https://... ou clique em Enviar"
                                           data-lp-card-field="image">
                                    <label class="landing-upload-btn">
                                        <i class="fa fa-upload"></i> Enviar
                                        <input type="file" accept="image/*" class="lp-upload-trigger" hidden>
                                    </label>
                                </div>
                            </div>

                            <div class="landing-field-row">
                                <div class="landing-field">
                                    <label>Texto do botão</label>
                                    <input type="text"
                                           name="Cards[<?= $idx ?>][cta_label]"
                                           value="<?= Html::encode($card['cta_label']) ?>"
                                           placeholder="Ex.: Pagar agora"
                                           data-lp-card-field="cta_label">
                                </div>
                                <div class="landing-field">
                                    <label>Link de pagamento deste card</label>
                                    <input type="url"
                                           name="Cards[<?= $idx ?>][cta_url]"
                                           value="<?= Html::encode($card['cta_url']) ?>"
                                           placeholder="https://..."
                                           data-lp-card-field="cta_url">
                                </div>
                            </div>

                            <label class="landing-check">
                                <input type="checkbox"
                                       name="Cards[<?= $idx ?>][featured]"
                                       value="1"
                                       <?= !empty($card['featured']) ? 'checked' : '' ?>
                                       data-lp-card-field="featured">
                                <span>Destacar este card (cor principal / recomendado)</span>
                            </label>

                            <button type="button" class="landing-remove-btn" data-lp-remove title="Remover oferta">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 5. Botões Extras & Chamada Final -->
            <section class="landing-section-card">
                <div class="landing-section-head">
                    <span class="landing-step-num">5</span>
                    <div>
                        <h2>Botões Extras e Chamada Final</h2>
                        <p>Inclua links rápidos (Pix, cartão, WhatsApp, catálogo) e o fechamento com garantia.</p>
                    </div>
                    <button type="button" class="landing-add-btn" id="lp-add-button">
                        <i class="fa fa-plus"></i> Adicionar botão
                    </button>
                </div>

                <div class="landing-repeater" id="lp-buttons-list">
                    <?php foreach ($buttons as $idx => $btn): ?>
                        <div class="landing-repeater-item" data-lp-button-item>
                            <div class="landing-field-row landing-field-row--3">
                                <div class="landing-field">
                                    <label>Texto do botão</label>
                                    <input type="text"
                                           name="Buttons[<?= $idx ?>][label]"
                                           value="<?= Html::encode($btn['label']) ?>"
                                           placeholder="Ex.: Pagar via Pix"
                                           data-lp-button-field="label">
                                </div>
                                <div class="landing-field">
                                    <label>Link de pagamento / destino</label>
                                    <input type="url"
                                           name="Buttons[<?= $idx ?>][url]"
                                           value="<?= Html::encode($btn['url']) ?>"
                                           placeholder="https://..."
                                           data-lp-button-field="url">
                                </div>
                                <div class="landing-field">
                                    <label>Estilo</label>
                                    <select name="Buttons[<?= $idx ?>][style]" data-lp-button-field="style">
                                        <?php foreach ($buttonStyles as $styleKey => $styleName): ?>
                                            <option value="<?= Html::encode($styleKey) ?>"<?= $btn['style'] === $styleKey ? ' selected' : '' ?>>
                                                <?= Html::encode($styleName) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <button type="button" class="landing-remove-btn" data-lp-remove title="Remover botão">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr class="landing-divider">

                <div class="landing-field">
                    <label for="lp-footer-headline">Título do bloco final (garantia / chamada)</label>
                    <input id="lp-footer-headline"
                           type="text"
                           name="LandingPage[footer_headline]"
                           value="<?= Html::encode($page->footer_headline) ?>"
                           placeholder="Ex.: Garantia incondicional de 7 dias"
                           data-lp-sync="footer_headline">
                </div>

                <div class="landing-field">
                    <label for="lp-footer-body">Texto do bloco final</label>
                    <textarea id="lp-footer-body"
                              name="LandingPage[footer_body]"
                              rows="2"
                              placeholder="Reforce a confiança do comprador antes do clique final."
                              data-lp-sync="footer_body"><?= Html::encode($page->footer_body) ?></textarea>
                </div>

                <div class="landing-field-row">
                    <div class="landing-field">
                        <label for="lp-footer-cta-label">Texto do botão final</label>
                        <input id="lp-footer-cta-label"
                               type="text"
                               name="LandingPage[footer_cta_label]"
                               value="<?= Html::encode($page->footer_cta_label) ?>"
                               placeholder="Ex.: Finalizar inscrição"
                               data-lp-sync="footer_cta_label">
                    </div>
                    <div class="landing-field">
                        <label for="lp-footer-cta-url">Link de pagamento final</label>
                        <input id="lp-footer-cta-url"
                               type="url"
                               name="LandingPage[footer_cta_url]"
                               value="<?= Html::encode($page->footer_cta_url) ?>"
                               placeholder="https://..."
                               data-lp-sync="footer_cta_url">
                    </div>
                </div>

                <div class="landing-field">
                    <label for="lp-footer-note">Rodapé</label>
                    <input id="lp-footer-note"
                           type="text"
                           name="LandingPage[footer_note]"
                           value="<?= Html::encode($page->footer_note) ?>"
                           placeholder="Ex.: Pagamento 100% seguro · Suporte via WhatsApp"
                           data-lp-sync="footer_note">
                </div>
            </section>

            <div class="landing-submit-bar">
                <a class="btn btn-default" href="<?= Url::to(['/landing/default/index']) ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary landing-submit-btn">
                    <i class="fa fa-check"></i> <?= $isCreate ? 'Publicar Landing Page' : 'Salvar alterações' ?>
                </button>
            </div>
        </div>

        <!-- Live Preview Pane -->
        <aside class="landing-builder-preview" aria-label="Pré-visualização em tempo real">
            <div class="landing-preview-chrome">
                <div class="landing-preview-dots"><span></span><span></span><span></span></div>
                <div class="landing-preview-url" id="lp-preview-url">/p/<?= Html::encode($page->slug ?: 'sua-pagina') ?></div>
                <span class="landing-preview-tag">Ao vivo</span>
            </div>
            <div class="landing-preview-viewport">
                <div id="lp-live-preview" class="lp-canvas lp-canvas--preview lp-tpl-<?= Html::encode($page->template) ?>"></div>
            </div>
        </aside>
    </form>
</div>

<?php
$buttonStylesJson = json_encode($buttonStyles, JSON_UNESCAPED_UNICODE);
$this->registerJs(<<<JS
(function () {
    var form = document.getElementById('landing-builder-form');
    if (!form || form.dataset.lpInit) return;
    form.dataset.lpInit = '1';

    var buttonStyles = {$buttonStylesJson};
    var uploadUrl = form.getAttribute('data-upload-url');
    var csrfParam = form.getAttribute('data-csrf-param');
    var csrfToken = form.getAttribute('data-csrf-token');

    function esc(str) {
        return String(str || '').replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    function safeImg(url) {
        url = (url || '').trim();
        if (!url) return '';
        if (url.indexOf('/uploads/landing/') === 0 || url.indexOf('/uploads/drive/') === 0 || /^https?:\/\//i.test(url)) return url;
        return '';
    }

    function nextIndex(container) {
        return container.children.length + Math.floor(Math.random() * 1000) + 1;
    }

    function addGalleryRow() {
        var list = document.getElementById('lp-gallery-list');
        var i = nextIndex(list);
        var div = document.createElement('div');
        div.className = 'landing-repeater-item';
        div.setAttribute('data-lp-gallery-item', '');
        div.innerHTML =
            '<div class="landing-field-row">' +
                '<div class="landing-field">' +
                    '<label>Imagem (URL ou upload)</label>' +
                    '<div class="landing-media-input">' +
                        '<input type="text" name="Gallery[' + i + '][url]" placeholder="https://..." data-lp-gallery-url>' +
                        '<label class="landing-upload-btn"><i class="fa fa-upload"></i> Enviar<input type="file" accept="image/*" class="lp-upload-trigger" hidden></label>' +
                    '</div>' +
                '</div>' +
                '<div class="landing-field">' +
                    '<label>Legenda (opcional)</label>' +
                    '<input type="text" name="Gallery[' + i + '][caption]" placeholder="Ex.: Detalhe do produto" data-lp-gallery-caption>' +
                '</div>' +
            '</div>' +
            '<button type="button" class="landing-remove-btn" data-lp-remove title="Remover imagem"><i class="fa fa-times"></i></button>';
        list.appendChild(div);
        renderPreview();
    }

    function addCardRow() {
        var list = document.getElementById('lp-cards-list');
        var i = nextIndex(list);
        var div = document.createElement('div');
        div.className = 'landing-repeater-item landing-repeater-item--card';
        div.setAttribute('data-lp-card-item', '');
        div.innerHTML =
            '<div class="landing-field-row">' +
                '<div class="landing-field"><label>Título do card / plano</label><input type="text" name="Cards[' + i + '][title]" placeholder="Ex.: Plano VIP" data-lp-card-field="title"></div>' +
                '<div class="landing-field"><label>Preço</label><input type="text" name="Cards[' + i + '][price]" placeholder="Ex.: R$ 197,00" data-lp-card-field="price"></div>' +
            '</div>' +
            '<div class="landing-field"><label>Descrição</label><textarea name="Cards[' + i + '][description]" rows="2" placeholder="O que está incluído?" data-lp-card-field="description"></textarea></div>' +
            '<div class="landing-field"><label>Imagem do card (opcional)</label><div class="landing-media-input"><input type="text" name="Cards[' + i + '][image]" placeholder="https://... ou clique em Enviar" data-lp-card-field="image"><label class="landing-upload-btn"><i class="fa fa-upload"></i> Enviar<input type="file" accept="image/*" class="lp-upload-trigger" hidden></label></div></div>' +
            '<div class="landing-field-row">' +
                '<div class="landing-field"><label>Texto do botão</label><input type="text" name="Cards[' + i + '][cta_label]" placeholder="Ex.: Comprar agora" data-lp-card-field="cta_label"></div>' +
                '<div class="landing-field"><label>Link de pagamento deste card</label><input type="url" name="Cards[' + i + '][cta_url]" placeholder="https://..." data-lp-card-field="cta_url"></div>' +
            '</div>' +
            '<label class="landing-check"><input type="checkbox" name="Cards[' + i + '][featured]" value="1" data-lp-card-field="featured"><span>Destacar este card (cor principal / recomendado)</span></label>' +
            '<button type="button" class="landing-remove-btn" data-lp-remove title="Remover oferta"><i class="fa fa-times"></i></button>';
        list.appendChild(div);
        renderPreview();
    }

    function addButtonRow() {
        var list = document.getElementById('lp-buttons-list');
        var i = nextIndex(list);
        var opts = Object.keys(buttonStyles).map(function (k) {
            return '<option value="' + esc(k) + '">' + esc(buttonStyles[k]) + '</option>';
        }).join('');
        var div = document.createElement('div');
        div.className = 'landing-repeater-item';
        div.setAttribute('data-lp-button-item', '');
        div.innerHTML =
            '<div class="landing-field-row landing-field-row--3">' +
                '<div class="landing-field"><label>Texto do botão</label><input type="text" name="Buttons[' + i + '][label]" placeholder="Ex.: Pagar via Pix" data-lp-button-field="label"></div>' +
                '<div class="landing-field"><label>Link de pagamento / destino</label><input type="url" name="Buttons[' + i + '][url]" placeholder="https://..." data-lp-button-field="url"></div>' +
                '<div class="landing-field"><label>Estilo</label><select name="Buttons[' + i + '][style]" data-lp-button-field="style">' + opts + '</select></div>' +
            '</div>' +
            '<button type="button" class="landing-remove-btn" data-lp-remove title="Remover botão"><i class="fa fa-times"></i></button>';
        list.appendChild(div);
        renderPreview();
    }

    function getVal(name) {
        var el = form.querySelector('[data-lp-sync="' + name + '"]');
        if (!el) return '';
        if (el.type === 'radio') {
            var checked = form.querySelector('[data-lp-sync="' + name + '"]:checked');
            return checked ? checked.value : 'studio';
        }
        return el.value || '';
    }

    function renderPreview() {
        var box = document.getElementById('lp-live-preview');
        if (!box) return;

        var tpl = getVal('template') || 'studio';
        var title = getVal('title') || 'Sua Marca';
        var slug = getVal('slug') || 'sua-pagina';
        var badge = getVal('highlight_badge');
        var headline = getVal('headline') || 'Seu título principal de vendas aparece aqui';
        var subheadline = getVal('subheadline');
        var proof = getVal('proof_text');
        var price = getVal('price_label');
        var compare = getVal('compare_price');
        var ctaLabel = getVal('primary_cta_label') || 'Comprar agora';
        var heroImg = safeImg(getVal('hero_image'));
        var footerHeadline = getVal('footer_headline');
        var footerBody = getVal('footer_body');
        var footerCta = getVal('footer_cta_label');
        var footerNote = getVal('footer_note');

        var urlBar = document.getElementById('lp-preview-url');
        if (urlBar) urlBar.textContent = '/p/' + slug;

        box.className = 'lp-canvas lp-canvas--preview lp-tpl-' + tpl;

        var gallery = [];
        form.querySelectorAll('[data-lp-gallery-item]').forEach(function (item) {
            var u = safeImg((item.querySelector('[data-lp-gallery-url]') || {}).value || '');
            var c = ((item.querySelector('[data-lp-gallery-caption]') || {}).value || '').trim();
            if (u) gallery.push({url: u, caption: c});
        });

        var cards = [];
        form.querySelectorAll('[data-lp-card-item]').forEach(function (item) {
            var t = ((item.querySelector('[data-lp-card-field="title"]') || {}).value || '').trim();
            var d = ((item.querySelector('[data-lp-card-field="description"]') || {}).value || '').trim();
            if (!t && !d) return;
            cards.push({
                title: t,
                price: ((item.querySelector('[data-lp-card-field="price"]') || {}).value || '').trim(),
                description: d,
                image: safeImg((item.querySelector('[data-lp-card-field="image"]') || {}).value || ''),
                cta_label: ((item.querySelector('[data-lp-card-field="cta_label"]') || {}).value || '').trim(),
                featured: !!(item.querySelector('[data-lp-card-field="featured"]') || {}).checked
            });
        });

        var buttons = [];
        form.querySelectorAll('[data-lp-button-item]').forEach(function (item) {
            var l = ((item.querySelector('[data-lp-button-field="label"]') || {}).value || '').trim();
            var s = ((item.querySelector('[data-lp-button-field="style"]') || {}).value || 'primary');
            if (l) buttons.push({label: l, style: s});
        });

        var html = '';
        html += '<div class="lp-nav"><span class="lp-brand"><i class="fa fa-bolt"></i> ' + esc(title) + '</span><span class="lp-nav-cta">' + esc(ctaLabel) + ' <i class="fa fa-arrow-right"></i></span></div>';

        html += '<section class="lp-hero">';
        html += '<div class="lp-hero-copy">';
        if (badge) html += '<span class="lp-badge">' + esc(badge) + '</span>';
        html += '<h1>' + esc(headline) + '</h1>';
        if (subheadline) html += '<p class="lp-sub">' + esc(subheadline) + '</p>';
        if (price || compare) {
            html += '<div class="lp-price-row">';
            if (compare) html += '<span class="lp-compare">' + esc(compare) + '</span>';
            if (price) html += '<strong class="lp-price">' + esc(price) + '</strong>';
            html += '</div>';
        }
        html += '<div class="lp-hero-cta-row"><span class="lp-btn lp-btn--primary">' + esc(ctaLabel) + ' <span class="lp-btn-dot"><i class="fa fa-arrow-right"></i></span></span>';
        if (proof) html += '<span class="lp-proof">' + esc(proof) + '</span>';
        html += '</div></div>';
        if (heroImg) {
            html += '<div class="lp-hero-media"><img src="' + esc(heroImg) + '" alt=""></div>';
        }
        html += '</section>';

        if (gallery.length) {
            html += '<section class="lp-gallery">';
            gallery.forEach(function (g) {
                html += '<figure class="lp-gallery-item"><img src="' + esc(g.url) + '" alt="">' + (g.caption ? '<figcaption>' + esc(g.caption) + '</figcaption>' : '') + '</figure>';
            });
            html += '</section>';
        }

        if (cards.length) {
            html += '<section class="lp-cards-section"><div class="lp-section-head"><span class="lp-section-pill">Ofertas</span></div><div class="lp-cards-grid">';
            cards.forEach(function (c) {
                html += '<article class="lp-offer-card' + (c.featured ? ' is-featured' : '') + '">';
                html += '<div class="lp-offer-top"><h3>' + esc(c.title) + '</h3><span class="lp-offer-arrow"><i class="fa fa-arrow-right"></i></span></div>';
                if (c.price) html += '<div class="lp-offer-price">' + esc(c.price) + '</div>';
                if (c.description) html += '<p>' + esc(c.description) + '</p>';
                if (c.image) html += '<div class="lp-offer-img"><img src="' + esc(c.image) + '" alt=""></div>';
                if (c.cta_label) html += '<span class="lp-offer-cta">' + esc(c.cta_label) + '</span>';
                html += '</article>';
            });
            html += '</div></section>';
        }

        if (buttons.length) {
            html += '<section class="lp-extra-buttons">';
            buttons.forEach(function (b) {
                html += '<span class="lp-btn lp-btn--' + esc(b.style) + '">' + esc(b.label) + '</span>';
            });
            html += '</section>';
        }

        if (footerHeadline || footerBody || footerCta) {
            html += '<section class="lp-footer-cta">';
            if (footerHeadline) html += '<h2>' + esc(footerHeadline) + '</h2>';
            if (footerBody) html += '<p>' + esc(footerBody) + '</p>';
            if (footerCta) html += '<span class="lp-btn lp-btn--lime">' + esc(footerCta) + ' <i class="fa fa-arrow-right"></i></span>';
            html += '</section>';
        }

        if (footerNote) {
            html += '<footer class="lp-foot">' + esc(footerNote) + '</footer>';
        }

        box.innerHTML = html;
    }

    document.getElementById('lp-add-gallery').addEventListener('click', addGalleryRow);
    document.getElementById('lp-add-card').addEventListener('click', addCardRow);
    document.getElementById('lp-add-button').addEventListener('click', addButtonRow);

    form.addEventListener('click', function (evt) {
        var removeBtn = evt.target.closest('[data-lp-remove]');
        if (removeBtn) {
            var row = removeBtn.closest('.landing-repeater-item');
            if (row) row.remove();
            renderPreview();
        }
    });

    form.addEventListener('input', renderPreview);
    form.addEventListener('change', function (evt) {
        if (evt.target.name === 'LandingPage[template]') {
            form.querySelectorAll('.landing-template-opt').forEach(function (lbl) {
                lbl.classList.toggle('is-selected', lbl.querySelector('input').checked);
            });
        }

        if (evt.target.classList.contains('lp-upload-trigger') && evt.target.files && evt.target.files[0]) {
            var fileInput = evt.target;
            var file = fileInput.files[0];
            var targetSelector = fileInput.getAttribute('data-target-input');
            var textInput = targetSelector
                ? form.querySelector(targetSelector)
                : fileInput.closest('.landing-media-input').querySelector('input[type="text"]');
            var labelBtn = fileInput.closest('.landing-upload-btn');
            var origHtml = labelBtn.innerHTML;

            var fd = new FormData();
            fd.append('image', file);
            fd.append(csrfParam, csrfToken);

            labelBtn.classList.add('is-loading');

            fetch(uploadUrl, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok && res.url && textInput) {
                    textInput.value = res.url;
                    renderPreview();
                } else {
                    alert((res && res.error) ? res.error : 'Não foi possível enviar a imagem.');
                }
            })
            .catch(function () {
                alert('Erro de rede ao enviar a imagem.');
            })
            .finally(function () {
                labelBtn.classList.remove('is-loading');
                fileInput.value = '';
            });
            return;
        }

        renderPreview();
    });

    renderPreview();
})();
JS);
?>
<?php if ($hasDrive): ?>
    <?= DrivePickerModal::widget() ?>
<?php endif; ?>
