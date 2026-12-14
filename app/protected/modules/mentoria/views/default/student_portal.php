<?php

use humhub\helpers\Html;
use humhub\modules\mentoria\Module;
use yii\helpers\Url;

/** @var humhub\modules\mentoria\models\MentoriaStudent|null $student */
/** @var humhub\modules\mentoria\models\MentoriaEncounter[] $encounters */
/** @var humhub\modules\mentoria\models\MentoriaDocument[] $documents */

$encStatuses = Module::getEncounterStatuses();
$docCats = Module::getDocumentCategories();
$fmtMoney = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>

<div class="mentoria-page">
    <div class="mentoria-hero">
        <div class="mentoria-hero-copy">
            <span class="mentoria-eyebrow"><i class="fa fa-graduation-cap"></i> Plataforma Educacional • EX Devedor</span>
            <h1>Minha Jornada na Mentoria</h1>
            <p>Acompanhe sua evolução nos 10 meses, acesse os planos de ação de cada encontro e baixe seus documentos.</p>
        </div>
    </div>

    <?php if ($student === null): ?>
        <div class="mentoria-empty-state">
            <i class="fa fa-compass"></i>
            <h3>Seu acompanhamento ainda não foi vinculado</h3>
            <p>Fale com seu mentor para ativar o seu cadastro da Mentoria EX Devedor com o e-mail <strong><?= Html::encode(Yii::$app->user->identity->email ?? '') ?></strong>.</p>
        </div>
    <?php else: ?>
        <?php
        $evoScore = $student->getEvolutionScore();
        $expectedPct = $student->getExpectedProgressPct();
        $evoStatus = $student->getEvolutionStatus();
        $currentMonth = $student->getCurrentMonthNumber();
        $doneEnc = $student->getCompletedEncountersCount();
        $totalEnc = max(1, count($encounters));
        ?>

        <div class="mentoria-kpi-grid">
            <div class="mentoria-kpi-card">
                <div class="mentoria-kpi-icon is-blue"><i class="fa fa-tachometer"></i></div>
                <div>
                    <span class="mentoria-kpi-val" style="color: <?= Html::encode($evoStatus['color']) ?>"><?= $evoScore ?>%</span>
                    <span class="mentoria-kpi-lbl">Sua Evolução (Meta Mês <?= $currentMonth ?>: <?= $expectedPct ?>%)</span>
                </div>
            </div>
            <div class="mentoria-kpi-card">
                <div class="mentoria-kpi-icon is-cyan"><i class="fa fa-calendar-check-o"></i></div>
                <div>
                    <span class="mentoria-kpi-val"><?= $doneEnc ?> <small>/ <?= $totalEnc ?></small></span>
                    <span class="mentoria-kpi-lbl">Encontros Concluídos</span>
                </div>
            </div>
            <div class="mentoria-kpi-card">
                <div class="mentoria-kpi-icon is-green"><i class="fa fa-check-circle-o"></i></div>
                <div>
                    <span class="mentoria-kpi-val"><?= $fmtMoney((float)$student->settled_debt_total) ?></span>
                    <span class="mentoria-kpi-lbl">Dívidas Quitadas</span>
                </div>
            </div>
            <div class="mentoria-kpi-card">
                <div class="mentoria-kpi-icon is-amber"><i class="fa fa-line-chart"></i></div>
                <div>
                    <span class="mentoria-kpi-val"><?= $fmtMoney((float)$student->total_invested + (float)$student->emergency_reserve) ?></span>
                    <span class="mentoria-kpi-lbl">Reserva + Investido</span>
                </div>
            </div>
        </div>

        <div class="mentoria-two-col">
            <div class="mentoria-card">
                <div class="mentoria-card-head">
                    <div>
                        <h2><i class="fa fa-list-alt"></i> Seus Encontros & Planos de Ação</h2>
                        <p>Clique em Imprimir / PDF para baixar o plano de ação de cada encontro.</p>
                    </div>
                </div>
                <div class="mentoria-encounter-list">
                    <?php foreach ($encounters as $enc): ?>
                        <?php $eSt = $encStatuses[$enc->status] ?? $encStatuses['pendente']; ?>
                        <div class="mentoria-doc-item">
                            <div class="mentoria-enc-num" style="<?= $enc->status === 'concluido' ? 'background:#16a34a;color:#fff;' : '' ?>">#<?= (int)$enc->encounter_number ?></div>
                            <div class="mentoria-doc-info">
                                <strong><?= Html::encode($enc->title) ?></strong>
                                <span>Mês <?= (int)$enc->month_number ?> • <?= Html::encode($eSt['label']) ?><?= $enc->scheduled_at ? ' • ' . date('d/m/Y', strtotime($enc->scheduled_at)) : '' ?></span>
                            </div>
                            <div class="mentoria-doc-actions">
                                <a href="<?= Url::to(['print-action-plan', 'id' => $enc->id]) ?>" target="_blank" class="mentoria-btn-secondary btn-xs">
                                    <i class="fa fa-file-text-o"></i> Plano de Ação
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="mentoria-card">
                <div class="mentoria-card-head">
                    <div>
                        <h2><i class="fa fa-folder-open-o"></i> Meus Documentos & Contrato</h2>
                        <p>Arquivos da sua mentoria disponíveis para download.</p>
                    </div>
                </div>
                <div class="mentoria-doc-list">
                    <?php if (empty($documents)): ?>
                        <div class="mentoria-col-empty">Nenhum documento anexado ainda.</div>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <?php $catInfo = $docCats[$doc->category] ?? $docCats['outros']; ?>
                            <div class="mentoria-doc-item">
                                <div class="mentoria-doc-icon"><i class="fa <?= Html::encode($catInfo['icon']) ?>"></i></div>
                                <div class="mentoria-doc-info">
                                    <strong><?= Html::encode($doc->title) ?></strong>
                                    <span><?= Html::encode($catInfo['label']) ?> • <?= date('d/m/Y', (int)$doc->created_at) ?></span>
                                </div>
                                <a href="<?= Url::to(['download-document', 'id' => $doc->id]) ?>" class="mentoria-btn-secondary btn-xs">
                                    <i class="fa fa-download"></i> Baixar
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
