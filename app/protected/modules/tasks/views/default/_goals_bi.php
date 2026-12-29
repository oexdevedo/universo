<?php

use yii\helpers\Url;

/* @var $this \humhub\components\View */

$crmUrl = Url::to(['/crm/default/index']);
$tutuUrl = Url::to(['/tutu/default/index']);
$finUrl = Url::to(['/finance/default/index']);
$tasksUrl = Url::to(['/tasks/default/index']);
?>

<div class="bi27-wrap" id="bi27-root">
    <header class="bi27-topbar">
        <div class="bi27-brand-block">
            <span class="bi27-eyebrow">Ex Devedor · Painel BI Estratégico 2027 (v2)</span>
            <h2>Acompanhamento de Metas, Públicos, Receita &amp; OKRs</h2>
            <p>Visão Anual, Trimestral e Mês a Mês · Comparativo B2B × Mentores × SVA × B2C (Lucro &amp; Gasto de Energia)</p>
        </div>
        <div class="bi27-controls">
            <div class="bi27-pill-group" id="bi27-period-filter">
                <button type="button" class="bi27-pill-btn active" data-period="ALL">Ano 2027</button>
                <button type="button" class="bi27-pill-btn" data-period="Q1">Q1 (Jan–Mar)</button>
                <button type="button" class="bi27-pill-btn" data-period="Q2">Q2 (Abr–Jun)</button>
                <button type="button" class="bi27-pill-btn" data-period="Q3">Q3 (Jul–Set)</button>
                <button type="button" class="bi27-pill-btn" data-period="Q4">Q4 (Out–Dez)</button>
            </div>
            <button type="button" class="bi27-action-btn" id="bi27-btn-export">
                <i class="fa fa-download" aria-hidden="true"></i> Exportar CSV
            </button>
            <button type="button" class="bi27-action-btn" id="bi27-btn-reset">
                <i class="fa fa-undo" aria-hidden="true"></i> Resetar Realizado
            </button>
        </div>
    </header>

    <div class="bi27-body">
        <!-- KPI SUMMARY -->
        <section class="bi27-kpi-grid" id="bi27-kpi-grid"></section>

        <!-- TRIGGERS (FASE 1, 2, 3, 4) -->
        <section class="bi27-card">
            <div class="bi27-card-head">
                <div>
                    <div class="bi27-card-title">Termômetro de Fases — Contratações &amp; Pró-labore 2027</div>
                    <div class="bi27-card-desc">Ordem oficial: Fase 1 (Bolsista R$ 0) → Fase 2 (Dev Full + Comercial) → Fase 3 (+ Marketing Interno) → Fase 4 (Pró-labore R$ 12k + Suporte)</div>
                </div>
            </div>
            <div class="bi27-triggers-grid" id="bi27-triggers-grid"></div>
        </section>

        <!-- AUDIENCE COMPARISON: B2B vs MENTORES vs SVA vs B2C -->
        <section class="bi27-card">
            <div class="bi27-card-head">
                <div>
                    <div class="bi27-card-title">Comparativo por Público — Qual Público Vale Mais a Pena Vender? (Lucro × Gasto de Energia)</div>
                    <div class="bi27-card-desc">Preencha o realizado de vendas, receita, custo direto e o gasto de energia (1 = muito leve · 5 = muito desgastante) para comparar rentabilidade por esforço.</div>
                </div>
                <span class="bi27-badge ok" id="bi27-best-audience">Melhor Retorno/Energia: —</span>
            </div>
            <div class="bi27-table-wrap">
                <table class="bi27-table">
                    <thead>
                        <tr>
                            <th>Público / Canal</th>
                            <th>Meta 2027</th>
                            <th>Real. Clientes</th>
                            <th>Receita Real. (R$)</th>
                            <th>Custo Direto Real. (R$)</th>
                            <th>Lucro Líquido (após 6%)</th>
                            <th>Margem %</th>
                            <th>Gasto de Energia (1–5)</th>
                            <th>Retorno por Energia</th>
                        </tr>
                    </thead>
                    <tbody id="bi27-audience-tbody"></tbody>
                </table>
            </div>
        </section>

        <!-- CHARTS -->
        <section class="bi27-charts-grid">
            <div class="bi27-card">
                <div class="bi27-card-head">
                    <div>
                        <div class="bi27-card-title">Evolução Financeira Mês a Mês — Meta vs. Realizado vs. Custos Fixos</div>
                        <div class="bi27-card-desc">Linha tracejada verde-limão marca o gatilho de R$ 30.000/mês (liberação da Fase 4 — Pró-labore)</div>
                    </div>
                    <div class="bi27-legend">
                        <span><i class="bi27-dot" style="background:#2b44cc"></i>Meta Receita</span>
                        <span><i class="bi27-dot" style="background:#10b981"></i>Realizado</span>
                        <span><i class="bi27-dot" style="background:#ef4444"></i>Custo Fixo</span>
                    </div>
                </div>
                <div id="bi27-rev-chart"></div>
            </div>

            <div class="bi27-card">
                <div class="bi27-card-head">
                    <div>
                        <div class="bi27-card-title">Curva de Crescimento de Vidas Ativas (Meta: 2.000+)</div>
                        <div class="bi27-card-desc">Evolução acumulada de usuários ativos (B2B + SVA + Mentores + B2C)</div>
                    </div>
                    <div class="bi27-legend">
                        <span><i class="bi27-dot" style="background:#2b44cc"></i>Meta Vidas</span>
                        <span><i class="bi27-dot" style="background:#84cc16"></i>Realizado</span>
                    </div>
                </div>
                <div id="bi27-vidas-chart"></div>
            </div>
        </section>

        <!-- MONTHLY EDITABLE TABLE -->
        <section class="bi27-card">
            <div class="bi27-card-head">
                <div>
                    <div class="bi27-card-title">Acompanhamento Mês a Mês — Empresas B2B, Mentores, Vidas &amp; Receita</div>
                    <div class="bi27-card-desc">Os valores digitados nas colunas azuis ("Real.") são salvos automaticamente no navegador e atualizam os gráficos.</div>
                </div>
                <span class="bi27-badge blue" id="bi27-period-badge">Exibindo: Ano Completo (Jan–Dez/2027)</span>
            </div>
            <div class="bi27-table-wrap">
                <table class="bi27-table">
                    <thead>
                        <tr>
                            <th>Mês</th>
                            <th>Tri</th>
                            <th>Fase</th>
                            <th>Meta B2B</th>
                            <th>Real. B2B</th>
                            <th>Meta Ment.</th>
                            <th>Real. Ment.</th>
                            <th>Meta Vidas</th>
                            <th>Real. Vidas</th>
                            <th>Meta Receita</th>
                            <th>Real. Receita (R$)</th>
                            <th>Custo Fixo</th>
                            <th>% Meta</th>
                        </tr>
                    </thead>
                    <tbody id="bi27-monthly-tbody"></tbody>
                </table>
            </div>
        </section>

        <!-- OKRs & EVENTS -->
        <section class="bi27-bottom-grid">
            <div class="bi27-card">
                <div class="bi27-card-head">
                    <div>
                        <div class="bi27-card-title">OKRs, Entregas &amp; Marcos Críticos de 2027</div>
                        <div class="bi27-card-desc">Inclui Rainhas único (20/03), Dia do Ex (30/07) e Corrida dos Boletos (31/10)</div>
                    </div>
                    <span class="bi27-badge ok" id="bi27-okr-badge">0% concluído</span>
                </div>
                <div id="bi27-okr-list"></div>
            </div>

            <div class="bi27-card">
                <div class="bi27-card-head">
                    <div>
                        <div class="bi27-card-title">Resumo Trimestral — Metas Consolidadas (Q1 a Q4)</div>
                        <div class="bi27-card-desc">Comparativo rápido de metas de receita, custos e eventos por trimestre</div>
                    </div>
                </div>
                <div class="bi27-table-wrap">
                    <table class="bi27-table">
                        <thead>
                            <tr>
                                <th>Tri</th>
                                <th>Meta Receita</th>
                                <th>Realizado</th>
                                <th>Fixo + Verbas</th>
                                <th>Marcos Principais</th>
                            </tr>
                        </thead>
                        <tbody id="bi27-quarter-tbody"></tbody>
                    </table>
                </div>
                <div class="bi27-integration-note">
                    <strong>Atalhos integrados no sistema:</strong><br/>
                    <strong>B2B / Mentores / SVA</strong> → <a href="<?= $crmUrl ?>">CRM</a> · <a href="<?= $tutuUrl ?>">Tutu Admin</a> &nbsp;|&nbsp;
                    <strong>Receita / Custos</strong> → <a href="<?= $finUrl ?>">Financeiro</a> &nbsp;|&nbsp;
                    <strong>OKRs &amp; Entregas</strong> → <a href="<?= $tasksUrl ?>">Quadros de Tarefas</a>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    var root = document.getElementById('bi27-root');
    if (!root || root.dataset.bi27Init === '1') return;
    root.dataset.bi27Init = '1';

    var STORAGE_KEY = 'exdevedor_bi_2027_v2';

    var BASE_MONTHS = [
        { id:'Jan', q:'Q1', fase:'Fase 1', metaEmp:1,  metaMent:0,  metaVidas:55,   metaRec:5160,  fixo:200,   verba:800,  nota:'Bolsista · Mapear' },
        { id:'Fev', q:'Q1', fase:'Fase 1', metaEmp:2,  metaMent:1,  metaVidas:120,  metaRec:7120,  fixo:200,   verba:800,  nota:'Protocolo LIEDF' },
        { id:'Mar', q:'Q1', fase:'Fase 1', metaEmp:3,  metaMent:3,  metaVidas:200,  metaRec:9490,  fixo:200,   verba:1800, nota:'Rainhas (20/03)' },
        { id:'Abr', q:'Q2', fase:'Fase 2', metaEmp:6,  metaMent:5,  metaVidas:365,  metaRec:21178, fixo:13300, verba:1500, nota:'Dev + Comercial' },
        { id:'Mai', q:'Q2', fase:'Fase 3', metaEmp:9,  metaMent:6,  metaVidas:915,  metaRec:32961, fixo:18200, verba:1800, nota:'1º SVA + Marketing' },
        { id:'Jun', q:'Q2', fase:'Fase 3', metaEmp:12, metaMent:8,  metaVidas:1080, metaRec:38148, fixo:18200, verba:1800, nota:'Bate >R$ 30k!' },
        { id:'Jul', q:'Q3', fase:'Fase 4', metaEmp:16, metaMent:10, metaVidas:1325, metaRec:48095, fixo:34100, verba:3500, nota:'Dia do Ex (30/07) + Pró-lab.' },
        { id:'Ago', q:'Q3', fase:'Fase 4', metaEmp:20, metaMent:12, metaVidas:1568, metaRec:54522, fixo:34100, verba:2500, nota:'Escala + Suporte' },
        { id:'Set', q:'Q3', fase:'Fase 4', metaEmp:25, metaMent:14, metaVidas:1850, metaRec:65729, fixo:34100, verba:3000, nota:'Renovações 2º Ciclo' },
        { id:'Out', q:'Q4', fase:'Fase 4', metaEmp:30, metaMent:16, metaVidas:2330, metaRec:79596, fixo:34100, verba:3000, nota:'2º SVA + Corrida (31/10)' },
        { id:'Nov', q:'Q4', fase:'Fase 4', metaEmp:35, metaMent:17, metaVidas:2595, metaRec:86980, fixo:34100, verba:3000, nota:'Campanha 13º' },
        { id:'Dez', q:'Q4', fase:'Fase 4', metaEmp:40, metaMent:18, metaVidas:2820, metaRec:94363, fixo:34100, verba:3000, nota:'Reserva + Plano 28' }
    ];

    var DEFAULT_AUDIENCES = [
        { id:'b2b',      name:'Empresas B2B (Corporativo)',  meta:'40 empresas (R$ 34/vida + Setup)',     clientes:0, rec:0, custo:0, energia:4 },
        { id:'mentores', name:'Mentores / Consultores Fin.', meta:'18 mentores (R$ 180 + R$ 14,90/al.)',  clientes:0, rec:0, custo:0, energia:2 },
        { id:'sva',      name:'SVA (Provedores / Clubes)',   meta:'2 contratos (2k–4k base · R$ 3,50)',   clientes:0, rec:0, custo:0, energia:2 },
        { id:'b2c',      name:'B2C Individual (PF)',         meta:'150 assinantes (R$ 119,90 / 6m)',      clientes:0, rec:0, custo:0, energia:3 }
    ];

    var DEFAULT_OKRS = [
        { id:'o1',  q:'Q1', title:'Fechar parte técnica do Tutu com Dev Bolsista (Jan–Mar · R$ 0)', meta:'Yuri · Jan–Mar/2027', done:false },
        { id:'o2',  q:'Q1', title:'Validar 6% Simples Nacional (Anexo III / Fator R) + Contrato B2B LGPD', meta:'Nayara · 08/01/2027', done:false },
        { id:'o3',  q:'Q1', title:'Mapear 30 decisores (ISPs/Hubs SVA + Sindicatos + PMEs DF) no CRM', meta:'Nayara · 12/01/2027', done:false },
        { id:'o4',  q:'Q1', title:'Credenciar Ex Devedor no Clube GDF, ACDF (Clube Mais Comércio) e MasterClin', meta:'Nayara · 15/01/2027', done:false },
        { id:'o5',  q:'Q1', title:'Fechar Instituto Esportivo Parceiro + protocolar Corrida na LIEDF (01/02)', meta:'Nayara · Fev/2027', done:false },
        { id:'o6',  q:'Q1', title:'Realizar o Rainhas 2027 (Edição Única em 20/03 · divulgação desde 25/01)', meta:'Nayara · 20/03/2027', done:false },
        { id:'o7',  q:'Q2', title:'Fechar 1º Contrato SVA (ISP) + 12 empresas B2B + 8 mentores → R$ 30k+/mês', meta:'Nayara & Comercial · Jun/2027', done:false },
        { id:'o8',  q:'Q2', title:'Ativar contratações na ordem: Fase 2 (Dev + Comercial) → Fase 3 (Marketing)', meta:'Sócios · Abr–Jun/2027', done:false },
        { id:'o9',  q:'Q3', title:'Ativar Fase 4: Pró-labore (R$ 6k + R$ 6k) + contratar 4º Suporte', meta:'Sócios · Jul/2027', done:false },
        { id:'o10', q:'Q3', title:'Realizar o Dia do Ex (30/07/2027) — evento proprietário de marca e comunidade', meta:'Nayara & Yuri · 30/07/2027', done:false },
        { id:'o11', q:'Q4', title:'Realizar Corrida dos Boletos (31/10/2027) com patrocínio incentivado', meta:'Ex Devedor · 31/10/2027', done:false },
        { id:'o12', q:'Q4', title:'Bater 2.000+ vidas ativas e formar Reserva de Emergência (R$ 100k)', meta:'Sócios · Dez/2027', done:false }
    ];

    function defaultState() {
        var actuals = {};
        BASE_MONTHS.forEach(function (m) { actuals[m.id] = { emp: 0, ment: 0, vidas: 0, rec: 0 }; });
        var okrs = {};
        DEFAULT_OKRS.forEach(function (o) { okrs[o.id] = o.done; });
        var audiences = {};
        DEFAULT_AUDIENCES.forEach(function (a) { audiences[a.id] = { clientes: a.clientes, rec: a.rec, custo: a.custo, energia: a.energia }; });
        return { actuals: actuals, okrs: okrs, audiences: audiences };
    }

    function loadState() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                var parsed = JSON.parse(raw);
                if (parsed && parsed.actuals && parsed.okrs && parsed.audiences) return parsed;
            }
        } catch (e) {}
        return defaultState();
    }

    function saveState() {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (e) {}
    }

    var state = loadState();
    var activePeriod = 'ALL';

    function fmtBRL(v) { return 'R$ ' + Math.round(v).toLocaleString('pt-BR'); }
    function fmtNum(v) { return Math.round(v).toLocaleString('pt-BR'); }

    function renderAll() {
        var viewMonths = activePeriod === 'ALL'
            ? BASE_MONTHS
            : BASE_MONTHS.filter(function (m) { return m.q === activePeriod; });

        var sumMetaRec = viewMonths.reduce(function (a, b) { return a + b.metaRec; }, 0);
        var sumRealRec = viewMonths.reduce(function (a, b) { return a + (Number(state.actuals[b.id] && state.actuals[b.id].rec) || 0); }, 0);
        var lastM = viewMonths[viewMonths.length - 1];
        var maxRealVidas = Math.max.apply(null, viewMonths.map(function (m) { return Number(state.actuals[m.id] && state.actuals[m.id].vidas) || 0; }).concat([0]));
        var maxRealEmp = Math.max.apply(null, viewMonths.map(function (m) { return Number(state.actuals[m.id] && state.actuals[m.id].emp) || 0; }).concat([0]));
        var maxRealMent = Math.max.apply(null, viewMonths.map(function (m) { return Number(state.actuals[m.id] && state.actuals[m.id].ment) || 0; }).concat([0]));
        var maxRealRecMonth = Math.max.apply(null, BASE_MONTHS.map(function (m) { return Number(state.actuals[m.id] && state.actuals[m.id].rec) || 0; }).concat([0]));

        var pctRec = sumMetaRec > 0 ? Math.min(100, Math.round((sumRealRec / sumMetaRec) * 100)) : 0;
        var pctVidas = lastM.metaVidas > 0 ? Math.min(100, Math.round((maxRealVidas / lastM.metaVidas) * 100)) : 0;
        var pctEmp = lastM.metaEmp > 0 ? Math.min(100, Math.round((maxRealEmp / lastM.metaEmp) * 100)) : 0;
        var pctMent = lastM.metaMent > 0 ? Math.min(100, Math.round((maxRealMent / lastM.metaMent) * 100)) : 0;
        var pctProlabore = Math.min(100, Math.round((maxRealRecMonth / 30000) * 100));

        // 1. KPIs
        document.getElementById('bi27-kpi-grid').innerHTML =
            '<div class="bi27-kpi accent">' +
                '<div class="bi27-kpi-label">Meta Receita (' + (activePeriod === 'ALL' ? '2027' : activePeriod) + ')</div>' +
                '<div class="bi27-kpi-val">' + fmtBRL(sumMetaRec) + '</div>' +
                '<div class="bi27-kpi-sub"><span>Realizado: <strong>' + fmtBRL(sumRealRec) + '</strong></span><span>' + pctRec + '%</span></div>' +
                '<div class="bi27-progress"><span style="width:' + pctRec + '%"></span></div>' +
            '</div>' +
            '<div class="bi27-kpi">' +
                '<div class="bi27-kpi-label">Empresas B2B (Alvo Fim)</div>' +
                '<div class="bi27-kpi-val">' + lastM.metaEmp + ' emp.</div>' +
                '<div class="bi27-kpi-sub"><span>Realizado: <strong>' + maxRealEmp + ' emp.</strong></span><span>' + pctEmp + '%</span></div>' +
                '<div class="bi27-progress"><span style="width:' + pctEmp + '%"></span></div>' +
            '</div>' +
            '<div class="bi27-kpi">' +
                '<div class="bi27-kpi-label">Mentores / Consultores</div>' +
                '<div class="bi27-kpi-val">' + lastM.metaMent + ' ment.</div>' +
                '<div class="bi27-kpi-sub"><span>Realizado: <strong>' + maxRealMent + ' ment.</strong></span><span>' + pctMent + '%</span></div>' +
                '<div class="bi27-progress"><span style="width:' + pctMent + '%;background:#7c3aed"></span></div>' +
            '</div>' +
            '<div class="bi27-kpi">' +
                '<div class="bi27-kpi-label">Vidas Ativas (Total)</div>' +
                '<div class="bi27-kpi-val">' + fmtNum(lastM.metaVidas) + '</div>' +
                '<div class="bi27-kpi-sub"><span>Realizado: <strong>' + fmtNum(maxRealVidas) + '</strong></span><span>' + pctVidas + '%</span></div>' +
                '<div class="bi27-progress"><span style="width:' + pctVidas + '%;background:#84cc16"></span></div>' +
            '</div>' +
            '<div class="bi27-kpi">' +
                '<div class="bi27-kpi-label">Gatilho Pró-labore (R$ 30k)</div>' +
                '<div class="bi27-kpi-val">' + fmtBRL(maxRealRecMonth) + '</div>' +
                '<div class="bi27-kpi-sub"><span>Alvo: R$ 30.000/mês</span><span>' + pctProlabore + '%</span></div>' +
                '<div class="bi27-progress"><span style="width:' + pctProlabore + '%;background:' + (pctProlabore >= 100 ? '#10b981' : '#f59e0b') + '"></span></div>' +
            '</div>';

        // 2. Triggers
        var triggers = [
            { name:'Fase 1 · Base Enxuta', target:200, desc:'Jan–Mar · Fixo R$ 200/mês · Somente Contabilidade Online + Dev Bolsista (R$ 0)', status: maxRealRecMonth >= 200 },
            { name:'Fase 2 · Dev + Comercial', target:15000, desc:'Fixo R$ 13.300/mês · IA R$ 2k + Contab. + 1º Dev Full (R$ 4,5k) + 2º Comercial (R$ 3k) + 4 Benefícios', status: maxRealRecMonth >= 15000 },
            { name:'Fase 3 · + Marketing', target:22000, desc:'Fixo R$ 18.200/mês · Entra 3º Marketing Interno (R$ 4k + R$ 900 benefício)', status: maxRealRecMonth >= 22000 },
            { name:'Fase 4 · Pró-labore + Sup.', target:30000, desc:'Fixo R$ 34.100/mês · Ativa Pró-labore (R$ 6k + R$ 6k) + 4º Suporte (R$ 3k)', status: maxRealRecMonth >= 30000 }
        ];
        document.getElementById('bi27-triggers-grid').innerHTML = triggers.map(function (t) {
            return '<div class="bi27-trigger' + (t.status ? ' reached' : '') + '">' +
                '<div class="bi27-trigger-top">' +
                    '<span class="bi27-trigger-name">' + t.name + '</span>' +
                    '<span class="bi27-badge' + (t.status ? ' ok' : '') + '">' + (t.status ? '✓ Liberado' : 'Alvo ' + fmtBRL(t.target)) + '</span>' +
                '</div>' +
                '<div class="bi27-trigger-detail">' + t.desc + '</div>' +
            '</div>';
        }).join('');

        // 3. Audience Comparison
        var bestName = '—', bestScore = -1;
        var energyLabels = { 1:'1 · Muito leve', 2:'2 · Leve', 3:'3 · Moderado', 4:'4 · Alto', 5:'5 · Muito alto' };
        var audBody = document.getElementById('bi27-audience-tbody');
        audBody.innerHTML = DEFAULT_AUDIENCES.map(function (a) {
            var cur = state.audiences[a.id] || { clientes:0, rec:0, custo:0, energia:a.energia };
            var lucro = (Number(cur.rec) || 0) * 0.94 - (Number(cur.custo) || 0);
            var margem = cur.rec > 0 ? Math.round((lucro / cur.rec) * 100) : 0;
            var score = cur.energia > 0 && lucro > 0 ? Math.round(lucro / cur.energia) : 0;
            if (score > bestScore && lucro > 0) { bestScore = score; bestName = a.name; }
            var opts = [1, 2, 3, 4, 5].map(function (n) {
                return '<option value="' + n + '"' + (Number(cur.energia) === n ? ' selected' : '') + '>' + energyLabels[n] + '</option>';
            }).join('');
            return '<tr>' +
                '<td><strong>' + a.name + '</strong></td>' +
                '<td class="bi27-muted-cell">' + a.meta + '</td>' +
                '<td><input class="bi27-num-input" type="number" min="0" data-aud="' + a.id + '" data-af="clientes" value="' + cur.clientes + '"></td>' +
                '<td><input class="bi27-num-input bi27-w94" type="number" min="0" step="100" data-aud="' + a.id + '" data-af="rec" value="' + cur.rec + '"></td>' +
                '<td><input class="bi27-num-input bi27-w90" type="number" min="0" step="100" data-aud="' + a.id + '" data-af="custo" value="' + cur.custo + '"></td>' +
                '<td style="font-weight:800;color:' + (lucro >= 0 ? '#065f46' : '#b91c1c') + '">' + fmtBRL(lucro) + '</td>' +
                '<td><span class="bi27-pct-pill ' + (margem >= 70 ? 'high' : (margem >= 30 ? 'mid' : 'low')) + '">' + margem + '%</span></td>' +
                '<td><select class="bi27-energy-select" data-aud="' + a.id + '" data-af="energia">' + opts + '</select></td>' +
                '<td><strong>' + (score > 0 ? fmtBRL(score) + '/pt' : '—') + '</strong></td>' +
            '</tr>';
        }).join('');
        document.getElementById('bi27-best-audience').textContent =
            bestScore > 0 ? ('🏆 Melhor Lucro/Energia: ' + bestName) : 'Preencha o realizado para comparar';

        audBody.querySelectorAll('[data-aud]').forEach(function (el) {
            el.addEventListener('change', function (e) {
                var id = e.target.getAttribute('data-aud');
                var f = e.target.getAttribute('data-af');
                state.audiences[id][f] = Number(e.target.value) || 0;
                saveState();
                renderAll();
            });
        });

        // 4. Charts
        renderRevenueChart(viewMonths);
        renderVidasChart(viewMonths);

        // 5. Monthly Table
        document.getElementById('bi27-period-badge').textContent =
            activePeriod === 'ALL' ? 'Exibindo: Ano Completo (Jan–Dez/2027)' : ('Exibindo: ' + activePeriod + ' de 2027');

        var tbody = document.getElementById('bi27-monthly-tbody');
        tbody.innerHTML = viewMonths.map(function (m) {
            var act = state.actuals[m.id] || { emp:0, ment:0, vidas:0, rec:0 };
            var pct = m.metaRec > 0 ? Math.round(((Number(act.rec) || 0) / m.metaRec) * 100) : 0;
            var cls = pct >= 90 ? 'high' : (pct >= 40 ? 'mid' : 'low');
            return '<tr>' +
                '<td><strong>' + m.id + '</strong><div class="bi27-sub-note">' + m.nota + '</div></td>' +
                '<td><span class="bi27-badge">' + m.q + '</span></td>' +
                '<td>' + m.fase + '</td>' +
                '<td>' + m.metaEmp + '</td>' +
                '<td><input class="bi27-num-input bi27-w60" type="number" min="0" data-m="' + m.id + '" data-f="emp" value="' + act.emp + '"></td>' +
                '<td>' + m.metaMent + '</td>' +
                '<td><input class="bi27-num-input bi27-w60" type="number" min="0" data-m="' + m.id + '" data-f="ment" value="' + act.ment + '"></td>' +
                '<td>' + fmtNum(m.metaVidas) + '</td>' +
                '<td><input class="bi27-num-input bi27-w70" type="number" min="0" data-m="' + m.id + '" data-f="vidas" value="' + act.vidas + '"></td>' +
                '<td><strong>' + fmtBRL(m.metaRec) + '</strong></td>' +
                '<td><input class="bi27-num-input bi27-w94" type="number" min="0" step="100" data-m="' + m.id + '" data-f="rec" value="' + act.rec + '"></td>' +
                '<td>' + fmtBRL(m.fixo) + '</td>' +
                '<td><span class="bi27-pct-pill ' + cls + '">' + pct + '%</span></td>' +
            '</tr>';
        }).join('') +
            '<tr class="bi27-total-row">' +
                '<td colspan="3">TOTAL / FIM PERÍODO</td>' +
                '<td>' + lastM.metaEmp + '</td>' +
                '<td>' + maxRealEmp + '</td>' +
                '<td>' + lastM.metaMent + '</td>' +
                '<td>' + maxRealMent + '</td>' +
                '<td>' + fmtNum(lastM.metaVidas) + '</td>' +
                '<td>' + fmtNum(maxRealVidas) + '</td>' +
                '<td>' + fmtBRL(sumMetaRec) + '</td>' +
                '<td>' + fmtBRL(sumRealRec) + '</td>' +
                '<td>' + fmtBRL(viewMonths.reduce(function (a, b) { return a + b.fixo; }, 0)) + '</td>' +
                '<td><span class="bi27-pct-pill ' + (pctRec >= 90 ? 'high' : (pctRec >= 40 ? 'mid' : 'low')) + '">' + pctRec + '%</span></td>' +
            '</tr>';

        tbody.querySelectorAll('.bi27-num-input').forEach(function (inp) {
            inp.addEventListener('change', function (e) {
                var m = e.target.getAttribute('data-m');
                var f = e.target.getAttribute('data-f');
                state.actuals[m][f] = Number(e.target.value) || 0;
                saveState();
                renderAll();
            });
        });

        // 6. OKRs
        var okrsToShow = activePeriod === 'ALL'
            ? DEFAULT_OKRS
            : DEFAULT_OKRS.filter(function (o) { return o.q === activePeriod; });
        var doneCount = okrsToShow.filter(function (o) { return !!state.okrs[o.id]; }).length;
        var okrPct = okrsToShow.length ? Math.round((doneCount / okrsToShow.length) * 100) : 0;
        document.getElementById('bi27-okr-badge').textContent = doneCount + '/' + okrsToShow.length + ' (' + okrPct + '%) concluídos';

        var okrList = document.getElementById('bi27-okr-list');
        okrList.innerHTML = okrsToShow.map(function (o) {
            var checked = !!state.okrs[o.id];
            return '<label class="bi27-okr-item' + (checked ? ' done' : '') + '">' +
                '<input type="checkbox" data-okr="' + o.id + '"' + (checked ? ' checked' : '') + '>' +
                '<div class="bi27-okr-text">' +
                    '<strong>[' + o.q + '] ' + o.title + '</strong>' +
                    '<div class="bi27-okr-meta">' + o.meta + '</div>' +
                '</div>' +
            '</label>';
        }).join('');

        okrList.querySelectorAll('[data-okr]').forEach(function (cb) {
            cb.addEventListener('change', function (e) {
                state.okrs[e.target.getAttribute('data-okr')] = e.target.checked;
                saveState();
                renderAll();
            });
        });

        // 7. Quarterly Summary
        var qMarcos = {
            Q1: 'Bolsista (R$0) · Protocolo LIEDF · Rainhas (20/03)',
            Q2: '1º SVA · Fase 2 (Dev+Com) → Fase 3 (Mkt) · Bater R$ 30k',
            Q3: 'Fase 4 (Pró-labore + Sup.) · Dia do Ex (30/07)',
            Q4: '2º SVA · Corrida dos Boletos (31/10) · Meta 2.000+'
        };
        document.getElementById('bi27-quarter-tbody').innerHTML = ['Q1', 'Q2', 'Q3', 'Q4'].map(function (q) {
            var qm = BASE_MONTHS.filter(function (m) { return m.q === q; });
            var mRec = qm.reduce(function (a, b) { return a + b.metaRec; }, 0);
            var rRec = qm.reduce(function (a, b) { return a + (Number(state.actuals[b.id] && state.actuals[b.id].rec) || 0); }, 0);
            var fTot = qm.reduce(function (a, b) { return a + b.fixo + b.verba; }, 0);
            return '<tr>' +
                '<td><strong>' + q + '</strong></td>' +
                '<td><strong>' + fmtBRL(mRec) + '</strong></td>' +
                '<td style="color:#10b981;font-weight:700">' + fmtBRL(rRec) + '</td>' +
                '<td>' + fmtBRL(fTot) + '</td>' +
                '<td class="bi27-wrap-cell">' + qMarcos[q] + '</td>' +
            '</tr>';
        }).join('');
    }

    function renderRevenueChart(months) {
        var W = 720, H = 260, padL = 56, padR = 16, padT = 18, padB = 34;
        var maxVal = Math.max.apply(null, [100000].concat(months.map(function (m) {
            return Math.max(m.metaRec, Number(state.actuals[m.id] && state.actuals[m.id].rec) || 0, m.fixo);
        })));
        var cw = (W - padL - padR) / months.length;
        function y(v) { return padT + (H - padT - padB) * (1 - v / maxVal); }

        var grid = '';
        for (var i = 0; i <= 4; i++) {
            var val = (maxVal / 4) * i;
            var yy = y(val);
            grid += '<line x1="' + padL + '" y1="' + yy + '" x2="' + (W - padR) + '" y2="' + yy + '" stroke="#e2e8f0" stroke-width="1"/>';
            grid += '<text x="' + (padL - 8) + '" y="' + (yy + 4) + '" text-anchor="end" font-size="10" fill="#64748b">' + Math.round(val / 1000) + 'k</text>';
        }
        var y30 = y(30000);
        grid += '<line x1="' + padL + '" y1="' + y30 + '" x2="' + (W - padR) + '" y2="' + y30 + '" stroke="#84cc16" stroke-width="2" stroke-dasharray="6,4"/>';
        grid += '<text x="' + (padL + 6) + '" y="' + (y30 - 6) + '" text-anchor="start" font-size="10" font-weight="700" fill="#4d7c0f">Gatilho Pró-labore (R$ 30k)</text>';

        var bars = '', fixoPts = [];
        months.forEach(function (m, idx) {
            var xCenter = padL + idx * cw + cw / 2;
            var bw = Math.min(22, cw * 0.34);
            var metaH = (H - padB) - y(m.metaRec);
            var realVal = Number(state.actuals[m.id] && state.actuals[m.id].rec) || 0;
            var realH = (H - padB) - y(realVal);

            bars += '<rect x="' + (xCenter - bw - 1) + '" y="' + y(m.metaRec) + '" width="' + bw + '" height="' + Math.max(1, metaH) + '" rx="4" fill="#2b44cc" opacity="0.88"><title>' + m.id + ' Meta: ' + fmtBRL(m.metaRec) + '</title></rect>';
            bars += '<rect x="' + (xCenter + 1) + '" y="' + y(realVal) + '" width="' + bw + '" height="' + Math.max(0, realH) + '" rx="4" fill="#10b981"><title>' + m.id + ' Realizado: ' + fmtBRL(realVal) + '</title></rect>';
            bars += '<text x="' + xCenter + '" y="' + (H - 12) + '" text-anchor="middle" font-size="11" font-weight="700" fill="#64748b">' + m.id + '</text>';
            fixoPts.push(xCenter + ',' + y(m.fixo));
        });

        var fixoLine = '<polyline points="' + fixoPts.join(' ') + '" fill="none" stroke="#ef4444" stroke-width="2.5" stroke-linejoin="round"/>';
        document.getElementById('bi27-rev-chart').innerHTML =
            '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;height:auto;display:block">' + grid + bars + fixoLine + '</svg>';
    }

    function renderVidasChart(months) {
        var W = 480, H = 260, padL = 46, padR = 16, padT = 18, padB = 34;
        var maxVal = Math.max.apply(null, [3000].concat(months.map(function (m) {
            return Math.max(m.metaVidas, Number(state.actuals[m.id] && state.actuals[m.id].vidas) || 0);
        })));
        var cw = (W - padL - padR) / months.length;
        function y(v) { return padT + (H - padT - padB) * (1 - v / maxVal); }

        var grid = '';
        for (var i = 0; i <= 4; i++) {
            var val = (maxVal / 4) * i;
            var yy = y(val);
            grid += '<line x1="' + padL + '" y1="' + yy + '" x2="' + (W - padR) + '" y2="' + yy + '" stroke="#e2e8f0" stroke-width="1"/>';
            grid += '<text x="' + (padL - 8) + '" y="' + (yy + 4) + '" text-anchor="end" font-size="10" fill="#64748b">' + Math.round(val) + '</text>';
        }
        var y2k = y(2000);
        grid += '<line x1="' + padL + '" y1="' + y2k + '" x2="' + (W - padR) + '" y2="' + y2k + '" stroke="#2b44cc" stroke-width="1.5" stroke-dasharray="5,4"/>';
        grid += '<text x="' + (padL + 6) + '" y="' + (y2k - 5) + '" text-anchor="start" font-size="10" font-weight="700" fill="#2b44cc">Meta 2.000 vidas</text>';

        var metaPts = [], realPts = [], labels = '', dots = '';
        months.forEach(function (m, idx) {
            var x = padL + idx * cw + cw / 2;
            var rv = Number(state.actuals[m.id] && state.actuals[m.id].vidas) || 0;
            metaPts.push(x + ',' + y(m.metaVidas));
            realPts.push(x + ',' + y(rv));
            dots += '<circle cx="' + x + '" cy="' + y(m.metaVidas) + '" r="3.5" fill="#2b44cc"><title>' + m.id + ' Meta: ' + m.metaVidas + ' vidas</title></circle>';
            if (rv > 0) dots += '<circle cx="' + x + '" cy="' + y(rv) + '" r="4" fill="#84cc16"><title>' + m.id + ' Realizado: ' + rv + ' vidas</title></circle>';
            labels += '<text x="' + x + '" y="' + (H - 12) + '" text-anchor="middle" font-size="10.5" font-weight="700" fill="#64748b">' + m.id + '</text>';
        });

        var mLine = '<polyline points="' + metaPts.join(' ') + '" fill="none" stroke="#2b44cc" stroke-width="2.5"/>';
        var rLine = '<polyline points="' + realPts.join(' ') + '" fill="none" stroke="#84cc16" stroke-width="2.5"/>';
        document.getElementById('bi27-vidas-chart').innerHTML =
            '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;height:auto;display:block">' + grid + mLine + rLine + dots + labels + '</svg>';
    }

    root.querySelectorAll('#bi27-period-filter .bi27-pill-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            root.querySelectorAll('#bi27-period-filter .bi27-pill-btn').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            activePeriod = btn.getAttribute('data-period') || 'ALL';
            renderAll();
        });
    });

    var resetBtn = document.getElementById('bi27-btn-reset');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (!window.confirm('Zerar os valores Realizados e checkboxes salvos?')) return;
            try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
            state = defaultState();
            renderAll();
        });
    }

    var exportBtn = document.getElementById('bi27-btn-export');
    if (exportBtn) {
        exportBtn.addEventListener('click', function () {
            var rows = [['Mes','Trimestre','Fase','Meta_B2B','Real_B2B','Meta_Mentores','Real_Mentores','Meta_Vidas','Real_Vidas','Meta_Receita','Real_Receita','Custo_Fixo']];
            BASE_MONTHS.forEach(function (m) {
                var a = state.actuals[m.id] || { emp:0, ment:0, vidas:0, rec:0 };
                rows.push([m.id, m.q, m.fase, m.metaEmp, a.emp, m.metaMent, a.ment, m.metaVidas, a.vidas, m.metaRec, a.rec, m.fixo]);
            });
            var csv = rows.map(function (r) { return r.join(';'); }).join('\n');
            var blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'ExDevedor_BI_Planejamento_2027_v2.csv';
            a.click();
        });
    }

    renderAll();
})();
JS);
?>
