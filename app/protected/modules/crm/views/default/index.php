<?php

use humhub\helpers\Html;
use humhub\modules\crm\models\Customer;
use humhub\modules\crm\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $view string */
/* @var $q string */
/* @var $stage string */
/* @var $accountType string */
/* @var $source string */
/* @var $customers Customer[] */
/* @var $byStage array<string, Customer[]> */
/* @var $totalCount int */
/* @var $openCount int */
/* @var $pipelineValue float */
/* @var $wonCount int */
/* @var $wonValue float */
/* @var $dueFollowups int */
/* @var $created bool */
/* @var $updated bool */
/* @var $deleted bool */

$stages = Module::getStages();
$accountTypes = Module::getAccountTypes();
$sources = Module::getSources();
$boardStageOrder = [
    Module::STAGE_LEAD,
    Module::STAGE_CONTACTED,
    Module::STAGE_PROPOSAL,
    Module::STAGE_NEGOTIATION,
    Module::STAGE_WON,
];
$nextStageMap = [
    Module::STAGE_LEAD => Module::STAGE_CONTACTED,
    Module::STAGE_CONTACTED => Module::STAGE_PROPOSAL,
    Module::STAGE_PROPOSAL => Module::STAGE_NEGOTIATION,
    Module::STAGE_NEGOTIATION => Module::STAGE_WON,
];
$fmtMoney = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
?>
<div class="crm-page">
    <header class="crm-hero">
        <div class="crm-hero-copy">
            <span class="crm-eyebrow"><i class="fa fa-address-book-o"></i> Relacionamento &amp; Vendas</span>
            <h1>CRM — Base de Clientes</h1>
            <p>Centralize dados de clientes (Pessoal e Empreendedor), acompanhe cada etapa do funil de vendas, follow-ups e conversas do WhatsApp.</p>
        </div>

        <div class="crm-hero-actions">
            <?php if (Yii::$app->hasModule('unne')): ?>
                <a class="linkhub-hero-ghost"
                   href="<?= Url::to(['/unne/default/index', 'tab' => 'crm']) ?>"
                   title="Enviar clientes do CRM para campanhas de disparo no Unne">
                    <i class="fa fa-bullhorn"></i> Disparos (Unne)
                </a>
            <?php endif; ?>
            <a class="linkhub-hero-ghost"
               href="<?= Url::to(['/crm/default/export', 'stage' => $stage, 'accountType' => $accountType]) ?>"
               data-pjax-prevent>
                <i class="fa fa-download"></i> Exportar CSV
            </a>
            <a class="btn btn-primary" href="<?= Url::to(['/crm/default/create']) ?>">
                <i class="fa fa-plus"></i> Novo Cliente
            </a>
        </div>
    </header>

    <?php if (!empty($created)): ?>
        <div class="landing-alert landing-alert--success" role="status"><i class="fa fa-check-circle"></i> Cliente cadastrado com sucesso.</div>
    <?php endif; ?>
    <?php if (!empty($updated)): ?>
        <div class="landing-alert landing-alert--success" role="status"><i class="fa fa-check-circle"></i> CRM atualizado.</div>
    <?php endif; ?>
    <?php if (!empty($deleted)): ?>
        <div class="landing-alert landing-alert--success" role="status"><i class="fa fa-check-circle"></i> Cliente excluído.</div>
    <?php endif; ?>

    <section class="landing-stats">
        <div class="landing-stat">
            <span class="landing-stat-icon"><i class="fa fa-users"></i></span>
            <div>
                <strong><?= (int)$totalCount ?></strong>
                <span>Clientes na base</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon landing-stat-icon--dark"><i class="fa fa-line-chart"></i></span>
            <div>
                <strong><?= Html::encode($fmtMoney($pipelineValue)) ?></strong>
                <span>Em pipeline (<?= (int)$openCount ?> ativos)</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon landing-stat-icon--lime"><i class="fa fa-trophy"></i></span>
            <div>
                <strong><?= Html::encode($fmtMoney($wonValue)) ?></strong>
                <span>Fechados (<?= (int)$wonCount ?> ganhos)</span>
            </div>
        </div>
        <div class="landing-stat">
            <span class="landing-stat-icon<?= $dueFollowups > 0 ? ' crm-stat-icon--warn' : '' ?>"><i class="fa fa-bell-o"></i></span>
            <div>
                <strong><?= (int)$dueFollowups ?></strong>
                <span>Follow-ups pendentes</span>
            </div>
        </div>
    </section>

    <!-- Filters & View Mode Switcher -->
    <div class="crm-toolbar">
        <form method="get" action="<?= Url::to(['/crm/default/index']) ?>" class="crm-filter-form">
            <input type="hidden" name="view" value="<?= Html::encode($view) ?>">
            <div class="crm-search-input">
                <i class="fa fa-search" aria-hidden="true"></i>
                <input type="search" name="q" value="<?= Html::encode($q) ?>" placeholder="Buscar nome, empresa, CPF/CNPJ, e-mail, tag...">
            </div>

            <select name="accountType" aria-label="Tipo de conta">
                <option value="">Todos os tipos</option>
                <?php foreach ($accountTypes as $k => $lbl): ?>
                    <option value="<?= Html::encode($k) ?>"<?= $accountType === $k ? ' selected' : '' ?>><?= Html::encode($lbl) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="source" aria-label="Origem">
                <option value="">Todas as origens</option>
                <?php foreach ($sources as $k => $meta): ?>
                    <option value="<?= Html::encode($k) ?>"<?= $source === $k ? ' selected' : '' ?>><?= Html::encode($meta['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="stage" aria-label="Etapa">
                <option value="">Todas as etapas</option>
                <?php foreach ($stages as $k => $meta): ?>
                    <option value="<?= Html::encode($k) ?>"<?= $stage === $k ? ' selected' : '' ?>><?= Html::encode($meta['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="crm-filter-btn"><i class="fa fa-filter"></i> Filtrar</button>
            <?php if ($q !== '' || $stage !== '' || $accountType !== '' || $source !== ''): ?>
                <a class="crm-clear-btn" href="<?= Url::to(['/crm/default/index', 'view' => $view]) ?>">Limpar</a>
            <?php endif; ?>
        </form>

        <div class="crm-view-switch" role="tablist">
            <a class="crm-view-btn<?= $view === 'board' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/crm/default/index', 'view' => 'board', 'q' => $q, 'stage' => $stage, 'accountType' => $accountType, 'source' => $source]) ?>">
                <i class="fa fa-columns"></i> Funil
            </a>
            <a class="crm-view-btn<?= $view === 'list' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/crm/default/index', 'view' => 'list', 'q' => $q, 'stage' => $stage, 'accountType' => $accountType, 'source' => $source]) ?>">
                <i class="fa fa-list"></i> Lista (<?= count($customers) ?>)
            </a>
        </div>
    </div>

    <?php if ($view === 'board'): ?>
        <section class="crm-board" aria-label="Funil de vendas Kanban">
            <?php foreach ($boardStageOrder as $stageKey): ?>
                <?php
                $meta = $stages[$stageKey];
                $items = $byStage[$stageKey] ?? [];
                $colSum = 0.0;
                foreach ($items as $it) {
                    $colSum += (float)$it->deal_value;
                }
                ?>
                <div class="crm-column">
                    <div class="crm-column-head">
                        <div class="crm-column-title">
                            <span class="crm-stage-dot" style="background: <?= Html::encode($meta['color']) ?>"></span>
                            <h2><?= Html::encode($meta['label']) ?></h2>
                            <span class="crm-column-count"><?= count($items) ?></span>
                        </div>
                        <div class="crm-column-sub">
                            <span><?= Html::encode($fmtMoney($colSum)) ?></span>
                            <a href="<?= Url::to(['/crm/default/create', 'stage' => $stageKey]) ?>" title="Novo cliente nesta etapa">
                                <i class="fa fa-plus"></i>
                            </a>
                        </div>
                    </div>

                    <div class="crm-column-list">
                        <?php if (empty($items)): ?>
                            <div class="crm-column-empty">Nenhum cliente nesta etapa</div>
                        <?php else: ?>
                            <?php foreach ($items as $c): ?>
                                <?php
                                $waUrl = $c->getWhatsappUrl();
                                $nextStage = $nextStageMap[$c->stage] ?? null;
                                ?>
                                <article class="crm-card">
                                    <div class="crm-card-top">
                                        <span class="crm-type-pill is-<?= Html::encode($c->account_type) ?>">
                                            <?= $c->account_type === 'business' ? 'Empreendedor' : 'Pessoal' ?>
                                        </span>
                                        <strong class="crm-card-value"><?= Html::encode($c->getFormattedValue()) ?></strong>
                                    </div>

                                    <a class="crm-card-name" href="<?= Url::to(['/crm/default/view', 'id' => $c->id]) ?>">
                                        <?= Html::encode($c->name) ?>
                                    </a>

                                    <?php if ($c->company): ?>
                                        <div class="crm-card-company">
                                            <i class="fa fa-building-o"></i> <?= Html::encode($c->company) ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="crm-card-contact">
                                        <?php if ($c->phone || $c->whatsapp): ?>
                                            <span><i class="fa fa-phone"></i> <?= Html::encode($c->phone ?: $c->whatsapp) ?></span>
                                        <?php endif; ?>
                                        <?php if ($c->next_followup): ?>
                                            <span class="<?= $c->isFollowupOverdue() ? 'is-overdue' : '' ?>">
                                                <i class="fa fa-calendar-o"></i> <?= Html::encode(date('d/m', strtotime($c->next_followup))) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php $tags = $c->getTagList(); ?>
                                    <?php if (!empty($tags)): ?>
                                        <div class="crm-card-tags">
                                            <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                                <span>#<?= Html::encode($tag) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="crm-card-foot">
                                        <a class="crm-mini-btn" href="<?= Url::to(['/crm/default/view', 'id' => $c->id]) ?>" title="Abrir ficha">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <?php if ($c->chatwoot_conversation_id): ?>
                                            <a class="crm-mini-btn is-wa"
                                               href="<?= Url::to(['/chat/default/index', 'tab' => 'whatsapp', 'cwId' => (int)$c->chatwoot_conversation_id]) ?>"
                                               title="Abrir conversa no Chat (WhatsApp)">
                                                <i class="fa fa-whatsapp"></i>
                                            </a>
                                        <?php elseif ($waUrl): ?>
                                            <a class="crm-mini-btn is-wa"
                                               href="<?= Html::encode($waUrl) ?>"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               data-pjax-prevent
                                               title="Abrir no WhatsApp">
                                                <i class="fa fa-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($nextStage !== null): ?>
                                            <form method="post" action="<?= Url::to(['/crm/default/stage', 'id' => $c->id]) ?>" class="crm-advance-form">
                                                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                                                <input type="hidden" name="stage" value="<?= Html::encode($nextStage) ?>">
                                                <button type="submit" class="crm-advance-btn" title="Avançar para <?= Html::encode($stages[$nextStage]['label']) ?>">
                                                    <?= Html::encode($stages[$nextStage]['short']) ?> <i class="fa fa-arrow-right"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php else: ?>
        <section class="crm-table-card">
            <?php if (empty($customers)): ?>
                <div class="landing-empty">
                    <div class="landing-empty-icon"><i class="fa fa-address-book-o"></i></div>
                    <h2>Nenhum cliente encontrado</h2>
                    <p>Ajuste os filtros ou cadastre um novo cliente para iniciar o acompanhamento.</p>
                    <a class="btn btn-primary" href="<?= Url::to(['/crm/default/create']) ?>"><i class="fa fa-plus"></i> Novo Cliente</a>
                </div>
            <?php else: ?>
                <div class="crm-table-wrap">
                    <table class="crm-table">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Tipo</th>
                                <th>Contato</th>
                                <th>Etapa</th>
                                <th>Origem</th>
                                <th>Valor</th>
                                <th>Follow-up</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $c): ?>
                                <?php
                                $sMeta = $stages[$c->stage] ?? ['label' => $c->stage, 'color' => '#3d5aff'];
                                $srcMeta = $sources[$c->source] ?? ['label' => $c->source, 'icon' => 'fa-circle'];
                                $waUrl = $c->getWhatsappUrl();
                                ?>
                                <tr>
                                    <td>
                                        <a class="crm-table-client" href="<?= Url::to(['/crm/default/view', 'id' => $c->id]) ?>">
                                            <span class="crm-avatar-sm"><?= Html::encode($c->getInitials()) ?></span>
                                            <span>
                                                <strong><?= Html::encode($c->name) ?></strong>
                                                <?php if ($c->company): ?>
                                                    <small><?= Html::encode($c->company) ?></small>
                                                <?php endif; ?>
                                            </span>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="crm-type-pill is-<?= Html::encode($c->account_type) ?>">
                                            <?= $c->account_type === 'business' ? 'Empreendedor' : 'Pessoal' ?>
                                        </span>
                                    </td>
                                    <td class="crm-table-contact">
                                        <?php if ($c->phone || $c->whatsapp): ?>
                                            <div><?= Html::encode($c->phone ?: $c->whatsapp) ?></div>
                                        <?php endif; ?>
                                        <?php if ($c->email): ?>
                                            <small><?= Html::encode($c->email) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="crm-stage-badge" style="border-color: <?= Html::encode($sMeta['color']) ?>; color: <?= Html::encode($sMeta['color']) ?>">
                                            <?= Html::encode($sMeta['label']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="crm-source-label"><i class="fa <?= Html::encode($srcMeta['icon']) ?>"></i> <?= Html::encode($srcMeta['label']) ?></span>
                                    </td>
                                    <td><strong><?= Html::encode($c->getFormattedValue()) ?></strong></td>
                                    <td>
                                        <?php if ($c->next_followup): ?>
                                            <span class="crm-followup-date<?= $c->isFollowupOverdue() ? ' is-overdue' : '' ?>">
                                                <?= Html::encode(date('d/m/Y', strtotime($c->next_followup))) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="crm-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="crm-row-actions">
                                            <a class="crm-mini-btn" href="<?= Url::to(['/crm/default/view', 'id' => $c->id]) ?>" title="Ver ficha"><i class="fa fa-eye"></i></a>
                                            <a class="crm-mini-btn" href="<?= Url::to(['/crm/default/update', 'id' => $c->id]) ?>" title="Editar"><i class="fa fa-pencil"></i></a>
                                            <?php if ($waUrl): ?>
                                                <a class="crm-mini-btn is-wa" href="<?= Html::encode($waUrl) ?>" target="_blank" rel="noopener noreferrer" data-pjax-prevent title="WhatsApp"><i class="fa fa-whatsapp"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
