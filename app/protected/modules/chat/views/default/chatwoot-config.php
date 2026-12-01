<?php

use humhub\helpers\Html;
use humhub\modules\chat\models\ChatwootConfig;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $config ChatwootConfig */
/* @var $saved bool */
/* @var $inboxes array<int, array{id: int, name: string, channel_type: string, is_whatsapp: bool}> */
/* @var $testOk bool|null */
/* @var $testMessage string|null */

$webhookUrl = Url::to(['/chat/default/chatwoot-webhook'], true);
$testUrl = Url::to(['/chat/default/chatwoot-test']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
?>
<div class="container cw-config-page">
    <header class="landing-form-header">
        <div>
            <a class="landing-back" href="<?= Url::to(['/chat/default/index', 'tab' => 'whatsapp']) ?>">
                <i class="fa fa-arrow-left"></i> Voltar para o Chat (WhatsApp)
            </a>
            <h1>Conexão Chatwoot (WhatsApp)</h1>
            <p>Conecte sua instância do Chatwoot para receber e responder conversas do WhatsApp diretamente na tela de Chat.</p>
        </div>
    </header>

    <?php if ($saved): ?>
        <div class="landing-alert landing-alert--success" role="status">
            <i class="fa fa-check-circle"></i> Configurações do Chatwoot salvas com sucesso!
        </div>
    <?php endif; ?>

    <?php if ($testMessage !== null): ?>
        <div class="landing-alert <?= $testOk ? 'landing-alert--success' : 'landing-alert--error' ?>" role="status">
            <i class="fa <?= $testOk ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
            <?= Html::encode($testMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($config->hasErrors()): ?>
        <div class="landing-alert landing-alert--error" role="alert">
            <strong>Corrija os campos abaixo:</strong>
            <ul>
                <?php foreach ($config->getFirstErrors() as $err): ?>
                    <li><?= Html::encode($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="cw-config-grid" id="cw-config-form" data-test-url="<?= Html::encode($testUrl) ?>">
        <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">

        <section class="landing-section-card">
            <div class="landing-section-head">
                <span class="landing-step-num"><i class="fa fa-whatsapp"></i></span>
                <div>
                    <h2>Credenciais da API do Chatwoot</h2>
                    <p>No Chatwoot, obtenha o <strong>Token de Acesso</strong> em <em>Configurações do Perfil → Token de Acesso</em>.</p>
                </div>
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cw-url">URL do Chatwoot *</label>
                    <input id="cw-url"
                           type="url"
                           name="ChatwootConfig[baseUrl]"
                           value="<?= Html::encode($config->baseUrl) ?>"
                           placeholder="https://app.chatwoot.com ou https://chat.suaempresa.com.br">
                </div>

                <div class="landing-field">
                    <label for="cw-account">ID da Conta (Account ID) *</label>
                    <input id="cw-account"
                           type="text"
                           name="ChatwootConfig[accountId]"
                           value="<?= (int)$config->accountId ?>"
                           placeholder="1">
                </div>
            </div>

            <div class="landing-field">
                <label for="cw-token">Token de Acesso da API (`api_access_token`) *</label>
                <input id="cw-token"
                       type="password"
                       name="ChatwootConfig[apiToken]"
                       value=""
                       autocomplete="new-password"
                       placeholder="<?= $config->apiToken !== '' ? ('Salvo: ' . Html::encode($config->getMaskedToken()) . ' (deixe vazio para manter)') : 'Cole aqui o api_access_token do Chatwoot' ?>">
            </div>

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cw-inbox">Caixa de Entrada WhatsApp (Inbox ID)</label>
                    <select id="cw-inbox" name="ChatwootConfig[inboxId]">
                        <option value="0"<?= $config->inboxId === 0 ? ' selected' : '' ?>>Todas as caixas de WhatsApp (automático)</option>
                        <?php foreach ($inboxes as $inb): ?>
                            <option value="<?= (int)$inb['id'] ?>"<?= (int)$config->inboxId === (int)$inb['id'] ? ' selected' : '' ?>>
                                #<?= (int)$inb['id'] ?> — <?= Html::encode($inb['name']) ?> (<?= Html::encode($inb['channel_type']) ?>)
                            </option>
                        <?php endforeach; ?>
                        <?php if ($config->inboxId > 0 && empty(array_filter($inboxes, static fn($i) => (int)$i['id'] === (int)$config->inboxId))): ?>
                            <option value="<?= (int)$config->inboxId ?>" selected>Inbox #<?= (int)$config->inboxId ?></option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="landing-field">
                    <label for="cw-webhook-token">Token secreto do Webhook (opcional)</label>
                    <input id="cw-webhook-token"
                           type="text"
                           name="ChatwootConfig[webhookToken]"
                           value="<?= Html::encode($config->webhookToken) ?>"
                           placeholder="Ex.: meu-segredo-chatwoot">
                </div>
            </div>

            <label class="landing-check">
                <input type="hidden" name="ChatwootConfig[onlyWhatsapp]" value="0">
                <input type="checkbox" name="ChatwootConfig[onlyWhatsapp]" value="1"<?= $config->onlyWhatsapp ? ' checked' : '' ?>>
                <span>Exibir apenas conversas de canais WhatsApp (quando nenhuma Inbox específica estiver selecionada)</span>
            </label>

            <label class="landing-check">
                <input type="hidden" name="ChatwootConfig[demoMode]" value="0">
                <input type="checkbox" name="ChatwootConfig[demoMode]" value="1"<?= $config->demoMode ? ' checked' : '' ?>>
                <span>Ativar modo demonstração (conversas simuladas do WhatsApp enquanto a instância real não está conectada)</span>
            </label>

            <div id="cw-test-feedback" class="cw-test-feedback" hidden></div>

            <div class="cw-config-actions">
                <button type="button" class="btn btn-default" id="cw-test-btn">
                    <i class="fa fa-plug"></i> Testar conexão e carregar Inboxes
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-check"></i> Salvar configurações
                </button>
            </div>
        </section>

        <aside class="landing-section-card cw-config-help">
            <h2><i class="fa fa-book"></i> Como conectar em 3 passos</h2>
            <ol>
                <li>No painel do seu <strong>Chatwoot</strong>, clique no seu avatar (canto inferior esquerdo) → <strong>Configurações do Perfil</strong> e copie o <strong>Token de Acesso</strong>.</li>
                <li>Veja o <strong>Account ID</strong> na URL do Chatwoot (ex.: <code>/app/accounts/<strong>1</strong>/dashboard</code> → ID = <code>1</code>).</li>
                <li>Clique em <strong>Testar conexão e carregar Inboxes</strong> para escolher sua caixa de WhatsApp (Cloud API, Evolution API, WPPConnect ou Z-API) e salve.</li>
            </ol>

            <div class="cw-webhook-box">
                <strong>Webhook opcional no Chatwoot:</strong>
                <code><?= Html::encode($webhookUrl) ?><?= $config->webhookToken !== '' ? ('?token=' . Html::encode($config->webhookToken)) : '' ?></code>
            </div>

            <div class="cw-env-hint">
                <strong>Variáveis de ambiente alternativas (<code>app/.env</code>):</strong>
                <code>CHATWOOT_URL</code>, <code>CHATWOOT_ACCOUNT_ID</code>, <code>CHATWOOT_API_TOKEN</code>, <code>CHATWOOT_INBOX_ID</code>
            </div>
        </aside>
    </form>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    var form = document.getElementById('cw-config-form');
    var btn = document.getElementById('cw-test-btn');
    var fb = document.getElementById('cw-test-feedback');
    var inboxSelect = document.getElementById('cw-inbox');
    if (!form || !btn || form.dataset.cwCfgInit) return;
    form.dataset.cwCfgInit = '1';

    btn.addEventListener('click', function () {
        btn.disabled = true;
        fb.hidden = false;
        fb.className = 'cw-test-feedback';
        fb.textContent = 'Testando conexão com o Chatwoot…';

        var fd = new FormData(form);
        fetch(form.getAttribute('data-test-url'), {
            method: 'POST',
            body: fd,
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (res && res.ok) {
                fb.className = 'cw-test-feedback is-ok';
                var list = res.inboxes || [];
                fb.textContent = 'Conexão OK! ' + list.length + ' caixa(s) encontrada(s). Selecione a do WhatsApp e salve.';
                if (inboxSelect && list.length) {
                    var currentVal = inboxSelect.value;
                    inboxSelect.innerHTML = '<option value="0">Todas as caixas de WhatsApp (automático)</option>';
                    list.forEach(function (inb) {
                        var opt = document.createElement('option');
                        opt.value = String(inb.id);
                        opt.textContent = '#' + inb.id + ' — ' + inb.name + ' (' + inb.channel_type + ')' + (inb.is_whatsapp ? ' ★ WhatsApp' : '');
                        if (String(inb.id) === currentVal) opt.selected = true;
                        inboxSelect.appendChild(opt);
                    });
                }
            } else {
                fb.className = 'cw-test-feedback is-err';
                fb.textContent = (res && res.error) ? res.error : 'Não foi possível conectar ao Chatwoot.';
            }
        })
        .catch(function () {
            fb.className = 'cw-test-feedback is-err';
            fb.textContent = 'Erro de rede ao testar a conexão.';
        })
        .finally(function () {
            btn.disabled = false;
        });
    });
})();
JS);
?>
