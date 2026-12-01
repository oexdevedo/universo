<?php

use humhub\modules\nextcloud\models\NextcloudConnection;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var NextcloudConnection[] $connections */
/** @var bool $isAdmin */
/** @var string $flashMsg */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$flashLabels = [
    'connected' => ['ok', 'Servidor Nextcloud conectado com sucesso!'],
    'updated' => ['ok', 'Configurações da conexão atualizadas.'],
    'deleted' => ['ok', 'Conexão Nextcloud removida.'],
];
?>

<div class="nc-page nc-page-narrow" id="nc-connections-page">
    <div class="nc-topbar">
        <div class="nc-topbar-left">
            <div class="nc-brand-badge"><i class="fa fa-cloud"></i></div>
            <div>
                <h1 class="nc-title">Conexões Nextcloud</h1>
                <p class="nc-subtitle">Gerencie servidores Nextcloud pessoais ou compartilhados com toda a equipe via WebDAV &amp; OCS API.</p>
            </div>
        </div>
        <div class="nc-topbar-actions">
            <a href="<?= Url::to(['/nextcloud/default/index']) ?>" class="nc-btn nc-btn-ghost">
                <i class="fa fa-folder-open"></i> Voltar aos arquivos
            </a>
            <a href="<?= Url::to(['/nextcloud/default/connect']) ?>" class="nc-btn nc-btn-primary">
                <i class="fa fa-plus"></i> Nova Conexão
            </a>
        </div>
    </div>

    <?php if ($flashMsg !== '' && isset($flashLabels[$flashMsg])): ?>
        <div class="nc-alert nc-alert-success">
            <i class="fa fa-check-circle"></i>
            <span><?= Html::encode($flashLabels[$flashMsg][1]) ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($connections)): ?>
        <div class="nc-empty-card">
            <div class="nc-empty-icon"><i class="fa fa-cloud"></i></div>
            <h2>Nenhum servidor Nextcloud conectado</h2>
            <p>Conecte sua instância Nextcloud usando uma <strong>Senha de Aplicativo</strong> para navegar, enviar, compartilhar links públicos e sincronizar arquivos com o Drive.</p>
            <a href="<?= Url::to(['/nextcloud/default/connect']) ?>" class="nc-btn nc-btn-primary nc-btn-lg">
                <i class="fa fa-plug"></i> Conectar servidor Nextcloud
            </a>
        </div>
    <?php else: ?>
        <div class="nc-conn-grid">
            <?php foreach ($connections as $conn): ?>
                <?php
                $isActive = $conn->status === NextcloudConnection::STATUS_ACTIVE;
                $quotaPct = $conn->getQuotaPercent();
                $canManage = $conn->canManage();
                ?>
                <div class="nc-conn-card" data-conn-id="<?= (int)$conn->id ?>">
                    <div class="nc-conn-card-head">
                        <div class="nc-conn-card-title">
                            <span class="nc-status-dot <?= $isActive ? 'is-ok' : 'is-err' ?>"></span>
                            <h3><?= Html::encode($conn->label) ?></h3>
                            <?php if ((int)$conn->is_default === 1): ?>
                                <span class="nc-pill nc-pill-accent">Padrão</span>
                            <?php endif; ?>
                        </div>
                        <span class="nc-pill <?= $conn->scope === NextcloudConnection::SCOPE_TEAM ? 'nc-pill-team' : 'nc-pill-personal' ?>">
                            <i class="fa <?= $conn->scope === NextcloudConnection::SCOPE_TEAM ? 'fa-users' : 'fa-user' ?>"></i>
                            <?= $conn->scope === NextcloudConnection::SCOPE_TEAM ? 'Equipe' : 'Pessoal' ?>
                        </span>
                    </div>

                    <div class="nc-conn-meta">
                        <div class="nc-conn-meta-row">
                            <i class="fa fa-globe"></i>
                            <a href="<?= Html::encode($conn->base_url) ?>" target="_blank" rel="noopener noreferrer">
                                <?= Html::encode($conn->base_url) ?>
                            </a>
                        </div>
                        <div class="nc-conn-meta-row">
                            <i class="fa fa-user-circle"></i>
                            <span><?= Html::encode($conn->username) ?></span>
                            <span class="nc-sep">•</span>
                            <i class="fa fa-folder"></i>
                            <code><?= Html::encode($conn->root_path ?: '/') ?></code>
                        </div>
                        <?php if (!empty($conn->server_version)): ?>
                            <div class="nc-conn-meta-row">
                                <i class="fa fa-server"></i>
                                <span>Nextcloud v<?= Html::encode($conn->server_version) ?></span>
                                <?php if ($conn->last_checked_at): ?>
                                    <span class="nc-sep">•</span>
                                    <span>Verificado em <?= Html::encode(date('d/m/Y H:i', (int)$conn->last_checked_at)) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($conn->quota_total !== null && (int)$conn->quota_total > 0): ?>
                        <div class="nc-quota-box">
                            <div class="nc-quota-labels">
                                <span>Armazenamento</span>
                                <span>
                                    <?= Html::encode(NextcloudConnection::formatBytes((int)$conn->quota_used)) ?>
                                    de
                                    <?= Html::encode(NextcloudConnection::formatBytes((int)$conn->quota_total)) ?>
                                    (<?= (int)$quotaPct ?>%)
                                </span>
                            </div>
                            <div class="nc-quota-bar">
                                <div class="nc-quota-fill" style="width: <?= min(100, max(2, (int)$quotaPct)) ?>%;"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!$isActive && !empty($conn->last_error)): ?>
                        <div class="nc-conn-error">
                            <i class="fa fa-exclamation-triangle"></i>
                            <span><?= Html::encode($conn->last_error) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="nc-conn-test-result" style="display:none;"></div>

                    <div class="nc-conn-actions">
                        <a href="<?= Url::to(['/nextcloud/default/index', 'connectionId' => (int)$conn->id]) ?>" class="nc-btn nc-btn-primary nc-btn-sm">
                            <i class="fa fa-folder-open"></i> Abrir arquivos
                        </a>
                        <button type="button" class="nc-btn nc-btn-ghost nc-btn-sm js-nc-test-card" data-conn-id="<?= (int)$conn->id ?>">
                            <i class="fa fa-plug"></i> Testar
                        </button>
                        <?php if ($canManage): ?>
                            <a href="<?= Url::to(['/nextcloud/default/edit', 'id' => (int)$conn->id]) ?>" class="nc-btn nc-btn-ghost nc-btn-sm">
                                <i class="fa fa-pencil"></i> Editar
                            </a>
                            <form method="post" action="<?= Url::to(['/nextcloud/default/delete-connection', 'id' => (int)$conn->id]) ?>" style="display:inline;" onsubmit="return confirm('Remover a conexão Nextcloud &quot;<?= Html::encode(addslashes($conn->label)) ?>&quot;? Os arquivos no servidor Nextcloud não serão afetados.');">
                                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                                <button type="submit" class="nc-btn nc-btn-danger nc-btn-sm">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
$csrfParamJson = json_encode($csrfParam);
$csrfTokenJson = json_encode($csrfToken);
$testUrlJson = json_encode(Url::to(['/nextcloud/default/test']));
$this->registerJs(<<<JS
(function() {
    var root = document.getElementById('nc-connections-page');
    if (!root || root.dataset.ncInit === '1') return;
    root.dataset.ncInit = '1';

    var csrfParam = {$csrfParamJson};
    var csrfToken = {$csrfTokenJson};
    var testUrl = {$testUrlJson};

    root.querySelectorAll('.js-nc-test-card').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var connId = btn.getAttribute('data-conn-id');
            var card = btn.closest('.nc-conn-card');
            var out = card ? card.querySelector('.nc-conn-test-result') : null;
            var origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testando...';
            if (out) {
                out.style.display = 'none';
                out.className = 'nc-conn-test-result';
            }

            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            fd.append('connectionId', connId);

            fetch(testUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (out) {
                    out.style.display = 'flex';
                    out.classList.add(data.ok ? 'is-ok' : 'is-err');
                    out.innerHTML = '<i class="fa ' + (data.ok ? 'fa-check-circle' : 'fa-times-circle') + '"></i><span>' + (data.message || 'Teste concluído.') + '</span>';
                }
                var dot = card ? card.querySelector('.nc-status-dot') : null;
                if (dot) {
                    dot.classList.remove('is-ok', 'is-err');
                    dot.classList.add(data.ok ? 'is-ok' : 'is-err');
                }
            })
            .catch(function() {
                if (out) {
                    out.style.display = 'flex';
                    out.classList.add('is-err');
                    out.innerHTML = '<i class="fa fa-times-circle"></i><span>Falha de comunicação ao testar a conexão.</span>';
                }
            })
            .finally(function() {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            });
        });
    });
})();
JS);
?>
