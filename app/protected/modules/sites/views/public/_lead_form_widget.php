<?php

use humhub\helpers\Html;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\sites\models\LeadForm;

/* @var $this \humhub\components\View */
/* @var $form LeadForm */
/* @var $site CompanySite|null */
/* @var $variant string|null */
/* @var $isEmbed bool */
/* @var $submitted bool */

$site = $site ?? null;
$variant = $variant ?? 'default';
$isEmbed = !empty($isEmbed);
$submitted = !empty($submitted);
$cfg = $form->getFieldsConfig();
$interests = $form->getInterestList();
$accent = $form->accent_color ?: ($site ? ($site->accent_color ?: '#3d5aff') : '#3d5aff');
$submitUrl = $form->getSubmitUrl(false);
$uid = 'lf-' . (int)$form->id . '-' . substr(md5($variant . (string)($site->id ?? 0)), 0, 6);

$flashSuccess = Yii::$app->session->getFlash('lead_form_success', null, true);
$flashError = Yii::$app->session->getFlash('lead_form_error', null, true);
$showDone = $submitted || !empty($flashSuccess);
?>
<div class="cs-lead-wrap cs-lead-wrap--<?= Html::encode($variant) ?><?= $isEmbed ? ' is-embed' : '' ?>"
     id="formulario-leads"
     style="--lf-accent: <?= Html::encode($accent) ?>;"
     data-cs-lead-widget="<?= Html::encode($uid) ?>">

    <div class="cs-lead-shell">
        <?php if (!$isEmbed): ?>
            <div class="cs-lead-pitch">
                <span class="cs-lead-eyebrow">
                    <i class="fa fa-paper-plane-o" aria-hidden="true"></i>
                    Atendimento rápido
                </span>
                <h2><?= Html::encode($form->headline ?: $form->title) ?></h2>
                <?php if (!empty($form->description)): ?>
                    <p class="cs-lead-desc"><?= nl2br(Html::encode($form->description)) ?></p>
                <?php endif; ?>

                <ul class="cs-lead-trust">
                    <li><i class="fa fa-check-circle" aria-hidden="true"></i> Resposta rápida pela nossa equipe</li>
                    <li><i class="fa fa-shield" aria-hidden="true"></i> Seus dados são protegidos conforme a LGPD</li>
                    <li><i class="fa fa-whatsapp" aria-hidden="true"></i> Atendimento humanizado por WhatsApp ou e-mail</li>
                </ul>

                <?php if ($site !== null && (!empty($site->contact_email) || !empty($site->contact_phone))): ?>
                    <div class="cs-lead-contacts">
                        <?php if (!empty($site->contact_email)): ?>
                            <a href="mailto:<?= Html::encode($site->contact_email) ?>">
                                <i class="fa fa-envelope-o" aria-hidden="true"></i> <?= Html::encode($site->contact_email) ?>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($site->contact_phone)): ?>
                            <span><i class="fa fa-phone" aria-hidden="true"></i> <?= Html::encode($site->contact_phone) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="cs-lead-card">
            <?php if ($isEmbed): ?>
                <div class="cs-lead-embed-head">
                    <h2><?= Html::encode($form->headline ?: $form->title) ?></h2>
                    <?php if (!empty($form->description)): ?>
                        <p><?= Html::encode($form->description) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="cs-lead-done" data-lf-done <?= $showDone ? '' : 'hidden' ?>>
                <span class="cs-lead-done-ico"><i class="fa fa-check" aria-hidden="true"></i></span>
                <h3>Dados enviados com sucesso!</h3>
                <p data-lf-done-msg><?= Html::encode($flashSuccess ?: $form->success_message) ?></p>
                <button type="button" class="cs-lead-reset-btn" data-lf-reset>
                    Enviar outra solicitação
                </button>
            </div>

            <form class="cs-lead-form"
                  method="post"
                  action="<?= Html::encode($submitUrl) ?>"
                  data-lf-form
                  <?= $showDone ? 'hidden' : '' ?>
                  novalidate>
                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                <?php if ($site !== null): ?>
                    <?= Html::hiddenInput('siteSlug', $site->slug) ?>
                    <?= Html::hiddenInput('returnUrl', $site->getPublicUrl(false)) ?>
                <?php else: ?>
                    <?= Html::hiddenInput('returnUrl', $form->getPublicUrl(false)) ?>
                <?php endif; ?>

                <!-- Anti-spam honeypot -->
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                    <label>Não preencha <input type="text" name="Lead[website_hp]" tabindex="-1" autocomplete="off"></label>
                </div>

                <div class="cs-lead-alert" data-lf-error role="alert" <?= !empty($flashError) ? '' : 'hidden' ?>>
                    <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
                    <span data-lf-error-text><?= Html::encode((string)$flashError) ?></span>
                </div>

                <div class="cs-lead-grid">
                    <!-- Nome completo (always enabled) -->
                    <div class="cs-lead-field cs-lead-field--full">
                        <label for="<?= $uid ?>-name">Nome completo <em>*</em></label>
                        <div class="cs-lead-input">
                            <i class="fa fa-user-o" aria-hidden="true"></i>
                            <input id="<?= $uid ?>-name" type="text" name="Lead[name]" required maxlength="180"
                                   autocomplete="name" placeholder="Digite seu nome completo">
                        </div>
                        <small class="cs-lead-field-err" data-lf-err="name" hidden></small>
                    </div>

                    <?php if (!empty($cfg['email']['enabled'])): ?>
                        <div class="cs-lead-field<?= empty($cfg['whatsapp']['enabled']) ? ' cs-lead-field--full' : '' ?>">
                            <label for="<?= $uid ?>-email">E-mail<?= !empty($cfg['email']['required']) ? ' <em>*</em>' : '' ?></label>
                            <div class="cs-lead-input">
                                <i class="fa fa-envelope-o" aria-hidden="true"></i>
                                <input id="<?= $uid ?>-email" type="email" name="Lead[email]" maxlength="180"
                                       autocomplete="email" <?= !empty($cfg['email']['required']) ? 'required' : '' ?>
                                       placeholder="voce@empresa.com.br">
                            </div>
                            <small class="cs-lead-field-err" data-lf-err="email" hidden></small>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($cfg['whatsapp']['enabled'])): ?>
                        <div class="cs-lead-field<?= empty($cfg['email']['enabled']) ? ' cs-lead-field--full' : '' ?>">
                            <label for="<?= $uid ?>-whatsapp">Telefone / WhatsApp<?= !empty($cfg['whatsapp']['required']) ? ' <em>*</em>' : '' ?></label>
                            <div class="cs-lead-input">
                                <i class="fa fa-whatsapp" aria-hidden="true"></i>
                                <input id="<?= $uid ?>-whatsapp" type="tel" name="Lead[whatsapp]" maxlength="40"
                                       autocomplete="tel" data-lf-phone <?= !empty($cfg['whatsapp']['required']) ? 'required' : '' ?>
                                       placeholder="(11) 99999-0000">
                            </div>
                            <small class="cs-lead-field-err" data-lf-err="whatsapp" hidden></small>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($cfg['company']['enabled'])): ?>
                        <div class="cs-lead-field<?= empty($cfg['role_title']['enabled']) ? ' cs-lead-field--full' : '' ?>">
                            <label for="<?= $uid ?>-company">Empresa<?= !empty($cfg['company']['required']) ? ' <em>*</em>' : '' ?></label>
                            <div class="cs-lead-input">
                                <i class="fa fa-building-o" aria-hidden="true"></i>
                                <input id="<?= $uid ?>-company" type="text" name="Lead[company]" maxlength="180"
                                       autocomplete="organization" <?= !empty($cfg['company']['required']) ? 'required' : '' ?>
                                       placeholder="Nome da sua empresa">
                            </div>
                            <small class="cs-lead-field-err" data-lf-err="company" hidden></small>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($cfg['role_title']['enabled'])): ?>
                        <div class="cs-lead-field<?= empty($cfg['company']['enabled']) ? ' cs-lead-field--full' : '' ?>">
                            <label for="<?= $uid ?>-role">Cargo / Função<?= !empty($cfg['role_title']['required']) ? ' <em>*</em>' : '' ?></label>
                            <div class="cs-lead-input">
                                <i class="fa fa-briefcase" aria-hidden="true"></i>
                                <input id="<?= $uid ?>-role" type="text" name="Lead[role_title]" maxlength="120"
                                       autocomplete="organization-title" <?= !empty($cfg['role_title']['required']) ? 'required' : '' ?>
                                       placeholder="Ex.: Sócio, Diretor, Gerente">
                            </div>
                            <small class="cs-lead-field-err" data-lf-err="role_title" hidden></small>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($cfg['account_type']['enabled'])): ?>
                        <div class="cs-lead-field<?= empty($cfg['city_state']['enabled']) ? ' cs-lead-field--full' : '' ?>">
                            <label for="<?= $uid ?>-acct">Perfil<?= !empty($cfg['account_type']['required']) ? ' <em>*</em>' : '' ?></label>
                            <div class="cs-lead-input">
                                <i class="fa fa-id-card-o" aria-hidden="true"></i>
                                <select id="<?= $uid ?>-acct" name="Lead[account_type]">
                                    <option value="personal">Pessoa Física (PF)</option>
                                    <option value="business">Empresa / Empreendedor (PJ/MEI)</option>
                                </select>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($cfg['city_state']['enabled'])): ?>
                        <div class="cs-lead-field<?= empty($cfg['account_type']['enabled']) ? ' cs-lead-field--full' : '' ?>">
                            <label for="<?= $uid ?>-city">Cidade / UF<?= !empty($cfg['city_state']['required']) ? ' <em>*</em>' : '' ?></label>
                            <div class="cs-lead-input">
                                <i class="fa fa-map-marker" aria-hidden="true"></i>
                                <input id="<?= $uid ?>-city" type="text" name="Lead[city_state]" maxlength="110"
                                       <?= !empty($cfg['city_state']['required']) ? 'required' : '' ?>
                                       placeholder="Ex.: São Paulo / SP">
                            </div>
                            <small class="cs-lead-field-err" data-lf-err="city_state" hidden></small>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($cfg['interest']['enabled'])): ?>
                        <div class="cs-lead-field cs-lead-field--full">
                            <label for="<?= $uid ?>-interest">Assunto / Interesse<?= !empty($cfg['interest']['required']) ? ' <em>*</em>' : '' ?></label>
                            <div class="cs-lead-input">
                                <i class="fa fa-tag" aria-hidden="true"></i>
                                <?php if (!empty($interests)): ?>
                                    <select id="<?= $uid ?>-interest" name="Lead[interest]" <?= !empty($cfg['interest']['required']) ? 'required' : '' ?>>
                                        <option value="">Selecione uma opção...</option>
                                        <?php foreach ($interests as $opt): ?>
                                            <option value="<?= Html::encode($opt) ?>"><?= Html::encode($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input id="<?= $uid ?>-interest" type="text" name="Lead[interest]" maxlength="120"
                                           <?= !empty($cfg['interest']['required']) ? 'required' : '' ?>
                                           placeholder="Qual é o seu principal interesse?">
                                <?php endif; ?>
                            </div>
                            <small class="cs-lead-field-err" data-lf-err="interest" hidden></small>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($cfg['message']['enabled'])): ?>
                        <div class="cs-lead-field cs-lead-field--full">
                            <label for="<?= $uid ?>-msg">Mensagem / Como podemos ajudar?<?= !empty($cfg['message']['required']) ? ' <em>*</em>' : '' ?></label>
                            <textarea id="<?= $uid ?>-msg" name="Lead[message]" rows="3" maxlength="2000"
                                      <?= !empty($cfg['message']['required']) ? 'required' : '' ?>
                                      placeholder="Conte brevemente o que você busca..."></textarea>
                            <small class="cs-lead-field-err" data-lf-err="message" hidden></small>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($cfg['lgpd_consent']['enabled'])): ?>
                    <label class="cs-lead-lgpd">
                        <input type="checkbox" name="Lead[lgpd_consent]" value="1" <?= !empty($cfg['lgpd_consent']['required']) ? 'required' : '' ?> checked>
                        <span>Autorizo o contato da equipe por e-mail ou WhatsApp conforme a política de privacidade (LGPD).<?= !empty($cfg['lgpd_consent']['required']) ? ' <em>*</em>' : '' ?></span>
                    </label>
                    <small class="cs-lead-field-err" data-lf-err="lgpd_consent" hidden></small>
                <?php endif; ?>

                <button type="submit" class="cs-lead-submit" data-lf-submit>
                    <span data-lf-submit-label><?= Html::encode($form->button_label ?: 'Enviar dados') ?></span>
                    <i class="fa fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<script nonce="<?= Html::nonce() ?>">
(function () {
    var box = document.querySelector('[data-cs-lead-widget="<?= Html::encode($uid) ?>"]');
    if (!box || box.dataset.lfBound === '1') return;
    box.dataset.lfBound = '1';

    var formEl = box.querySelector('[data-lf-form]');
    var doneEl = box.querySelector('[data-lf-done]');
    var doneMsg = box.querySelector('[data-lf-done-msg]');
    var resetBtn = box.querySelector('[data-lf-reset]');
    var errBox = box.querySelector('[data-lf-error]');
    var errText = box.querySelector('[data-lf-error-text]');
    var submitBtn = box.querySelector('[data-lf-submit]');
    var submitLabel = box.querySelector('[data-lf-submit-label]');

    // Friendly Brazilian phone/WhatsApp mask
    var phoneInput = box.querySelector('[data-lf-phone]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function () {
            var d = phoneInput.value.replace(/\D/g, '').slice(0, 11);
            if (d.length > 10) {
                phoneInput.value = '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
            } else if (d.length > 6) {
                phoneInput.value = '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
            } else if (d.length > 2) {
                phoneInput.value = '(' + d.slice(0, 2) + ') ' + d.slice(2);
            } else {
                phoneInput.value = d;
            }
        });
    }

    function clearErrors() {
        if (errBox) errBox.hidden = true;
        box.querySelectorAll('[data-lf-err]').forEach(function (el) {
            el.hidden = true;
            el.textContent = '';
        });
        box.querySelectorAll('.has-error').forEach(function (el) {
            el.classList.remove('has-error');
        });
    }

    function showErrors(errors) {
        clearErrors();
        var firstMsg = '';
        Object.keys(errors || {}).forEach(function (key) {
            var msg = errors[key];
            if (!firstMsg) firstMsg = msg;
            var fieldErr = box.querySelector('[data-lf-err="' + key + '"]');
            if (fieldErr) {
                fieldErr.textContent = msg;
                fieldErr.hidden = false;
                var fieldWrap = fieldErr.closest('.cs-lead-field');
                if (fieldWrap) fieldWrap.classList.add('has-error');
            }
        });
        if (errBox && errText && firstMsg) {
            errText.textContent = firstMsg;
            errBox.hidden = false;
        }
    }

    if (resetBtn && formEl && doneEl) {
        resetBtn.addEventListener('click', function () {
            formEl.reset();
            clearErrors();
            doneEl.hidden = true;
            formEl.hidden = false;
        });
    }

    if (formEl) {
        var defaultBtnText = submitLabel ? submitLabel.textContent : 'Enviar';
        formEl.addEventListener('submit', function (evt) {
            evt.preventDefault();
            clearErrors();
            if (submitBtn) submitBtn.disabled = true;
            if (submitLabel) submitLabel.textContent = 'Enviando...';

            fetch(formEl.action, {
                method: 'POST',
                body: new FormData(formEl),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (!json || !json.ok) {
                        showErrors((json && json.errors) ? json.errors : { general: 'Não foi possível enviar. Tente novamente.' });
                        return;
                    }
                    if (doneMsg && json.message) {
                        doneMsg.textContent = json.message;
                    }
                    formEl.hidden = true;
                    if (doneEl) doneEl.hidden = false;
                })
                .catch(function () {
                    showErrors({ general: 'Erro de conexão. Tente novamente em instantes.' });
                })
                .finally(function () {
                    if (submitBtn) submitBtn.disabled = false;
                    if (submitLabel) submitLabel.textContent = defaultBtnText;
                });
        });
    }
})();
</script>
