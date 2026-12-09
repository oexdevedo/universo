<?php

use humhub\modules\crm\Module as CrmModule;
use humhub\modules\finance\models\Transaction;
use humhub\modules\tutu\controllers\DefaultController;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

/**
 * @var \humhub\modules\ui\view\components\View $this
 * @var string $tab
 * @var string $search
 * @var array<string, mixed> $apiCfg
 * @var \humhub\modules\tutu\models\TutuAdminConfig $portalCfg
 * @var string $suggestedApiUrl
 * @var array<string, mixed> $snapshot
 * @var array<int, array<string, mixed>> $richUsers
 * @var int $totalRichUsers
 * @var \humhub\modules\crm\models\Customer[] $tutuUsers
 * @var int $totalTutuUsersInCrm
 * @var \humhub\modules\finance\models\Transaction[] $tutuTransactions
 * @var int $totalTutuTxCount
 * @var int $tutuIncomeCents
 * @var int $tutuExpenseCents
 * @var string $webhookUrl
 * @var bool $hasFinance
 * @var bool $hasCrm
 */

$csrfToken = Yii::$app->request->getCsrfToken();
$saveUrl = Url::to(['/tutu/default/save-config']);
$testUrl = Url::to(['/tutu/default/test-connection']);
$syncUrl = Url::to(['/tutu/default/sync']);

$isConfigured = !empty($apiCfg['is_configured']);
$rec = is_array($snapshot['receita'] ?? null) ? $snapshot['receita'] : [];
$usr = is_array($snapshot['usuarios'] ?? null) ? $snapshot['usuarios'] : [];
$abd = is_array($snapshot['abandono'] ?? null) ? $snapshot['abandono'] : [];
$eng = is_array($snapshot['engajamento'] ?? null) ? $snapshot['engajamento'] : [];
$err = is_array($snapshot['erros'] ?? null) ? $snapshot['erros'] : [];
$prd = is_array($snapshot['produto'] ?? null) ? $snapshot['produto'] : [];
$mnt = is_array($snapshot['mentorias'] ?? null) ? $snapshot['mentorias'] : [];
$riskUsers = is_array($snapshot['top_usuarios_em_risco'] ?? null) ? $snapshot['top_usuarios_em_risco'] : [];
$hasSnapshot = !empty($snapshot) && (!empty($snapshot['synced_at']) || !empty($usr) || !empty($rec));

$fmtMoney = static function (float $val): string {
    return 'R$ ' . number_format($val, 2, ',', '.');
};
$fmtPct = static function (float $val): string {
    return number_format($val, 1, ',', '.') . '%';
};
$fmtTime = static function (int $ts): string {
    return $ts > 0 ? date('d/m/Y H:i', $ts) : 'Ainda não sincronizado';
};
$waLink = static function (?string $phone): ?string {
    $digits = preg_replace('/\D+/', '', (string)$phone);
    if (strlen((string)$digits) < 8) {
        return null;
    }
    if (strlen((string)$digits) <= 11 && !str_starts_with((string)$digits, '55')) {
        $digits = '55' . $digits;
    }
    return 'https://wa.me/' . $digits;
};

$portalExternalUrl = trim((string)$portalCfg->admin_url) ?: 'https://tutu.exdevedor.com/admin';
$stages = (class_exists(CrmModule::class) && method_exists(CrmModule::class, 'stages')) ? CrmModule::stages() : [];
$usersBadgeCount = $totalRichUsers > 0 ? $totalRichUsers : $totalTutuUsersInCrm;
?>

<div class="tutu-page" id="tutu-admin-page">
    <!-- Top Header -->
    <header class="tutu-header">
        <div class="tutu-header-left">
            <div class="tutu-brand-badge" aria-hidden="true">
                <i class="fa fa-shield"></i>
            </div>
            <div>
                <h1>
                    Tutu Admin
                    <span class="tutu-admin-pill"><i class="fa fa-lock"></i> Exclusivo Admin</span>
                </h1>
                <p>Métricas executivas, base de usuários, risco de churn e saúde técnica puxados da API do Tutu 2.0.</p>
            </div>
        </div>
        <div class="tutu-header-actions">
            <?php if ($isConfigured): ?>
                <button type="button" class="btn btn-primary tutu-btn-sync-all" id="tutu-sync-all-btn">
                    <i class="fa fa-refresh"></i> Sincronizar Dados
                </button>
            <?php endif; ?>
            <a class="btn btn-default" href="<?= Html::encode($portalExternalUrl) ?>" target="_blank" rel="noopener noreferrer" data-pjax-prevent>
                <i class="fa fa-external-link"></i> Painel Externo
            </a>
            <?php if ($hasFinance): ?>
                <a class="btn btn-default" href="<?= Url::to(['/finance/default/index']) ?>">
                    <i class="fa fa-line-chart"></i> Financeiro
                </a>
            <?php endif; ?>
            <a class="btn btn-default<?= $tab === 'settings' ? ' is-active-btn' : '' ?>" href="<?= Url::to(['/tutu/default/index', 'tab' => 'settings']) ?>">
                <i class="fa fa-cog"></i> API &amp; Conexão
            </a>
        </div>
    </header>

    <!-- Live Sync Feedback Banner -->
    <div class="tutu-feedback" id="tutu-live-feedback" hidden></div>

    <!-- Navigation Tabs -->
    <nav class="tutu-tabs" aria-label="Seções Tutu Admin">
        <a class="tutu-tab<?= $tab === 'overview' ? ' is-active' : '' ?>" href="<?= Url::to(['/tutu/default/index', 'tab' => 'overview']) ?>">
            <i class="fa fa-dashboard"></i> Visão Geral (CEO)
        </a>
        <a class="tutu-tab<?= $tab === 'users' ? ' is-active' : '' ?>" href="<?= Url::to(['/tutu/default/index', 'tab' => 'users']) ?>">
            <i class="fa fa-users"></i> Usuários &amp; Churn
            <span class="tutu-tab-count"><?= (int)$usersBadgeCount ?></span>
        </a>
        <a class="tutu-tab<?= $tab === 'transactions' ? ' is-active' : '' ?>" href="<?= Url::to(['/tutu/default/index', 'tab' => 'transactions']) ?>">
            <i class="fa fa-exchange"></i> Financeiro Tutu
            <span class="tutu-tab-count"><?= (int)$totalTutuTxCount ?></span>
        </a>
        <a class="tutu-tab<?= $tab === 'settings' ? ' is-active' : '' ?>" href="<?= Url::to(['/tutu/default/index', 'tab' => 'settings']) ?>">
            <i class="fa fa-plug"></i> Conexão API &amp; Webhook
            <?php if (!$isConfigured): ?>
                <span class="tutu-tab-warn">Configurar</span>
            <?php endif; ?>
        </a>
    </nav>

    <?php if (!$isConfigured && $tab !== 'settings'): ?>
        <section class="tutu-empty-card">
            <div class="tutu-empty-icon"><i class="fa fa-plug"></i></div>
            <h2>Conecte a API do Tutu 2.0 para puxar os dados</h2>
            <p>
                Configure a URL da Edge Function <code>admin-ceo-api</code> no Supabase e sua chave <code>tutu_live_...</code>.
                Todos os KPIs de receita, usuários, abandono, erros e engajamento serão exibidos nativamente aqui.
            </p>
            <div class="tutu-empty-actions">
                <a class="btn btn-primary btn-lg" href="<?= Url::to(['/tutu/default/index', 'tab' => 'settings']) ?>">
                    <i class="fa fa-cog"></i> Configurar API do Tutu
                </a>
            </div>
        </section>

    <?php elseif ($tab === 'overview'): ?>
        <!-- Sync Status Strip -->
        <section class="tutu-status-strip">
            <div class="tutu-status-item">
                <span class="tutu-status-dot is-online"></span>
                <strong>API:</strong> <code><?= Html::encode($apiCfg['api_url']) ?></code>
            </div>
            <div class="tutu-status-item">
                <i class="fa fa-clock-o"></i>
                <span>Última sync métricas: <strong><?= Html::encode($fmtTime((int)($apiCfg['admin_sync_at'] ?? 0))) ?></strong></span>
            </div>
            <div class="tutu-status-item">
                <i class="fa fa-users"></i>
                <span>Usuários: <strong><?= Html::encode($fmtTime((int)($apiCfg['users_sync_at'] ?? 0))) ?></strong></span>
            </div>
            <?php if (!empty($snapshot['periodo_dias'])): ?>
                <div class="tutu-status-item">
                    <i class="fa fa-calendar"></i>
                    <span>Janela: <strong><?= (int)$snapshot['periodo_dias'] ?> dias</strong></span>
                </div>
            <?php endif; ?>
        </section>

        <!-- Primary KPI Grid -->
        <section class="tutu-section">
            <div class="tutu-section-head">
                <div>
                    <h2><i class="fa fa-bar-chart"></i> Resumo Executivo do Tutu</h2>
                    <p>Dados puxados de <code><?= Html::encode($apiCfg['admin_endpoint']) ?></code></p>
                </div>
                <button type="button" class="btn btn-default btn-sm" data-tutu-sync="metrics">
                    <i class="fa fa-refresh"></i> Atualizar Métricas
                </button>
            </div>

            <div class="tutu-kpi-grid">
                <article class="tutu-kpi-card tutu-kpi-card--lime">
                    <div class="tutu-kpi-label"><i class="fa fa-money"></i> MRR (Receita Recorrente)</div>
                    <div class="tutu-kpi-value"><?= Html::encode($fmtMoney((float)($rec['mrr_brl'] ?? $snapshot['mrr'] ?? 0))) ?></div>
                    <div class="tutu-kpi-sub">
                        ARR: <strong><?= Html::encode($fmtMoney((float)($rec['arr_projetado_brl'] ?? $snapshot['arr'] ?? 0))) ?></strong>
                        · ARPU: <strong><?= Html::encode($fmtMoney((float)($rec['arpu_brl'] ?? $snapshot['arpu'] ?? 0))) ?></strong>
                    </div>
                </article>

                <article class="tutu-kpi-card tutu-kpi-card--accent">
                    <div class="tutu-kpi-label"><i class="fa fa-users"></i> Base de Clientes</div>
                    <div class="tutu-kpi-value"><?= number_format((int)($usr['total_clientes'] ?? $snapshot['total_users'] ?? $usersBadgeCount), 0, ',', '.') ?></div>
                    <div class="tutu-kpi-sub">
                        Novos: <strong><?= (int)($usr['novos_24h'] ?? 0) ?></strong> (24h) · <strong><?= (int)($usr['novos_7d'] ?? 0) ?></strong> (7d) · <strong><?= (int)($usr['novos_periodo'] ?? 0) ?></strong> (30d)
                    </div>
                </article>

                <article class="tutu-kpi-card">
                    <div class="tutu-kpi-label"><i class="fa fa-credit-card"></i> Assinantes &amp; Trial</div>
                    <div class="tutu-kpi-value"><?= number_format((int)($usr['pagantes'] ?? $snapshot['paying_users'] ?? 0), 0, ',', '.') ?></div>
                    <div class="tutu-kpi-sub">
                        Trial: <strong><?= (int)($usr['trial_ativo'] ?? 0) ?></strong>
                        · Atrasados: <strong><?= (int)($rec['assinaturas_atrasadas'] ?? $usr['atrasados'] ?? 0) ?></strong>
                        (<?= Html::encode($fmtPct((float)($rec['taxa_inadimplencia_pct'] ?? 0))) ?>)
                    </div>
                </article>

                <article class="tutu-kpi-card">
                    <div class="tutu-kpi-label"><i class="fa fa-bolt"></i> Engajamento (DAU / WAU / MAU)</div>
                    <div class="tutu-kpi-value"><?= (int)($eng['dau'] ?? 0) ?> / <?= (int)($eng['wau'] ?? 0) ?> / <?= (int)($eng['mau'] ?? $snapshot['active_users'] ?? 0) ?></div>
                    <div class="tutu-kpi-sub">
                        Stickiness DAU/MAU: <strong><?= Html::encode($fmtPct((float)($eng['stickiness_dau_mau_pct'] ?? 0))) ?></strong>
                        · WhatsApp: <strong><?= Html::encode($fmtPct((float)($usr['taxa_whatsapp_ativo_pct'] ?? 0))) ?></strong>
                    </div>
                </article>

                <article class="tutu-kpi-card">
                    <div class="tutu-kpi-label"><i class="fa fa-exclamation-triangle"></i> Retenção &amp; Abandono</div>
                    <div class="tutu-kpi-value"><?= Html::encode($fmtPct((float)($abd['taxa_conversao_trial_pct'] ?? $snapshot['conversion_rate'] ?? 0))) ?></div>
                    <div class="tutu-kpi-sub">
                        Ativação: <strong><?= Html::encode($fmtPct((float)($abd['taxa_ativacao_pct'] ?? 0))) ?></strong>
                        · Em risco: <strong><?= (int)($abd['total_usuarios_em_risco'] ?? 0) ?></strong>
                    </div>
                </article>

                <article class="tutu-kpi-card">
                    <div class="tutu-kpi-label"><i class="fa fa-heartbeat"></i> Saúde Técnica (Erros)</div>
                    <div class="tutu-kpi-value"><?= (int)($err['erros_24h'] ?? 0) ?> <small style="font-size:13px;font-weight:600">24h</small></div>
                    <div class="tutu-kpi-sub">
                        30d: <strong><?= (int)($err['erros_periodo'] ?? 0) ?></strong>
                        · Faturas: <strong><?= Html::encode($fmtPct((float)($err['taxa_erro_faturas_pct'] ?? 0))) ?></strong>
                        · API: <strong><?= Html::encode($fmtPct((float)($err['taxa_erro_api_pct'] ?? 0))) ?></strong>
                    </div>
                </article>
            </div>

            <?php if (!$hasSnapshot): ?>
                <div class="tutu-inline-hint">
                    <i class="fa fa-info-circle"></i>
                    Nenhum dado sincronizado ainda. Clique em <strong>Sincronizar Dados</strong> acima para puxar de <code><?= Html::encode($apiCfg['api_url'] . $apiCfg['admin_endpoint']) ?></code>.
                </div>
            <?php endif; ?>
        </section>

        <!-- Detailed CEO Cards: Plans + Funnel + Product + Risk Users -->
        <section class="tutu-two-col">
            <div class="tutu-card">
                <div class="tutu-card-head">
                    <h3><i class="fa fa-pie-chart"></i> Planos, Produto &amp; Mentorias</h3>
                </div>
                <div class="tutu-mini-stats">
                    <div>
                        <span>Mensal</span>
                        <strong><?= (int)($rec['planos']['mensal'] ?? 0) ?></strong>
                    </div>
                    <div>
                        <span>Semestral</span>
                        <strong><?= (int)($rec['planos']['semestral'] ?? 0) ?></strong>
                    </div>
                    <div>
                        <span>Anual</span>
                        <strong><?= (int)($rec['planos']['anual'] ?? 0) ?></strong>
                    </div>
                    <div>
                        <span>Alunos</span>
                        <strong><?= (int)($usr['alunos'] ?? 0) ?></strong>
                    </div>
                </div>
                <ul class="tutu-recent-list">
                    <li>
                        <div><strong>Lançamentos no período</strong><small>Despesas e receitas cadastradas pelos usuários</small></div>
                        <span><strong><?= (int)($prd['despesas_lancadas_periodo'] ?? 0) ?></strong> desp · <strong><?= (int)($prd['receitas_lancadas_periodo'] ?? 0) ?></strong> rec</span>
                    </li>
                    <li>
                        <div><strong>Extratos importados</strong><small>Leituras no período</small></div>
                        <strong><?= (int)($prd['extratos_importados_periodo'] ?? 0) ?></strong>
                    </li>
                    <li>
                        <div><strong>Contas Conjuntas &amp; PJ</strong><small>Famílias e empreendedores</small></div>
                        <span><strong><?= (int)($prd['contas_conjuntas'] ?? 0) ?></strong> conj · <strong><?= (int)($prd['contas_empreendedor_pj'] ?? 0) ?></strong> PJ</span>
                    </li>
                    <li>
                        <div><strong>Mentorias</strong><small>Confirmadas / pendentes / canceladas</small></div>
                        <span><strong><?= (int)($mnt['confirmadas'] ?? 0) ?></strong> conf · <strong><?= (int)($mnt['pendentes'] ?? 0) ?></strong> pend · <strong><?= (int)($mnt['canceladas'] ?? 0) ?></strong> canc</span>
                    </li>
                </ul>
            </div>

            <div class="tutu-card">
                <div class="tutu-card-head">
                    <h3><i class="fa fa-user-times"></i> Clientes em Risco de Churn</h3>
                    <a class="btn btn-default btn-xs" href="<?= Url::to(['/tutu/default/index', 'tab' => 'users']) ?>">Ver todos</a>
                </div>
                <div class="tutu-mini-stats">
                    <div>
                        <span>Sem ativação</span>
                        <strong><?= Html::encode($fmtPct((float)($abd['taxa_abandono_ativacao_pct'] ?? 0))) ?></strong>
                    </div>
                    <div>
                        <span>Aband. Checkout</span>
                        <strong><?= Html::encode($fmtPct((float)($abd['taxa_abandono_checkout_pct'] ?? 0))) ?></strong>
                    </div>
                    <div>
                        <span>Inativos 7d / 30d</span>
                        <strong><?= Html::encode($fmtPct((float)($abd['taxa_abandono_uso_7d_pct'] ?? 0))) ?> / <?= Html::encode($fmtPct((float)($abd['taxa_abandono_uso_30d_pct'] ?? 0))) ?></strong>
                    </div>
                </div>
                <?php if (empty($riskUsers)): ?>
                    <p class="tutu-muted">Nenhum cliente em risco listado no último snapshot.</p>
                <?php else: ?>
                    <ul class="tutu-recent-list">
                        <?php foreach (array_slice($riskUsers, 0, 5) as $ru): ?>
                            <?php $ruWa = $waLink($ru['telefone'] ?? null); ?>
                            <li>
                                <div>
                                    <strong><?= Html::encode($ru['nome'] ?? $ru['email'] ?? 'Cliente') ?></strong>
                                    <small><?= Html::encode($ru['motivo_risco'] ?? ($ru['status'] ?? '')) ?></small>
                                </div>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <span class="tutu-status-badge <?= ($ru['risco_abandono'] ?? '') === 'alto' ? 'is-high' : 'is-pending' ?>">
                                        <?= Html::encode(ucfirst((string)($ru['risco_abandono'] ?? 'risco'))) ?>
                                    </span>
                                    <?php if ($ruWa): ?>
                                        <a class="tutu-wa-link" href="<?= Html::encode($ruWa) ?>" target="_blank" rel="noopener noreferrer" data-pjax-prevent title="Chamar no WhatsApp">
                                            <i class="fa fa-whatsapp"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <?php if (!empty($err['top_erros']) || !empty($eng['top_paginas'])): ?>
            <section class="tutu-two-col">
                <div class="tutu-card">
                    <div class="tutu-card-head">
                        <h3><i class="fa fa-bug"></i> Top Erros no App</h3>
                    </div>
                    <?php if (empty($err['top_erros'])): ?>
                        <p class="tutu-muted">Nenhum erro crítico registrado no período.</p>
                    <?php else: ?>
                        <ul class="tutu-recent-list">
                            <?php foreach (array_slice($err['top_erros'], 0, 5) as $te): ?>
                                <li>
                                    <div>
                                        <strong><?= Html::encode($te['page'] ?? '/') ?></strong>
                                        <small><?= Html::encode(mb_substr((string)($te['message'] ?? ''), 0, 110)) ?></small>
                                    </div>
                                    <span class="tutu-status-badge is-high"><?= (int)($te['count'] ?? 1) ?>x</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="tutu-card">
                    <div class="tutu-card-head">
                        <h3><i class="fa fa-globe"></i> Páginas Mais Acessadas</h3>
                    </div>
                    <?php if (empty($eng['top_paginas'])): ?>
                        <p class="tutu-muted">Sem pageviews registrados no período.</p>
                    <?php else: ?>
                        <ul class="tutu-recent-list">
                            <?php foreach (array_slice($eng['top_paginas'], 0, 6) as $tp): ?>
                                <li>
                                    <strong><?= Html::encode($tp['page'] ?? '/') ?></strong>
                                    <span class="tutu-tab-count"><?= number_format((int)($tp['views'] ?? 0), 0, ',', '.') ?> views</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

    <?php elseif ($tab === 'users'): ?>
        <section class="tutu-card">
            <div class="tutu-card-head tutu-card-head--wrap">
                <div>
                    <h2><i class="fa fa-users"></i> Usuários do Tutu &amp; Risco de Churn</h2>
                    <p>Endpoint: <code><?= Html::encode($apiCfg['api_url'] . $apiCfg['users_endpoint']) ?></code> · Sincronizados também no CRM.</p>
                </div>
                <div class="tutu-toolbar">
                    <form method="get" action="<?= Url::to(['/tutu/default/index']) ?>" class="tutu-search-form">
                        <input type="hidden" name="tab" value="users">
                        <input type="search" name="q" value="<?= Html::encode($search) ?>" class="form-control" placeholder="Buscar nome, e-mail, plano, risco...">
                        <button type="submit" class="btn btn-default"><i class="fa fa-search"></i></button>
                    </form>
                    <button type="button" class="btn btn-primary" data-tutu-sync="users">
                        <i class="fa fa-refresh"></i> Sincronizar Usuários
                    </button>
                </div>
            </div>

            <?php if (!empty($richUsers)): ?>
                <div class="tutu-table-wrap">
                    <table class="tutu-table">
                        <thead>
                            <tr>
                                <th>Nome / E-mail</th>
                                <th>WhatsApp</th>
                                <th>Status / Plano</th>
                                <th>Último Login</th>
                                <th>Risco de Abandono</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($richUsers as $u): ?>
                                <?php $uWa = $waLink($u['telefone'] ?? null); ?>
                                <tr>
                                    <td>
                                        <strong><?= Html::encode($u['nome'] ?: 'Sem nome') ?></strong>
                                        <div class="tutu-subtext"><?= Html::encode($u['email'] ?: '—') ?></div>
                                    </td>
                                    <td>
                                        <?php if ($uWa): ?>
                                            <a class="tutu-wa-link" href="<?= Html::encode($uWa) ?>" target="_blank" rel="noopener noreferrer" data-pjax-prevent>
                                                <i class="fa fa-whatsapp"></i> <?= Html::encode($u['telefone']) ?>
                                            </a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="tutu-stage-pill"><?= Html::encode(ucfirst((string)($u['status'] ?? $u['categoria'] ?? 'teste'))) ?></span>
                                        <?php if (!empty($u['plano'])): ?>
                                            <div class="tutu-subtext">Plano: <?= Html::encode($u['plano']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($u['ultimo_login'])): ?>
                                            <?= Html::encode(date('d/m/Y H:i', strtotime((string)$u['ultimo_login']))) ?>
                                            <div class="tutu-subtext"><?= (int)($u['dias_sem_login'] ?? 0) ?>d sem acesso</div>
                                        <?php else: ?>
                                            <span class="tutu-subtext">Sem login recente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php $r = (string)($u['risco_abandono'] ?? 'baixo'); ?>
                                        <span class="tutu-status-badge <?= $r === 'alto' ? 'is-high' : ($r === 'medio' ? 'is-pending' : 'is-paid') ?>">
                                            <?= Html::encode(ucfirst($r)) ?>
                                        </span>
                                        <?php if (!empty($u['motivo_risco'])): ?>
                                            <div class="tutu-subtext"><?= Html::encode($u['motivo_risco']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif (!empty($tutuUsers)): ?>
                <div class="tutu-table-wrap">
                    <table class="tutu-table">
                        <thead>
                            <tr>
                                <th>Nome / Empresa</th>
                                <th>E-mail</th>
                                <th>WhatsApp</th>
                                <th>Etapa / Tags</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tutuUsers as $u): ?>
                                <?php
                                $uWa = method_exists($u, 'getWhatsappUrl') ? $u->getWhatsappUrl() : null;
                                $stageMeta = $stages[$u->stage] ?? ['label' => $u->stage, 'color' => '#3d5aff'];
                                ?>
                                <tr>
                                    <td><strong><?= Html::encode($u->name) ?></strong></td>
                                    <td><?= $u->email ? Html::encode($u->email) : '—' ?></td>
                                    <td>
                                        <?php if ($uWa): ?>
                                            <a class="tutu-wa-link" href="<?= Html::encode($uWa) ?>" target="_blank" rel="noopener noreferrer" data-pjax-prevent>
                                                <i class="fa fa-whatsapp"></i> <?= Html::encode($u->whatsapp ?: $u->phone) ?>
                                            </a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="tutu-stage-pill" style="--st-color: <?= Html::encode($stageMeta['color']) ?>">
                                            <?= Html::encode($stageMeta['label']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a class="btn btn-default btn-xs" href="<?= Url::to(['/crm/default/view', 'id' => $u->id]) ?>">Ver no CRM</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="tutu-table-empty">
                    <i class="fa fa-users"></i>
                    <p>Nenhum usuário do Tutu sincronizado ainda.</p>
                    <button type="button" class="btn btn-primary" data-tutu-sync="users">
                        <i class="fa fa-cloud-download"></i> Puxar Usuários da API agora
                    </button>
                </div>
            <?php endif; ?>
        </section>

    <?php elseif ($tab === 'transactions'): ?>
        <section class="tutu-card">
            <div class="tutu-card-head tutu-card-head--wrap">
                <div>
                    <h2><i class="fa fa-exchange"></i> Receita &amp; Lançamentos Tutu</h2>
                    <p>Resumo de assinaturas do Tutu 2.0 + lançamentos recebidos no Financeiro.</p>
                </div>
                <div class="tutu-toolbar">
                    <button type="button" class="btn btn-primary" data-tutu-sync="metrics">
                        <i class="fa fa-refresh"></i> Atualizar Receita
                    </button>
                    <?php if ($hasFinance): ?>
                        <a class="btn btn-default" href="<?= Url::to(['/finance/default/index']) ?>">Abrir Financeiro</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tutu-mini-stats">
                <div><span>MRR</span><strong class="is-pos"><?= Html::encode($fmtMoney((float)($rec['mrr_brl'] ?? 0))) ?></strong></div>
                <div><span>ARR Projetado</span><strong class="is-pos"><?= Html::encode($fmtMoney((float)($rec['arr_projetado_brl'] ?? 0))) ?></strong></div>
                <div><span>Assinaturas Pagas</span><strong><?= (int)($rec['assinaturas_pagas'] ?? 0) ?></strong></div>
                <div><span>Atrasadas</span><strong class="is-neg"><?= (int)($rec['assinaturas_atrasadas'] ?? 0) ?></strong></div>
                <div><span>Pendentes</span><strong><?= (int)($rec['assinaturas_pendentes'] ?? 0) ?></strong></div>
                <div><span>Canceladas</span><strong><?= (int)($rec['assinaturas_canceladas'] ?? 0) ?></strong></div>
            </div>

            <?php if (empty($tutuTransactions)): ?>
                <p class="tutu-muted">Nenhum lançamento individual importado via Webhook/API de transações ainda.</p>
            <?php else: ?>
                <div class="tutu-table-wrap">
                    <table class="tutu-table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Descrição</th>
                                <th>Categoria</th>
                                <th>Status</th>
                                <th class="text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tutuTransactions as $tx): ?>
                                <tr>
                                    <td><?= Html::encode(date('d/m/Y', strtotime($tx->due_date))) ?></td>
                                    <td><strong><?= Html::encode($tx->title) ?></strong></td>
                                    <td><?= Html::encode($tx->category) ?></td>
                                    <td>
                                        <span class="tutu-status-badge <?= $tx->status === Transaction::STATUS_PAID ? 'is-paid' : 'is-pending' ?>">
                                            <?= $tx->status === Transaction::STATUS_PAID ? 'Pago' : 'Pendente' ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <span class="tutu-amount <?= $tx->type === Transaction::TYPE_INCOME ? 'is-pos' : 'is-neg' ?>">
                                            <?= $tx->type === Transaction::TYPE_INCOME ? '+' : '-' ?><?= Html::encode($fmtMoney($tx->amount_cents / 100)) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    <?php else: ?>
        <!-- Settings & Webhook Tab -->
        <div class="tutu-settings-grid">
            <section class="tutu-card">
                <div class="tutu-card-head">
                    <div>
                        <h2><i class="fa fa-plug"></i> Configurar API do Tutu 2.0 (Supabase)</h2>
                        <p>Conecta diretamente na Edge Function <code>admin-ceo-api</code> do projeto Supabase do Tutu.</p>
                    </div>
                </div>

                <form id="tutu-api-form" class="tutu-form" autocomplete="off">
                    <div class="tutu-field">
                        <label for="tutu-api-url">URL Base da Edge Function (admin-ceo-api)</label>
                        <input type="url" id="tutu-api-url" name="api_url" class="form-control"
                               value="<?= Html::encode($suggestedApiUrl) ?>"
                               placeholder="<?= Html::encode(DefaultController::DEFAULT_SUPABASE_API_URL) ?>" required>
                        <small>URL oficial do Tutu 2.0: <code><?= Html::encode(DefaultController::DEFAULT_SUPABASE_API_URL) ?></code></small>
                    </div>

                    <div class="tutu-field-row">
                        <div class="tutu-field">
                            <label for="tutu-auth-mode">Autenticação</label>
                            <select id="tutu-auth-mode" name="auth_mode" class="form-control">
                                <option value="x-api-key"<?= ($apiCfg['auth_mode'] ?? 'x-api-key') === 'x-api-key' ? ' selected' : '' ?>>Header X-API-Key (tutu_live_...)</option>
                                <option value="bearer"<?= ($apiCfg['auth_mode'] ?? '') === 'bearer' ? ' selected' : '' ?>>Authorization: Bearer</option>
                            </select>
                        </div>
                        <div class="tutu-field">
                            <label for="tutu-api-token">API Key Admin (<code>tutu_live_...</code>) <?= !empty($apiCfg['has_token']) ? '<span class="tutu-saved-tag">Salvo</span>' : '' ?></label>
                            <input type="password" id="tutu-api-token" name="api_token" class="form-control"
                                   autocomplete="new-password"
                                   placeholder="<?= !empty($apiCfg['has_token']) ? 'Deixe em branco para manter a chave salva' : 'Cole a chave gerada em tutu.exdevedor.com/admin/api' ?>">
                        </div>
                    </div>

                    <div class="tutu-field-row tutu-field-row--3">
                        <div class="tutu-field">
                            <label for="tutu-ep-metrics">Endpoint Métricas</label>
                            <input type="text" id="tutu-ep-metrics" name="admin_endpoint" class="form-control"
                                   value="<?= Html::encode($apiCfg['admin_endpoint'] ?: '/ceo/overview') ?>"
                                   placeholder="/ceo/overview">
                        </div>
                        <div class="tutu-field">
                            <label for="tutu-ep-users">Endpoint Usuários</label>
                            <input type="text" id="tutu-ep-users" name="users_endpoint" class="form-control"
                                   value="<?= Html::encode($apiCfg['users_endpoint'] ?: '/users') ?>"
                                   placeholder="/users">
                        </div>
                        <div class="tutu-field">
                            <label for="tutu-ep-tx">Endpoint Financeiro</label>
                            <input type="text" id="tutu-ep-tx" name="transactions_endpoint" class="form-control"
                                   value="<?= Html::encode($apiCfg['endpoint'] ?: '/finance') ?>"
                                   placeholder="/finance">
                        </div>
                    </div>

                    <div class="tutu-field-row">
                        <div class="tutu-field">
                            <label for="tutu-portal-url">Link do Painel Externo</label>
                            <input type="url" id="tutu-portal-url" name="portal_url" class="form-control"
                                   value="<?= Html::encode($portalExternalUrl) ?>"
                                   placeholder="https://tutu.exdevedor.com/admin">
                        </div>
                        <div class="tutu-field">
                            <label for="tutu-verify-ssl">Verificação SSL</label>
                            <select id="tutu-verify-ssl" name="verify_ssl" class="form-control">
                                <option value="1"<?= !empty($apiCfg['verify_ssl']) ? ' selected' : '' ?>>Ativada (recomendado)</option>
                                <option value="0"<?= empty($apiCfg['verify_ssl']) ? ' selected' : '' ?>>Desativada (ambiente dev)</option>
                            </select>
                        </div>
                    </div>

                    <div class="tutu-form-feedback" id="tutu-form-feedback" hidden></div>

                    <div class="tutu-form-actions">
                        <button type="button" class="btn btn-default" id="tutu-test-btn">
                            <i class="fa fa-stethoscope"></i> Testar Conexão
                        </button>
                        <button type="submit" class="btn btn-primary" id="tutu-save-btn">
                            <i class="fa fa-check"></i> Salvar &amp; Conectar
                        </button>
                    </div>
                </form>
            </section>

            <section class="tutu-card">
                <div class="tutu-card-head">
                    <div>
                        <h2><i class="fa fa-bolt"></i> Receber Dados em Tempo Real (Webhook)</h2>
                        <p>Opcional: o Tutu também pode enviar alertas e dados diretamente para este Webhook do HumHub.</p>
                    </div>
                </div>

                <div class="tutu-field">
                    <label>URL do Webhook (POST)</label>
                    <div class="tutu-copy-row">
                        <input type="text" class="form-control" readonly value="<?= Html::encode($webhookUrl) ?>" id="tutu-wh-url">
                        <button type="button" class="btn btn-default" data-copy-target="tutu-wh-url"><i class="fa fa-copy"></i></button>
                    </div>
                </div>

                <div class="tutu-field">
                    <label>Header <code>X-Tutu-Secret</code></label>
                    <div class="tutu-copy-row">
                        <input type="text" class="form-control" readonly value="<?= Html::encode($apiCfg['webhook_secret'] ?? '') ?>" id="tutu-wh-secret">
                        <button type="button" class="btn btn-default" data-copy-target="tutu-wh-secret"><i class="fa fa-copy"></i></button>
                    </div>
                </div>

                <div class="tutu-code-box">
                    <div class="tutu-code-title">Endpoints nativos da Edge Function admin-ceo-api</div>
                    <pre>GET /health       → Ping e escopos da API Key
GET /ceo/overview → MRR, ARR, Base, Abandono, Erros, DAU/MAU
GET /users        → Lista completa de clientes + risco de churn
GET /finance      → Receita, planos e assinaturas em atraso
GET /abandonment  → Funil de abandono e clientes em risco
GET /errors       → Taxas de erro 24h/7d/30d e últimos eventos</pre>
                </div>
            </section>
        </div>
    <?php endif; ?>
</div>

<?php
$jsConfig = Json::encode([
    'csrf' => $csrfToken,
    'saveUrl' => $saveUrl,
    'testUrl' => $testUrl,
    'syncUrl' => $syncUrl,
    'overviewUrl' => Url::to(['/tutu/default/index', 'tab' => 'overview']),
]);

$js = <<<JS
(function() {
    var cfg = {$jsConfig};

    function showBanner(el, ok, msg) {
        if (!el) return;
        el.hidden = false;
        el.className = (el.id === 'tutu-form-feedback' ? 'tutu-form-feedback ' : 'tutu-feedback ') + (ok ? 'is-ok' : 'is-err');
        el.textContent = msg;
    }

    function runSync(scope, btn) {
        var banner = document.getElementById('tutu-live-feedback');
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Sincronizando...';
        }
        var fd = new FormData();
        fd.append('_csrf', cfg.csrf);
        fd.append('scope', scope);

        fetch(cfg.syncUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                showBanner(banner, !!d.ok, d.message || (d.ok ? 'Dados sincronizados!' : 'Falha ao sincronizar.'));
                if (d.ok) {
                    setTimeout(function() { window.location.reload(); }, 900);
                }
            })
            .catch(function() {
                showBanner(banner, false, 'Erro de comunicação ao sincronizar com a API do Tutu.');
            })
            .finally(function() {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            });
    }

    var syncAllBtn = document.getElementById('tutu-sync-all-btn');
    if (syncAllBtn) {
        syncAllBtn.addEventListener('click', function() { runSync('all', syncAllBtn); });
    }

    document.querySelectorAll('[data-tutu-sync]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            runSync(btn.getAttribute('data-tutu-sync') || 'all', btn);
        });
    });

    document.querySelectorAll('[data-copy-target]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var input = document.getElementById(btn.getAttribute('data-copy-target'));
            if (!input) return;
            input.select();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(input.value);
            } else {
                document.execCommand('copy');
            }
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fa fa-check"></i>';
            setTimeout(function() { btn.innerHTML = orig; }, 1200);
        });
    });

    var form = document.getElementById('tutu-api-form');
    var formFb = document.getElementById('tutu-form-feedback');
    var testBtn = document.getElementById('tutu-test-btn');
    var saveBtn = document.getElementById('tutu-save-btn');

    if (testBtn && form) {
        testBtn.addEventListener('click', function() {
            var orig = testBtn.innerHTML;
            testBtn.disabled = true;
            testBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testando...';
            var fd = new FormData(form);
            fd.append('_csrf', cfg.csrf);
            fetch(cfg.testUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(d) { showBanner(formFb, !!d.ok, d.message || 'Teste concluído.'); })
                .catch(function() { showBanner(formFb, false, 'Erro ao testar conexão com a API.'); })
                .finally(function() { testBtn.disabled = false; testBtn.innerHTML = orig; });
        });
    }

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var orig = saveBtn ? saveBtn.innerHTML : '';
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Salvando...';
            }
            var fd = new FormData(form);
            fd.append('_csrf', cfg.csrf);
            fetch(cfg.saveUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    if (d.ok) {
                        showBanner(formFb, true, d.message || 'Salvo! Redirecionando...');
                        setTimeout(function() { window.location.href = cfg.overviewUrl; }, 700);
                    } else {
                        showBanner(formFb, false, d.error || 'Erro ao salvar configuração.');
                    }
                })
                .catch(function() { showBanner(formFb, false, 'Erro de rede ao salvar.'); })
                .finally(function() {
                    if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = orig; }
                });
        });
    }
})();
JS;
$this->registerJs($js, View::POS_READY, 'tutu-admin-dashboard-js');
?>
