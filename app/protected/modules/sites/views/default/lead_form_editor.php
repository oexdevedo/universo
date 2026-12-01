<?php

use humhub\helpers\Html;
use humhub\modules\crm\Module as CrmModule;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\sites\models\LeadForm;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $form LeadForm */
/* @var $isCreate bool */
/* @var $sitesList CompanySite[] */
/* @var $owners User[] */

$catalog = LeadForm::getFieldCatalog();
$fieldsCfg = $form->getFieldsConfig();
$crmStages = class_exists(CrmModule::class) ? CrmModule::getStages() : [];
$crmSources = class_exists(CrmModule::class) ? CrmModule::getSources() : [];
$backUrl = Url::to(['/sites/default/index', 'tab' => 'forms']);
?>
<div class="sites-page cs-builder-page">
    <div class="cs-builder-top">
        <a class="cs-embedded-back" href="<?= $backUrl ?>">
            <i class="fa fa-angle-left" aria-hidden="true"></i> Voltar para Formulários
        </a>
        <?php if (!$isCreate): ?>
            <a class="btn btn-default btn-sm" href="<?= Html::encode($form->getPublicUrl(false)) ?>" target="_blank" rel="noopener" data-pjax-prevent>
                <i class="fa fa-external-link" aria-hidden="true"></i> Abrir formulário público
            </a>
        <?php endif; ?>
    </div>

    <header class="sites-hero cs-builder-hero">
        <div class="sites-hero-copy">
            <span class="sites-eyebrow"><i class="fa fa-wpforms"></i> Captação de Leads → CRM</span>
            <h1><?= $isCreate ? 'Criar formulário de captura de leads' : 'Editar formulário: ' . Html::encode($form->title) ?></h1>
            <p>Escolha os campos tradicionais de captação e defina em qual etapa do <strong>CRM</strong> cada lead capturado será registrado automaticamente.</p>
        </div>
    </header>

    <?php if ($form->hasErrors()): ?>
        <div class="tasks-alert" role="alert">
            <i class="fa fa-exclamation-triangle"></i>
            <div>
                <strong>Revise os campos abaixo:</strong>
                <?= Html::errorSummary($form, ['header' => '']) ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" class="cs-builder-form">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

        <!-- STEP 1: Identificação -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">1</span>
                <div>
                    <h2>Identificação e Vínculo</h2>
                    <p>Nome interno, endereço público (`/form/...`), status e site associado.</p>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="lf-title">Nome do formulário *</label>
                    <input id="lf-title" type="text" name="LeadForm[title]" required maxlength="160"
                           value="<?= Html::encode($form->title) ?>" placeholder="Ex.: Contato Comercial, Lista VIP, Solicitar Orçamento">
                </div>
                <div class="landing-field">
                    <label for="lf-slug">Slug do link público (`/form/slug`)</label>
                    <input id="lf-slug" type="text" name="LeadForm[slug]" maxlength="120"
                           value="<?= Html::encode($form->slug) ?>" placeholder="gerado automaticamente se vazio">
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="lf-site">Vincular a um Site da Empresa (opcional)</label>
                    <select id="lf-site" name="LeadForm[site_id]">
                        <option value="">Uso geral (disponível para qualquer site ou link direto)</option>
                        <?php foreach ($sitesList as $st): ?>
                            <option value="<?= (int)$st->id ?>" <?= (int)$form->site_id === (int)$st->id ? 'selected' : '' ?>>
                                <?= Html::encode($st->title) ?> (/site/<?= Html::encode($st->slug) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="landing-field">
                    <label for="lf-status">Status</label>
                    <select id="lf-status" name="LeadForm[status]">
                        <option value="published" <?= $form->status === 'published' ? 'selected' : '' ?>>Publicado (recebendo leads)</option>
                        <option value="draft" <?= $form->status === 'draft' ? 'selected' : '' ?>>Rascunho (pausado)</option>
                    </select>
                </div>
            </div>

            <div class="landing-field">
                <label>Cor principal do botão e destaques</label>
                <div class="cs-color-row">
                    <?php foreach (CompanySite::ACCENT_COLORS as $hex => $cName): ?>
                        <label class="cs-accent-opt" title="<?= Html::encode($cName) ?>">
                            <input type="radio" name="LeadForm[accent_color]" value="<?= Html::encode($hex) ?>"
                                   <?= strtolower((string)$form->accent_color) === strtolower($hex) ? 'checked' : '' ?>>
                            <span style="background: <?= Html::encode($hex) ?>"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- STEP 2: Textos públicos -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">2</span>
                <div>
                    <h2>Chamada e Mensagem de Confirmação</h2>
                    <p>O que o visitante lê antes e depois de enviar os dados.</p>
                </div>
            </div>

            <div class="landing-field">
                <label for="lf-headline">Título exibido no formulário *</label>
                <input id="lf-headline" type="text" name="LeadForm[headline]" required maxlength="220"
                       value="<?= Html::encode($form->headline) ?>" placeholder="Ex.: Fale com nossa equipe e receba um diagnóstico gratuito">
            </div>

            <div class="landing-field">
                <label for="lf-desc">Descrição / subtítulo</label>
                <textarea id="lf-desc" name="LeadForm[description]" rows="2" placeholder="Explique rapidamente o benefício de preencher o formulário."><?= Html::encode((string)$form->description) ?></textarea>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="lf-btn">Texto do botão de envio</label>
                    <input id="lf-btn" type="text" name="LeadForm[button_label]" maxlength="80"
                           value="<?= Html::encode($form->button_label) ?>" placeholder="Ex.: Solicitar contato">
                </div>
                <div class="landing-field">
                    <label for="lf-success">Mensagem exibida após o envio</label>
                    <input id="lf-success" type="text" name="LeadForm[success_message]" maxlength="300"
                           value="<?= Html::encode($form->success_message) ?>">
                </div>
            </div>
        </section>

        <!-- STEP 3: Campos tradicionais de captura -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">3</span>
                <div>
                    <h2>Campos de Captura de Leads</h2>
                    <p>Ative os campos tradicionais desejados. Todos são mapeados diretamente para o cadastro do cliente no CRM.</p>
                </div>
            </div>

            <div class="lf-fields-table">
                <div class="lf-fields-head">
                    <span>Campo</span>
                    <span>Destino no CRM</span>
                    <span>Exibir</span>
                    <span>Obrigatório</span>
                </div>

                <?php foreach ($catalog as $fKey => $meta): ?>
                    <?php
                    $isLocked = !empty($meta['locked']);
                    $isEnabled = !empty($fieldsCfg[$fKey]['enabled']);
                    $isRequired = !empty($fieldsCfg[$fKey]['required']);
                    ?>
                    <div class="lf-field-row">
                        <div class="lf-field-info">
                            <span class="lf-field-ico"><i class="fa <?= Html::encode($meta['icon']) ?>" aria-hidden="true"></i></span>
                            <div>
                                <strong><?= Html::encode($meta['label']) ?></strong>
                                <small><?= Html::encode($meta['placeholder']) ?></small>
                            </div>
                        </div>
                        <div class="lf-field-map">
                            <span><i class="fa fa-arrow-right" aria-hidden="true"></i> <?= Html::encode($meta['crm_map']) ?></span>
                        </div>
                        <label class="lf-toggle">
                            <?php if ($isLocked): ?>
                                <input type="hidden" name="Fields[<?= Html::encode($fKey) ?>][enabled]" value="1">
                                <input type="checkbox" checked disabled>
                                <span>Fixo</span>
                            <?php else: ?>
                                <input type="checkbox" name="Fields[<?= Html::encode($fKey) ?>][enabled]" value="1" <?= $isEnabled ? 'checked' : '' ?>>
                                <span>Ativo</span>
                            <?php endif; ?>
                        </label>
                        <label class="lf-toggle">
                            <?php if ($isLocked): ?>
                                <input type="hidden" name="Fields[<?= Html::encode($fKey) ?>][required]" value="1">
                                <input type="checkbox" checked disabled>
                                <span>Sim</span>
                            <?php else: ?>
                                <input type="checkbox" name="Fields[<?= Html::encode($fKey) ?>][required]" value="1" <?= $isRequired ? 'checked' : '' ?>>
                                <span>Sim</span>
                            <?php endif; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="landing-field" style="margin-top: 1rem;">
                <label for="lf-interests">Opções do campo "Assunto / Interesse" (separadas por vírgula)</label>
                <input id="lf-interests" type="text" name="LeadForm[interest_options]" maxlength="500"
                       value="<?= Html::encode((string)$form->interest_options) ?>"
                       placeholder="Solicitar orçamento, Conhecer planos, Demonstração, Parceria, Suporte">
            </div>
        </section>

        <!-- STEP 4: Encaminhamento automático para o CRM -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">4</span>
                <div>
                    <h2>Encaminhamento Automático para o CRM</h2>
                    <p>Configure como cada lead enviado aparecerá no funil Kanban do CRM.</p>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="lf-stage">Etapa inicial no funil CRM</label>
                    <select id="lf-stage" name="LeadForm[crm_stage]">
                        <?php foreach ($crmStages as $stKey => $stMeta): ?>
                            <option value="<?= Html::encode($stKey) ?>" <?= $form->crm_stage === $stKey ? 'selected' : '' ?>>
                                <?= Html::encode($stMeta['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="landing-field">
                    <label for="lf-source">Origem registrada no CRM</label>
                    <select id="lf-source" name="LeadForm[crm_source]">
                        <?php foreach ($crmSources as $srcKey => $srcMeta): ?>
                            <option value="<?= Html::encode($srcKey) ?>" <?= $form->crm_source === $srcKey ? 'selected' : '' ?>>
                                <?= Html::encode($srcMeta['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="lf-tags">Tags automáticas no CRM (separadas por vírgula)</label>
                    <input id="lf-tags" type="text" name="LeadForm[crm_tags]" maxlength="255"
                           value="<?= Html::encode((string)$form->crm_tags) ?>" placeholder="Ex.: Site, Contato Comercial, Campanha">
                </div>

                <div class="landing-field">
                    <label for="lf-owner">Responsável no CRM</label>
                    <select id="lf-owner" name="LeadForm[crm_owner_id]">
                        <option value="">Sem responsável fixo</option>
                        <?php foreach ($owners as $u): ?>
                            <option value="<?= (int)$u->id ?>" <?= (int)$form->crm_owner_id === (int)$u->id ? 'selected' : '' ?>>
                                <?= Html::encode($u->displayName) ?> (@<?= Html::encode($u->username) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>

        <div class="cs-builder-actions">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fa fa-check" aria-hidden="true"></i>
                <?= $isCreate ? 'Criar formulário de leads' : 'Salvar alterações do formulário' ?>
            </button>
            <a class="btn btn-light btn-lg" href="<?= $backUrl ?>">Cancelar</a>
        </div>
    </form>
</div>
