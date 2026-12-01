<?php

/**
 * Modern theme override — dashboard index.
 *
 * When a Company Site is configured as Home (Internal Intranet or External Site),
 * renders that portal as the Home page with a sleek switcher bar to access the
 * classic Social Feed anytime (`?feed=1`).
 *
 * @var \humhub\modules\user\models\User $contentContainer
 * @var bool $showProfilePostForm
 */

use humhub\helpers\Html;
use humhub\modules\activity\widgets\ActivityBox;
use humhub\modules\dashboard\widgets\DashboardContent;
use humhub\modules\sites\controllers\PublicController as SitesPublicController;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\user\models\User;
use humhub\modules\user\widgets\Image;
use humhub\widgets\FooterMenu;
use yii\helpers\Url;

$homeSite = (Yii::$app->hasModule('sites') && class_exists(CompanySite::class))
    ? CompanySite::findHomeSite()
    : null;
$showFeed = ($homeSite === null) || (Yii::$app->request->get('feed') === '1');
?>

<?php if ($homeSite !== null): ?>
    <?= Html::beginContainer() ?>
    <div class="cs-home-switcher">
        <div class="cs-home-switcher-tabs" role="tablist" aria-label="Alternar início">
            <a class="cs-home-tab<?= !$showFeed ? ' is-active' : '' ?>"
               href="<?= Url::to(['/dashboard/dashboard']) ?>">
                <i class="fa fa-home" aria-hidden="true"></i>
                <span><?= Html::encode($homeSite->title) ?></span>
            </a>
            <a class="cs-home-tab<?= $showFeed ? ' is-active' : '' ?>"
               href="<?= Url::to(['/dashboard/dashboard', 'feed' => '1']) ?>">
                <i class="fa fa-rss" aria-hidden="true"></i>
                <span>Feed da Rede</span>
            </a>
        </div>

        <div class="cs-home-switcher-meta">
            <span class="cs-visibility-pill cs-visibility-pill--<?= Html::encode($homeSite->visibility) ?>">
                <i class="fa <?= $homeSite->isInternal() ? 'fa-lock' : 'fa-globe' ?>" aria-hidden="true"></i>
                <?= Html::encode($homeSite->getVisibilityMeta()['label']) ?>
            </span>
            <?php if ($homeSite->canBeEditedBy()): ?>
                <a class="cs-home-manage-link" href="<?= Url::to(['/sites/default/company-update', 'id' => $homeSite->id]) ?>">
                    <i class="fa fa-pencil" aria-hidden="true"></i> Editar Home
                </a>
                <a class="cs-home-manage-link" href="<?= Url::to(['/sites/default/index', 'tab' => 'company']) ?>">
                    <i class="fa fa-globe" aria-hidden="true"></i> Sites
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?= Html::endContainer() ?>
<?php endif; ?>

<?php if (!$showFeed && $homeSite !== null): ?>
    <?= Html::beginContainer() ?>
    <div class="cs-dashboard-home-wrap">
        <?= $this->render('@sites/views/public/_site_content', [
            'site' => $homeSite,
            'recentPosts' => SitesPublicController::loadRecentBlogPosts($homeSite),
            'standalone' => false,
            'canEdit' => $homeSite->canBeEditedBy(),
            'isHomeRender' => true,
        ]) ?>
    </div>
    <?= Html::endContainer() ?>
<?php else: ?>
    <?php
    $members = User::find()
        ->visible()
        ->orderBy(['user.last_login' => SORT_DESC])
        ->limit(7)
        ->all();
    $memberCount = (int) User::find()->visible()->count();
    $remaining = max(0, $memberCount - count($members));
    ?>

    <?= Html::beginContainer() ?>
    <div class="row">
        <div class="col-lg-8 layout-content-container">
            <?= DashboardContent::widget([
                'contentContainer' => $contentContainer,
                'showProfilePostForm' => $showProfilePostForm,
            ]); ?>
        </div>
        <aside class="col-lg-4 layout-sidebar-container" aria-label="<?= Html::encode(Yii::t('base', 'Sidebar')) ?>">
            <div class="panel panel-default modern-about-card">
                <div class="panel-heading">Sobre o espaço</div>
                <div class="panel-body">
                    <p>Um espaço para compartilhar ideias, protótipos e novidades do time de produto.</p>
                    <div class="modern-about-tags">
                        <span class="badge text-bg-success">Ativo</span>
                        <span class="badge modern-badge-soft">Design</span>
                        <span class="badge modern-badge-sky">Produto</span>
                    </div>
                </div>
            </div>

            <div class="panel panel-default modern-members-card">
                <div class="panel-heading">
                    Membros
                    <span class="badge modern-badge-soft"><?= (int) $memberCount ?></span>
                </div>
                <div class="panel-body">
                    <div class="modern-members">
                        <?php foreach ($members as $member): ?>
                            <?= Image::widget([
                                'user' => $member,
                                'width' => 40,
                                'height' => 40,
                                'link' => true,
                            ]) ?>
                        <?php endforeach; ?>
                        <?php if ($remaining > 0): ?>
                            <a class="modern-member-more" href="<?= Url::to(['/user/people']) ?>" title="Ver todos os membros">+<?= (int) $remaining ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?= ActivityBox::widget() ?>

            <?= FooterMenu::widget(['location' => FooterMenu::LOCATION_SIDEBAR]); ?>
        </aside>
    </div>
    <?= Html::endContainer() ?>
<?php endif; ?>
