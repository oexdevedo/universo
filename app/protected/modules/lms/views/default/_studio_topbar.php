<?php

use humhub\helpers\Html;
use humhub\modules\user\widgets\Image as UserImage;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $activeTab string catalog|lesson|progress|manage */
/* @var $resumeUrl string|null */
/* @var $canManageAny bool */

$user = Yii::$app->user->identity;
$activeTab = $activeTab ?? 'catalog';
$resumeUrl = $resumeUrl ?? null;
$canManageAny = !empty($canManageAny);
$hasDrive = Yii::$app->hasModule('drive');
?>
<header class="lms-studio-topbar" aria-label="Navegação da área de cursos">
    <a class="lms-studio-brand" href="<?= Url::to(['/lms/default/index']) ?>" title="Área de Cursos">
        <span class="lms-studio-brand-mark"><i class="fa fa-graduation-cap"></i></span>
        <span class="lms-studio-brand-name">Cursos</span>
    </a>

    <nav class="lms-studio-pills" aria-label="Abas de Cursos">
        <a class="lms-studio-pill<?= $activeTab === 'catalog' ? ' is-active' : '' ?>"
           href="<?= Url::to(['/lms/default/index']) ?>">
            Painel
        </a>
        <?php if ($resumeUrl !== null || $activeTab === 'lesson'): ?>
            <a class="lms-studio-pill<?= $activeTab === 'lesson' ? ' is-active' : '' ?>"
               href="<?= Html::encode($resumeUrl ?: '#') ?>">
                Sala de Aula
            </a>
        <?php endif; ?>
        <a class="lms-studio-pill<?= $activeTab === 'progress' ? ' is-active' : '' ?>"
           href="<?= Url::to(['/lms/default/mine']) ?>">
            Progresso
        </a>
        <a class="lms-studio-pill"
           href="<?= Url::to(['/lms/default/index']) ?>#lms-catalog">
            Cursos
        </a>
        <?php if ($canManageAny): ?>
            <a class="lms-studio-pill<?= $activeTab === 'manage' ? ' is-active' : '' ?>"
               href="<?= Url::to(['/lms/manage/index']) ?>">
                Gerenciar
            </a>
        <?php endif; ?>
    </nav>

    <div class="lms-studio-top-right">
        <a class="lms-studio-circle-btn" href="<?= Url::to(['/lms/default/index']) ?>#lms-catalog" title="Buscar cursos" aria-label="Buscar cursos">
            <i class="fa fa-search"></i>
        </a>
        <?php if ($canManageAny && $hasDrive): ?>
            <a class="lms-studio-circle-btn" href="<?= Url::to(['/drive/default/index', 'view' => 'courses']) ?>" title="Vídeos de Cursos no Drive" aria-label="Vídeos de Cursos no Drive">
                <i class="fa fa-folder-open-o"></i>
            </a>
        <?php else: ?>
            <a class="lms-studio-circle-btn" href="<?= Url::to(['/lms/default/mine']) ?>" title="Meus certificados e progresso" aria-label="Progresso">
                <i class="fa fa-certificate"></i>
            </a>
        <?php endif; ?>
        <?php if ($user !== null): ?>
            <a class="lms-studio-avatar" href="<?= Url::to(['/lms/default/mine']) ?>" title="<?= Html::encode($user->displayName) ?>">
                <?= UserImage::widget(['user' => $user, 'width' => 40]) ?>
            </a>
        <?php endif; ?>
    </div>
</header>
