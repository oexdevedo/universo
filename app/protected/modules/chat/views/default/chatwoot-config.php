<?php

use humhub\helpers\Html;
use humhub\modules\chat\components\ChatwootClient;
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
$selectedInboxIds = $config->getSelectedInboxIds();

// Preserve any previously saved IDs that aren't currently in $inboxes
$knownIds = array_map(static fn(array $i): int => (int)$i['id'], $inboxes);
$extraSelectedIds = array_values(array_diff($selectedInboxIds, $knownIds));
?>
<div class="container cw-config-page">
    <header class="landing-form-header">
        <div>
            <a class="landing-back" href="<?= Url::to(['/chat/default/index', 'tab' => 'whatsapp']) ?>">
                <i class="fa fa-arrow-left"></i> Voltar para o Chat (WhatsApp)
            </a>
            <h1>Conexão Chatwoot (WhatsApp)</h1>
            <p>Conecte sua instância do Chatwoot e selecione exatamente quais caixas de entrada deseja exibir na tela de Chat.</p>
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

            <div class="landing-field-row">
                <div class="landing-field">
                    <label for="cw-token">Token de Acesso da API (`api_access_token`) *</label>
                    <input id="cw-token"
                           type="password"
                           name="ChatwootConfig[apiToken]"
                           value=""
                           autocomplete="new-password"
                           placeholder="<?= $config->apiToken !== '' ? ('Salvo: ' . Html::encode($config->getMaskedToken()) . ' (deixe vazio para manter)') : 'Cole aqui o api_access_token do Chatwoot' ?>">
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

            <!-- Multi-Inbox Checkbox Picker -->
            <div class="cw-inbox-picker-box">
                <div class="cw-inbox-picker-head">
                    <div>
                        <label class="cw-inbox-picker-label">
                            <i class="fa fa-inbox"></i> Caixas de Entrada exibidas no Chat
                        </label>
                        <p class="cw-inbox-picker-hint">
                            Marque as caixas que deseja mostrar. Se nenhuma estiver marcada, todas serão exibidas automaticamente.
                        </p>
                    </div>
                    <div class="cw-inbox-picker-tools">
                        <span class="cw-inbox-counter" id="cw-inbox-counter">
                            <?= empty($selectedInboxIds) ? 'Todas (automático)' : (count($selectedInboxIds) . ' selecionada(s)') ?>
                        </span>
                        <button type="button" class="cw-inbox-tool-btn" id="cw-inbox-sel-all">Todas</button>
                        <button type="button" class="cw-inbox-tool-btn" id="cw-inbox-sel-wa">Só WhatsApp</button>
                        <button type="button" class="cw-inbox-tool-btn" id="cw-inbox-sel-none">Limpar</button>
                    </div>
                </div>

                <!-- Sentinel value 0 ensures empty selection is persisted cleanly -->
                <input type="hidden" name="ChatwootConfig[inboxIds][]" value="0">

                <div class="cw-inbox-checklist" id="cw-inbox-checklist">
                    <?php if (empty($inboxes) && empty($extraSelectedIds)): ?>
                        <div class="cw-inbox-empty">
                            <i class="fa fa-plug"></i>
                            <span>Clique em <strong>Testar conexão e carregar Inboxes</strong> abaixo para listar suas caixas do Chatwoot.</span>
                        </div>
                    <?php else: ?>
                        <?php foreach ($inboxes as $inb): ?>
                            <?php
                            $id = (int)$inb['id'];
                            $checked = in_array($id, $selectedInboxIds, true);
                            $icon = ChatwootClient::iconForChannel((string)$inb['channel_type'], (string)$inb['name']);
                            $isWa = !empty($inb['is_whatsapp']);
                            ?>
                            <label class="cw-inbox-option<?= $checked ? ' is-checked' : '' ?>" data-is-wa="<?= $isWa ? '1' : '0' ?>">
                                <input type="checkbox"
                                       class="cw-inbox-cb"
                                       name="ChatwootConfig[inboxIds][]"
                                       value="<?= $id ?>"<?= $checked ? ' checked' : '' ?>>
                                <span class="cw-inbox-opt-icon<?= $isWa ? ' is-wa' : '' ?>">
                                    <i class="fa <?= Html::encode($icon) ?>"></i>
                                </span>
                                <span class="cw-inbox-opt-info">
                                    <strong>#<?= $id ?> — <?= Html::encode($inb['name']) ?></strong>
                                    <small>
                                        <?= Html::encode($inb['channel_type']) ?>
                                        <?php if ($isWa): ?>
                                            <span class="cw-inbox-wa-tag">★ WhatsApp</span>
                                        <?php endif; ?>
                                    </small>
                                </span>
                            </label>
                        <?php endforeach; ?>

                        <?php foreach ($extraSelectedIds as $extraId): ?>
                            <label class="cw-inbox-option is-checked" data-is-wa="0">
                                <input type="checkbox"
                                       class="cw-inbox-cb"
                                       name="ChatwootConfig[inboxIds][]"
                                       value="<?= (int)$extraId ?>" checked>
                                <span class="cw-inbox-opt-icon"><i class="fa fa-inbox"></i></span>
                                <span class="cw-inbox-opt-info">
                                    <strong>Inbox #<?= (int)$extraId ?></strong>
                                    <small>Salva anteriormente</small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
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
                <li>Clique em <strong>Testar conexão e carregar Inboxes</strong>, marque as caixas desejadas nas caixas de seleção e salve.</li>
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
    var checklist = document.getElementById('cw-inbox-checklist');
    var counterEl = document.getElementById('cw-inbox-counter');
    var selAllBtn = document.getElementById('cw-inbox-sel-all');
    var selWaBtn = document.getElementById('cw-inbox-sel-wa');
    var selNoneBtn = document.getElementById('cw-inbox-sel-none');

    if (!form || !btn || form.dataset.cwCfgInit) return;
    form.dataset.cwCfgInit = '1';

    function iconForChannel(channelType, name) {
        var h = (String(channelType || '') + ' ' + String(name || '')).toLowerCase();
        if (h.indexOf('whatsapp') !== -1 || h.indexOf('whatssap') !== -1 || h.indexOf('whats') !== -1 || h.indexOf('wpp') !== -1) return 'fa-whatsapp';
        if (h.indexOf('instagram') !== -1) return 'fa-instagram';
        if (h.indexOf('email') !== -1 || h.indexOf('mail') !== -1) return 'fa-envelope-o';
        if (h.indexOf('telegram') !== -1) return 'fa-telegram';
        if (h.indexOf('facebook') !== -1 || h.indexOf('messenger') !== -1) return 'fa-facebook-square';
        if (h.indexOf('webwidget') !== -1 || h.indexOf('site') !== -1 || h.indexOf('web') !== -1) return 'fa-globe';
        if (h.indexOf('twilio') !== -1 || h.indexOf('sms') !== -1) return 'fa-mobile';
        if (h.indexOf('api') !== -1) return 'fa-plug';
        return 'fa-inbox';
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function updateCounterAndStates() {
        if (!checklist) return;
        var cbs = checklist.querySelectorAll('.cw-inbox-cb');
        var checked = 0;
        cbs.forEach(function (cb) {
            var opt = cb.closest('.cw-inbox-option');
            if (opt) opt.classList.toggle('is-checked', cb.checked);
            if (cb.checked) checked++;
        });
        if (counterEl) {
            if (checked === 0) {
                counterEl.textContent = 'Todas (automático)';
                counterEl.classList.remove('has-selection');
            } else {
                counterEl.textContent = checked + ' de ' + cbs.length + ' selecionada(s)';
                counterEl.classList.add('has-selection');
            }
        }
    }

    if (checklist) {
        checklist.addEventListener('change', function (e) {
            if (e.target && e.target.classList.contains('cw-inbox-cb')) {
                updateCounterAndStates();
            }
        });
    }

    if (selAllBtn) {
        selAllBtn.addEventListener('click', function () {
            if (!checklist) return;
            checklist.querySelectorAll('.cw-inbox-cb').forEach(function (cb) { cb.checked = true; });
            updateCounterAndStates();
        });
    }

    if (selWaBtn) {
        selWaBtn.addEventListener('click', function () {
            if (!checklist) return;
            checklist.querySelectorAll('.cw-inbox-option').forEach(function (opt) {
                var cb = opt.querySelector('.cw-inbox-cb');
                if (cb) cb.checked = (opt.getAttribute('data-is-wa') === '1');
            });
            updateCounterAndStates();
        });
    }

    if (selNoneBtn) {
        selNoneBtn.addEventListener('click', function () {
            if (!checklist) return;
            checklist.querySelectorAll('.cw-inbox-cb').forEach(function (cb) { cb.checked = false; });
            updateCounterAndStates();
        });
    }

    updateCounterAndStates();

    btn.addEventListener('click', function () {
        btn.disabled = true;
        fb.hidden = false;
        fb.className = 'cw-test-feedback';
        fb.textContent = 'Testando conexão com o Chatwoot…';

        var selectedSet = {};
        if (checklist) {
            checklist.querySelectorAll('.cw-inbox-cb:checked').forEach(function (cb) {
                selectedSet[String(cb.value)] = true;
            });
        }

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
                fb.textContent = 'Conexão OK! ' + list.length + ' caixa(s) encontrada(s). Marque as caixas desejadas e salve.';
                if (checklist && list.length) {
                    checklist.innerHTML = list.map(function (inb) {
                        var id = String(inb.id);
                        var isChecked = !!selectedSet[id];
                        var isWa = !!inb.is_whatsapp;
                        var icon = iconForChannel(inb.channel_type, inb.name);
                        return '<label class="cw-inbox-option' + (isChecked ? ' is-checked' : '') + '" data-is-wa="' + (isWa ? '1' : '0') + '">' +
                            '<input type="checkbox" class="cw-inbox-cb" name="ChatwootConfig[inboxIds][]" value="' + escapeHtml(id) + '"' + (isChecked ? ' checked' : '') + '>' +
                            '<span class="cw-inbox-opt-icon' + (isWa ? ' is-wa' : '') + '"><i class="fa ' + escapeHtml(icon) + '"></i></span>' +
                            '<span class="cw-inbox-opt-info">' +
                                '<strong>#' + escapeHtml(id) + ' — ' + escapeHtml(inb.name) + '</strong>' +
                                '<small>' + escapeHtml(inb.channel_type) + (isWa ? ' <span class="cw-inbox-wa-tag">★ WhatsApp</span>' : '') + '</small>' +
                            '</span>' +
                        '</label>';
                    }).join('');
                    updateCounterAndStates();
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
