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
                                  data-unne-confirm="Desconectar a Linha #<?= $s ?> do WhatsApp?">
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
                    <strong>Conversas Unne (<span id="unne-thread-count"><?= count($threads) ?></span>)</strong>
                    <a href="<?= Url::to(['/unne/default/index', 'tab' => 'inbox']) ?>" class="btn btn-light btn-xs" title="Atualizar conversas"><i class="fa fa-refresh"></i></a>
                </div>
                <div class="unne-inbox-controls">
                    <div class="unne-inbox-search-wrap">
                        <i class="fa fa-search"></i>
                        <input type="search" id="unne-inbox-search" class="form-control input-sm" placeholder="Buscar por nome ou telefone..." autocomplete="off">
                    </div>
                    <div class="unne-inbox-filters" role="tablist" aria-label="Filtros de conversas">
                        <button type="button" class="unne-filter-pill is-active" data-unne-filter="all">Todas</button>
                        <button type="button" class="unne-filter-pill" data-unne-filter="unread">Não lidas</button>
                        <button type="button" class="unne-filter-pill" data-unne-filter="bot">Bot</button>
                        <button type="button" class="unne-filter-pill" data-unne-filter="human">Humano</button>
                    </div>
                </div>
                <div class="unne-inbox-rows" id="unne-inbox-rows">
                    <?php if (empty($threads)): ?>
                        <div class="unne-empty">Nenhuma conversa recebida no Unne ainda. Conecte uma linha na aba WhatsApp (QR Code).</div>
                    <?php else: ?>
                        <?php foreach ($threads as $t): ?>
                            <?php
                            $isAct = $activeThread && $activeThread['jid'] === $t['jid'];
                            $unreadCnt = (int)($t['unread_count'] ?? 0);
                            $hMode = (string)($t['handler_mode'] ?? 'human');
                            $searchKey = mb_strtolower(trim((string)$t['name'] . ' ' . (string)$t['phone']));
                            ?>
                            <a class="unne-thread-row<?= $isAct ? ' is-active' : '' ?><?= $unreadCnt > 0 ? ' is-unread' : '' ?>"
                               href="<?= Url::to(['/unne/default/index', 'tab' => 'inbox', 'jid' => $t['jid']]) ?>"
                               data-unne-thread="1"
                               data-search="<?= Html::encode($searchKey) ?>"
                               data-unread="<?= $unreadCnt > 0 ? '1' : '0' ?>"
                               data-mode="<?= Html::encode($hMode) ?>">
                                <span class="unne-thread-avatar"><i class="fa <?= $t['channel'] === 'telegram' ? 'fa-telegram' : 'fa-whatsapp' ?>"></i></span>
                                <div class="unne-thread-meta">
                                    <div class="unne-thread-title-line">
                                        <strong><?= Html::encode($t['name']) ?></strong>
                                        <span class="unne-mode-tag is-<?= Html::encode($hMode) ?>"><?= $hMode === 'bot' ? 'Bot' : 'Humano' ?></span>
                                    </div>
                                    <span><?= Html::encode(mb_strimwidth((string)$t['last_text'], 0, 56, '…')) ?></span>
                                </div>
                                <div class="unne-thread-right">
                                    <time><?= $t['last_at'] ? Html::encode(date('H:i', (int)$t['last_at'])) : '' ?></time>
                                    <?php if ($unreadCnt > 0): ?>
                                        <span class="unne-unread-dot" title="Não lida"><?= $unreadCnt > 99 ? '99+' : $unreadCnt ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <div class="unne-empty" id="unne-filter-empty" hidden>Nenhuma conversa corresponde à busca/filtro.</div>
                    <?php endif; ?>
                </div>
            </aside>

            <div class="unne-inbox-thread">
                <?php if ($activeThread === null): ?>
                    <div class="unne-empty">Selecione uma conversa à esquerda para visualizar e responder.</div>
                <?php else: ?>
                    <?php
                    $allMsgs = $activeThread['messages'] ?? [];
                    $totalMsgs = count($allMsgs);
                    $pageSize = 40;
                    $hiddenInitial = max(0, $totalMsgs - $pageSize);
                    ?>
                    <header class="unne-thread-head">
                        <div>
                            <strong><?= Html::encode($activeThread['name']) ?></strong>
                            <span><?= Html::encode($activeThread['phone']) ?> · <?= Html::encode(strtoupper($activeThread['channel'])) ?> · <?= $totalMsgs ?> mensagem(ns)</span>
                        </div>
                        <span class="unne-mode-tag is-<?= Html::encode((string)($activeThread['handler_mode'] ?? 'human')) ?>">
                            <?= ($activeThread['handler_mode'] ?? 'human') === 'bot' ? 'Atendimento Bot' : 'Atendimento Humano' ?>
                        </span>
                    </header>
                    <div class="unne-thread-messages" id="unne-thread-messages" data-page-size="<?= $pageSize ?>">
                        <?php if ($hiddenInitial > 0): ?>
                            <div class="unne-load-more-wrap" id="unne-load-more-wrap">
                                <button type="button" class="btn btn-light btn-xs unne-load-more-btn" id="unne-load-more-btn">
                                    <i class="fa fa-history"></i> Carregar mensagens anteriores (<span id="unne-hidden-count"><?= $hiddenInitial ?></span>)
                                </button>
                            </div>
                        <?php endif; ?>
                        <?php foreach ($allMsgs as $idx => $m): ?>
                            <?php
                            $isOut = !empty($m['from_me']);
                            $isBotMsg = !empty($m['is_bot']);
                            $mType = (string)($m['media_type'] ?? 'text');
                            $mUrl = (string)($m['media_url'] ?? '');
                            $mLabel = (string)($m['media_label'] ?? '');
                            $mText = trim((string)($m['text'] ?? ''));
                            $isHiddenOld = $idx < $hiddenInitial;
                            $mIcons = [
                                'audio' => 'fa-microphone',
                                'image' => 'fa-picture-o',
                                'video' => 'fa-video-camera',
                                'document' => 'fa-file-pdf-o',
                                'sticker' => 'fa-smile-o',
                            ];
                            $mIcon = $mIcons[$mType] ?? 'fa-paperclip';
                            ?>
                            <div class="unne-msg<?= $isOut ? ' is-out' : ' is-in' ?><?= $isHiddenOld ? ' is-paged-hidden' : '' ?>" data-unne-msg-idx="<?= (int)$idx ?>"<?= $isHiddenOld ? ' hidden' : '' ?>>
                                <?php if ($isOut): ?>
                                    <div class="unne-msg-sender"><?= $isBotMsg ? 'Bot / IA' : 'Você' ?></div>
                                <?php endif; ?>

                                <?php if ($mUrl !== '' && ($mType === 'image' || $mType === 'sticker')): ?>
                                    <a href="<?= Html::encode($mUrl) ?>" target="_blank" rel="noopener noreferrer" class="unne-media-img-link">
                                        <img src="<?= Html::encode($mUrl) ?>" alt="<?= Html::encode($mLabel ?: 'Imagem') ?>" class="unne-media-img<?= $mType === 'sticker' ? ' is-sticker' : '' ?>" loading="lazy">
                                    </a>
                                <?php elseif ($mUrl !== '' && $mType === 'audio'): ?>
                                    <div class="unne-media-audio">
                                        <audio controls preload="none" src="<?= Html::encode($mUrl) ?>"></audio>
                                    </div>
                                <?php elseif ($mUrl !== '' && $mType === 'video'): ?>
                                    <div class="unne-media-video">
                                        <video controls preload="metadata" src="<?= Html::encode($mUrl) ?>"></video>
                                    </div>
                                <?php elseif ($mUrl !== ''): ?>
                                    <a href="<?= Html::encode($mUrl) ?>" target="_blank" rel="noopener noreferrer" class="unne-media-doc">
                                        <i class="fa <?= Html::encode($mIcon) ?>"></i>
                                        <span><?= Html::encode($mLabel !== '' ? $mLabel : 'Abrir documento / anexo') ?></span>
                                        <i class="fa fa-external-link"></i>
                                    </a>
                                <?php elseif ($mText === ''): ?>
                                    <div class="unne-media-badge">
                                        <i class="fa <?= Html::encode($mIcon) ?>"></i>
                                        <span><?= Html::encode($mLabel !== '' ? $mLabel : 'Mídia recebida') ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($mText !== ''): ?>
                                    <div class="unne-msg-body"><?= nl2br(Html::encode($mText)) ?></div>
                                <?php endif; ?>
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

    // CSP-safe confirmation handler for disconnect forms
    root.addEventListener('submit', function (evt) {
        var form = evt.target && evt.target.closest ? evt.target.closest('form[data-unne-confirm]') : null;
        if (form) {
            var msg = form.getAttribute('data-unne-confirm') || 'Confirmar ação?';
            if (!window.confirm(msg)) {
                evt.preventDefault();
            }
        }
    });

    // Inbox: auto-scroll to newest message + pagination for older history
    var msgBox = document.getElementById('unne-thread-messages');
    if (msgBox) {
        msgBox.scrollTop = msgBox.scrollHeight;
        window.setTimeout(function () { msgBox.scrollTop = msgBox.scrollHeight; }, 120);

        var loadMoreBtn = document.getElementById('unne-load-more-btn');
        var loadMoreWrap = document.getElementById('unne-load-more-wrap');
        var hiddenCountEl = document.getElementById('unne-hidden-count');
        var pageSize = parseInt(msgBox.getAttribute('data-page-size') || '40', 10) || 40;
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function () {
                var hiddenNodes = Array.prototype.slice.call(msgBox.querySelectorAll('.unne-msg.is-paged-hidden'));
                if (!hiddenNodes.length) {
                    if (loadMoreWrap) loadMoreWrap.hidden = true;
                    return;
                }
                var prevScrollHeight = msgBox.scrollHeight;
                var toShow = hiddenNodes.slice(Math.max(0, hiddenNodes.length - pageSize));
                toShow.forEach(function (el) {
                    el.hidden = false;
                    el.classList.remove('is-paged-hidden');
                });
                var remaining = hiddenNodes.length - toShow.length;
                if (remaining <= 0) {
                    if (loadMoreWrap) loadMoreWrap.hidden = true;
                } else if (hiddenCountEl) {
                    hiddenCountEl.textContent = String(remaining);
                }
                msgBox.scrollTop = Math.max(0, msgBox.scrollHeight - prevScrollHeight);
            });
        }
    }

    // Inbox: search by name/phone + filter pills (all / unread / bot / human)
    var searchInput = document.getElementById('unne-inbox-search');
    var filterBtns = root.querySelectorAll('[data-unne-filter]');
    var threadRows = root.querySelectorAll('[data-unne-thread="1"]');
    var threadCountEl = document.getElementById('unne-thread-count');
    var filterEmptyEl = document.getElementById('unne-filter-empty');
    var activeFilter = 'all';

    function applyInboxFilters() {
        if (!threadRows.length) return;
        var q = searchInput ? (searchInput.value || '').trim().toLowerCase() : '';
        var visible = 0;
        threadRows.forEach(function (row) {
            var matchQ = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            var matchF = true;
            if (activeFilter === 'unread') {
                matchF = row.getAttribute('data-unread') === '1';
            } else if (activeFilter === 'bot' || activeFilter === 'human') {
                matchF = row.getAttribute('data-mode') === activeFilter;
            }
            var show = matchQ && matchF;
            row.hidden = !show;
            if (show) visible++;
        });
        if (threadCountEl) threadCountEl.textContent = String(visible);
        if (filterEmptyEl) filterEmptyEl.hidden = visible > 0;
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyInboxFilters);
    }
    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.getAttribute('data-unne-filter') || 'all';
            filterBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
            applyInboxFilters();
        });
    });
})();
JS;
$this->registerJs($js);
?>
