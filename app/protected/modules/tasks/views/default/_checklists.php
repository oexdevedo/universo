<?php

use humhub\helpers\Html;
use humhub\modules\tasks\models\TaskBoard;
use humhub\modules\tasks\models\TaskChecklist;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $customChecklists TaskChecklist[] */
/* @var $boards TaskBoard[] */
/* @var $activeBoardId int|null */
/* @var $scope string */

$me = Yii::$app->user->identity;
?>
<section class="dt-checklists-tab" aria-label="Gerenciador de Checklists">
    <!-- Top bar: Project filter + New Checklist button -->
    <div class="dt-cl-toolbar">
        <div class="dt-cl-filters" role="navigation" aria-label="Filtrar checklists por projeto">
            <a class="dt-board-pill<?= $activeBoardId === null ? ' is-active' : '' ?>"
               href="<?= Url::to(['/tasks/default/index', 'view' => 'checklists', 'scope' => $scope]) ?>">
                <i class="fa fa-th-large" aria-hidden="true"></i>
                <span>Todos</span>
            </a>
            <?php foreach ($boards as $b): ?>
                <a class="dt-board-pill dt-board-pill--<?= Html::encode($b->color) ?><?= (int)$activeBoardId === (int)$b->id ? ' is-active' : '' ?>"
                   href="<?= Url::to(['/tasks/default/index', 'view' => 'checklists', 'board' => $b->id, 'scope' => $scope]) ?>">
                    <span class="dt-board-dot dt-board-dot--<?= Html::encode($b->color) ?>" aria-hidden="true"></span>
                    <span><?= Html::encode($b->name) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <button type="button" class="btn btn-primary btn-sm dt-cl-new-btn" data-dt-checklist-new-toggle aria-expanded="false">
            <i class="fa fa-plus" aria-hidden="true"></i> Novo checklist
        </button>
    </div>

    <!-- Collapsible Inline Create Checklist Form -->
    <form method="post"
          action="<?= Url::to(['/tasks/default/checklist-create']) ?>"
          class="dt-inline-panel dt-cl-create-form"
          data-dt-checklist-new-form
          hidden>
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
        <div class="dt-inline-panel-head">
            <h3><i class="fa fa-check-square-o" aria-hidden="true"></i> Criar novo checklist</h3>
            <button type="button" class="dt-inline-close" data-dt-checklist-new-toggle aria-label="Fechar">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <div class="dt-inline-grid">
            <div class="dt-inline-field dt-inline-field--wide">
                <label for="dt-cl-title">Título do checklist *</label>
                <input id="dt-cl-title" type="text" name="title" required maxlength="160"
                       placeholder="Ex.: Checklist de Onboarding, Rotina Semanal, Entrega do Projeto...">
            </div>

            <div class="dt-inline-field">
                <label for="dt-cl-board">Vincular a um projeto (opcional)</label>
                <select id="dt-cl-board" name="board_id">
                    <option value="">Sem vínculo de projeto</option>
                    <?php foreach ($boards as $b): ?>
                        <option value="<?= (int)$b->id ?>" <?= (int)$activeBoardId === (int)$b->id ? 'selected' : '' ?>>
                            <?= Html::encode($b->name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="dt-inline-field">
                <label for="dt-cl-due">Data / Meta (opcional)</label>
                <input id="dt-cl-due" type="date" name="due_date">
            </div>

            <div class="dt-inline-field dt-inline-field--wide">
                <label for="dt-cl-desc">Descrição (opcional)</label>
                <input id="dt-cl-desc" type="text" name="description" maxlength="500"
                       placeholder="Resumo rápido do objetivo deste checklist">
            </div>

            <div class="dt-inline-field dt-inline-field--wide">
                <label>Cor do destaque</label>
                <div class="dt-color-picker">
                    <?php foreach (TaskBoard::COLORS as $cKey => $cLabel): ?>
                        <label class="dt-color-option" title="<?= Html::encode($cLabel) ?>">
                            <input type="radio" name="color" value="<?= Html::encode($cKey) ?>" <?= $cKey === 'blue' ? 'checked' : '' ?>>
                            <span class="dt-color-swatch dt-color-swatch--<?= Html::encode($cKey) ?>"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="dt-inline-field dt-inline-field--wide">
                <label for="dt-cl-items">Itens iniciais (um por linha — você também pode adicionar depois)</label>
                <textarea id="dt-cl-items" name="items_text" rows="4"
                          placeholder="Revisar escopo com o cliente&#10;Validar acessos e integrações&#10;Publicar entrega final"></textarea>
            </div>
        </div>

        <div class="dt-inline-actions">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa fa-check" aria-hidden="true"></i> Salvar checklist
            </button>
            <button type="button" class="btn btn-light btn-sm" data-dt-checklist-new-toggle>Cancelar</button>
        </div>
    </form>

    <?php if (empty($customChecklists)): ?>
        <div class="dt-plan-empty dt-cl-empty-state">
            <i class="fa fa-check-square-o" aria-hidden="true"></i>
            <strong>Nenhum checklist encontrado<?= $activeBoardId !== null ? ' neste projeto' : '' ?></strong>
            <span>Crie checklists reutilizáveis para acompanhar rotinas, lançamentos ou entregas passo a passo.</span>
            <button type="button" class="btn btn-primary btn-sm" data-dt-checklist-new-toggle>
                <i class="fa fa-plus" aria-hidden="true"></i> Criar primeiro checklist
            </button>
        </div>
    <?php else: ?>
        <div class="dt-cl-grid">
            <?php foreach ($customChecklists as $cl): ?>
                <?php
                $progress = $cl->getProgress();
                $dueLabel = $cl->getDueLabel();
                $canManage = $cl->canManage($me);
                ?>
                <article class="dt-cl-card dt-cl-card--<?= Html::encode($cl->color) ?>"
                         data-custom-checklist="<?= (int)$cl->id ?>">
                    <header class="dt-cl-card-head">
                        <div class="dt-cl-card-title-wrap">
                            <h3><?= Html::encode($cl->title) ?></h3>
                            <?php if (!empty($cl->description)): ?>
                                <p><?= Html::encode($cl->description) ?></p>
                            <?php endif; ?>
                            <div class="dt-cl-card-tags">
                                <?php if ($cl->board !== null): ?>
                                    <a class="dt-card-board dt-card-board--<?= Html::encode($cl->board->color) ?>"
                                       href="<?= Url::to(['/tasks/default/index', 'view' => 'board', 'board' => $cl->board->id]) ?>">
                                        <i class="fa <?= Html::encode($cl->board->icon) ?>" aria-hidden="true"></i>
                                        <?= Html::encode($cl->board->name) ?>
                                    </a>
                                <?php endif; ?>
                                <?php if ($dueLabel !== null): ?>
                                    <span class="dt-card-due">
                                        <i class="fa fa-calendar-o" aria-hidden="true"></i> <?= Html::encode($dueLabel) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="dt-cl-card-actions">
                            <button type="button"
                                    class="dt-cl-icon-btn"
                                    data-cl-reset="<?= (int)$cl->id ?>"
                                    title="Desmarcar todos os itens (reutilizar checklist)"
                                    aria-label="Resetar checklist">
                                <i class="fa fa-undo" aria-hidden="true"></i>
                            </button>
                            <?php if ($canManage): ?>
                                <form method="post"
                                      action="<?= Url::to(['/tasks/default/checklist-delete', 'id' => $cl->id]) ?>"
                                      class="tasks-inline-form">
                                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                    <button type="submit"
                                            class="dt-cl-icon-btn dt-cl-icon-btn--danger"
                                            title="Excluir checklist"
                                            aria-label="Excluir checklist"
                                            onclick="return confirm('Excluir este checklist e todos os seus itens?');">
                                        <i class="fa fa-trash-o" aria-hidden="true"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </header>

                    <!-- Live Progress Bar -->
                    <div class="dt-cl-progress-row">
                        <span class="dt-cl-progress-text" data-cl-progress>
                            <?= (int)$progress['done'] ?> de <?= (int)$progress['total'] ?> concluídos · <?= (int)$progress['percent'] ?>%
                        </span>
                        <div class="dt-cl-progress-track">
                            <span data-cl-bar style="width: <?= (int)$progress['percent'] ?>%"></span>
                        </div>
                    </div>

                    <!-- Checkable Items List -->
                    <ul class="dt-cl-items" data-cl-list>
                        <?php foreach ($cl->items as $item): ?>
                            <?php $done = (int)$item->is_done === 1; ?>
                            <li class="dt-cl-item<?= $done ? ' is-done' : '' ?>" data-cl-item="<?= (int)$item->id ?>">
                                <label class="dt-cl-item-label">
                                    <input type="checkbox"
                                           data-cl-item-toggle
                                           data-item-id="<?= (int)$item->id ?>"
                                           <?= $done ? 'checked' : '' ?>>
                                    <span class="dt-checklist-box" aria-hidden="true"><i class="fa fa-check"></i></span>
                                    <span class="dt-cl-item-text"><?= Html::encode($item->title) ?></span>
                                </label>
                                <button type="button"
                                        class="dt-cl-item-del"
                                        data-cl-item-delete
                                        data-item-id="<?= (int)$item->id ?>"
                                        title="Remover item"
                                        aria-label="Remover item">
                                    <i class="fa fa-times" aria-hidden="true"></i>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <!-- Inline Quick Add Item -->
                    <form class="dt-cl-add-form"
                          method="post"
                          action="<?= Url::to(['/tasks/default/checklist-item-add', 'id' => $cl->id]) ?>"
                          data-cl-add-form
                          data-checklist-id="<?= (int)$cl->id ?>">
                        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                        <input type="text"
                               name="title"
                               placeholder="+ Adicionar item ao checklist..."
                               maxlength="255"
                               autocomplete="off"
                               required>
                        <button type="submit" aria-label="Adicionar item">
                            <i class="fa fa-plus" aria-hidden="true"></i>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
