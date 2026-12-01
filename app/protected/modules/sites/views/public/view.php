<?php

use humhub\helpers\Html;
use humhub\modules\blog\models\Post as BlogPost;
use humhub\modules\sites\models\CompanySite;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $site CompanySite */
/* @var $recentPosts BlogPost[] */
/* @var $standalone bool */
/* @var $isEntryHome bool */
/* @var $canEdit bool */
?>
<?php if (!$standalone): ?>
    <div class="cs-embedded-topbar">
        <a class="cs-embedded-back" href="<?= Url::to(['/sites/default/index', 'tab' => 'company']) ?>">
            <i class="fa fa-angle-left" aria-hidden="true"></i> Voltar para Sites
        </a>
        <div class="cs-embedded-meta">
            <span class="cs-visibility-pill cs-visibility-pill--<?= Html::encode($site->visibility) ?>">
                <i class="fa <?= $site->isInternal() ? 'fa-lock' : 'fa-globe' ?>" aria-hidden="true"></i>
                <?= Html::encode($site->getVisibilityMeta()['label']) ?>
            </span>
            <?php if ($site->isHome()): ?>
                <span class="cs-home-pill"><i class="fa fa-home" aria-hidden="true"></i> Home Ativa</span>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <a class="btn btn-primary btn-sm" href="<?= Url::to(['/sites/default/company-update', 'id' => $site->id]) ?>">
                    <i class="fa fa-pencil" aria-hidden="true"></i> Editar site
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($canEdit && !$site->isPublished()): ?>
    <div class="cs-draft-banner">
        <span><i class="fa fa-eye-slash" aria-hidden="true"></i> Pré-visualização de rascunho — apenas editores conseguem ver esta página.</span>
        <a href="<?= Url::to(['/sites/default/company-update', 'id' => $site->id]) ?>">Voltar ao editor</a>
    </div>
<?php endif; ?>

<?= $this->render('_site_content', [
    'site' => $site,
    'recentPosts' => $recentPosts,
    'standalone' => $standalone,
    'canEdit' => $canEdit,
    'isHomeRender' => $isEntryHome,
]) ?>
