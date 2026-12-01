<?php

use humhub\helpers\Html;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\sites\models\LeadForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $form LeadForm */
/* @var $site CompanySite|null */
/* @var $isEmbed bool */
/* @var $canEdit bool */
/* @var $submitted bool */

$accent = $form->accent_color ?: '#3d5aff';
$logoUrl = ($site !== null && !empty($site->logo_url)) ? $site->logo_url : '/uploads/icon/icon.png';
$brandName = $site !== null ? $site->title : $form->title;
?>
<div class="cs-lead-page<?= $isEmbed ? ' is-embed' : '' ?>" style="--lf-accent: <?= Html::encode($accent) ?>;">
    <?php if (!$isEmbed): ?>
        <header class="cs-lead-page-nav">
            <div class="cs-container cs-lead-page-nav-inner">
                <a class="cs-brand" href="<?= $site !== null ? Html::encode($site->getPublicUrl(false)) : Html::encode($form->getPublicUrl(false)) ?>">
                    <img class="cs-brand-logo" src="<?= Html::encode($logoUrl) ?>" alt="<?= Html::encode($brandName) ?>">
                    <span class="cs-brand-copy">
                        <strong><?= Html::encode($brandName) ?></strong>
                        <small>Formulário oficial</small>
                    </span>
                </a>
                <div class="cs-nav-actions">
                    <?php if ($canEdit): ?>
                        <a class="cs-btn cs-btn--ghost" href="<?= Url::to(['/sites/default/form-update', 'id' => $form->id]) ?>">
                            <i class="fa fa-pencil" aria-hidden="true"></i> Editar formulário
                        </a>
                        <a class="cs-btn cs-btn--primary" href="<?= Url::to(['/crm/default/index', 'source' => $form->crm_source]) ?>">
                            <i class="fa fa-address-book-o" aria-hidden="true"></i> Ver leads no CRM
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </header>
    <?php endif; ?>

    <main class="cs-lead-page-main">
        <div class="cs-container">
            <?= $this->render('_lead_form_widget', [
                'form' => $form,
                'site' => $site,
                'variant' => 'standalone',
                'isEmbed' => $isEmbed,
                'submitted' => $submitted,
            ]) ?>
        </div>
    </main>
</div>
