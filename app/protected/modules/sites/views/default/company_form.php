<?php

use humhub\helpers\Html;
use humhub\modules\drive\widgets\DrivePickerModal;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\sites\models\LeadForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $site CompanySite */
/* @var $isCreate bool */
/* @var $availableForms LeadForm[] */

$availableForms = $availableForms ?? [];

$navItems = $site->getNavItems();
$sections = $site->getSections();
$uploadUrl = Url::to(['/sites/default/upload-image']);
$backUrl = Url::to(['/sites/default/index', 'tab' => 'company']);
$hasDrive = Yii::$app->hasModule('drive');
?>
<div class="sites-page cs-builder-page"
     data-cs-builder
     data-upload-url="<?= Html::encode($uploadUrl) ?>"
     data-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
     data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>">

    <div class="cs-builder-top">
        <a class="cs-embedded-back" href="<?= $backUrl ?>">
            <i class="fa fa-angle-left" aria-hidden="true"></i> Voltar para Sites
        </a>
        <?php if (!$isCreate): ?>
            <a class="btn btn-default btn-sm" href="<?= Html::encode($site->getPublicUrl(false)) ?>" target="_blank" rel="noopener" data-pjax-prevent>
                <i class="fa fa-external-link" aria-hidden="true"></i> Visualizar site
            </a>
        <?php endif; ?>
    </div>

    <header class="sites-hero cs-builder-hero">
        <div class="sites-hero-copy">
            <span class="sites-eyebrow"><i class="fa fa-building-o"></i> Construtor de Sites da Empresa</span>
            <h1><?= $isCreate ? 'Criar novo site da empresa' : 'Editar: ' . Html::encode($site->title) ?></h1>
            <p>Escolha se o site será <strong>Externo (público)</strong> ou <strong>Interno (Intranet)</strong>, defina se ele será a <strong>Home</strong> e monte os blocos de conteúdo.</p>
        </div>
    </header>

    <?php if ($site->hasErrors()): ?>
        <div class="tasks-alert" role="alert">
            <i class="fa fa-exclamation-triangle"></i>
            <div>
                <strong>Revise os campos abaixo:</strong>
                <?= Html::errorSummary($site, ['header' => '']) ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" class="cs-builder-form">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

        <!-- STEP 1: Visibilidade (Externo vs Intranet) + Home -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">1</span>
                <div>
                    <h2>Tipo do Site e Página Inicial (Home)</h2>
                    <p>Configure quem pode acessar e se este site substituirá a Home principal.</p>
                </div>
            </div>

            <div class="cs-visibility-choices">
                <?php foreach (CompanySite::VISIBILITIES as $vKey => $vMeta): ?>
                    <label class="cs-choice-card">
                        <input type="radio"
                               name="CompanySite[visibility]"
                               value="<?= Html::encode($vKey) ?>"
                               <?= $site->visibility === $vKey ? 'checked' : '' ?>>
                        <span class="cs-choice-box">
                            <span class="cs-choice-icon"><i class="fa <?= Html::encode($vMeta['icon']) ?>" aria-hidden="true"></i></span>
                            <span class="cs-choice-copy">
                                <strong><?= Html::encode($vMeta['label']) ?></strong>
                                <small><?= Html::encode($vMeta['hint']) ?></small>
                            </span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="cs-home-toggle-card">
                <label class="cs-switch-row">
                    <input type="checkbox" name="CompanySite[is_home]" value="1" <?= $site->isHome() ? 'checked' : '' ?>>
                    <span class="cs-switch-ui" aria-hidden="true"></span>
                    <span class="cs-switch-copy">
                        <strong><i class="fa fa-home" aria-hidden="true"></i> Definir este site como Home</strong>
                        <small>
                            Se for <strong>Site Interno (Intranet)</strong>, abre como página inicial para usuários logados (com botão rápido para o Feed).
                            Se for <strong>Site Externo (Público)</strong>, abre na Home também para visitantes em <code>/</code>.
                        </small>
                    </span>
                </label>
            </div>

            <div class="landing-field" style="margin-top: 0.9rem;">
                <label for="cs-status">Status de publicação</label>
                <select id="cs-status" name="CompanySite[status]">
                    <option value="published" <?= $site->status === 'published' ? 'selected' : '' ?>>Publicado (online)</option>
                    <option value="draft" <?= $site->status === 'draft' ? 'selected' : '' ?>>Rascunho (apenas editores)</option>
                </select>
            </div>

            <div class="landing-field" style="margin-top: 0.95rem;">
                <label>Escolha o Modelo Visual (Template do Site)</label>
                <div class="cst-picker-grid">
                    <?php foreach (CompanySite::TEMPLATES as $tKey => $tMeta): ?>
                        <label class="cst-picker-card">
                            <input type="radio"
                                   name="CompanySite[template]"
                                   value="<?= Html::encode($tKey) ?>"
                                   <?= $site->template === $tKey ? 'checked' : '' ?>>
                            <span class="cst-picker-box">
                                <span class="cst-picker-top">
                                    <span class="cst-picker-dot" style="background: <?= Html::encode($tMeta['accent'] ?? '#3d5aff') ?>"></span>
                                    <strong><?= Html::encode($tMeta['label']) ?></strong>
                                    <?php if (!empty($tMeta['featured'])): ?>
                                        <span class="cst-picker-new">Novo</span>
                                    <?php endif; ?>
                                </span>
                                <small><?= Html::encode($tMeta['desc']) ?></small>
                                <?php if ($isCreate && !empty($tMeta['featured'])): ?>
                                    <a class="cst-picker-preset"
                                       href="<?= Url::to(['/sites/default/company-create', 'visibility' => $site->visibility, 'template' => $tKey]) ?>">
                                        <i class="fa fa-magic" aria-hidden="true"></i> Carregar textos de exemplo
                                    </a>
                                <?php endif; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- STEP 2: Identidade -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">2</span>
                <div>
                    <h2>Identidade do Site</h2>
                    <p>Nome, endereço público (`/site/...`), logo e cor principal.</p>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cs-title">Nome do site *</label>
                    <input id="cs-title" type="text" name="CompanySite[title]" required maxlength="160"
                           value="<?= Html::encode($site->title) ?>" placeholder="Ex.: Ex Devedor — Site Oficial ou Intranet da Equipe">
                </div>
                <div class="landing-field">
                    <label for="cs-slug">Slug do endereço (`/site/slug`)</label>
                    <input id="cs-slug" type="text" name="CompanySite[slug]" maxlength="120"
                           value="<?= Html::encode($site->slug) ?>" placeholder="gerado automaticamente se vazio">
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cs-tagline">Slogan / Subtítulo no topo</label>
                    <input id="cs-tagline" type="text" name="CompanySite[tagline]" maxlength="255"
                           value="<?= Html::encode((string)$site->tagline) ?>" placeholder="Frase curta exibida ao lado do nome">
                </div>
                <div class="landing-field">
                    <label>Cor de destaque</label>
                    <div class="cs-color-row">
                        <?php foreach (CompanySite::ACCENT_COLORS as $hex => $cName): ?>
                            <label class="cs-accent-opt" title="<?= Html::encode($cName) ?>">
                                <input type="radio" name="CompanySite[accent_color]" value="<?= Html::encode($hex) ?>"
                                       <?= strtolower((string)$site->accent_color) === strtolower($hex) ? 'checked' : '' ?>>
                                <span style="background: <?= Html::encode($hex) ?>"></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="landing-field">
                <label for="cs-logo-url">Logo do site (URL ou enviar arquivo)</label>
                <div class="cs-upload-row">
                    <input id="cs-logo-url" type="text" name="CompanySite[logo_url]" value="<?= Html::encode((string)$site->logo_url) ?>" placeholder="/uploads/icon/icon.png">
                    <label class="btn btn-default btn-sm cs-upload-btn">
                        <i class="fa fa-upload" aria-hidden="true"></i> Enviar logo
                        <input type="file" accept="image/*" data-cs-upload-target="#cs-logo-url" hidden>
                    </label>
                    <?php if ($hasDrive): ?>
                        <button type="button"
                                class="btn btn-default btn-sm cs-upload-btn"
                                data-drv-picker-trigger="1"
                                data-drv-picker-usage="sites"
                                data-drv-picker-type="image"
                                data-drv-picker-target="#cs-logo-url"
                                data-drv-picker-title="Escolher logo do Drive">
                            <i class="fa fa-folder-open-o" aria-hidden="true"></i> Do Drive
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- STEP 3: Hero -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">3</span>
                <div>
                    <h2>Banner Principal (Hero)</h2>
                    <p>A primeira impressão do seu site ou portal interno.</p>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cs-hero-badge">Selo / Etiqueta acima do título</label>
                    <input id="cs-hero-badge" type="text" name="CompanySite[hero_badge]" maxlength="100"
                           value="<?= Html::encode((string)$site->hero_badge) ?>" placeholder="Ex.: Site Oficial, Intranet · Equipe">
                </div>
                <div class="landing-field">
                    <label for="cs-hero-image">Imagem lateral do Hero (opcional)</label>
                    <div class="cs-upload-row">
                        <input id="cs-hero-image" type="text" name="CompanySite[hero_image]" value="<?= Html::encode((string)$site->hero_image) ?>" placeholder="URL ou envie uma imagem">
                        <label class="btn btn-default btn-sm cs-upload-btn">
                            <i class="fa fa-upload" aria-hidden="true"></i> Enviar
                            <input type="file" accept="image/*" data-cs-upload-target="#cs-hero-image" hidden>
                        </label>
                        <?php if ($hasDrive): ?>
                            <button type="button"
                                    class="btn btn-default btn-sm cs-upload-btn"
                                    data-drv-picker-trigger="1"
                                    data-drv-picker-usage="sites"
                                    data-drv-picker-type="image"
                                    data-drv-picker-target="#cs-hero-image"
                                    data-drv-picker-title="Escolher imagem do Drive">
                                <i class="fa fa-folder-open-o" aria-hidden="true"></i> Do Drive
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="landing-field">
                <label for="cs-hero-title">Título principal *</label>
                <input id="cs-hero-title" type="text" name="CompanySite[hero_title]" required maxlength="220"
                       value="<?= Html::encode((string)$site->hero_title) ?>" placeholder="Ex.: Bem-vindo à nossa empresa">
            </div>

            <div class="landing-field">
                <label for="cs-hero-sub">Subtítulo / Apresentação</label>
                <textarea id="cs-hero-sub" name="CompanySite[hero_subtitle]" rows="3" placeholder="Explique em 1 ou 2 frases o propósito deste site ou portal"><?= Html::encode((string)$site->hero_subtitle) ?></textarea>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cs-cta1-lbl">Botão principal — texto</label>
                    <input id="cs-cta1-lbl" type="text" name="CompanySite[hero_cta_label]" value="<?= Html::encode((string)$site->hero_cta_label) ?>" placeholder="Ex.: Conhecer soluções">
                </div>
                <div class="landing-field">
                    <label for="cs-cta1-url">Botão principal — link</label>
                    <input id="cs-cta1-url" type="text" name="CompanySite[hero_cta_url]" value="<?= Html::encode((string)$site->hero_cta_url) ?>" placeholder="Ex.: /p/metodo-taxa-zero ou https://...">
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cs-cta2-lbl">Botão secundário — texto (opcional)</label>
                    <input id="cs-cta2-lbl" type="text" name="CompanySite[hero_secondary_label]" value="<?= Html::encode((string)$site->hero_secondary_label) ?>" placeholder="Ex.: Ver Agenda">
                </div>
                <div class="landing-field">
                    <label for="cs-cta2-url">Botão secundário — link</label>
                    <input id="cs-cta2-url" type="text" name="CompanySite[hero_secondary_url]" value="<?= Html::encode((string)$site->hero_secondary_url) ?>" placeholder="Ex.: /calendar ou #contato">
                </div>
            </div>
        </section>

        <!-- STEP 4: Menu de Navegação -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">4</span>
                <div>
                    <h2>Menu de Navegação do Topo</h2>
                    <p>Links que aparecem na barra superior do site (âncoras `#secao-1`, rotas internas `/tasks` ou URLs externas).</p>
                </div>
            </div>

            <div class="cs-repeater" data-cs-nav-list>
                <?php foreach ($navItems as $nIdx => $nav): ?>
                    <div class="cs-nav-row" data-cs-nav-row>
                        <input type="text" name="Nav[<?= $nIdx ?>][label]" value="<?= Html::encode($nav['label']) ?>" placeholder="Texto do link">
                        <input type="text" name="Nav[<?= $nIdx ?>][url]" value="<?= Html::encode($nav['url']) ?>" placeholder="URL (ex.: #secao-1 ou /tasks)">
                        <button type="button" class="cs-row-remove" data-cs-remove-row title="Remover"><i class="fa fa-times"></i></button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-default btn-sm" data-cs-add-nav>
                <i class="fa fa-plus" aria-hidden="true"></i> Adicionar link ao menu
            </button>
        </section>

        <!-- STEP 5: Seções Modulares -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">5</span>
                <div>
                    <h2>Seções e Blocos de Conteúdo</h2>
                    <p>Monte a estrutura do site com blocos de serviços, comunicados internos, métricas, texto institucional ou chamada para ação.</p>
                </div>
            </div>

            <div class="cs-sections-builder" data-cs-sections-list>
                <?php foreach ($sections as $sIdx => $sec): ?>
                    <?php
                    $secType = (string)($sec['type'] ?? 'features');
                    $secItems = isset($sec['items']) && is_array($sec['items']) ? $sec['items'] : [];
                    ?>
                    <div class="cs-section-editor" data-cs-section-row data-sec-index="<?= $sIdx ?>">
                        <div class="cs-section-editor-head">
                            <strong>Seção #<?= $sIdx + 1 ?></strong>
                            <button type="button" class="cs-row-remove" data-cs-remove-section title="Remover seção">
                                <i class="fa fa-trash-o"></i> Remover seção
                            </button>
                        </div>

                        <div class="landing-field-row">
                            <div class="landing-field">
                                <label>Tipo de bloco</label>
                                <select name="Sections[<?= $sIdx ?>][type]">
                                    <?php foreach (CompanySite::SECTION_TYPES as $stKey => $stLabel): ?>
                                        <option value="<?= Html::encode($stKey) ?>" <?= $secType === $stKey ? 'selected' : '' ?>>
                                            <?= Html::encode($stLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="landing-field">
                                <label>Título da seção</label>
                                <input type="text" name="Sections[<?= $sIdx ?>][title]" value="<?= Html::encode((string)($sec['title'] ?? '')) ?>" placeholder="Ex.: Nossas Soluções">
                            </div>
                        </div>

                        <div class="landing-field">
                            <label>Subtítulo (opcional)</label>
                            <input type="text" name="Sections[<?= $sIdx ?>][subtitle]" value="<?= Html::encode((string)($sec['subtitle'] ?? '')) ?>" placeholder="Breve descrição da seção">
                        </div>

                        <div class="landing-field">
                            <label>Texto livre (usado em "Sobre" ou "CTA")</label>
                            <textarea name="Sections[<?= $sIdx ?>][body]" rows="2" placeholder="Texto institucional da seção (opcional)"><?= Html::encode((string)($sec['body'] ?? '')) ?></textarea>
                        </div>

                        <div class="cs-items-sub">
                            <div class="cs-items-sub-head">
                                <span>Cards / Itens desta seção</span>
                                <button type="button" class="btn btn-default btn-xs" data-cs-add-item>
                                    <i class="fa fa-plus"></i> Adicionar card/item
                                </button>
                            </div>

                            <div class="cs-items-list" data-cs-items-list>
                                <?php foreach ($secItems as $iIdx => $it): ?>
                                    <div class="cs-item-editor" data-cs-item-row>
                                        <input type="text" name="Sections[<?= $sIdx ?>][items][<?= $iIdx ?>][icon]" value="<?= Html::encode((string)($it['icon'] ?? 'fa-star')) ?>" placeholder="fa-star" title="Ícone FontAwesome">
                                        <input type="text" name="Sections[<?= $sIdx ?>][items][<?= $iIdx ?>][title]" value="<?= Html::encode((string)($it['title'] ?? '')) ?>" placeholder="Título / Número">
                                        <input type="text" name="Sections[<?= $sIdx ?>][items][<?= $iIdx ?>][text]" value="<?= Html::encode((string)($it['text'] ?? '')) ?>" placeholder="Descrição">
                                        <input type="text" name="Sections[<?= $sIdx ?>][items][<?= $iIdx ?>][url]" value="<?= Html::encode((string)($it['url'] ?? '')) ?>" placeholder="Link (opcional)">
                                        <input type="text" name="Sections[<?= $sIdx ?>][items][<?= $iIdx ?>][badge]" value="<?= Html::encode((string)($it['badge'] ?? '')) ?>" placeholder="Selo">
                                        <button type="button" class="cs-row-remove" data-cs-remove-row title="Remover item"><i class="fa fa-times"></i></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="btn btn-default btn-sm" data-cs-add-section>
                <i class="fa fa-plus" aria-hidden="true"></i> Adicionar nova seção
            </button>
        </section>

        <!-- STEP 6: Integrações & Rodapé -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">6</span>
                <div>
                    <h2>Integrações, Contato e Rodapé</h2>
                    <p>Conecte recursos do sistema ao site e informe os dados de contato.</p>
                </div>
            </div>

            <div class="cs-checkboxes-row">
                <label class="cs-check-pill">
                    <input type="checkbox" name="CompanySite[show_lead_form]" value="1" <?= ($site->hasAttribute('show_lead_form') && !empty($site->show_lead_form)) ? 'checked' : '' ?>>
                    <span><i class="fa fa-wpforms" aria-hidden="true"></i> Exibir formulário de captura de leads (envia direto para o CRM)</span>
                </label>
                <label class="cs-check-pill">
                    <input type="checkbox" name="CompanySite[show_quick_links]" value="1" <?= !empty($site->show_quick_links) ? 'checked' : '' ?>>
                    <span><i class="fa fa-th-large" aria-hidden="true"></i> Exibir barra de atalhos internos (Tarefas, Agenda, CRM, Chat, Espaços)</span>
                </label>
                <label class="cs-check-pill">
                    <input type="checkbox" name="CompanySite[show_blog]" value="1" <?= !empty($site->show_blog) ? 'checked' : '' ?>>
                    <span><i class="fa fa-newspaper-o" aria-hidden="true"></i> Exibir últimos posts do Blog automaticamente</span>
                </label>
            </div>

            <?php if (!empty($availableForms)): ?>
                <div class="landing-field" style="margin-bottom: 1rem;">
                    <label for="cs-lead-form">Formulário de leads exibido neste site</label>
                    <div class="cs-upload-row">
                        <select id="cs-lead-form" name="CompanySite[lead_form_id]">
                            <option value="">Automático (formulário padrão conectado ao CRM)</option>
                            <?php foreach ($availableForms as $af): ?>
                                <option value="<?= (int)$af->id ?>" <?= ($site->hasAttribute('lead_form_id') && (int)$site->lead_form_id === (int)$af->id) ? 'selected' : '' ?>>
                                    <?= Html::encode($af->title) ?> — <?= (int)$af->submissions_count ?> lead(s) → CRM
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <a class="btn btn-default btn-sm cs-upload-btn" href="<?= Url::to(['/sites/default/form-create']) ?>" target="_blank" rel="noopener">
                            <i class="fa fa-plus" aria-hidden="true"></i> Novo formulário
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cs-email">E-mail de contato</label>
                    <input id="cs-email" type="text" name="CompanySite[contact_email]" value="<?= Html::encode((string)$site->contact_email) ?>" placeholder="contato@empresa.com.br">
                </div>
                <div class="landing-field">
                    <label for="cs-phone">Telefone / WhatsApp</label>
                    <input id="cs-phone" type="text" name="CompanySite[contact_phone]" value="<?= Html::encode((string)$site->contact_phone) ?>" placeholder="(11) 99999-0000">
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cs-address">Endereço / Unidade</label>
                    <input id="cs-address" type="text" name="CompanySite[contact_address]" value="<?= Html::encode((string)$site->contact_address) ?>" placeholder="Cidade — Estado">
                </div>
                <div class="landing-field">
                    <label for="cs-footer">Texto do rodapé</label>
                    <input id="cs-footer" type="text" name="CompanySite[footer_text]" value="<?= Html::encode((string)$site->footer_text) ?>" placeholder="© 2026 Minha Empresa">
                </div>
            </div>
        </section>

        <div class="cs-builder-actions">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fa fa-check" aria-hidden="true"></i>
                <?= $isCreate ? 'Publicar site da empresa' : 'Salvar alterações do site' ?>
            </button>
            <a class="btn btn-light btn-lg" href="<?= $backUrl ?>">Cancelar</a>
        </div>
    </form>
</div>
<?php if ($hasDrive): ?>
    <?= DrivePickerModal::widget() ?>
<?php endif; ?>

<?php
$sectionTypeOptionsJson = json_encode(CompanySite::SECTION_TYPES, JSON_UNESCAPED_UNICODE);
$this->registerJs(<<<JS
(function () {
    var root = document.querySelector('[data-cs-builder]');
    if (!root || root.dataset.csInit) return;
    root.dataset.csInit = '1';

    var uploadUrl = root.getAttribute('data-upload-url');
    var csrfParam = root.getAttribute('data-csrf-param');
    var csrfToken = root.getAttribute('data-csrf-token');
    var sectionTypes = {$sectionTypeOptionsJson};

    // Image upload handler
    root.addEventListener('change', function (evt) {
        var inp = evt.target.closest('[data-cs-upload-target]');
        if (!inp || !inp.files || !inp.files[0]) return;
        var target = document.querySelector(inp.getAttribute('data-cs-upload-target'));
        var fd = new FormData();
        fd.append('image', inp.files[0]);
        fd.append(csrfParam, csrfToken);

        fetch(uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (json && json.ok && target) {
                    target.value = json.url;
                } else {
                    alert((json && json.error) || 'Não foi possível enviar a imagem.');
                }
                inp.value = '';
            })
            .catch(function () {
                alert('Erro ao enviar imagem.');
                inp.value = '';
            });
    });

    // Dynamic Nav links
    var navList = root.querySelector('[data-cs-nav-list]');
    var navCounter = navList ? navList.querySelectorAll('[data-cs-nav-row]').length : 0;
    var addNavBtn = root.querySelector('[data-cs-add-nav]');
    if (addNavBtn && navList) {
        addNavBtn.addEventListener('click', function () {
            var idx = navCounter++;
            var row = document.createElement('div');
            row.className = 'cs-nav-row';
            row.setAttribute('data-cs-nav-row', '');
            row.innerHTML =
                '<input type="text" name="Nav[' + idx + '][label]" placeholder="Texto do link">' +
                '<input type="text" name="Nav[' + idx + '][url]" placeholder="URL (ex.: #secao-1 ou /tasks)">' +
                '<button type="button" class="cs-row-remove" data-cs-remove-row title="Remover"><i class="fa fa-times"></i></button>';
            navList.appendChild(row);
        });
    }

    // Dynamic Sections & Items
    var secList = root.querySelector('[data-cs-sections-list]');
    var secCounter = secList ? secList.querySelectorAll('[data-cs-section-row]').length : 0;
    var addSecBtn = root.querySelector('[data-cs-add-section]');

    function buildSectionOptions() {
        var html = '';
        Object.keys(sectionTypes).forEach(function (k) {
            html += '<option value="' + k + '">' + sectionTypes[k] + '</option>';
        });
        return html;
    }

    function createItemRow(sIdx, iIdx) {
        var div = document.createElement('div');
        div.className = 'cs-item-editor';
        div.setAttribute('data-cs-item-row', '');
        div.innerHTML =
            '<input type="text" name="Sections[' + sIdx + '][items][' + iIdx + '][icon]" value="fa-star" placeholder="fa-star">' +
            '<input type="text" name="Sections[' + sIdx + '][items][' + iIdx + '][title]" placeholder="Título / Número">' +
            '<input type="text" name="Sections[' + sIdx + '][items][' + iIdx + '][text]" placeholder="Descrição">' +
            '<input type="text" name="Sections[' + sIdx + '][items][' + iIdx + '][url]" placeholder="Link (opcional)">' +
            '<input type="text" name="Sections[' + sIdx + '][items][' + iIdx + '][badge]" placeholder="Selo">' +
            '<button type="button" class="cs-row-remove" data-cs-remove-row title="Remover item"><i class="fa fa-times"></i></button>';
        return div;
    }

    if (addSecBtn && secList) {
        addSecBtn.addEventListener('click', function () {
            var sIdx = secCounter++;
            var wrap = document.createElement('div');
            wrap.className = 'cs-section-editor';
            wrap.setAttribute('data-cs-section-row', '');
            wrap.setAttribute('data-sec-index', String(sIdx));
            wrap.innerHTML =
                '<div class="cs-section-editor-head"><strong>Nova Seção</strong>' +
                '<button type="button" class="cs-row-remove" data-cs-remove-section><i class="fa fa-trash-o"></i> Remover seção</button></div>' +
                '<div class="landing-field-row">' +
                '<div class="landing-field"><label>Tipo de bloco</label><select name="Sections[' + sIdx + '][type]">' + buildSectionOptions() + '</select></div>' +
                '<div class="landing-field"><label>Título da seção</label><input type="text" name="Sections[' + sIdx + '][title]" placeholder="Ex.: Nossos Serviços"></div>' +
                '</div>' +
                '<div class="landing-field"><label>Subtítulo (opcional)</label><input type="text" name="Sections[' + sIdx + '][subtitle]" placeholder="Breve descrição"></div>' +
                '<div class="landing-field"><label>Texto livre (Sobre / CTA)</label><textarea name="Sections[' + sIdx + '][body]" rows="2" placeholder="Texto opcional"></textarea></div>' +
                '<div class="cs-items-sub"><div class="cs-items-sub-head"><span>Cards / Itens desta seção</span>' +
                '<button type="button" class="btn btn-default btn-xs" data-cs-add-item><i class="fa fa-plus"></i> Adicionar card/item</button></div>' +
                '<div class="cs-items-list" data-cs-items-list></div></div>';
            wrap.querySelector('[data-cs-items-list]').appendChild(createItemRow(sIdx, 0));
            secList.appendChild(wrap);
        });
    }

    root.addEventListener('click', function (evt) {
        var addItemBtn = evt.target.closest('[data-cs-add-item]');
        if (addItemBtn) {
            var sec = addItemBtn.closest('[data-cs-section-row]');
            if (!sec) return;
            var sIdx = sec.getAttribute('data-sec-index') || '0';
            var list = sec.querySelector('[data-cs-items-list]');
            var nextIdx = list.querySelectorAll('[data-cs-item-row]').length + Math.floor(Math.random() * 1000);
            list.appendChild(createItemRow(sIdx, nextIdx));
            return;
        }

        var remSec = evt.target.closest('[data-cs-remove-section]');
        if (remSec) {
            var secEl = remSec.closest('[data-cs-section-row]');
            if (secEl && secEl.parentNode) secEl.parentNode.removeChild(secEl);
            return;
        }

        var remRow = evt.target.closest('[data-cs-remove-row]');
        if (remRow) {
            var rowEl = remRow.closest('[data-cs-nav-row], [data-cs-item-row]');
            if (rowEl && rowEl.parentNode) rowEl.parentNode.removeChild(rowEl);
        }
    });
})();
JS);
?>
