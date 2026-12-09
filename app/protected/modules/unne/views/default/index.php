<?php

use humhub\helpers\Html;
use humhub\modules\unne\models\UnneConfig;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $isAdmin bool */
/* @var $config UnneConfig|null */
/* @var $isConfigured bool */
/* @var $activeTab string */
/* @var $waSlots array */
/* @var $threads array */
/* @var $activeThread array|null */
/* @var $lists array */
/* @var $agents array */
/* @var $dispatchStatus array|null */
/* @var $apiError string|null */
/* @var $crmCount int */
/* @var $crmStages array */

$flashSuccess = Yii::$app->session->getFlash('success');
$flashError = Yii::$app->session->getFlash('error');

$tabs = [
    'whatsapp' => ['label' => 'WhatsApp (QR Code)', 'icon' => 'fa-qrcode'],
    'inbox' => ['label' => 'Caixa de Mensagens', 'icon' => 'fa-whatsapp'],
    'dispatch' => ['label' => 'Disparo em Massa', 'icon' => 'fa-bullhorn'],
    'crm' => ['label' => 'Sincronizar CRM', 'icon' => 'fa-refresh'],
    'config' => ['label' => 'Conectar VPS Unne', 'icon' => 'fa-plug'],
];
?>

<div class="unne-page" id="unne-root"
     data-wa-status-url="<?= Html::encode(Url::to(['/unne/default/whatsapp-status'])) ?>"
     data-dispatch-status-url="<?= Html::encode(Url::to(['/unne/default/dispatch-status'])) ?>">

    <header class="unne-hero">
        <div class="unne-hero-copy">
            <span class="unne-eyebrow"><i class="fa fa-bolt"></i> Unne Omnichannel &amp; Marketing</span>
            <h1>WhatsApp QR Code, CRM &amp; Disparos em Massa</h1>
            <p>Conecte até 3 linhas de WhatsApp via QR Code, responda conversas e dispare campanhas anti-ban para sua base do CRM.</p>
        </div>
        <div class="unne-hero-actions">
            <a class="btn btn-light" href="<?= Url::to(['/chat/default/index']) ?>">
                <i class="fa fa-comments-o"></i> Ir para Chat
            </a>
            <a class="btn btn-light" href="<?= Url::to(['/crm/default/index']) ?>">
                <i class="fa fa-address-book-o"></i> Ir para CRM (<?= (int)$crmCount ?>)
            </a>
            <?php $isActuallyConnected = $config !== null && $config->status === UnneConfig::STATUS_CONNECTED; ?>
            <span class="unne-conn-pill<?= $isActuallyConnected ? ' is-ok' : ' is-off' ?>">
                <i class="fa fa-circle"></i>
                <?= $isActuallyConnected ? 'VPS Unne Conectada' : ($isConfigured ? 'VPS Desconectada' : 'VPS Não Configurada') ?>
            </span>
        </div>
    </header>

    <?php if ($flashSuccess): ?>
        <div class="unne-alert unne-alert--success"><i class="fa fa-check-circle"></i> <?= Html::encode($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="unne-alert unne-alert--error"><i class="fa fa-exclamation-triangle"></i> <?= Html::encode($flashError) ?></div>
    <?php endif; ?>
    <?php if ($apiError && $activeTab !== 'config'): ?>
        <div class="unne-alert unne-alert--error">
            <i class="fa fa-exclamation-triangle"></i> <?= Html::encode($apiError) ?>
            <a href="<?= Url::to(['/unne/default/index', 'tab' => 'config']) ?>" class="unne-inline-link">Revisar conexão</a>
        </div>
    <?php endif; ?>

    <nav class="unne-tabs" role="tablist">
        <?php foreach ($tabs as $tKey => $tMeta): ?>
            <a class="unne-tab<?= $activeTab === $tKey ? ' is-active' : '' ?>"
               href="<?= Url::to(['/unne/default/index', 'tab' => $tKey]) ?>">
                <i class="fa <?= Html::encode($tMeta['icon']) ?>"></i>
                <span><?= Html::encode($tMeta['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($activeTab === 'config'): ?>
        <section class="unne-card unne-card--narrow">
            <h2><i class="fa fa-server"></i> Conectar ao Servidor Unne (VPS)</h2>
            <p class="unne-muted">
                Informe a URL onde o Unne está rodando na sua VPS (ex.: <code>https://unne.seudominio.com.br</code> ou <code>http://IP:3001</code>) e as credenciais de login da sua conta Unne. A senha e o token JWT ficam criptografados no banco.
            </p>
            <?php if (!$isAdmin): ?>
                <div class="unne-alert unne-alert--error">Apenas administradores podem configurar a conexão com o servidor Unne.</div>
            <?php else: ?>
                <form method="post" action="<?= Url::to(['/unne/default/config-save']) ?>" class="unne-form">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="unne-field">
                        <label for="unne-url">URL do servidor Unne *</label>
                        <input type="url" id="unne-url" name="base_url" class="form-control" required
                               value="<?= Html::encode($config ? $config->base_url : '') ?>"
                               placeholder="https://unne.suaempresa.com.br">
                    </div>

                    <div class="unne-form-row">
                        <div class="unne-field">
                            <label for="unne-id">E-mail ou @usuário do Unne *</label>
                            <input type="text" id="unne-id" name="identifier" class="form-control" required
                                   value="<?= Html::encode($config ? $config->identifier : '') ?>"
                                   placeholder="admin@suaempresa.com.br">
                        </div>
                        <div class="unne-field">
                            <label for="unne-pass">Senha do Unne <?= ($config && $config->getPassword() !== '') ? '(deixe em branco para manter)' : '*' ?></label>
                            <input type="password" id="unne-pass" name="password" class="form-control"
                                   autocomplete="new-password" readonly data-unne-unlock="1"
                                   <?= (!$config || $config->getPassword() === '') ? 'required' : '' ?>
                                   placeholder="••••••••">
                        </div>
                    </div>

                    <label class="unne-check">
                        <input type="checkbox" name="verify_ssl" value="1"<?= (!$config || (int)$config->verify_ssl === 1) ? ' checked' : '' ?>>
                        <span>Validar certificado SSL (desmarque apenas se a VPS usar IP ou SSL autoassinado)</span>
                    </label>

                    <div class="unne-form-actions">
                        <button type="submit" class="btn btn-primary unne-btn-primary">
                            <i class="fa fa-plug"></i> Salvar e conectar ao Unne
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </section>

    <?php elseif ($activeTab === 'whatsapp'): ?>
        <section class="unne-slots-grid">
            <?php for ($s = 1; $s <= 3; $s++): ?>
                <?php
                $st = $waSlots[$s] ?? [];
                $connected = !empty($st['connected']) || (($st['status'] ?? '') === 'connected');
                $phone = (string)($st['phone'] ?? $st['number'] ?? $st['user']['id'] ?? '');
                $qr = (string)($st['qr'] ?? $st['qrCode'] ?? $st['qrcode'] ?? '');
                ?>
                <article class="unne-card unne-slot-card" data-unne-slot="<?= $s ?>">
                    <div class="unne-slot-head">
                        <h3><i class="fa fa-whatsapp"></i> Linha WhatsApp #<?= $s ?></h3>
                        <span class="unne-badge<?= $connected ? ' is-ok' : ' is-warn' ?>" data-slot-badge="<?= $s ?>">
                            <?= $connected ? 'Conectado' : ($qr !== '' ? 'Aguardando QR' : 'Desconectado') ?>
                        </span>
                    </div>

                    <?php if ($connected): ?>
                        <p class="unne-muted">
                            Sessão ativa no Unne<?= $phone !== '' ? ' · <strong>' . Html::encode($phone) . '</strong>' : '' ?>. Pronta para atendimento e disparos.
                        </p>
                        <div class="unne-slot-actions">
                            <a class="btn btn-primary btn-sm unne-btn-primary" href="<?= Url::to(['/unne/default/index', 'tab' => 'inbox']) ?>">
                                <i class="fa fa-comments"></i> Abrir Conversas
                            </a>
                            <form method="post" action="<?= Url::to(['/unne/default/whatsapp-disconnect']) ?>" class="unne-inline-form"
                                  onsubmit="return confirm('Desconectar a Linha #<?= $s ?> do WhatsApp?');">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <input type="hidden" name="slot" value="<?= $s ?>">
                                <button type="submit" class="btn btn-light btn-sm"><i class="fa fa-unlink"></i> Desconectar</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="unne-qr-box" data-slot-qr="<?= $s ?>">
                            <?php if ($qr !== '' && strpos($qr, 'data:image') === 0): ?>
                                <img src="<?= Html::encode($qr) ?>" alt="QR Code WhatsApp Linha <?= $s ?>">
                                <small>Abra o WhatsApp no celular → Aparelhos conectados → Conectar aparelho</small>
                            <?php elseif ($qr !== ''): ?>
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?= rawurlencode($qr) ?>" alt="QR Code WhatsApp Linha <?= $s ?>">
                                <small>Escaneie no WhatsApp → Aparelhos conectados</small>
                            <?php else: ?>
                                <div class="unne-qr-placeholder">
                                    <i class="fa fa-qrcode"></i>
                                    <span>Clique abaixo para gerar o QR Code da Linha #<?= $s ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="unne-slot-actions">
                            <form method="post" action="<?= Url::to(['/unne/default/whatsapp-start']) ?>" class="unne-inline-form">
                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                <input type="hidden" name="slot" value="<?= $s ?>">
                                <input type="hidden" name="force_new" value="1">
                                <button type="submit" class="btn btn-primary btn-sm unne-btn-primary">
                                    <i class="fa fa-qrcode"></i> Gerar QR Code
                                </button>
                            </form>
                            <button type="button" class="btn btn-light btn-sm" data-unne-refresh-slot="<?= $s ?>">
                                <i class="fa fa-refresh"></i> Atualizar
                            </button>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endfor; ?>
        </section>

        <?php if (!empty($agents)): ?>
            <section class="unne-card" style="margin-top:16px;">
                <h2><i class="fa fa-robot"></i> Agentes de IA ativos no Unne (<?= count($agents) ?>)</h2>
                <div class="unne-agent-chips">
                    <?php foreach ($agents as $ag): ?>
                        <span class="unne-agent-chip">
                            <i class="fa fa-magic"></i>
                            <?= Html::encode((string)($ag['name'] ?? 'Agente #' . ($ag['id'] ?? ''))) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

    <?php elseif ($activeTab === 'inbox'): ?>
        <section class="unne-inbox-shell">
            <aside class="unne-inbox-list">
                <div class="unne-inbox-list-head">
                    <strong>Conversas Unne (<?= count($threads) ?>)</strong>
                    <a href="<?= Url::to(['/unne/default/index', 'tab' => 'inbox']) ?>" class="btn btn-light btn-xs"><i class="fa fa-refresh"></i></a>
                </div>
                <?php if (empty($threads)): ?>
                    <div class="unne-empty">Nenhuma conversa recebida no Unne ainda. Conecte uma linha na aba WhatsApp (QR Code).</div>
                <?php else: ?>
                    <?php foreach ($threads as $t): ?>
                        <?php $isAct = $activeThread && $activeThread['jid'] === $t['jid']; ?>
                        <a class="unne-thread-row<?= $isAct ? ' is-active' : '' ?>"
                           href="<?= Url::to(['/unne/default/index', 'tab' => 'inbox', 'jid' => $t['jid']]) ?>">
                            <span class="unne-thread-avatar"><i class="fa <?= $t['channel'] === 'telegram' ? 'fa-telegram' : 'fa-whatsapp' ?>"></i></span>
                            <div class="unne-thread-meta">
                                <strong><?= Html::encode($t['name']) ?></strong>
                                <span><?= Html::encode(mb_strimwidth((string)$t['last_text'], 0, 56, '…')) ?></span>
                            </div>
                            <time><?= $t['last_at'] ? Html::encode(date('H:i', (int)$t['last_at'])) : '' ?></time>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </aside>

            <div class="unne-inbox-thread">
                <?php if ($activeThread === null): ?>
                    <div class="unne-empty">Selecione uma conversa à esquerda para visualizar e responder.</div>
                <?php else: ?>
                    <header class="unne-thread-head">
                        <div>
                            <strong><?= Html::encode($activeThread['name']) ?></strong>
                            <span><?= Html::encode($activeThread['phone']) ?> · <?= Html::encode(strtoupper($activeThread['channel'])) ?></span>
                        </div>
                    </header>
                    <div class="unne-thread-messages">
                        <?php foreach ($activeThread['messages'] as $m): ?>
                            <div class="unne-msg<?= !empty($m['from_me']) ? ' is-out' : ' is-in' ?>">
                                <div class="unne-msg-body"><?= nl2br(Html::encode((string)$m['text'])) ?></div>
                                <time><?= !empty($m['timestamp']) ? Html::encode(date('d/m H:i', (int)$m['timestamp'])) : '' ?></time>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <form method="post" action="<?= Url::to(['/unne/default/send']) ?>" class="unne-composer">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                        <input type="hidden" name="to" value="<?= Html::encode($activeThread['jid']) ?>">
                        <input type="hidden" name="channel" value="<?= Html::encode($activeThread['channel']) ?>">
                        <input type="hidden" name="contact_name" value="<?= Html::encode($activeThread['name']) ?>">
                        <input type="text" name="text" class="form-control" required placeholder="Digite sua mensagem para enviar pelo WhatsApp do Unne...">
                        <button type="submit" class="btn btn-primary unne-btn-primary">
                            <i class="fa fa-paper-plane"></i> Enviar
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

    <?php elseif ($activeTab === 'dispatch'): ?>
        <section class="unne-two-col">
            <div class="unne-card">
                <h2><i class="fa fa-bullhorn"></i> Nova Campanha de Disparo em Massa (Anti-Ban)</h2>
                <p class="unne-muted">
                    O motor do Unne aplica intervalo randômico, simulação de digitação, anti-hash e limite diário seguro automaticamente.
                </p>
                <form method="post" action="<?= Url::to(['/unne/default/dispatch-start']) ?>" class="unne-form">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="unne-form-row">
                        <div class="unne-field">
                            <label for="unne-disp-list">Lista de Contatos do Unne *</label>
                            <select id="unne-disp-list" name="list_id" class="form-control" required>
                                <option value="">Selecione uma lista...</option>
                                <?php foreach ($lists as $l): ?>
                                    <option value="<?= Html::encode((string)($l['id'] ?? '')) ?>">
                                        <?= Html::encode((string)($l['name'] ?? 'Lista #' . ($l['id'] ?? ''))) ?>
                                        (<?= (int)($l['count'] ?? 0) ?> contatos)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="unne-field">
                            <label for="unne-disp-ch">Canal</label>
                            <select id="unne-disp-ch" name="channel" class="form-control">
                                <option value="whatsapp">WhatsApp (Baileys / QR Code)</option>
                                <option value="kapso">WhatsApp Oficial (Kapso / Meta)</option>
                                <option value="telegram">Telegram</option>
                            </select>
                        </div>
                    </div>

                    <div class="unne-field">
                        <label for="unne-disp-msg">Mensagem da campanha *</label>
                        <textarea id="unne-disp-msg" name="message_text" rows="5" class="form-control" required
                                  placeholder="Olá {nome}! Tudo bem? Passando para avisar sobre..."></textarea>
                    </div>

                    <div class="unne-form-row unne-form-row--4">
                        <div class="unne-field">
                            <label>Delay mín. (s)</label>
                            <input type="number" name="min_delay" class="form-control" value="25" min="5">
                        </div>
                        <div class="unne-field">
                            <label>Delay máx. (s)</label>
                            <input type="number" name="max_delay" class="form-control" value="50" min="10">
                        </div>
                        <div class="unne-field">
                            <label>Limite diário</label>
                            <input type="number" name="daily_safe_limit" class="form-control" value="35" min="5">
                        </div>
                        <div class="unne-field">
                            <label>DDI padrão</label>
                            <input type="text" name="default_ddi" class="form-control" value="55">
                        </div>
                    </div>

                    <div class="unne-form-actions">
                        <button type="submit" class="btn btn-primary unne-btn-primary">
                            <i class="fa fa-rocket"></i> Iniciar Disparo em Massa
                        </button>
                    </div>
                </form>
            </div>

            <div class="unne-card">
                <h2><i class="fa fa-tachometer"></i> Status do Motor de Disparo</h2>
                <?php
                $c = is_array($dispatchStatus['campaign'] ?? null) ? $dispatchStatus['campaign'] : ($dispatchStatus ?? []);
                $dStatus = (string)($c['status'] ?? 'idle');
                $dSent = (int)($c['sent'] ?? $c['sentCount'] ?? 0);
                $dFailed = (int)($c['failed'] ?? $c['failedCount'] ?? 0);
                $dTotal = (int)($c['total'] ?? $c['totalCount'] ?? 0);
                $pct = $dTotal > 0 ? min(100, round((($dSent + $dFailed) / $dTotal) * 100)) : 0;
                ?>
                <div class="unne-disp-metrics">
                    <div><span>Status</span><strong><?= Html::encode(strtoupper($dStatus)) ?></strong></div>
                    <div><span>Enviadas</span><strong><?= $dSent ?></strong></div>
                    <div><span>Falhas</span><strong><?= $dFailed ?></strong></div>
                    <div><span>Total</span><strong><?= $dTotal ?></strong></div>
                </div>
                <div class="unne-progress"><span style="width: <?= $pct ?>%"></span></div>
                <p class="unne-muted" style="margin-top:8px;"><?= $pct ?>% concluído</p>

                <div class="unne-slot-actions" style="margin-top:14px;">
                    <?php foreach (['pause' => ['Pausar', 'fa-pause'], 'stop' => ['Parar', 'fa-stop'], 'reset' => ['Zerar fila', 'fa-undo']] as $act => $meta): ?>
                        <form method="post" action="<?= Url::to(['/unne/default/dispatch-control']) ?>" class="unne-inline-form">
                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                            <input type="hidden" name="action" value="<?= $act ?>">
                            <button type="submit" class="btn btn-light btn-sm"><i class="fa <?= $meta[1] ?>"></i> <?= $meta[0] ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

    <?php elseif ($activeTab === 'crm'): ?>
        <section class="unne-two-col">
            <div class="unne-card">
                <h2><i class="fa fa-upload"></i> Enviar Base do CRM → Lista do Unne</h2>
                <p class="unne-muted">
                    Exporte seus clientes do <strong>/crm</strong> (atualmente <?= (int)$crmCount ?> cadastrados) direto para uma lista do Unne para fazer disparos de marketing no WhatsApp ou Telegram.
                </p>
                <form method="post" action="<?= Url::to(['/unne/default/push-crm']) ?>" class="unne-form">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="unne-field">
                        <label for="unne-push-stage">Filtrar estágio no CRM (opcional)</label>
                        <select id="unne-push-stage" name="stage" class="form-control">
                            <option value="">Todos os clientes do CRM com WhatsApp</option>
                            <?php foreach ($crmStages as $sKey => $sMeta): ?>
                                <option value="<?= Html::encode($sKey) ?>"><?= Html::encode($sMeta['label'] ?? $sKey) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="unne-field">
                        <label for="unne-push-list">Lista existente no Unne</label>
                        <select id="unne-push-list" name="list_id" class="form-control">
                            <option value="0">— Ou crie uma lista nova abaixo —</option>
                            <?php foreach ($lists as $l): ?>
                                <option value="<?= (int)($l['id'] ?? 0) ?>">
                                    <?= Html::encode((string)($l['name'] ?? 'Lista')) ?> (<?= (int)($l['count'] ?? 0) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="unne-field">
                        <label for="unne-new-list">Ou criar nova lista no Unne</label>
                        <input type="text" id="unne-new-list" name="new_list_name" class="form-control"
                               placeholder="Ex.: Leads CRM HumHub <?= date('m/Y') ?>">
                    </div>

                    <button type="submit" class="btn btn-primary unne-btn-primary">
                        <i class="fa fa-paper-plane-o"></i> Enviar CRM para o Unne
                    </button>
                </form>
            </div>

            <div class="unne-card">
                <h2><i class="fa fa-download"></i> Puxar Contatos do Unne → CRM</h2>
                <p class="unne-muted">
                    Importa os contatos salvos no Unne para a base do <strong>/crm</strong> sem duplicar (deduplicação automática por telefone/e-mail).
                </p>
                <form method="post" action="<?= Url::to(['/unne/default/sync-crm']) ?>" class="unne-form">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="unne-field">
                        <label for="unne-pull-list">Filtrar por lista do Unne (opcional)</label>
                        <select id="unne-pull-list" name="list_id" class="form-control">
                            <option value="0">Todos os contatos do Unne</option>
                            <?php foreach ($lists as $l): ?>
                                <option value="<?= (int)($l['id'] ?? 0) ?>">
                                    <?= Html::encode((string)($l['name'] ?? 'Lista')) ?> (<?= (int)($l['count'] ?? 0) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-light">
                        <i class="fa fa-refresh"></i> Sincronizar Unne → CRM
                    </button>
                </form>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php
$js = <<<'JS'
(function () {
    var root = document.getElementById('unne-root');
    if (!root || root.dataset.unneBound === '1') return;
    root.dataset.unneBound = '1';

    root.querySelectorAll('[data-unne-unlock]').forEach(function (inp) {
        ['focus', 'pointerdown'].forEach(function (ev) {
            inp.addEventListener(ev, function () { inp.removeAttribute('readonly'); }, { once: true });
        });
    });

    var waStatusUrl = root.getAttribute('data-wa-status-url') || '';
    function refreshSlot(slot) {
        if (!waStatusUrl) return;
        fetch(waStatusUrl + (waStatusUrl.indexOf('?') >= 0 ? '&' : '?') + 'slot=' + slot, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.ok || !res.data) return;
            var d = res.data;
            if (d.connected || d.status === 'connected') {
                window.location.reload();
                return;
            }
            var qr = d.qr || d.qrCode || d.qrcode || '';
            var box = root.querySelector('[data-slot-qr="' + slot + '"]');
            var badge = root.querySelector('[data-slot-badge="' + slot + '"]');
            if (qr && box) {
                var src = qr.indexOf('data:image') === 0
                    ? qr
                    : ('https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(qr));
                box.innerHTML = '<img src="' + src + '" alt="QR Code WhatsApp"><small>Escaneie no WhatsApp → Aparelhos conectados</small>';
                if (badge) badge.textContent = 'Aguardando QR';
            }
        }).catch(function () {});
    }

    root.addEventListener('click', function (evt) {
        var btn = evt.target.closest('[data-unne-refresh-slot]');
        if (btn) {
            refreshSlot(btn.getAttribute('data-unne-refresh-slot'));
        }
    });
})();
JS;
$this->registerJs($js);
?>
