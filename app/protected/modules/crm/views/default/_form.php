<?php

use humhub\helpers\Html;
use humhub\modules\crm\models\Customer;
use humhub\modules\crm\Module;
use humhub\modules\user\models\User;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $customer Customer */
/* @var $owners User[] */
/* @var $isCreate bool */

$stages = Module::getStages();
$accountTypes = Module::getAccountTypes();
$sources = Module::getSources();
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
?>
<div class="crm-page">
    <header class="landing-form-header">
        <div>
            <a class="landing-back" href="<?= $isCreate ? Url::to(['/crm/default/index']) : Url::to(['/crm/default/view', 'id' => $customer->id]) ?>">
                <i class="fa fa-arrow-left"></i> <?= $isCreate ? 'Voltar ao CRM' : 'Voltar à ficha do cliente' ?>
            </a>
            <h1><?= $isCreate ? 'Cadastrar Novo Cliente' : 'Editar Cliente' ?></h1>
            <p>Registre dados de contato, tipo de conta (Pessoal/Empreendedor), valor da oportunidade e próximo follow-up.</p>
        </div>
    </header>

    <?php if ($customer->hasErrors()): ?>
        <div class="landing-alert landing-alert--error" role="alert">
            <strong>Corrija os campos abaixo:</strong>
            <ul>
                <?php foreach ($customer->getFirstErrors() as $err): ?>
                    <li><?= Html::encode($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="crm-form-stack">
        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">

        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">1</span>
                <div>
                    <h2>Identificação e Contato</h2>
                    <p>Informações principais do cliente.</p>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="crm-name">Nome completo *</label>
                    <input id="crm-name" type="text" name="Customer[name]" value="<?= Html::encode($customer->name) ?>" required placeholder="Ex.: Fernanda Oliveira">
                </div>
                <div class="landing-field">
                    <label for="crm-type">Tipo de conta</label>
                    <select id="crm-type" name="Customer[account_type]">
                        <?php foreach ($accountTypes as $k => $lbl): ?>
                            <option value="<?= Html::encode($k) ?>"<?= $customer->account_type === $k ? ' selected' : '' ?>><?= Html::encode($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="crm-company">Empresa / Nome fantasia</label>
                    <input id="crm-company" type="text" name="Customer[company]" value="<?= Html::encode($customer->company) ?>" placeholder="Ex.: Ateliê Fernanda">
                </div>
                <div class="landing-field">
                    <label for="crm-doc">CPF / CNPJ</label>
                    <input id="crm-doc" type="text" name="Customer[document]" value="<?= Html::encode($customer->document) ?>" placeholder="000.000.000-00 ou 00.000.000/0001-00">
                </div>
            </div>

            <div class="landing-field-row landing-field-row--3">
                <div class="landing-field">
                    <label for="crm-email">E-mail</label>
                    <input id="crm-email" type="text" name="Customer[email]" value="<?= Html::encode($customer->email) ?>" placeholder="cliente@empresa.com.br">
                </div>
                <div class="landing-field">
                    <label for="crm-phone">Telefone</label>
                    <input id="crm-phone" type="text" name="Customer[phone]" value="<?= Html::encode($customer->phone) ?>" placeholder="(11) 99999-9999">
                </div>
                <div class="landing-field">
                    <label for="crm-wa">WhatsApp (com DDD)</label>
                    <input id="crm-wa" type="text" name="Customer[whatsapp]" value="<?= Html::encode($customer->whatsapp) ?>" placeholder="5511999999999">
                </div>
            </div>

            <div class="landing-field-row landing-field-row--3">
                <div class="landing-field">
                    <label for="crm-role">Cargo / Função</label>
                    <input id="crm-role" type="text" name="Customer[role_title]" value="<?= Html::encode($customer->role_title) ?>" placeholder="Ex.: Fundadora">
                </div>
                <div class="landing-field">
                    <label for="crm-city">Cidade</label>
                    <input id="crm-city" type="text" name="Customer[city]" value="<?= Html::encode($customer->city) ?>" placeholder="São Paulo">
                </div>
                <div class="landing-field">
                    <label for="crm-state">UF</label>
                    <input id="crm-state" type="text" name="Customer[state]" value="<?= Html::encode($customer->state) ?>" placeholder="SP" maxlength="10">
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="crm-ig">Instagram</label>
                    <input id="crm-ig" type="text" name="Customer[instagram]" value="<?= Html::encode($customer->instagram) ?>" placeholder="@usuario">
                </div>
                <div class="landing-field">
                    <label for="crm-site">Site</label>
                    <input id="crm-site" type="text" name="Customer[website]" value="<?= Html::encode($customer->website) ?>" placeholder="https://...">
                </div>
            </div>
        </section>

        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">2</span>
                <div>
                    <h2>Funil de Vendas e Acompanhamento</h2>
                    <p>Etapa comercial, valor estimado, origem e próximo contato.</p>
                </div>
            </div>

            <div class="landing-field-row landing-field-row--3">
                <div class="landing-field">
                    <label for="crm-stage">Etapa do funil</label>
                    <select id="crm-stage" name="Customer[stage]">
                        <?php foreach ($stages as $k => $meta): ?>
                            <option value="<?= Html::encode($k) ?>"<?= $customer->stage === $k ? ' selected' : '' ?>><?= Html::encode($meta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="landing-field">
                    <label for="crm-source">Origem</label>
                    <select id="crm-source" name="Customer[source]">
                        <?php foreach ($sources as $k => $meta): ?>
                            <option value="<?= Html::encode($k) ?>"<?= $customer->source === $k ? ' selected' : '' ?>><?= Html::encode($meta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="landing-field">
                    <label for="crm-value">Valor estimado (R$)</label>
                    <input id="crm-value" type="text" name="Customer[deal_value]" value="<?= Html::encode(number_format((float)$customer->deal_value, 2, ',', '.')) ?>" placeholder="197,00">
                </div>
            </div>

            <div class="landing-field-row landing-field-row--3">
                <div class="landing-field">
                    <label for="crm-followup">Próximo follow-up</label>
                    <input id="crm-followup" type="date" name="Customer[next_followup]" value="<?= Html::encode($customer->next_followup) ?>">
                </div>
                <div class="landing-field">
                    <label for="crm-owner">Responsável</label>
                    <select id="crm-owner" name="Customer[owner_id]">
                        <?php foreach ($owners as $u): ?>
                            <option value="<?= (int)$u->id ?>"<?= (int)$customer->owner_id === (int)$u->id ? ' selected' : '' ?>>
                                <?= Html::encode($u->displayName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="landing-field">
                    <label for="crm-cw">ID conversa Chatwoot (opcional)</label>
                    <input id="crm-cw" type="text" name="Customer[chatwoot_conversation_id]" value="<?= Html::encode($customer->chatwoot_conversation_id) ?>" placeholder="Ex.: 9001">
                </div>
            </div>

            <div class="landing-field">
                <label for="crm-tags">Tags (separadas por vírgula)</label>
                <input id="crm-tags" type="text" name="Customer[tags]" value="<?= Html::encode($customer->tags) ?>" placeholder="Ex.: pix, plano-completo, quente">
            </div>

            <div class="landing-field">
                <label for="crm-notes">Observações</label>
                <textarea id="crm-notes" name="Customer[notes]" rows="3" placeholder="Contexto do cliente, necessidades, histórico comercial..."><?= Html::encode($customer->notes) ?></textarea>
            </div>
        </section>

        <div class="landing-submit-bar">
            <a class="btn btn-default" href="<?= $isCreate ? Url::to(['/crm/default/index']) : Url::to(['/crm/default/view', 'id' => $customer->id]) ?>">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-check"></i> <?= $isCreate ? 'Cadastrar Cliente' : 'Salvar alterações' ?>
            </button>
        </div>
    </form>
</div>
