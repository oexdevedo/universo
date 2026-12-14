<?php

use humhub\helpers\Html;
use humhub\modules\mentoria\Module;
use yii\helpers\Url;

/** @var string $viewMode */
/** @var string $q */
/** @var string $status */
/** @var string $phase */
/** @var string $alert */
/** @var humhub\modules\mentoria\models\MentoriaStudent[] $students */
/** @var int $totalCount */
/** @var int $activeCount */
/** @var humhub\modules\mentoria\models\MentoriaStudent[] $contractAlerts */
/** @var humhub\modules\mentoria\models\MentoriaStudent[] $evolutionAlerts */
/** @var float $totalSettled */
/** @var float $totalSavings */
/** @var int $avgEvolution */
/** @var array $tutuAuthCfg */
/** @var bool $isAdmin */
/** @var string $scope */

$statuses = Module::getStudentStatuses();
$phases = Module::getPhases();
$fmtMoney = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>

<div class="mentoria-page">
    <!-- Hero estilo CCRM azul/limpo -->
    <div class="mentoria-hero">
        <div class="mentoria-hero-copy">
            <span class="mentoria-eyebrow"><i class="fa fa-compass"></i> Programa 10 Meses • EX Devedor</span>
            <h1>Mentoria EX Devedor</h1>
            <p>Acompanhamento de alunos, medidor de evolução prática, protocolos por encontro, planos de ação editáveis e cofre de contratos.</p>
        </div>
        <div class="mentoria-hero-actions" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <?php if (!empty($isAdmin)): ?>
                <a href="<?= Url::to(['mentors']) ?>" class="mentoria-btn-secondary" title="Gerenciar equipe de mentores com acesso ao sistema">
                    <i class="fa fa-users"></i> Equipe de Mentores
                </a>
                <form method="post" action="<?= Url::to(['tutu-sync']) ?>" style="margin:0;">
                    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                    <button type="submit" class="mentoria-btn-secondary" title="Puxa os usuários cadastrados no Tutu como alunos da Mentoria e cria acesso na plataforma educacional">
                        <i class="fa fa-refresh"></i> Sincronizar Alunos do Tutu
                    </button>
                </form>
            <?php endif; ?>
            <a href="<?= Url::to(['create']) ?>" class="mentoria-btn-primary">
                <i class="fa fa-plus"></i> Novo Aluno
            </a>
        </div>
    </div>

    <?php if (!empty($isAdmin)): ?>
    <!-- Integração Tutu: Importar Alunos + Login com a mesma senha -->
    <details class="mentoria-card mentoria-tutu-panel" <?= (empty($tutuAuthCfg['api_configured']) || empty($tutuAuthCfg['has_anon_key'])) ? '' : '' ?>>
        <summary style="cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:12px; list-style:none;">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span class="mentoria-kpi-icon is-blue" style="width:36px; height:36px; font-size:0.95rem;"><i class="fa fa-plug"></i></span>
                <div>
                    <strong style="display:block; font-size:0.95rem;">Integração Tutu → Plataforma Educacional (Mesma Senha)</strong>
                    <span style="font-size:0.8rem; color:var(--modern-ink-muted);">
                        API de Usuários: <?= !empty($tutuAuthCfg['api_configured']) ? '<strong class="text-success">Conectada</strong>' : '<strong class="text-danger">Pendente</strong>' ?>
                        • Login com Mesma Senha (Supabase Auth): <?= !empty($tutuAuthCfg['has_anon_key']) ? '<strong class="text-success">Ativo</strong>' : '<strong class="text-danger">Informe a Anon Key</strong>' ?>
                        <?php if (!empty($tutuAuthCfg['last_sync_at'])): ?>
                            • Última sync: <?= date('d/m/Y H:i', (int)$tutuAuthCfg['last_sync_at']) ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <span class="mentoria-btn-secondary btn-xs"><i class="fa fa-cog"></i> Configurar Conexão Tutu</span>
        </summary>

        <div style="margin-top:1.1rem; padding-top:1.1rem; border-top:1px solid var(--modern-border);">
            <?php if (!empty($tutuAuthCfg['last_sync_status'])): ?>
                <div class="mentoria-banner is-info" style="margin-bottom:1rem;">
                    <i class="fa fa-info-circle"></i>
                    <div><strong>Última sincronização:</strong> <?= Html::encode($tutuAuthCfg['last_sync_status']) ?></div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= Url::to(['tutu-auth-save']) ?>">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                <div class="mentoria-grid-2">
                    <div>
                        <label>URL da API Admin do Tutu (Edge Function)</label>
                        <input type="url" name="tutu_api_url" class="form-control"
                               value="<?= Html::encode($tutuAuthCfg['api_url'] ?: 'https://ucdcjqvggqvjfkhpumdg.supabase.co/functions/v1/admin-ceo-api') ?>"
                               placeholder="https://ucdcjqvggqvjfkhpumdg.supabase.co/functions/v1/admin-ceo-api">
                    </div>
                    <div>
                        <label>Token da API Admin do Tutu (X-API-Key) <?= !empty($tutuAuthCfg['api_configured']) ? '• (já salvo, deixe vazio para manter)' : '' ?></label>
                        <input type="password" name="tutu_api_token" class="form-control" placeholder="Cole o X-API-Key do Tutu...">
                    </div>
                    <div>
                        <label>URL do Projeto Supabase (para Login com a Mesma Senha)</label>
                        <input type="url" name="tutu_supabase_url" class="form-control"
                               value="<?= Html::encode($tutuAuthCfg['supabase_url'] ?: 'https://ucdcjqvggqvjfkhpumdg.supabase.co') ?>"
                               placeholder="https://ucdcjqvggqvjfkhpumdg.supabase.co">
                    </div>
                    <div>
                        <label>Supabase Anon Key (pública do projeto Tutu) <?= !empty($tutuAuthCfg['has_anon_key']) ? '• (já salva, deixe vazio para manter)' : '' ?></label>
                        <input type="password" name="tutu_supabase_anon_key" class="form-control" placeholder="eyJhbGciOiJIUzI1NiIsInR5cCI6...">
                    </div>
                </div>
                <div style="margin-top:0.9rem; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                    <small style="color:var(--modern-ink-muted);">
                        Ao ativar, qualquer aluno do Tutu entra na tela de login normal desta plataforma usando o <strong>mesmo e-mail e senha do Tutu</strong>.
                    </small>
                    <button type="submit" class="mentoria-btn-primary">
                        <i class="fa fa-save"></i> Salvar Configuração Tutu
                    </button>
                </div>
            </form>
        </div>
    </details>
    <?php endif; ?>

    <!-- KPIs principais -->
    <div class="mentoria-kpi-grid">
        <div class="mentoria-kpi-card">
            <div class="mentoria-kpi-icon is-blue"><i class="fa fa-users"></i></div>
            <div>
                <span class="mentoria-kpi-val"><?= (int)$activeCount ?> <small>/ <?= (int)$totalCount ?></small></span>
                <span class="mentoria-kpi-lbl">Alunos em Mentoria</span>
            </div>
        </div>
        <div class="mentoria-kpi-card">
            <div class="mentoria-kpi-icon is-cyan"><i class="fa fa-tachometer"></i></div>
            <div>
                <span class="mentoria-kpi-val"><?= (int)$avgEvolution ?>%</span>
                <span class="mentoria-kpi-lbl">Evolução Média da Turma</span>
            </div>
        </div>
        <div class="mentoria-kpi-card">
            <div class="mentoria-kpi-icon is-green"><i class="fa fa-check-circle-o"></i></div>
            <div>
                <span class="mentoria-kpi-val"><?= $fmtMoney($totalSettled + $totalSavings) ?></span>
                <span class="mentoria-kpi-lbl">Dívidas Quitadas + Economia</span>
            </div>
        </div>
        <a href="<?= Url::to(['index', 'alert' => 'contract', 'view' => $viewMode]) ?>" class="mentoria-kpi-card <?= count($contractAlerts) > 0 ? 'is-alert' : '' ?>">
            <div class="mentoria-kpi-icon is-amber"><i class="fa fa-bell-o"></i></div>
            <div>
                <span class="mentoria-kpi-val"><?= count($contractAlerts) ?></span>
                <span class="mentoria-kpi-lbl">Contratos no Fim (&le; 30d)</span>
            </div>
        </a>
    </div>

    <!-- Alertas ativos (Fim de Contrato & Evolução abaixo do esperado) -->
    <?php if (!empty($contractAlerts) || !empty($evolutionAlerts)): ?>
        <div class="mentoria-alerts-bar">
            <?php if (!empty($contractAlerts)): ?>
                <div class="mentoria-alert-box is-warning">
                    <div class="mentoria-alert-title">
                        <i class="fa fa-clock-o"></i>
                        <strong>Atenção — Fim de Contrato Próximo ou Vencido (<?= count($contractAlerts) ?>):</strong>
                    </div>
                    <div class="mentoria-alert-chips">
                        <?php foreach ($contractAlerts as $ca): ?>
                            <?php $days = $ca->getDaysToContractEnd(); ?>
                            <a href="<?= Url::to(['view', 'id' => $ca->id]) ?>" class="mentoria-alert-chip">
                                <?= Html::encode($ca->name) ?>
                                <span><?= $days !== null && $days < 0 ? 'Vencido há ' . abs($days) . 'd' : 'Faltam ' . (int)$days . 'd' ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($evolutionAlerts)): ?>
                <div class="mentoria-alert-box is-danger">
                    <div class="mentoria-alert-title">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>Evolução Abaixo do Esperado para o Nível Atual (<?= count($evolutionAlerts) ?>):</strong>
                    </div>
                    <div class="mentoria-alert-chips">
                        <?php foreach ($evolutionAlerts as $ea): ?>
                            <a href="<?= Url::to(['view', 'id' => $ea->id]) ?>" class="mentoria-alert-chip">
                                <?= Html::encode($ea->name) ?>
                                <span>Mês <?= $ea->getCurrentMonthNumber() ?> • <?= $ea->getEvolutionScore() ?>% (esp. <?= $ea->getExpectedProgressPct() ?>%)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Barra de filtros -->
    <div class="mentoria-toolbar">
        <form method="get" action="<?= Url::to(['index']) ?>" class="mentoria-filter-form">
            <input type="hidden" name="view" value="<?= Html::encode($viewMode) ?>">
            <div class="mentoria-search-wrap">
                <i class="fa fa-search"></i>
                <input type="text" name="q" value="<?= Html::encode($q) ?>" placeholder="Buscar aluno por nome, cidade, profissão..." class="mentoria-input">
            </div>
            <select name="scope" class="mentoria-select">
                <option value="mine" <?= ($scope ?? 'all') === 'mine' ? 'selected' : '' ?>>Meus Alunos</option>
                <option value="all" <?= ($scope ?? 'all') === 'all' ? 'selected' : '' ?>>Todos os Alunos</option>
            </select>
            <select name="phase" class="mentoria-select">
                <option value="">Todas as Fases (10 Meses)</option>
                <?php foreach ($phases as $key => $p): ?>
                    <option value="<?= Html::encode($key) ?>" <?= $phase === $key ? 'selected' : '' ?>><?= Html::encode($p['short']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="mentoria-select">
                <option value="">Todos os Status</option>
                <?php foreach ($statuses as $key => $st): ?>
                    <option value="<?= Html::encode($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= Html::encode($st['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="alert" class="mentoria-select">
                <option value="">Todos os Alertas</option>
                <option value="contract" <?= $alert === 'contract' ? 'selected' : '' ?>>Fim de Contrato (&le;30d / Vencido)</option>
                <option value="evolution" <?= $alert === 'evolution' ? 'selected' : '' ?>>Evolução Abaixo do Esperado</option>
            </select>
            <button type="submit" class="mentoria-btn-secondary">Filtrar</button>
            <?php if ($q !== '' || $status !== '' || $phase !== '' || $alert !== ''): ?>
                <a href="<?= Url::to(['index', 'view' => $viewMode]) ?>" class="mentoria-clear-link">Limpar</a>
            <?php endif; ?>
        </form>

        <div class="mentoria-view-switch">
            <a href="<?= Url::to(['index', 'view' => 'board', 'q' => $q, 'status' => $status, 'phase' => $phase, 'alert' => $alert]) ?>"
               class="mentoria-switch-btn <?= $viewMode === 'board' ? 'is-active' : '' ?>">
                <i class="fa fa-th-large"></i> Cards
            </a>
            <a href="<?= Url::to(['index', 'view' => 'list', 'q' => $q, 'status' => $status, 'phase' => $phase, 'alert' => $alert]) ?>"
               class="mentoria-switch-btn <?= $viewMode === 'list' ? 'is-active' : '' ?>">
                <i class="fa fa-list"></i> Lista
            </a>
        </div>
    </div>

    <?php if (empty($students)): ?>
        <div class="mentoria-empty-state">
            <i class="fa fa-graduation-cap"></i>
            <h3>Nenhum aluno encontrado</h3>
            <p>Cadastre o primeiro mentorado para gerar automaticamente os 16 encontros da jornada de 10 meses e acompanhar a evolução.</p>
            <a href="<?= Url::to(['create']) ?>" class="mentoria-btn-primary"><i class="fa fa-plus"></i> Cadastrar Primeiro Aluno</a>
        </div>
    <?php elseif ($viewMode === 'board'): ?>
        <?php
        $grouped = [
            Module::PHASE_DEBTS => [],
            Module::PHASE_INVESTMENTS => [],
        ];
        foreach ($students as $s) {
            $grouped[$s->getCurrentPhase()][] = $s;
        }
        ?>
        <div class="mentoria-phases-grid">
            <?php foreach ($phases as $pKey => $pInfo): ?>
                <div class="mentoria-phase-col">
                    <div class="mentoria-phase-head" style="--phase-color: <?= Html::encode($pInfo['color']) ?>">
                        <div>
                            <span class="mentoria-phase-dot"></span>
                            <strong><?= Html::encode($pInfo['label']) ?></strong>
                        </div>
                        <span class="mentoria-count-pill"><?= count($grouped[$pKey]) ?></span>
                    </div>
                    <div class="mentoria-cards-list">
                        <?php if (empty($grouped[$pKey])): ?>
                            <div class="mentoria-col-empty">Nenhum aluno nesta fase com os filtros atuais.</div>
                        <?php else: ?>
                            <?php foreach ($grouped[$pKey] as $s): ?>
                                <?php
                                $evo = $s->getEvolutionScore();
                                $expected = $s->getExpectedProgressPct();
                                $evoSt = $s->getEvolutionStatus();
                                $days = $s->getDaysToContractEnd();
                                $doneEnc = $s->getCompletedEncountersCount();
                                $totalEnc = max(1, count($s->encounters));
                                $stInfo = $statuses[$s->status] ?? $statuses[Module::STATUS_ACTIVE];
                                ?>
                                <a href="<?= Url::to(['view', 'id' => $s->id]) ?>" class="mentoria-student-card">
                                    <div class="mentoria-card-top">
                                        <div class="mentoria-avatar"><?= Html::encode($s->getInitials()) ?></div>
                                        <div class="mentoria-card-id">
                                            <strong><?= Html::encode($s->name) ?></strong>
                                            <span>Mês <?= $s->getCurrentMonthNumber() ?> de <?= (int)$s->contract_months ?> • <?= Html::encode($s->profession ?: ($s->city ?: 'Mentorado')) ?></span>
                                        </div>
                                        <span class="mentoria-status-pill" style="--st-color: <?= Html::encode($stInfo['color']) ?>">
                                            <?= Html::encode($stInfo['label']) ?>
                                        </span>
                                    </div>

                                    <div class="mentoria-card-meter">
                                        <div class="mentoria-meter-row">
                                            <span>Medidor de Evolução</span>
                                            <strong style="color: <?= Html::encode($evoSt['color']) ?>"><?= $evo ?>% <small>(esp. <?= $expected ?>%)</small></strong>
                                        </div>
                                        <div class="mentoria-progress-track">
                                            <div class="mentoria-progress-fill" style="width: <?= $evo ?>%; background: <?= Html::encode($evoSt['color']) ?>"></div>
                                            <div class="mentoria-progress-marker" style="left: <?= $expected ?>%" title="Esperado para o Mês <?= $s->getCurrentMonthNumber() ?>: <?= $expected ?>%"></div>
                                        </div>
                                    </div>

                                    <div class="mentoria-card-metrics">
                                        <div>
                                            <small>Encontros</small>
                                            <strong><?= $doneEnc ?>/<?= $totalEnc ?></strong>
                                        </div>
                                        <div>
                                            <small>Quitado</small>
                                            <strong><?= $fmtMoney((float)$s->settled_debt_total) ?></strong>
                                        </div>
                                        <div>
                                            <small>Contrato</small>
                                            <strong class="<?= ($s->isContractExpired() || $s->isNearContractEnd(30)) ? 'text-danger' : '' ?>">
                                                <?php if ($days === null): ?>
                                                    —
                                                <?php elseif ($days < 0): ?>
                                                    Vencido
                                                <?php else: ?>
                                                    <?= $days ?>d
                                                <?php endif; ?>
                                            </strong>
                                        </div>
                                    </div>

                                    <div class="mentoria-card-foot">
                                        <span class="mentoria-evo-badge" style="--evo-color: <?= Html::encode($evoSt['color']) ?>">
                                            <?= Html::encode($evoSt['label']) ?>
                                        </span>
                                        <span class="mentoria-open-link">Abrir Painel <i class="fa fa-angle-right"></i></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="mentoria-table-card">
            <table class="mentoria-table">
                <thead>
                <tr>
                    <th>Aluno</th>
                    <th>Mês / Fase</th>
                    <th>Encontros</th>
                    <th>Dívidas Quitadas</th>
                    <th>Evolução vs. Esperado</th>
                    <th>Fim do Contrato</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $s): ?>
                    <?php
                    $evo = $s->getEvolutionScore();
                    $expected = $s->getExpectedProgressPct();
                    $evoSt = $s->getEvolutionStatus();
                    $days = $s->getDaysToContractEnd();
                    ?>
                    <tr>
                        <td>
                            <a href="<?= Url::to(['view', 'id' => $s->id]) ?>" class="mentoria-table-name">
                                <span class="mentoria-avatar is-sm"><?= Html::encode($s->getInitials()) ?></span>
                                <span>
                                    <strong><?= Html::encode($s->name) ?></strong>
                                    <small><?= Html::encode($s->whatsapp ?: $s->email ?: '') ?></small>
                                </span>
                            </a>
                        </td>
                        <td>Mês <?= $s->getCurrentMonthNumber() ?>/<?= (int)$s->contract_months ?> • <?= Html::encode($phases[$s->getCurrentPhase()]['short']) ?></td>
                        <td><?= $s->getCompletedEncountersCount() ?> / <?= count($s->encounters) ?></td>
                        <td><?= $fmtMoney((float)$s->settled_debt_total) ?></td>
                        <td>
                            <span class="mentoria-evo-badge" style="--evo-color: <?= Html::encode($evoSt['color']) ?>">
                                <?= $evo ?>% (esp. <?= $expected ?>%) — <?= Html::encode($evoSt['label']) ?>
                            </span>
                        </td>
                        <td>
                            <?= $s->contract_end_date ? date('d/m/Y', strtotime($s->contract_end_date)) : '—' ?>
                            <?php if ($days !== null && $days <= 30): ?>
                                <span class="mentoria-contract-tag <?= $days < 0 ? 'is-expired' : 'is-warn' ?>">
                                    <?= $days < 0 ? 'Vencido' : $days . 'd' ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <a href="<?= Url::to(['view', 'id' => $s->id]) ?>" class="mentoria-btn-secondary btn-xs">Abrir</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
