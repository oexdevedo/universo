<?php

use humhub\helpers\Html;
use humhub\modules\webmail\models\EmailAccount;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $account EmailAccount */
/* @var $isCreate bool */
/* @var $providers array<string, array<string, mixed>> */

$testUrl = Url::to(['/webmail/default/account-test']);
$providersJson = json_encode($providers, JSON_UNESCAPED_UNICODE);
$curMeta = $account->getProviderMeta();
?>
<div class="wm-accounts-page" data-wm-account-form data-test-url="<?= Html::encode($testUrl) ?>">
    <div class="wm-accounts-top">
        <a class="cs-embedded-back" href="<?= Url::to(['/webmail/default/accounts']) ?>">
            <i class="fa fa-angle-left" aria-hidden="true"></i> Voltar para Contas de E-mail
        </a>
    </div>

    <header class="sites-hero wm-accounts-hero">
        <div class="sites-hero-copy">
            <span class="sites-eyebrow"><i class="fa fa-shield"></i> Conexão Segura (SSL / STARTTLS)</span>
            <h1><?= $isCreate ? 'Conectar conta de e-mail' : 'Editar conta: ' . Html::encode($account->email) ?></h1>
            <p>Escolha o provedor (Hostinger, Gmail, Outlook, Apple iCloud, etc.), informe seus dados e valide IMAP + SMTP em um clique.</p>
        </div>
    </header>

    <?php if ($account->hasErrors()): ?>
        <div class="tasks-alert" role="alert">
            <i class="fa fa-exclamation-triangle"></i>
            <div>
                <strong>Revise os campos abaixo:</strong>
                <?= Html::errorSummary($account, ['header' => '']) ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" class="cs-builder-form" data-wm-form>
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
        <?php if (!$isCreate): ?>
            <?= Html::hiddenInput('accountId', (int)$account->id) ?>
        <?php endif; ?>

        <!-- STEP 1: Provider Selector -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">1</span>
                <div>
                    <h2>Escolha o Provedor de E-mail</h2>
                    <p>Os servidores IMAP e SMTP são preenchidos automaticamente ao selecionar o provedor ou digitar seu e-mail.</p>
                </div>
            </div>

            <div class="wm-provider-picker">
                <?php foreach ($providers as $pKey => $p): ?>
                    <label class="wm-prov-opt" style="--wm-p-color: <?= Html::encode($p['color']) ?>;">
                        <input type="radio"
                               name="EmailAccount[provider]"
                               value="<?= Html::encode($pKey) ?>"
                               data-wm-provider-radio
                               <?= $account->provider === $pKey ? 'checked' : '' ?>>
                        <span class="wm-prov-box">
                            <span class="wm-prov-ico"><i class="fa <?= Html::encode($p['icon']) ?>" aria-hidden="true"></i></span>
                            <span class="wm-prov-txt">
                                <strong><?= Html::encode($p['label']) ?></strong>
                                <small><?= Html::encode($p['subtitle']) ?></small>
                            </span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="wm-provider-hint" data-wm-provider-hint>
                <i class="fa fa-info-circle" aria-hidden="true"></i>
                <div>
                    <span data-wm-hint-text><?= Html::encode($curMeta['hint'] ?? '') ?></span>
                    <a href="<?= Html::encode($curMeta['app_password_url'] ?? '#') ?>"
                       target="_blank" rel="noopener noreferrer"
                       data-wm-hint-link
                       <?= empty($curMeta['app_password_url']) ? 'hidden' : '' ?>>
                        Gerar Senha de App <i class="fa fa-external-link"></i>
                    </a>
                </div>
            </div>
        </section>

        <!-- STEP 2: Credentials -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">2</span>
                <div>
                    <h2>Dados da Conta</h2>
                    <p>Sua senha é criptografada antes de ser salva e nunca é exibida novamente.</p>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="wm-email">Endereço de e-mail *</label>
                    <input id="wm-email" type="email" name="EmailAccount[email]" required maxlength="190"
                           data-wm-email
                           value="<?= Html::encode($account->email) ?>" placeholder="contato@suaempresa.com.br">
                </div>
                <div class="landing-field">
                    <label for="wm-pass">
                        Senha (ou Senha de App) <?= $isCreate ? '*' : '(deixe em branco para manter a atual)' ?>
                    </label>
                    <div class="wm-pass-wrap">
                        <input id="wm-pass" type="password" name="EmailAccount[plain_password]"
                               autocomplete="new-password"
                               <?= $isCreate ? 'required' : '' ?>
                               placeholder="<?= $isCreate ? 'Digite a senha ou Senha de App' : '•••••••• (mantida se vazio)' ?>">
                        <button type="button" class="wm-pass-eye" data-wm-toggle-pass aria-label="Mostrar/ocultar senha">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="wm-sender">Nome exibido ao enviar</label>
                    <input id="wm-sender" type="text" name="EmailAccount[sender_name]" maxlength="140"
                           value="<?= Html::encode((string)$account->sender_name) ?>" placeholder="Ex.: Yuri Silva · Comercial">
                </div>
                <div class="landing-field">
                    <label for="wm-label">Apelido da conta (opcional)</label>
                    <input id="wm-label" type="text" name="EmailAccount[label]" maxlength="120"
                           value="<?= Html::encode((string)$account->label) ?>" placeholder="Ex.: Hostinger Comercial, Gmail Pessoal">
                </div>
            </div>

            <div class="landing-field">
                <label for="wm-signature">Assinatura automática (opcional)</label>
                <textarea id="wm-signature" name="EmailAccount[signature]" rows="2" placeholder="Atenciosamente,&#10;Seu Nome · Sua Empresa"><?= Html::encode((string)$account->signature) ?></textarea>
            </div>

            <div class="cs-checkboxes-row" style="margin-top: 0.65rem;">
                <label class="cs-check-pill">
                    <input type="checkbox" name="EmailAccount[is_default]" value="1" <?= !empty($account->is_default) ? 'checked' : '' ?>>
                    <span><i class="fa fa-star-o" aria-hidden="true"></i> Definir como conta padrão para novos envios</span>
                </label>
                <?php if ($isCreate): ?>
                    <label class="cs-check-pill">
                        <input type="checkbox" name="sync_now" value="1" checked>
                        <span><i class="fa fa-refresh" aria-hidden="true"></i> Sincronizar Caixa de Entrada ao salvar</span>
                    </label>
                <?php endif; ?>
            </div>
        </section>

        <!-- STEP 3: IMAP & SMTP Servers + Live Test -->
        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num">3</span>
                <div>
                    <h2>Servidores IMAP (Receber) &amp; SMTP (Enviar)</h2>
                    <p>Pré-preenchidos automaticamente conforme o provedor. Ajuste se usar domínio/servidor customizado.</p>
                </div>
            </div>

            <div class="wm-servers-two">
                <div class="wm-server-box">
                    <h3><i class="fa fa-download" aria-hidden="true"></i> Servidor de Entrada (IMAP)</h3>
                    <div class="landing-field">
                        <label for="wm-imap-host">Host IMAP *</label>
                        <input id="wm-imap-host" type="text" name="EmailAccount[imap_host]" required
                               data-wm-imap-host
                               value="<?= Html::encode($account->imap_host) ?>" placeholder="imap.hostinger.com">
                    </div>
                    <div class="landing-field-row">
                        <div class="landing-field">
                            <label for="wm-imap-port">Porta</label>
                            <input id="wm-imap-port" type="number" name="EmailAccount[imap_port]" required
                                   data-wm-imap-port
                                   value="<?= (int)$account->imap_port ?>">
                        </div>
                        <div class="landing-field">
                            <label for="wm-imap-enc">Segurança</label>
                            <select id="wm-imap-enc" name="EmailAccount[imap_encryption]" data-wm-imap-enc>
                                <option value="ssl" <?= $account->imap_encryption === 'ssl' ? 'selected' : '' ?>>SSL / TLS (993)</option>
                                <option value="tls" <?= $account->imap_encryption === 'tls' ? 'selected' : '' ?>>STARTTLS (143)</option>
                                <option value="none" <?= $account->imap_encryption === 'none' ? 'selected' : '' ?>>Sem criptografia</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="wm-server-box">
                    <h3><i class="fa fa-upload" aria-hidden="true"></i> Servidor de Saída (SMTP)</h3>
                    <div class="landing-field">
                        <label for="wm-smtp-host">Host SMTP *</label>
                        <input id="wm-smtp-host" type="text" name="EmailAccount[smtp_host]" required
                               data-wm-smtp-host
                               value="<?= Html::encode($account->smtp_host) ?>" placeholder="smtp.hostinger.com">
                    </div>
                    <div class="landing-field-row">
                        <div class="landing-field">
                            <label for="wm-smtp-port">Porta</label>
                            <input id="wm-smtp-port" type="number" name="EmailAccount[smtp_port]" required
                                   data-wm-smtp-port
                                   value="<?= (int)$account->smtp_port ?>">
                        </div>
                        <div class="landing-field">
                            <label for="wm-smtp-enc">Segurança</label>
                            <select id="wm-smtp-enc" name="EmailAccount[smtp_encryption]" data-wm-smtp-enc>
                                <option value="ssl" <?= $account->smtp_encryption === 'ssl' ? 'selected' : '' ?>>SSL / TLS (465)</option>
                                <option value="tls" <?= $account->smtp_encryption === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option>
                                <option value="none" <?= $account->smtp_encryption === 'none' ? 'selected' : '' ?>>Sem criptografia</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="landing-field-row" style="margin-top: 0.85rem;">
                <div class="landing-field">
                    <label for="wm-username">Usuário de login (opcional — padrão é o próprio e-mail)</label>
                    <input id="wm-username" type="text" name="EmailAccount[username]" maxlength="190"
                           value="<?= Html::encode((string)$account->username) ?>" placeholder="Igual ao endereço de e-mail">
                </div>
                <div class="landing-field">
                    <label for="wm-color">Cor de identificação na caixa unificada</label>
                    <input id="wm-color" type="color" name="EmailAccount[color]" data-wm-color
                           value="<?= Html::encode($account->color ?: '#3d5aff') ?>" style="height:40px;padding:4px;width:84px;cursor:pointer;">
                </div>
            </div>

            <!-- Live Connection Test Panel -->
            <div class="wm-test-panel">
                <button type="button" class="btn btn-default" data-wm-test-btn>
                    <i class="fa fa-plug" aria-hidden="true"></i> Testar Conexão IMAP &amp; SMTP agora
                </button>
                <div class="wm-test-result" data-wm-test-result hidden></div>
            </div>
        </section>

        <div class="cs-builder-actions">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fa fa-check" aria-hidden="true"></i>
                <?= $isCreate ? 'Salvar e conectar conta' : 'Salvar alterações' ?>
            </button>
            <a class="btn btn-light btn-lg" href="<?= Url::to(['/webmail/default/accounts']) ?>">Cancelar</a>
        </div>
    </form>
</div>

<?php
$this->registerJs(<<<JS
(function () {
    var root = document.querySelector('[data-wm-account-form]');
    if (!root || root.dataset.wmInit === '1') return;
    root.dataset.wmInit = '1';

    var providers = {$providersJson};
    var testUrl = root.getAttribute('data-test-url');
    var formEl = root.querySelector('[data-wm-form]');
    var emailEl = root.querySelector('[data-wm-email]');
    var imapHost = root.querySelector('[data-wm-imap-host]');
    var imapPort = root.querySelector('[data-wm-imap-port]');
    var imapEnc = root.querySelector('[data-wm-imap-enc]');
    var smtpHost = root.querySelector('[data-wm-smtp-host]');
    var smtpPort = root.querySelector('[data-wm-smtp-port]');
    var smtpEnc = root.querySelector('[data-wm-smtp-enc]');
    var colorEl = root.querySelector('[data-wm-color]');
    var hintText = root.querySelector('[data-wm-hint-text]');
    var hintLink = root.querySelector('[data-wm-hint-link]');

    function applyProvider(key, overwriteHosts) {
        var p = providers[key];
        if (!p) return;
        if (overwriteHosts || !imapHost.value.trim()) {
            if (p.imap_host) imapHost.value = p.imap_host;
        }
        if (overwriteHosts || !smtpHost.value.trim()) {
            if (p.smtp_host) smtpHost.value = p.smtp_host;
        }
        if (overwriteHosts) {
            imapPort.value = p.imap_port || 993;
            imapEnc.value = p.imap_encryption || 'ssl';
            smtpPort.value = p.smtp_port || 465;
            smtpEnc.value = p.smtp_encryption || 'ssl';
            if (colorEl && p.color) colorEl.value = p.color;
        }
        if (hintText) hintText.textContent = p.hint || '';
        if (hintLink) {
            if (p.app_password_url) {
                hintLink.href = p.app_password_url;
                hintLink.hidden = false;
            } else {
                hintLink.hidden = true;
            }
        }
    }

    root.querySelectorAll('[data-wm-provider-radio]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (radio.checked) applyProvider(radio.value, true);
        });
    });

    // Auto-detect provider from email domain (gmail.com, outlook.com, icloud.com, etc.)
    if (emailEl) {
        emailEl.addEventListener('blur', function () {
            var val = emailEl.value.trim().toLowerCase();
            var at = val.indexOf('@');
            if (at === -1) return;
            var dom = val.slice(at + 1);
            Object.keys(providers).forEach(function (key) {
                var domains = providers[key].domains || [];
                if (domains.indexOf(dom) !== -1) {
                    var r = root.querySelector('[data-wm-provider-radio][value="' + key + '"]');
                    if (r && !r.checked) {
                        r.checked = true;
                        applyProvider(key, true);
                    }
                }
            });
        });
    }

    // Show/hide password toggle
    var passBtn = root.querySelector('[data-wm-toggle-pass]');
    var passInput = document.getElementById('wm-pass');
    if (passBtn && passInput) {
        passBtn.addEventListener('click', function () {
            var show = passInput.type === 'password';
            passInput.type = show ? 'text' : 'password';
            passBtn.innerHTML = show ? '<i class="fa fa-eye-slash"></i>' : '<i class="fa fa-eye"></i>';
        });
    }

    // Live AJAX IMAP + SMTP connection test
    var testBtn = root.querySelector('[data-wm-test-btn]');
    var testOut = root.querySelector('[data-wm-test-result]');
    if (testBtn && testOut && formEl) {
        testBtn.addEventListener('click', function () {
            testBtn.disabled = true;
            testBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testando IMAP e SMTP...';
            testOut.hidden = false;
            testOut.className = 'wm-test-result';
            testOut.textContent = 'Conectando aos servidores de entrada e saída...';

            fetch(testUrl, {
                method: 'POST',
                body: new FormData(formEl),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    testOut.className = 'wm-test-result ' + (json.ok ? 'is-ok' : 'is-err');
                    var lines = [];
                    if (json.imap) {
                        lines.push((json.imap.ok ? '✅ IMAP: ' : '❌ IMAP: ') + json.imap.message);
                    }
                    if (json.smtp) {
                        lines.push((json.smtp.ok ? '✅ SMTP: ' : '❌ SMTP: ') + json.smtp.message);
                    }
                    if (!lines.length) {
                        lines.push(json.message || 'Não foi possível validar a conexão.');
                    }
                    testOut.innerHTML = lines.map(function (l) {
                        var d = document.createElement('div');
                        d.textContent = l;
                        return d.outerHTML;
                    }).join('');
                })
                .catch(function () {
                    testOut.className = 'wm-test-result is-err';
                    testOut.textContent = 'Erro de rede ao testar a conexão.';
                })
                .finally(function () {
                    testBtn.disabled = false;
                    testBtn.innerHTML = '<i class="fa fa-plug"></i> Testar Conexão IMAP &amp; SMTP agora';
                });
        });
    }
})();
JS);
?>
