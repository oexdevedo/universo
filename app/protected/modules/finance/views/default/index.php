<?php

use humhub\modules\finance\models\Transaction;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $month string */
/* @var $type string */
/* @var $status string */
/* @var $q string */
/* @var $metrics array<string, mixed> */
/* @var $transactions Transaction[] */
/* @var $crmCustomers array */
/* @var $crmMap array */
/* @var $categories array */

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$prevMonth = date('Y-m', strtotime($month . '-01 -1 month'));
$nextMonth = date('Y-m', strtotime($month . '-01 +1 month'));
$monthLabel = date('m/Y', strtotime($month . '-01'));
?>

<div class="fin-page" id="fin-page">
    <!-- Top Header -->
    <header class="fin-hero">
        <div class="fin-hero-left">
            <div class="fin-brand-badge"><i class="fa fa-line-chart" aria-hidden="true"></i></div>
            <div>
                <h1 class="fin-title">Financeiro &amp; Métricas da Startup</h1>
                <p class="fin-subtitle">Fluxo de caixa, MRR, ARR, Burn Rate, Runway e lançamentos integrados ao CRM.</p>
            </div>
        </div>
        <div class="fin-hero-actions">
            <div class="fin-month-nav">
                <a class="fin-icon-btn" href="<?= Url::to(['/finance/default/index', 'month' => $prevMonth]) ?>" title="Mês anterior">
                    <i class="fa fa-chevron-left"></i>
                </a>
                <span class="fin-month-label"><?= Html::encode($monthLabel) ?></span>
                <a class="fin-icon-btn" href="<?= Url::to(['/finance/default/index', 'month' => $nextMonth]) ?>" title="Próximo mês">
                    <i class="fa fa-chevron-right"></i>
                </a>
            </div>
            <button type="button" class="fin-btn fin-btn--tutu" id="fin-btn-tutu">
                <i class="fa fa-plug"></i> <?= !empty($tutuConfig['is_configured']) ? 'API Tutu (Ativa)' : 'Conectar API Tutu' ?>
            </button>
            <?php if (!empty($tutuConfig['is_configured'])): ?>
                <button type="button" class="fin-btn fin-btn--ghost" id="fin-btn-tutu-sync" title="Sincronizar lançamentos agora via API Tutu">
                    <i class="fa fa-refresh"></i> Sincronizar Tutu
                </button>
            <?php endif; ?>
            <button type="button" class="fin-btn fin-btn--ghost" id="fin-btn-initial-cash">
                <i class="fa fa-university"></i> Caixa Inicial
            </button>
            <a class="fin-btn fin-btn--ghost" href="<?= Url::to(['/finance/default/export-csv', 'month' => $month]) ?>" data-pjax-prevent>
                <i class="fa fa-download"></i> CSV
            </a>
            <button type="button" class="fin-btn fin-btn--primary" id="fin-btn-new">
                <i class="fa fa-plus"></i> Novo Lançamento
            </button>
        </div>
    </header>

    <!-- 6 Startup KPI Cards -->
    <section class="fin-kpi-grid">
        <article class="fin-kpi-card fin-kpi-card--cash">
            <div class="fin-kpi-head">
                <span>Saldo em Caixa</span>
                <i class="fa fa-university"></i>
            </div>
            <strong class="fin-kpi-value"><?= Html::encode(Transaction::formatBrl((int)$metrics['cashBalance'])) ?></strong>
            <small>Base inicial: <?= Html::encode(Transaction::formatBrl((int)$metrics['initialCash'])) ?></small>
        </article>

        <article class="fin-kpi-card fin-kpi-card--mrr">
            <div class="fin-kpi-head">
                <span>MRR (Recorrente)</span>
                <span class="fin-pill-lime">ARR <?= Html::encode(Transaction::formatBrl((int)$metrics['arr'])) ?></span>
            </div>
            <strong class="fin-kpi-value"><?= Html::encode(Transaction::formatBrl((int)$metrics['mrr'])) ?></strong>
            <small>Receita mensal recorrente ativa</small>
        </article>

        <article class="fin-kpi-card">
            <div class="fin-kpi-head">
                <span>Receitas (<?= Html::encode($monthLabel) ?>)</span>
                <i class="fa fa-arrow-up fin-tone-ok"></i>
            </div>
            <strong class="fin-kpi-value fin-tone-ok"><?= Html::encode(Transaction::formatBrl((int)$metrics['monthIncome'])) ?></strong>
            <small>A receber: <?= Html::encode(Transaction::formatBrl((int)$metrics['pendingReceivable'])) ?></small>
        </article>

        <article class="fin-kpi-card">
            <div class="fin-kpi-head">
                <span>Despesas (<?= Html::encode($monthLabel) ?>)</span>
                <i class="fa fa-arrow-down fin-tone-err"></i>
            </div>
            <strong class="fin-kpi-value fin-tone-err"><?= Html::encode(Transaction::formatBrl((int)$metrics['monthExpense'])) ?></strong>
            <small>A pagar: <?= Html::encode(Transaction::formatBrl((int)$metrics['pendingPayable'])) ?></small>
        </article>

        <article class="fin-kpi-card">
            <div class="fin-kpi-head">
                <span>Resultado do Mês</span>
                <i class="fa fa-balance-scale"></i>
            </div>
            <strong class="fin-kpi-value <?= (int)$metrics['monthNet'] >= 0 ? 'fin-tone-ok' : 'fin-tone-err' ?>">
                <?= Html::encode(Transaction::formatBrl((int)$metrics['monthNet'], true)) ?>
            </strong>
            <small><?= (int)$metrics['monthNet'] >= 0 ? 'Superávit operacional' : 'Queima líquida (Burn)' ?></small>
        </article>

        <article class="fin-kpi-card">
            <div class="fin-kpi-head">
                <span>Runway Estimado</span>
                <i class="fa fa-rocket"></i>
            </div>
            <strong class="fin-kpi-value">
                <?php if ($metrics['runwayMonths'] === null): ?>
                    <?= (int)$metrics['cashBalance'] > 0 ? 'Positivo' : '—' ?>
                <?php else: ?>
                    <?= Html::encode(number_format((float)$metrics['runwayMonths'], 1, ',', '.')) ?> meses
                <?php endif; ?>
            </strong>
            <small>
                <?= (int)$metrics['burnRate'] > 0
                    ? ('Burn: ' . Html::encode(Transaction::formatBrl((int)$metrics['burnRate'])) . '/mês')
                    : 'Sem queima líquida no mês' ?>
            </small>
        </article>
    </section>

    <!-- Analytics Row: 6-Month Bar Chart + Expense Breakdown -->
    <section class="fin-charts-grid">
        <div class="fin-card">
            <div class="fin-card-head">
                <h3><i class="fa fa-bar-chart"></i> Evolução 6 Meses (Receitas × Despesas)</h3>
                <div class="fin-legend">
                    <span><i class="fin-dot fin-dot--inc"></i> Receitas</span>
                    <span><i class="fin-dot fin-dot--exp"></i> Despesas</span>
                </div>
            </div>
            <div class="fin-bar-chart">
                <?php foreach ($metrics['monthlySeries'] as $pt): ?>
                    <div class="fin-bar-col">
                        <div class="fin-bar-pair">
                            <div class="fin-bar fin-bar--inc" style="height: <?= max(4, (int)$pt['income_pct']) ?>%;" title="Receitas: <?= Html::encode(Transaction::formatBrl((int)$pt['income'])) ?>"></div>
                            <div class="fin-bar fin-bar--exp" style="height: <?= max(4, (int)$pt['expense_pct']) ?>%;" title="Despesas: <?= Html::encode(Transaction::formatBrl((int)$pt['expense'])) ?>"></div>
                        </div>
                        <span class="fin-bar-lbl"><?= Html::encode($pt['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="fin-card">
            <div class="fin-card-head">
                <h3><i class="fa fa-pie-chart"></i> Despesas por Categoria</h3>
                <small><?= Html::encode($monthLabel) ?></small>
            </div>
            <?php if (empty($metrics['expenseByCategory'])): ?>
                <p class="fin-empty-inline">Nenhuma despesa registrada neste mês.</p>
            <?php else: ?>
                <div class="fin-cat-list">
                    <?php foreach ($metrics['expenseByCategory'] as $cat): ?>
                        <div class="fin-cat-row">
                            <div class="fin-cat-meta">
                                <span><?= Html::encode($cat['category']) ?></span>
                                <strong><?= Html::encode(Transaction::formatBrl((int)$cat['total'])) ?> (<?= (int)$cat['pct'] ?>%)</strong>
                            </div>
                            <div class="fin-cat-bar">
                                <div class="fin-cat-fill" style="width: <?= max(3, (int)$cat['pct']) ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Transactions Table -->
    <section class="fin-card">
        <div class="fin-table-toolbar">
            <h3><i class="fa fa-list-ul"></i> Lançamentos de <?= Html::encode($monthLabel) ?></h3>
            <form method="get" action="<?= Url::to(['/finance/default/index']) ?>" class="fin-filters">
                <input type="hidden" name="month" value="<?= Html::encode($month) ?>">
                <input type="search" name="q" value="<?= Html::encode($q) ?>" placeholder="Buscar descrição ou categoria...">
                <select name="type">
                    <option value="">Todos os tipos</option>
                    <option value="income" <?= $type === 'income' ? 'selected' : '' ?>>Receitas</option>
                    <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>Despesas</option>
                </select>
                <select name="status">
                    <option value="">Todos os status</option>
                    <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Pago / Recebido</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pendente</option>
                </select>
                <button type="submit" class="fin-btn fin-btn--ghost fin-btn--sm"><i class="fa fa-filter"></i> Filtrar</button>
            </form>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="fin-empty-box">
                <i class="fa fa-money"></i>
                <h4>Nenhum lançamento encontrado em <?= Html::encode($monthLabel) ?></h4>
                <p>Registre receitas recorrentes (MRR), projetos de clientes do CRM ou despesas operacionais da startup.</p>
                <button type="button" class="fin-btn fin-btn--primary" id="fin-btn-new-empty">
                    <i class="fa fa-plus"></i> Adicionar primeiro lançamento
                </button>
            </div>
        <?php else: ?>
            <div class="fin-table-wrap">
                <table class="fin-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Descrição</th>
                            <th>Categoria</th>
                            <th>Cliente CRM</th>
                            <th>Status</th>
                            <th style="text-align:right;">Valor</th>
                            <th style="text-align:right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                            <?php
                            $isInc = $tx->type === Transaction::TYPE_INCOME;
                            $isPaid = $tx->status === Transaction::STATUS_PAID;
                            $cust = ($tx->crm_customer_id && isset($crmMap[(int)$tx->crm_customer_id])) ? $crmMap[(int)$tx->crm_customer_id] : null;
                            ?>
                            <tr data-tx-row="<?= (int)$tx->id ?>">
                                <td><?= Html::encode(date('d/m/Y', strtotime($tx->due_date))) ?></td>
                                <td>
                                    <strong><?= Html::encode($tx->title) ?></strong>
                                    <?php if ((int)$tx->is_recurring === 1): ?>
                                        <span class="fin-pill-lime">MRR</span>
                                    <?php endif; ?>
                                    <?php if (($tx->source ?? 'manual') === 'tutu'): ?>
                                        <span class="fin-cat-pill" style="margin-left:4px;">Tutu API</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="fin-cat-pill"><?= Html::encode($tx->category) ?></span></td>
                                <td>
                                    <?php if ($cust): ?>
                                        <a href="<?= Url::to(['/crm/default/view', 'id' => (int)$cust->id]) ?>" class="fin-crm-link">
                                            <i class="fa fa-address-book-o"></i> <?= Html::encode($cust->name) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="fin-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button"
                                            class="fin-status-pill <?= $isPaid ? 'is-paid' : 'is-pending' ?> js-fin-toggle"
                                            data-id="<?= (int)$tx->id ?>"
                                            title="Clique para alternar entre Pago e Pendente">
                                        <?= $isPaid ? ($isInc ? 'Recebido' : 'Pago') : 'Pendente' ?>
                                    </button>
                                </td>
                                <td style="text-align:right;" class="<?= $isInc ? 'fin-tone-ok' : 'fin-tone-err' ?>">
                                    <strong><?= ($isInc ? '+' : '-') . Html::encode(Transaction::formatBrl((int)$tx->amount_cents)) ?></strong>
                                </td>
                                <td style="text-align:right;">
                                    <button type="button"
                                            class="fin-icon-btn js-fin-edit"
                                            data-tx='<?= Html::encode(json_encode([
                                                'id' => (int)$tx->id,
                                                'type' => $tx->type,
                                                'title' => $tx->title,
                                                'category' => $tx->category,
                                                'amount' => number_format($tx->amount_cents / 100, 2, ',', '.'),
                                                'status' => $tx->status,
                                                'due_date' => $tx->due_date,
                                                'is_recurring' => (int)$tx->is_recurring,
                                                'crm_customer_id' => $tx->crm_customer_id ?: '',
                                                'notes' => (string)$tx->notes,
                                            ])) ?>'
                                            title="Editar">
                                        <i class="fa fa-pencil"></i>
                                    </button>
                                    <button type="button" class="fin-icon-btn fin-icon-btn--danger js-fin-delete" data-id="<?= (int)$tx->id ?>" title="Excluir">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Modal: New / Edit Transaction -->
    <div class="fin-modal-backdrop" id="fin-tx-modal" hidden>
        <div class="fin-modal">
            <div class="fin-modal-head">
                <h3 id="fin-modal-title"><i class="fa fa-plus-circle"></i> Novo Lançamento</h3>
                <button type="button" class="fin-modal-close" id="fin-tx-close">&times;</button>
            </div>
            <form id="fin-tx-form">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <input type="hidden" name="id" id="fin-f-id" value="0">
                <div class="fin-modal-body">
                    <div class="fin-form-grid">
                        <div class="fin-field">
                            <label for="fin-f-type">Tipo</label>
                            <select name="type" id="fin-f-type">
                                <option value="income">Receita (Entrada)</option>
                                <option value="expense">Despesa (Saída)</option>
                            </select>
                        </div>
                        <div class="fin-field">
                            <label for="fin-f-amount">Valor (R$)</label>
                            <input type="text" name="amount" id="fin-f-amount" placeholder="Ex: 2.500,00" required>
                        </div>
                        <div class="fin-field fin-field--full">
                            <label for="fin-f-title">Descrição</label>
                            <input type="text" name="title" id="fin-f-title" placeholder="Ex: Plano Pro — Empresa X ou Servidor AWS" maxlength="190" required>
                        </div>
                        <div class="fin-field">
                            <label for="fin-f-category">Categoria</label>
                            <select name="category" id="fin-f-category"></select>
                        </div>
                        <div class="fin-field">
                            <label for="fin-f-date">Data / Vencimento</label>
                            <input type="date" name="due_date" id="fin-f-date" value="<?= Html::encode(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="fin-field">
                            <label for="fin-f-status">Status</label>
                            <select name="status" id="fin-f-status">
                                <option value="paid">Pago / Recebido</option>
                                <option value="pending">Pendente</option>
                            </select>
                        </div>
                        <div class="fin-field">
                            <label for="fin-f-crm">Cliente CRM (opcional)</label>
                            <select name="crm_customer_id" id="fin-f-crm">
                                <option value="">Nenhum</option>
                                <?php foreach ($crmCustomers as $c): ?>
                                    <option value="<?= (int)$c->id ?>"><?= Html::encode($c->name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fin-field fin-field--full">
                            <label class="fin-check">
                                <input type="checkbox" name="is_recurring" id="fin-f-recurring" value="1">
                                <span>Lançamento recorrente mensal (entra no cálculo de MRR / ARR)</span>
                            </label>
                        </div>
                        <div class="fin-field fin-field--full">
                            <label for="fin-f-notes">Observações</label>
                            <textarea name="notes" id="fin-f-notes" rows="2" placeholder="Detalhes opcionais..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="fin-modal-foot">
                    <button type="button" class="fin-btn fin-btn--ghost" id="fin-tx-cancel">Cancelar</button>
                    <button type="submit" class="fin-btn fin-btn--primary" id="fin-tx-submit">Salvar Lançamento</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Initial Cash -->
    <div class="fin-modal-backdrop" id="fin-cash-modal" hidden>
        <div class="fin-modal fin-modal--sm">
            <div class="fin-modal-head">
                <h3><i class="fa fa-university"></i> Saldo Inicial em Caixa</h3>
                <button type="button" class="fin-modal-close" id="fin-cash-close">&times;</button>
            </div>
            <form id="fin-cash-form">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <div class="fin-modal-body">
                    <div class="fin-field">
                        <label for="fin-cash-input">Valor em caixa antes dos lançamentos (R$)</label>
                        <input type="text" name="amount" id="fin-cash-input" value="<?= Html::encode(number_format(((int)$metrics['initialCash']) / 100, 2, ',', '.')) ?>" required>
                    </div>
                </div>
                <div class="fin-modal-foot">
                    <button type="button" class="fin-btn fin-btn--ghost" id="fin-cash-cancel">Cancelar</button>
                    <button type="submit" class="fin-btn fin-btn--primary">Atualizar Caixa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Tutu API Integration -->
    <?php
    $tutuCfg = $tutuConfig ?? [];
    $webhookFullUrl = Url::to(['/finance/default/tutu-webhook', 'token' => (string)($tutuCfg['webhook_secret'] ?? '')], true);
    ?>
    <div class="fin-modal-backdrop" id="fin-tutu-modal" hidden>
        <div class="fin-modal">
            <div class="fin-modal-head">
                <h3><i class="fa fa-plug"></i> Integração API Tutu (Financeiro)</h3>
                <button type="button" class="fin-modal-close" id="fin-tutu-close">&times;</button>
            </div>
            <form id="fin-tutu-form" autocomplete="off">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <div class="fin-modal-body">
                    <div class="fin-form-grid">
                        <div class="fin-field fin-field--full">
                            <label for="fin-tutu-url">URL Base da API do Tutu</label>
                            <input type="text" name="api_url" id="fin-tutu-url" value="<?= Html::encode((string)($tutuCfg['api_url'] ?? '')) ?>" placeholder="https://api.tutu.com.br" required>
                        </div>
                        <div class="fin-field">
                            <label for="fin-tutu-endpoint">Endpoint de Lançamentos</label>
                            <input type="text" name="endpoint" id="fin-tutu-endpoint" value="<?= Html::encode((string)($tutuCfg['endpoint'] ?? '/api/transactions')) ?>" placeholder="/api/transactions">
                        </div>
                        <div class="fin-field">
                            <label for="fin-tutu-auth">Cabeçalho de Autenticação</label>
                            <select name="auth_mode" id="fin-tutu-auth">
                                <option value="bearer" <?= ($tutuCfg['auth_mode'] ?? 'bearer') === 'bearer' ? 'selected' : '' ?>>Authorization: Bearer</option>
                                <option value="x-api-key" <?= ($tutuCfg['auth_mode'] ?? '') === 'x-api-key' ? 'selected' : '' ?>>X-API-Key</option>
                            </select>
                        </div>
                        <div class="fin-field fin-field--full">
                            <label for="fin-tutu-token">API Key / Bearer Token (criptografado no banco)</label>
                            <input type="password" name="token" id="fin-tutu-token" value="" autocomplete="new-password" readonly placeholder="<?= !empty($tutuCfg['has_token']) ? 'Deixe em branco para manter o token salvo' : 'Cole sua API Key / Bearer Token do Tutu' ?>">
                        </div>
                        <div class="fin-field fin-field--full">
                            <label class="fin-check">
                                <input type="checkbox" name="verify_ssl" value="1" <?= !isset($tutuCfg['verify_ssl']) || $tutuCfg['verify_ssl'] ? 'checked' : '' ?>>
                                <span>Validar certificado SSL/TLS</span>
                            </label>
                        </div>
                        <div class="fin-field fin-field--full" style="border-top:1px solid var(--fin-border); padding-top:10px;">
                            <label>Webhook Tutu (recebe lançamentos em tempo real via POST JSON)</label>
                            <div style="display:flex; gap:6px;">
                                <input type="text" id="fin-tutu-webhook-url" value="<?= Html::encode($webhookFullUrl) ?>" readonly style="flex:1;">
                                <button type="button" class="fin-btn fin-btn--ghost fin-btn--sm" id="fin-tutu-copy-wh"><i class="fa fa-copy"></i> Copiar</button>
                            </div>
                            <?php if (!empty($tutuCfg['last_sync_status'])): ?>
                                <small style="color:var(--fin-muted);">Última sincronização: <?= Html::encode($tutuCfg['last_sync_status']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div id="fin-tutu-feedback" style="margin-top:10px; font-size:12.5px; font-weight:600;" hidden></div>
                </div>
                <div class="fin-modal-foot">
                    <button type="button" class="fin-btn fin-btn--ghost" id="fin-tutu-test-btn"><i class="fa fa-bolt"></i> Testar Conexão</button>
                    <button type="submit" class="fin-btn fin-btn--primary"><i class="fa fa-check"></i> Salvar API Tutu</button>
                </div>
            </form>
        </div>
    </div>

    <div class="fin-toast" id="fin-toast" hidden></div>
</div>

<?php
$csrfParamJson = json_encode($csrfParam);
$csrfTokenJson = json_encode($csrfToken);
$categoriesJson = json_encode($categories, JSON_UNESCAPED_UNICODE);
$saveUrlJson = json_encode(Url::to(['/finance/default/save']));
$toggleUrlJson = json_encode(Url::to(['/finance/default/toggle-status']));
$deleteUrlJson = json_encode(Url::to(['/finance/default/delete']));
$cashUrlJson = json_encode(Url::to(['/finance/default/set-initial-cash']));
$tutuSaveUrlJson = json_encode(Url::to(['/finance/default/tutu-save']));
$tutuTestUrlJson = json_encode(Url::to(['/finance/default/tutu-test']));
$tutuSyncUrlJson = json_encode(Url::to(['/finance/default/tutu-sync']));
$monthJson = json_encode($month);

$this->registerJs(<<<JS
(function() {
    var root = document.getElementById('fin-page');
    if (!root || root.dataset.finInit === '1') return;
    root.dataset.finInit = '1';

    var csrfParam = {$csrfParamJson};
    var csrfToken = {$csrfTokenJson};
    var categories = {$categoriesJson};
    var saveUrl = {$saveUrlJson};
    var toggleUrl = {$toggleUrlJson};
    var deleteUrl = {$deleteUrlJson};
    var cashUrl = {$cashUrlJson};
    var tutuSaveUrl = {$tutuSaveUrlJson};
    var tutuTestUrl = {$tutuTestUrlJson};
    var tutuSyncUrl = {$tutuSyncUrlJson};
    var currentMonth = {$monthJson};

    var toast = document.getElementById('fin-toast');
    var toastTimer = null;
    function showToast(msg, isErr) {
        if (!toast) return;
        toast.hidden = false;
        toast.className = 'fin-toast ' + (isErr ? 'is-err' : 'is-ok');
        toast.textContent = msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function() { toast.hidden = true; }, 4000);
    }

    var txModal = document.getElementById('fin-tx-modal');
    var txForm = document.getElementById('fin-tx-form');
    var typeSel = document.getElementById('fin-f-type');
    var catSel = document.getElementById('fin-f-category');

    function populateCats(t, selected) {
        var list = categories[t] || ['Outros'];
        catSel.innerHTML = list.map(function(c) {
            return '<option value="' + c.replace(/"/g, '&quot;') + '"' + (c === selected ? ' selected' : '') + '>' + c + '</option>';
        }).join('');
    }
    if (typeSel) {
        typeSel.addEventListener('change', function() { populateCats(typeSel.value, ''); });
        populateCats(typeSel.value, '');
    }

    function openNewModal() {
        document.getElementById('fin-modal-title').innerHTML = '<i class="fa fa-plus-circle"></i> Novo Lançamento';
        document.getElementById('fin-f-id').value = '0';
        typeSel.value = 'income';
        populateCats('income', '');
        document.getElementById('fin-f-title').value = '';
        document.getElementById('fin-f-amount').value = '';
        document.getElementById('fin-f-status').value = 'paid';
        document.getElementById('fin-f-recurring').checked = false;
        document.getElementById('fin-f-crm').value = '';
        document.getElementById('fin-f-notes').value = '';
        txModal.hidden = false;
    }

    var btnNew = document.getElementById('fin-btn-new');
    var btnNewEmpty = document.getElementById('fin-btn-new-empty');
    if (btnNew) btnNew.addEventListener('click', openNewModal);
    if (btnNewEmpty) btnNewEmpty.addEventListener('click', openNewModal);
    document.getElementById('fin-tx-close').addEventListener('click', function() { txModal.hidden = true; });
    document.getElementById('fin-tx-cancel').addEventListener('click', function() { txModal.hidden = true; });

    root.querySelectorAll('.js-fin-edit').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var d = JSON.parse(btn.getAttribute('data-tx') || '{}');
            document.getElementById('fin-modal-title').innerHTML = '<i class="fa fa-pencil"></i> Editar Lançamento';
            document.getElementById('fin-f-id').value = d.id || '0';
            typeSel.value = d.type || 'income';
            populateCats(typeSel.value, d.category || '');
            document.getElementById('fin-f-title').value = d.title || '';
            document.getElementById('fin-f-amount').value = d.amount || '';
            document.getElementById('fin-f-date').value = d.due_date || '';
            document.getElementById('fin-f-status').value = d.status || 'paid';
            document.getElementById('fin-f-recurring').checked = !!d.is_recurring;
            document.getElementById('fin-f-crm').value = d.crm_customer_id || '';
            document.getElementById('fin-f-notes').value = d.notes || '';
            txModal.hidden = false;
        });
    });

    if (txForm) {
        txForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetch(saveUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(txForm)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    txModal.hidden = true;
                    showToast(data.message || 'Salvo!', false);
                    setTimeout(function() { window.location.reload(); }, 450);
                } else {
                    showToast(data.error || 'Erro ao salvar.', true);
                }
            });
        });
    }

    root.querySelectorAll('.js-fin-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            fd.append('id', btn.getAttribute('data-id'));
            fetch(toggleUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) window.location.reload();
            });
        });
    });

    root.querySelectorAll('.js-fin-delete').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!confirm('Excluir este lançamento financeiro?')) return;
            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            fd.append('id', btn.getAttribute('data-id'));
            fetch(deleteUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) window.location.reload();
            });
        });
    });

    var cashModal = document.getElementById('fin-cash-modal');
    var cashBtn = document.getElementById('fin-btn-initial-cash');
    var cashForm = document.getElementById('fin-cash-form');
    if (cashBtn) cashBtn.addEventListener('click', function() { cashModal.hidden = false; });
    document.getElementById('fin-cash-close').addEventListener('click', function() { cashModal.hidden = true; });
    document.getElementById('fin-cash-cancel').addEventListener('click', function() { cashModal.hidden = true; });
    if (cashForm) {
        cashForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetch(cashUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(cashForm)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    cashModal.hidden = true;
                    showToast(data.message || 'Caixa atualizado!', false);
                    setTimeout(function() { window.location.reload(); }, 450);
                }
            });
        });
    }

    // Tutu API Modal, Test, Save, Webhook Copy & Sync
    var tutuModal = document.getElementById('fin-tutu-modal');
    var tutuBtn = document.getElementById('fin-btn-tutu');
    var tutuClose = document.getElementById('fin-tutu-close');
    var tutuForm = document.getElementById('fin-tutu-form');
    var tutuToken = document.getElementById('fin-tutu-token');
    var tutuTestBtn = document.getElementById('fin-tutu-test-btn');
    var tutuFeedback = document.getElementById('fin-tutu-feedback');
    var tutuCopyWh = document.getElementById('fin-tutu-copy-wh');
    var tutuSyncBtn = document.getElementById('fin-btn-tutu-sync');

    if (tutuToken) {
        tutuToken.addEventListener('focus', function() { tutuToken.removeAttribute('readonly'); });
        tutuToken.addEventListener('pointerdown', function() { tutuToken.removeAttribute('readonly'); });
    }
    if (tutuBtn && tutuModal) tutuBtn.addEventListener('click', function() { tutuModal.hidden = false; });
    if (tutuClose && tutuModal) tutuClose.addEventListener('click', function() { tutuModal.hidden = true; });
    if (tutuCopyWh) {
        tutuCopyWh.addEventListener('click', function() {
            var u = document.getElementById('fin-tutu-webhook-url').value;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(u).then(function() { showToast('URL do Webhook Tutu copiada!', false); });
            }
        });
    }
    if (tutuTestBtn && tutuForm) {
        tutuTestBtn.addEventListener('click', function() {
            tutuTestBtn.disabled = true;
            tutuFeedback.hidden = false;
            tutuFeedback.style.color = 'var(--fin-muted)';
            tutuFeedback.textContent = 'Testando conexão com a API do Tutu...';
            fetch(tutuTestUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(tutuForm)
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                tutuFeedback.style.color = d.ok ? 'var(--fin-ok)' : 'var(--fin-err)';
                tutuFeedback.textContent = d.message || 'Teste finalizado.';
            })
            .finally(function() { tutuTestBtn.disabled = false; });
        });
    }
    if (tutuForm) {
        tutuForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetch(tutuSaveUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new FormData(tutuForm)
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.ok) {
                    tutuModal.hidden = true;
                    showToast(d.message || 'API Tutu salva!', false);
                    setTimeout(function() { window.location.reload(); }, 450);
                } else {
                    showToast(d.error || 'Erro ao salvar configuração.', true);
                }
            });
        });
    }
    if (tutuSyncBtn) {
        tutuSyncBtn.addEventListener('click', function() {
            var orig = tutuSyncBtn.innerHTML;
            tutuSyncBtn.disabled = true;
            tutuSyncBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Sincronizando...';
            var fd = new FormData();
            fd.append(csrfParam, csrfToken);
            fd.append('month', currentMonth);
            fetch(tutuSyncUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                showToast(d.message || 'Sincronização concluída.', !d.ok);
                if (d.ok) setTimeout(function() { window.location.reload(); }, 600);
            })
            .finally(function() {
                tutuSyncBtn.disabled = false;
                tutuSyncBtn.innerHTML = orig;
            });
        });
    }
})();
JS);
?>
