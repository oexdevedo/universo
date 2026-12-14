<?php

use humhub\helpers\Html;
use humhub\modules\mentoria\Module;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/** @var humhub\modules\mentoria\models\MentoriaStudent $student */
/** @var humhub\modules\mentoria\models\MentoriaEncounter[] $encounters */
/** @var humhub\modules\mentoria\models\MentoriaEncounter|null $activeEncounter */
/** @var humhub\modules\mentoria\models\MentoriaDocument[] $documents */
/** @var bool $hasContractDoc */
/** @var array $mentorGuide */

$statuses = Module::getStudentStatuses();
$encStatuses = Module::getEncounterStatuses();
$docCats = Module::getDocumentCategories();
$stInfo = $statuses[$student->status] ?? $statuses[Module::STATUS_ACTIVE];

$evoScore = $student->getEvolutionScore();
$expectedPct = $student->getExpectedProgressPct();
$evoStatus = $student->getEvolutionStatus();
$currentMonth = $student->getCurrentMonthNumber();
$daysToEnd = $student->getDaysToContractEnd();
$doneEnc = $student->getCompletedEncountersCount();
$totalEnc = max(1, count($encounters));

$fmtMoney = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>

<div class="mentoria-page">
    <div class="mentoria-top-nav">
        <a href="<?= Url::to(['index']) ?>" class="mentoria-back-link"><i class="fa fa-arrow-left"></i> Todos os Alunos</a>
        <div class="mentoria-top-actions">
            <a href="<?= Url::to(['update', 'id' => $student->id]) ?>" class="mentoria-btn-secondary">
                <i class="fa fa-pencil"></i> Editar Cadastro
            </a>
            <?= Html::a('<i class="fa fa-trash-o"></i> Excluir', ['delete', 'id' => $student->id], [
                'class' => 'mentoria-btn-danger-outline',
                'data-method' => 'post',
                'data-confirm' => 'Deseja realmente excluir este aluno e todos os seus encontros e documentos?',
            ]) ?>
        </div>
    </div>

    <!-- Alertas prioritários do aluno -->
    <?php if ($student->isContractExpired()): ?>
        <div class="mentoria-banner is-danger">
            <i class="fa fa-exclamation-circle"></i>
            <div>
                <strong>Contrato Vencido!</strong> O contrato encerrou em <?= date('d/m/Y', strtotime($student->contract_end_date)) ?> (há <?= abs((int)$daysToEnd) ?> dias). Avalie renovação ou conclusão da mentoria.
            </div>
        </div>
    <?php elseif ($student->isNearContractEnd(30)): ?>
        <div class="mentoria-banner is-warning">
            <i class="fa fa-bell"></i>
            <div>
                <strong>Contrato próximo do fim!</strong> Restam <strong><?= (int)$daysToEnd ?> dias</strong> (término em <?= date('d/m/Y', strtotime($student->contract_end_date)) ?>). Prepare o encontro de fechamento/sustentação ou renovação.
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$hasContractDoc): ?>
        <div class="mentoria-banner is-info">
            <i class="fa fa-file-text-o"></i>
            <div>
                <strong>Contrato ainda não arquivado:</strong> Faça o upload do contrato assinado na seção <em>Cofre de Contrato & Documentos</em> abaixo.
            </div>
        </div>
    <?php endif; ?>

    <!-- Header estilo CCRM -->
    <div class="mentoria-profile-header">
        <div class="mentoria-profile-main">
            <div class="mentoria-avatar is-lg"><?= Html::encode($student->getInitials()) ?></div>
            <div>
                <div class="mentoria-profile-badges">
                    <span class="mentoria-status-pill" style="--st-color: <?= Html::encode($stInfo['color']) ?>">
                        <?= Html::encode($stInfo['label']) ?>
                    </span>
                    <span class="mentoria-month-pill">Mês <?= $currentMonth ?> de <?= (int)$student->contract_months ?></span>
                    <span class="mentoria-evo-badge" style="--evo-color: <?= Html::encode($evoStatus['color']) ?>">
                        <?= Html::encode($evoStatus['label']) ?>
                    </span>
                </div>
                <h1><?= Html::encode($student->name) ?></h1>
                <p class="mentoria-profile-meta">
                    <?php if ($student->profession): ?><span><i class="fa fa-briefcase"></i> <?= Html::encode($student->profession) ?></span><?php endif; ?>
                    <?php if ($student->city): ?><span><i class="fa fa-map-marker"></i> <?= Html::encode($student->city) ?><?= $student->state ? '/' . Html::encode($student->state) : '' ?></span><?php endif; ?>
                    <?php if ($student->whatsapp): ?><span><i class="fa fa-whatsapp"></i> <?= Html::encode($student->whatsapp) ?></span><?php endif; ?>
                    <?php if ($student->email): ?><span><i class="fa fa-envelope-o"></i> <?= Html::encode($student->email) ?></span><?php endif; ?>
                    <span><i class="fa fa-calendar"></i> Contrato: <?= date('d/m/Y', strtotime($student->start_date)) ?> até <?= date('d/m/Y', strtotime($student->contract_end_date)) ?></span>
                </p>
            </div>
        </div>

        <div class="mentoria-profile-kpis">
            <div class="mentoria-pkpi">
                <strong style="color: <?= Html::encode($evoStatus['color']) ?>"><?= $evoScore ?>%</strong>
                <span>Evolução Real<br><small>Esperado: <?= $expectedPct ?>%</small></span>
            </div>
            <div class="mentoria-pkpi">
                <strong><?= $doneEnc ?>/<?= $totalEnc ?></strong>
                <span>Encontros<br><small>Concluídos</small></span>
            </div>
            <div class="mentoria-pkpi">
                <strong class="text-success"><?= $fmtMoney((float)$student->settled_debt_total) ?></strong>
                <span>Dívidas<br><small>Quitadas</small></span>
            </div>
            <div class="mentoria-pkpi">
                <strong class="text-primary"><?= $fmtMoney((float)$student->negotiated_savings_total) ?></strong>
                <span>Economia em<br><small>Negociações</small></span>
            </div>
        </div>
    </div>

    <!-- Medidor de Evolução + Indicadores Financeiros -->
    <div class="mentoria-two-col">
        <div class="mentoria-card">
            <div class="mentoria-card-head">
                <div>
                    <h2><i class="fa fa-tachometer"></i> Medidor de Evolução vs. Nível Esperado</h2>
                    <p>Compara aplicação prática dos protocolos (dívidas, planejamento, negociações e investimentos) com a meta do Mês <?= $currentMonth ?>.</p>
                </div>
                <span class="mentoria-evo-badge" style="--evo-color: <?= Html::encode($evoStatus['color']) ?>">
                    <?= $evoStatus['diff'] >= 0 ? '+' : '' ?><?= $evoStatus['diff'] ?> pts vs esperado
                </span>
            </div>

            <div class="mentoria-big-meter">
                <div class="mentoria-meter-row">
                    <span>Evolução Geral do Aluno: <strong><?= $evoScore ?>%</strong></span>
                    <span>Meta Esperada (Mês <?= $currentMonth ?>): <strong><?= $expectedPct ?>%</strong></span>
                </div>
                <div class="mentoria-progress-track is-lg">
                    <div class="mentoria-progress-fill" style="width: <?= $evoScore ?>%; background: <?= Html::encode($evoStatus['color']) ?>"></div>
                    <div class="mentoria-progress-marker" style="left: <?= $expectedPct ?>%" title="Esperado: <?= $expectedPct ?>%"></div>
                </div>
            </div>

            <?php $notesForm = ActiveForm::begin(['action' => ['save-notes', 'id' => $student->id]]); ?>
            <div class="mentoria-pillars-grid">
                <div class="mentoria-pillar-item">
                    <label>Planejamento Financeiro (0-100%)</label>
                    <input type="number" min="0" max="100" name="MentoriaStudent[score_planning]" value="<?= (int)$student->score_planning ?>" class="form-control">
                </div>
                <div class="mentoria-pillar-item">
                    <label>Execução de Dívidas (0-100%)</label>
                    <input type="number" min="0" max="100" name="MentoriaStudent[score_debts]" value="<?= (int)$student->score_debts ?>" class="form-control">
                </div>
                <div class="mentoria-pillar-item">
                    <label>Resultados em Negociações (0-100%)</label>
                    <input type="number" min="0" max="100" name="MentoriaStudent[score_negotiation]" value="<?= (int)$student->score_negotiation ?>" class="form-control">
                </div>
                <div class="mentoria-pillar-item">
                    <label>Prática em Investimentos (0-100%)</label>
                    <input type="number" min="0" max="100" name="MentoriaStudent[score_investments]" value="<?= (int)$student->score_investments ?>" class="form-control">
                </div>
            </div>

            <div class="mentoria-fin-mini-grid">
                <div>
                    <label>Dívida Inicial (R$)</label>
                    <input type="number" step="0.01" min="0" name="MentoriaStudent[initial_debt_total]" value="<?= Html::encode($student->initial_debt_total) ?>" class="form-control">
                </div>
                <div>
                    <label>Dívida Atual (R$)</label>
                    <input type="number" step="0.01" min="0" name="MentoriaStudent[current_debt_total]" value="<?= Html::encode($student->current_debt_total) ?>" class="form-control">
                </div>
                <div>
                    <label>Quitadas (R$)</label>
                    <input type="number" step="0.01" min="0" name="MentoriaStudent[settled_debt_total]" value="<?= Html::encode($student->settled_debt_total) ?>" class="form-control">
                </div>
                <div>
                    <label>Economia Negoc. (R$)</label>
                    <input type="number" step="0.01" min="0" name="MentoriaStudent[negotiated_savings_total]" value="<?= Html::encode($student->negotiated_savings_total) ?>" class="form-control">
                </div>
                <div>
                    <label>Reserva Emerg. (R$)</label>
                    <input type="number" step="0.01" min="0" name="MentoriaStudent[emergency_reserve]" value="<?= Html::encode($student->emergency_reserve) ?>" class="form-control">
                </div>
                <div>
                    <label>Patrimônio Investido (R$)</label>
                    <input type="number" step="0.01" min="0" name="MentoriaStudent[total_invested]" value="<?= Html::encode($student->total_invested) ?>" class="form-control">
                </div>
            </div>
        </div>

        <!-- Área de Anotações sobre o Aluno -->
        <div class="mentoria-card">
            <div class="mentoria-card-head">
                <div>
                    <h2><i class="fa fa-sticky-note-o"></i> Anotações & Dossiê do Aluno</h2>
                    <p>Registre perfil comportamental, crenças financeiras, contexto familiar e combinados importantes.</p>
                </div>
            </div>
            <textarea name="MentoriaStudent[mentor_notes]" rows="10" class="form-control mentoria-notes-area" placeholder="Anote aqui informações sobre o aluno, gatilhos emocionais, metas pessoais, dívidas críticas..."><?= Html::encode($student->mentor_notes) ?></textarea>
            <div class="mentoria-card-actions">
                <button type="submit" class="mentoria-btn-primary">
                    <i class="fa fa-save"></i> Salvar Indicadores & Anotações
                </button>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <!-- Jornada dos 10 Meses (16 Encontros) + Painel do Encontro Selecionado -->
    <div class="mentoria-journey-grid">
        <div class="mentoria-card mentoria-timeline-card">
            <div class="mentoria-card-head">
                <div>
                    <h2><i class="fa fa-calendar-check-o"></i> Encontros (10 Meses)</h2>
                    <p>Meses 1–3: 3x/mês (Dívidas) • Meses 4–10: 1x/mês (Investimentos)</p>
                </div>
            </div>

            <div class="mentoria-timeline-group-title">Fase 1 — Meses 1 a 3 (Planejamento, Dívidas & Negociação)</div>
            <div class="mentoria-encounter-list">
                <?php foreach ($encounters as $enc): ?>
                    <?php if ($enc->phase !== Module::PHASE_DEBTS) continue; ?>
                    <?php
                    $isActive = $activeEncounter && (int)$activeEncounter->id === (int)$enc->id;
                    $eSt = $encStatuses[$enc->status] ?? $encStatuses['pendente'];
                    ?>
                    <a href="<?= Url::to(['view', 'id' => $student->id, 'enc' => $enc->id]) ?>"
                       class="mentoria-enc-item <?= $isActive ? 'is-selected' : '' ?> status-<?= Html::encode($enc->status) ?>">
                        <div class="mentoria-enc-num">#<?= (int)$enc->encounter_number ?></div>
                        <div class="mentoria-enc-info">
                            <strong><?= Html::encode($enc->title) ?></strong>
                            <span>Mês <?= (int)$enc->month_number ?> • <?= Html::encode($eSt['label']) ?><?= $enc->action_plan_sent ? ' • Plano enviado' : '' ?></span>
                        </div>
                        <i class="fa <?= Html::encode($eSt['icon']) ?>"></i>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="mentoria-timeline-group-title" style="margin-top: 1rem;">Fase 2 — Meses 4 a 10 (Investimentos & Sustentação)</div>
            <div class="mentoria-encounter-list">
                <?php foreach ($encounters as $enc): ?>
                    <?php if ($enc->phase === Module::PHASE_DEBTS) continue; ?>
                    <?php
                    $isActive = $activeEncounter && (int)$activeEncounter->id === (int)$enc->id;
                    $eSt = $encStatuses[$enc->status] ?? $encStatuses['pendente'];
                    ?>
                    <a href="<?= Url::to(['view', 'id' => $student->id, 'enc' => $enc->id]) ?>"
                       class="mentoria-enc-item <?= $isActive ? 'is-selected' : '' ?> status-<?= Html::encode($enc->status) ?>">
                        <div class="mentoria-enc-num">#<?= (int)$enc->encounter_number ?></div>
                        <div class="mentoria-enc-info">
                            <strong><?= Html::encode($enc->title) ?></strong>
                            <span>Mês <?= (int)$enc->month_number ?> • <?= Html::encode($eSt['label']) ?><?= $enc->action_plan_sent ? ' • Plano enviado' : '' ?></span>
                        </div>
                        <i class="fa <?= Html::encode($eSt['icon']) ?>"></i>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Adicionar Encontro Extra -->
            <details class="mentoria-extra-enc">
                <summary><i class="fa fa-plus-circle"></i> Adicionar Encontro Extra</summary>
                <form method="post" action="<?= Url::to(['create-encounter', 'id' => $student->id]) ?>" class="mentoria-extra-form">
                    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                    <input type="text" name="title" class="form-control" placeholder="Título do encontro extra" required>
                    <div class="mentoria-grid-2" style="margin-top: 6px;">
                        <input type="number" name="month_number" min="1" max="24" value="<?= $currentMonth ?>" class="form-control" placeholder="Mês">
                        <input type="date" name="scheduled_at" class="form-control">
                    </div>
                    <button type="submit" class="mentoria-btn-secondary" style="margin-top: 8px; width: 100%;">Criar Encontro</button>
                </form>
            </details>
        </div>

        <!-- Detalhes do Encontro Ativo -->
        <div class="mentoria-card mentoria-encounter-detail">
            <?php if ($activeEncounter === null): ?>
                <p>Nenhum encontro selecionado.</p>
            <?php else: ?>
                <div class="mentoria-card-head">
                    <div>
                        <span class="mentoria-eyebrow">
                            Encontro #<?= (int)$activeEncounter->encounter_number ?> • Mês <?= (int)$activeEncounter->month_number ?> • Protocolo <?= Html::encode($activeEncounter->protocol_code ?: 'Padrão') ?>
                        </span>
                        <h2><?= Html::encode($activeEncounter->title) ?></h2>
                    </div>
                    <div class="mentoria-enc-head-actions">
                        <button type="button" class="mentoria-btn-secondary" id="mentoria-copy-plan">
                            <i class="fa fa-copy"></i> Copiar Plano p/ WhatsApp
                        </button>
                        <a href="<?= Url::to(['print-action-plan', 'id' => $activeEncounter->id]) ?>" target="_blank" class="mentoria-btn-secondary">
                            <i class="fa fa-print"></i> Imprimir / PDF
                        </a>
                    </div>
                </div>

                <!-- Protocolo do Mentor + Pontos de Atenção -->
                <div class="mentoria-protocol-grid">
                    <div class="mentoria-protocol-box">
                        <h4><i class="fa fa-book"></i> Protocolo do Mentor (Guia da Sessão)</h4>
                        <div class="mentoria-pre"><?= Html::encode($activeEncounter->mentor_protocol) ?></div>
                    </div>
                    <div class="mentoria-attention-box">
                        <h4><i class="fa fa-exclamation-triangle"></i> Pontos de Atenção para Focar</h4>
                        <div class="mentoria-pre"><?= Html::encode($activeEncounter->attention_points) ?></div>
                    </div>
                </div>

                <?php $encForm = ActiveForm::begin(['action' => ['save-encounter', 'id' => $activeEncounter->id]]); ?>
                <div class="mentoria-enc-edit-section">
                    <div class="mentoria-grid-3">
                        <div>
                            <label>Status do Encontro</label>
                            <select name="MentoriaEncounter[status]" class="form-control">
                                <?php foreach ($encStatuses as $k => $st): ?>
                                    <option value="<?= Html::encode($k) ?>" <?= $activeEncounter->status === $k ? 'selected' : '' ?>><?= Html::encode($st['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label>Data Agendada</label>
                            <input type="date" name="MentoriaEncounter[scheduled_at]" value="<?= Html::encode($activeEncounter->scheduled_at) ?>" class="form-control">
                        </div>
                        <div>
                            <label>Data de Conclusão</label>
                            <input type="date" name="MentoriaEncounter[completed_at]" value="<?= Html::encode($activeEncounter->completed_at) ?>" class="form-control">
                        </div>
                    </div>

                    <div class="mentoria-action-plan-box">
                        <div class="mentoria-ap-header">
                            <label for="action-plan-textarea"><i class="fa fa-paper-plane-o"></i> Plano de Ação para Enviar ao Aluno (editável pelo mentor)</label>
                            <label class="mentoria-checkbox-inline">
                                <input type="hidden" name="MentoriaEncounter[action_plan_sent]" value="0">
                                <input type="checkbox" name="MentoriaEncounter[action_plan_sent]" value="1" <?= $activeEncounter->action_plan_sent ? 'checked' : '' ?>>
                                Plano já enviado ao aluno
                            </label>
                        </div>
                        <textarea id="action-plan-textarea" name="MentoriaEncounter[action_plan]" rows="9" class="form-control"><?= Html::encode($activeEncounter->action_plan) ?></textarea>
                    </div>

                    <div class="mentoria-grid-3" style="margin-top: 12px;">
                        <div>
                            <label>Dívida Quitada neste Encontro (R$)</label>
                            <input type="number" step="0.01" min="0" name="MentoriaEncounter[debt_settled_in_session]" value="<?= Html::encode($activeEncounter->debt_settled_in_session) ?>" class="form-control">
                        </div>
                        <div>
                            <label>Economia Obtida em Negociação (R$)</label>
                            <input type="number" step="0.01" min="0" name="MentoriaEncounter[savings_in_session]" value="<?= Html::encode($activeEncounter->savings_in_session) ?>" class="form-control">
                        </div>
                        <div>
                            <label>Avaliação de Evolução (0 a 5)</label>
                            <select name="MentoriaEncounter[knowledge_rating]" class="form-control">
                                <?php for ($r = 0; $r <= 5; $r++): ?>
                                    <option value="<?= $r ?>" <?= (int)$activeEncounter->knowledge_rating === $r ? 'selected' : '' ?>>
                                        <?= $r === 0 ? 'Não avaliado' : $r . ' / 5' ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mentoria-grid-2" style="margin-top: 12px;">
                        <div>
                            <label>Anotações do Mentor neste Encontro</label>
                            <textarea name="MentoriaEncounter[mentor_notes]" rows="3" class="form-control" placeholder="Como o aluno reagiu, bloqueios percebidos..."><?= Html::encode($activeEncounter->mentor_notes) ?></textarea>
                        </div>
                        <div>
                            <label>Resultados Práticos Observados</label>
                            <textarea name="MentoriaEncounter[practical_result]" rows="3" class="form-control" placeholder="Planilha entregue, acordo fechado, aporte realizado..."><?= Html::encode($activeEncounter->practical_result) ?></textarea>
                        </div>
                    </div>

                    <div class="mentoria-card-actions">
                        <button type="submit" class="mentoria-btn-primary">
                            <i class="fa fa-check"></i> Salvar Encontro & Atualizar Evolução
                        </button>
                    </div>
                </div>
                <?php ActiveForm::end(); ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cofre de Contrato & Documentos que alimentam o Medidor de Evolução -->
    <div class="mentoria-two-col">
        <div class="mentoria-card">
            <div class="mentoria-card-head">
                <div>
                    <h2><i class="fa fa-folder-open-o"></i> Cofre de Contrato & Documentos do Aluno</h2>
                    <p>Arquive o contrato, planilhas Raio X, acordos de dívida, comprovantes de quitação e extratos de investimentos.</p>
                </div>
            </div>

            <form method="post" action="<?= Url::to(['upload-document', 'id' => $student->id]) ?>" enctype="multipart/form-data" class="mentoria-upload-box">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                <div class="mentoria-grid-2">
                    <div>
                        <label>Categoria do Arquivo</label>
                        <select name="category" class="form-control">
                            <?php foreach ($docCats as $ck => $cv): ?>
                                <option value="<?= Html::encode($ck) ?>"><?= Html::encode($cv['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Título / Descrição Curta</label>
                        <input type="text" name="title" class="form-control" placeholder="Ex.: Acordo Cartão Nubank / Contrato Assinado">
                    </div>
                    <div>
                        <label>Valor Quitado neste Documento (R$, opcional)</label>
                        <input type="number" step="0.01" min="0" name="impact_debt_settled" value="0" class="form-control">
                    </div>
                    <div>
                        <label>Economia Obtida na Negociação (R$, opcional)</label>
                        <input type="number" step="0.01" min="0" name="impact_savings" value="0" class="form-control">
                    </div>
                </div>
                <div class="mentoria-upload-row">
                    <input type="file" name="document_file" required class="form-control">
                    <button type="submit" class="mentoria-btn-primary"><i class="fa fa-upload"></i> Enviar Arquivo</button>
                </div>
            </form>

            <div class="mentoria-doc-list">
                <?php if (empty($documents)): ?>
                    <div class="mentoria-col-empty">Nenhum documento arquivado ainda.</div>
                <?php else: ?>
                    <?php foreach ($documents as $doc): ?>
                        <?php $catInfo = $docCats[$doc->category] ?? $docCats['outros']; ?>
                        <div class="mentoria-doc-item">
                            <div class="mentoria-doc-icon"><i class="fa <?= Html::encode($catInfo['icon']) ?>"></i></div>
                            <div class="mentoria-doc-info">
                                <strong><?= Html::encode($doc->title) ?></strong>
                                <span>
                                    <?= Html::encode($catInfo['label']) ?> • <?= Html::encode($doc->file_name) ?> (<?= Html::encode($doc->getFormattedSize()) ?>) • <?= date('d/m/Y', (int)$doc->created_at) ?>
                                    <?php if ((float)$doc->impact_debt_settled > 0 || (float)$doc->impact_savings > 0): ?>
                                        • <strong class="text-success">Quitado: <?= $fmtMoney((float)$doc->impact_debt_settled) ?> | Economia: <?= $fmtMoney((float)$doc->impact_savings) ?></strong>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="mentoria-doc-actions">
                                <a href="<?= Url::to(['download-document', 'id' => $doc->id]) ?>" class="mentoria-btn-secondary btn-xs" title="Baixar">
                                    <i class="fa fa-download"></i>
                                </a>
                                <?= Html::a('<i class="fa fa-trash-o"></i>', ['delete-document', 'id' => $doc->id], [
                                    'class' => 'mentoria-btn-danger-outline btn-xs',
                                    'data-method' => 'post',
                                    'data-confirm' => 'Remover este documento?',
                                    'title' => 'Excluir',
                                ]) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Guia Rápido do Mentor (1.0.0 Mentor) -->
        <div class="mentoria-card">
            <div class="mentoria-card-head">
                <div>
                    <h2><i class="fa fa-shield"></i> Guia Rápido do Mentor EX Devedor</h2>
                    <p>Referência permanente dos protocolos de postura e condução.</p>
                </div>
            </div>
            <div class="mentoria-guide-sections">
                <?php foreach ($mentorGuide as $gKey => $gData): ?>
                    <div class="mentoria-guide-block is-<?= Html::encode($gKey) ?>">
                        <h4><?= Html::encode($gData['title']) ?></h4>
                        <ul>
                            <?php foreach ($gData['items'] as $item): ?>
                                <li><?= Html::encode($item) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php $this->registerJsBlock("
$(document).off('click.mentoriaCopy').on('click.mentoriaCopy', '#mentoria-copy-plan', function () {
    var el = document.getElementById('action-plan-textarea');
    if (!el) { return; }
    navigator.clipboard.writeText(el.value).then(function () {
        alert('Plano de Ação copiado! Pronto para enviar no WhatsApp.');
    });
});
"); ?>
