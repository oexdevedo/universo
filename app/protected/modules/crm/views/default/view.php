<?php

use humhub\helpers\Html;
use humhub\modules\crm\models\Customer;
use humhub\modules\crm\models\Interaction;
use humhub\modules\crm\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $customer Customer */
/* @var $interactions Interaction[] */
/* @var $saved bool */

$stages = Module::getStages();
$sources = Module::getSources();
$interactionTypes = Module::getInteractionTypes();
$waUrl = $customer->getWhatsappUrl();
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
?>
<div class="crm-page">
    <header class="landing-form-header">
        <div class="crm-view-header-id">
            <a class="landing-back" href="<?= Url::to(['/crm/default/index']) ?>">
                <i class="fa fa-arrow-left"></i> Voltar ao CRM
            </a>
            <div class="crm-view-title-row">
                <span class="crm-avatar-lg"><?= Html::encode($customer->getInitials()) ?></span>
                <div>
                    <div class="crm-view-badges">
                        <span class="crm-type-pill is-<?= Html::encode($customer->account_type) ?>">
                            <?= $customer->account_type === 'business' ? 'Conta Empreendedor (PJ/MEI)' : 'Conta Pessoal (PF)' ?>
                        </span>
                        <span class="crm-value-pill"><?= Html::encode($customer->getFormattedValue()) ?></span>
                    </div>
                    <h1><?= Html::encode($customer->name) ?></h1>
                    <?php if ($customer->company || $customer->role_title): ?>
                        <p>
                            <?= Html::encode(trim(($customer->role_title ? $customer->role_title . ' · ' : '') . $customer->company)) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="linkhub-header-btns">
            <?php if ($waUrl): ?>
                <a class="btn btn-default crm-btn-wa"
                   href="<?= Html::encode($waUrl) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   data-pjax-prevent
                   title="Abrir conversa direta no WhatsApp">
                    <i class="fa fa-whatsapp"></i> WhatsApp
                </a>
            <?php endif; ?>
            <button type="button"
                    class="btn btn-default"
                    data-crm-share-open="1"
                    data-customer-id="<?= (int)$customer->id ?>"
                    data-share-label="Cliente: <?= Html::encode($customer->name) ?>"
                    title="Compartilhar este cliente com colegas">
                <i class="fa fa-share-alt"></i> Compartilhar
            </button>
            <a class="btn btn-primary" href="<?= Url::to(['/crm/default/update', 'id' => $customer->id]) ?>">
                <i class="fa fa-pencil"></i> Editar dados
            </a>
            <a class="btn btn-default crm-btn-danger"
               href="<?= Url::to(['/crm/default/delete', 'id' => $customer->id]) ?>"
               data-method="POST"
               data-confirm="Excluir este cliente e todo o histórico de interações?">
                <i class="fa fa-trash-o"></i>
            </a>
        </div>
    </header>

    <?php if (!empty($saved)): ?>
        <div class="landing-alert landing-alert--success" role="status"><i class="fa fa-check-circle"></i> Alterações salvas.</div>
    <?php endif; ?>

    <!-- Quick Stage Stepper -->
    <section class="crm-stage-bar" aria-label="Etapa do funil">
        <?php foreach ($stages as $sKey => $sMeta): ?>
            <form method="post" action="<?= Url::to(['/crm/default/stage', 'id' => $customer->id]) ?>">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <input type="hidden" name="stage" value="<?= Html::encode($sKey) ?>">
                <input type="hidden" name="returnTo" value="view">
                <button type="submit"
                        class="crm-stage-step<?= $customer->stage === $sKey ? ' is-current' : '' ?>"
                        style="--stage-color: <?= Html::encode($sMeta['color']) ?>">
                    <i class="fa <?= Html::encode($sMeta['icon']) ?>"></i>
                    <span><?= Html::encode($sMeta['label']) ?></span>
                </button>
            </form>
        <?php endforeach; ?>
    </section>

    <div class="crm-detail-grid">
        <!-- Left: Customer Data -->
        <aside class="landing-section-card crm-info-card">
            <h2><i class="fa fa-id-card-o"></i> Dados do Cliente</h2>

            <dl class="crm-dl">
                <?php if ($customer->document): ?>
                    <div><dt>CPF / CNPJ</dt><dd><?= Html::encode($customer->document) ?></dd></div>
                <?php endif; ?>
                <div><dt>E-mail</dt><dd><?= $customer->email ? Html::a(Html::encode($customer->email), 'mailto:' . $customer->email) : '—' ?></dd></div>
                <div><dt>Telefone</dt><dd><?= Html::encode($customer->phone ?: '—') ?></dd></div>
                <div><dt>WhatsApp</dt><dd><?= $waUrl ? Html::a(Html::encode($customer->whatsapp ?: $customer->phone), $waUrl, ['target' => '_blank', 'rel' => 'noopener noreferrer', 'data-pjax-prevent' => '']) : '—' ?></dd></div>
                <div><dt>Instagram</dt><dd><?= Html::encode($customer->instagram ?: '—') ?></dd></div>
                <div><dt>Site</dt><dd><?= $customer->website ? Html::a(Html::encode($customer->website), $customer->website, ['target' => '_blank', 'rel' => 'noopener noreferrer', 'data-pjax-prevent' => '']) : '—' ?></dd></div>
                <div><dt>Cidade / UF</dt><dd><?= Html::encode(trim($customer->city . ($customer->state ? ' / ' . $customer->state : '')) ?: '—') ?></dd></div>
                <div><dt>Origem</dt><dd><?= Html::encode($sources[$customer->source]['label'] ?? $customer->source) ?></dd></div>
                <div><dt>Próximo follow-up</dt><dd class="<?= $customer->isFollowupOverdue() ? 'is-overdue' : '' ?>"><?= $customer->next_followup ? Html::encode(date('d/m/Y', strtotime($customer->next_followup))) : '—' ?></dd></div>
                <div><dt>Responsável</dt><dd><?= Html::encode($customer->owner ? $customer->owner->displayName : 'Não atribuído') ?></dd></div>
            </dl>

            <?php $tags = $customer->getTagList(); ?>
            <?php if (!empty($tags)): ?>
                <div class="crm-info-tags">
                    <strong>Tags</strong>
                    <div class="crm-card-tags">
                        <?php foreach ($tags as $t): ?>
                            <span>#<?= Html::encode($t) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($customer->notes): ?>
                <div class="crm-info-notes">
                    <strong>Observações gerais</strong>
                    <p><?= nl2br(Html::encode($customer->notes)) ?></p>
                </div>
            <?php endif; ?>
        </aside>

        <!-- Right: Interaction Log & Timeline -->
        <section class="landing-section-card crm-timeline-card">
            <h2><i class="fa fa-history"></i> Histórico de Interações</h2>

            <form method="post" action="<?= Url::to(['/crm/default/add-interaction', 'id' => $customer->id]) ?>" class="crm-note-form">
                <input type="hidden" name="<?= Html::encode($csrfParam) ?>" value="<?= Html::encode($csrfToken) ?>">
                <div class="crm-note-row">
                    <select name="type" aria-label="Tipo de interação">
                        <?php foreach ($interactionTypes as $tKey => $tMeta): ?>
                            <?php if ($tKey === 'stage') continue; ?>
                            <option value="<?= Html::encode($tKey) ?>"><?= Html::encode($tMeta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus"></i> Registrar
                    </button>
                </div>
                <textarea name="body" rows="3" required placeholder="Anote o resumo da conversa, objeção do cliente, link de pagamento enviado ou próximo passo..."></textarea>
            </form>

            <?php if (empty($interactions)): ?>
                <p class="crm-column-empty">Nenhuma interação registrada ainda.</p>
            <?php else: ?>
                <ul class="crm-timeline">
                    <?php foreach ($interactions as $item): ?>
                        <?php $tMeta = $interactionTypes[$item->type] ?? ['label' => 'Nota', 'icon' => 'fa-sticky-note-o']; ?>
                        <li class="crm-timeline-item is-type-<?= Html::encode($item->type) ?>">
                            <span class="crm-timeline-icon"><i class="fa <?= Html::encode($tMeta['icon']) ?>"></i></span>
                            <div class="crm-timeline-body">
                                <div class="crm-timeline-head">
                                    <strong><?= Html::encode($tMeta['label']) ?></strong>
                                    <span>
                                        <?= Html::encode($item->author ? $item->author->displayName : 'Sistema') ?> ·
                                        <?= Html::encode(date('d/m/Y H:i', (int)$item->created_at)) ?>
                                    </span>
                                    <a class="crm-timeline-del"
                                       href="<?= Url::to(['/crm/default/delete-interaction', 'id' => $item->id]) ?>"
                                       data-method="POST"
                                       data-confirm="Remover este registro?"
                                       title="Remover">
                                        <i class="fa fa-times"></i>
                                    </a>
                                </div>
                                <p><?= nl2br(Html::encode($item->body)) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>

<?= $this->render('_share_modal') ?>
