<?php

use humhub\modules\nextcloud\models\NextcloudConnection;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var NextcloudConnection $conn */
/** @var bool $isCreate */
/** @var bool $isAdmin */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$errors = $conn->getErrors();
?>

<div class="nc-page nc-page-narrow" id="nc-form-page">
    <div class="nc-topbar">
        <div class="nc-topbar-left">
            <div class="nc-brand-badge"><i class="fa fa-cloud"></i></div>
            <div>
                <h1 class="nc-title"><?= $isCreate ? 'Conectar Servidor Nextcloud' : 'Editar Conexão Nextcloud' ?></h1>
                <p class="nc-subtitle">Autenticação segura via WebDAV &amp; OCS API v2 com senha criptografada no banco de dados.</p>
            </div>
        </div>
        <div class="nc-topbar-actions">
            <a href="<?= Url::to(['/nextcloud/default/connections']) ?>" class="nc-btn nc-btn-ghost">
                <i class="fa fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="nc-alert nc-alert-error">
            <i class="fa fa-exclamation-circle"></i>
            <div>
                <strong>Verifique os campos abaixo:</strong>
                <ul class="nc-error-list">
                    <?php foreach ($errors as $attrErrors): ?>
                        <?php foreach ($attrErrors as $msg): ?>
                            <li><?= Html::encode($msg) ?></li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <div class="nc-form-layout">
        <form method="post" id="nc-conn-form" class="nc-card nc-form-card" autocomplete="off">
            <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
            <?php if (!$isCreate): ?>
                <input type="hidden" name="connectionId" value="<?= (int)$conn->id ?>">
            <?php endif; ?>

            <div class="nc-form-grid">
                <div class="nc-field nc-field-full">
                    <label for="nc-label">Nome da conexão <span class="nc-req">*</span></label>
                    <input
                        type="text"
                        id="nc-label"
                        name="NextcloudConnection[label]"
                        value="<?= Html::encode((string)$conn->label) ?>"
                        placeholder="Ex: Nextcloud Corporativo, Nuvem de Mídia..."
                        required
                    >
                </div>

                <div class="nc-field nc-field-full">
                    <label for="nc-base-url">URL do servidor Nextcloud <span class="nc-req">*</span></label>
                    <input
                        type="url"
                        id="nc-base-url"
                        name="NextcloudConnection[base_url]"
                        value="<?= Html::encode((string)$conn->base_url) ?>"
                        placeholder="https://cloud.suaempresa.com.br"
                        required
                    >
                    <small class="nc-hint">Informe a URL raiz da instância (sem <code>/remote.php/...</code>).</small>
                </div>

                <div class="nc-field">
                    <label for="nc-username">Usuário Nextcloud <span class="nc-req">*</span></label>
                    <input
                        type="text"
                        id="nc-username"
                        name="NextcloudConnection[username]"
                        value="<?= Html::encode((string)$conn->username) ?>"
                        placeholder="usuario ou e-mail"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="nc-field">
                    <label for="nc-password">
                        Senha de Aplicativo (App Password)
                        <?php if ($isCreate): ?><span class="nc-req">*</span><?php endif; ?>
                    </label>
                    <div class="nc-password-wrap">
                        <input
                            type="password"
                            id="nc-password"
                            name="NextcloudConnection[plain_password]"
                            value=""
                            placeholder="<?= $isCreate ? 'Cole a Senha de Aplicativo gerada no Nextcloud' : 'Deixe em branco para manter a senha atual' ?>"
                            autocomplete="new-password"
                            data-lpignore="true"
                            readonly
                            <?= $isCreate ? 'required' : '' ?>
                        >
                        <button type="button" class="nc-pass-toggle" id="nc-pass-toggle" title="Mostrar ou ocultar senha">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                    <small class="nc-hint">Armazenada com criptografia simétrica; nunca exibida novamente.</small>
                </div>

                <div class="nc-field">
                    <label for="nc-root-path">Pasta raiz (opcional)</label>
                    <input
                        type="text"
                        id="nc-root-path"
                        name="NextcloudConnection[root_path]"
                        value="<?= Html::encode((string)($conn->root_path ?: '/')) ?>"
                        placeholder="/"
                    >
                    <small class="nc-hint">Use <code>/</code> para toda a conta ou ex.: <code>/Projetos</code>.</small>
                </div>

                <div class="nc-field">
                    <label for="nc-scope">Escopo de visibilidade</label>
                    <?php if ($isAdmin): ?>
                        <select id="nc-scope" name="NextcloudConnection[scope]">
                            <option value="<?= NextcloudConnection::SCOPE_TEAM ?>" <?= $conn->scope === NextcloudConnection::SCOPE_TEAM ? 'selected' : '' ?>>
                                Equipe (visível para todos os membros)
                            </option>
                            <option value="<?= NextcloudConnection::SCOPE_PERSONAL ?>" <?= $conn->scope === NextcloudConnection::SCOPE_PERSONAL ? 'selected' : '' ?>>
                                Pessoal (somente você)
                            </option>
                        </select>
                    <?php else: ?>
                        <input type="hidden" name="NextcloudConnection[scope]" value="<?= NextcloudConnection::SCOPE_PERSONAL ?>">
                        <input type="text" value="Pessoal (somente você)" disabled>
                    <?php endif; ?>
                </div>
            </div>

            <div class="nc-checks">
                <label class="nc-check">
                    <input type="checkbox" name="NextcloudConnection[verify_ssl]" value="1" <?= (int)$conn->verify_ssl !== 0 ? 'checked' : '' ?>>
                    <span>Validar certificado SSL/TLS (desmarque apenas para servidores locais com certificado autoassinado)</span>
                </label>
                <label class="nc-check">
                    <input type="checkbox" name="NextcloudConnection[is_default]" value="1" <?= (int)$conn->is_default === 1 ? 'checked' : '' ?>>
                    <span>Definir como conexão padrão ao abrir o módulo Nextcloud</span>
                </label>
            </div>

            <div id="nc-test-feedback" class="nc-conn-test-result" style="display:none;"></div>

            <div class="nc-form-footer">
                <button type="button" id="nc-btn-test" class="nc-btn nc-btn-ghost">
                    <i class="fa fa-plug"></i> Testar Conexão (WebDAV + OCS)
                </button>
                <button type="submit" class="nc-btn nc-btn-primary">
                    <i class="fa fa-check"></i> <?= $isCreate ? 'Salvar e Conectar' : 'Salvar Alterações' ?>
                </button>
            </div>
        </form>

        <aside class="nc-card nc-guide-card">
            <h3><i class="fa fa-shield"></i> Como gerar a Senha de Aplicativo</h3>
            <p>Recomendamos usar uma <strong>Senha de Aplicativo</strong> do Nextcloud em vez da sua senha principal (obrigatório quando 2FA está ativo):</p>
            <ol class="nc-guide-steps">
                <li>Acesse seu servidor Nextcloud e clique no seu avatar no canto superior direito.</li>
                <li>Abra <strong>Configurações pessoais → Segurança</strong>.</li>
                <li>Role até <strong>Dispositivos e sessões</strong>, dê um nome (ex.: <code>Universo</code>) e clique em <strong>Criar nova senha de aplicativo</strong>.</li>
                <li>Copie o código gerado e cole no campo <strong>Senha de Aplicativo</strong> ao lado.</li>
            </ol>
            <div class="nc-guide-note">
                <i class="fa fa-info-circle"></i>
                <span>Protocolos usados: <strong>WebDAV</strong> (<code>/remote.php/dav/files/</code>) para arquivos e <strong>OCS API v2</strong> para cota e links públicos.</span>
            </div>
        </aside>
    </div>
</div>

<?php
$testUrlJson = json_encode(Url::to(['/nextcloud/default/test']));
$this->registerJs(<<<JS
(function() {
    var root = document.getElementById('nc-form-page');
    if (!root || root.dataset.ncInit === '1') return;
    root.dataset.ncInit = '1';

    var toggle = document.getElementById('nc-pass-toggle');
    var passInput = document.getElementById('nc-password');
    if (passInput) {
        var unlockPass = function() { passInput.removeAttribute('readonly'); };
        passInput.addEventListener('focus', unlockPass);
        passInput.addEventListener('pointerdown', unlockPass);
    }
    if (toggle && passInput) {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            passInput.removeAttribute('readonly');
            var isPwd = passInput.type === 'password';
            passInput.type = isPwd ? 'text' : 'password';
            toggle.innerHTML = isPwd ? '<i class="fa fa-eye-slash"></i>' : '<i class="fa fa-eye"></i>';
        });
    }

    var testBtn = document.getElementById('nc-btn-test');
    var form = document.getElementById('nc-conn-form');
    var out = document.getElementById('nc-test-feedback');
    var testUrl = {$testUrlJson};

    if (testBtn && form && out) {
        testBtn.addEventListener('click', function() {
            var orig = testBtn.innerHTML;
            testBtn.disabled = true;
            testBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testando servidor...';
            out.style.display = 'none';
            out.className = 'nc-conn-test-result';

            var fd = new FormData(form);
            fetch(testUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                out.style.display = 'flex';
                out.classList.add(data.ok ? 'is-ok' : 'is-err');
                out.innerHTML = '<i class="fa ' + (data.ok ? 'fa-check-circle' : 'fa-times-circle') + '"></i><span>' + (data.message || 'Teste finalizado.') + '</span>';
            })
            .catch(function() {
                out.style.display = 'flex';
                out.classList.add('is-err');
                out.innerHTML = '<i class="fa fa-times-circle"></i><span>Erro de rede ao tentar testar a conexão.</span>';
            })
            .finally(function() {
                testBtn.disabled = false;
                testBtn.innerHTML = orig;
            });
        });
    }
})();
JS);
?>
