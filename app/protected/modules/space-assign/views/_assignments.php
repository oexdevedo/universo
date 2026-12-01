<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\user\widgets\Image as UserImage;
use humhub\modules\user\widgets\UserPickerField;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use yii\bootstrap5\LinkPager;

/* @var $this \humhub\components\View */
/* @var $space Space */
/* @var $membersProvider \yii\data\ActiveDataProvider */
/* @var $groupSpaces \humhub\modules\user\models\GroupSpace[] */
/* @var $groupOptions array<int, string> */
/* @var $personForm \humhub\modules\spaceAssign\models\AssignPersonForm */
/* @var $groupForm \humhub\modules\spaceAssign\models\AssignGroupForm */
/* @var $roleOptions array<string, string> */
/* @var $roleLabels array<string, string> */
/* @var $urls array<string, mixed> */
/* @var $allowSelfRemoval bool */

$selfId = Yii::$app->user->id;
$members = $membersProvider->getModels();
$memberCount = $membersProvider->getTotalCount();
?>

<section class="space-assign-card">
    <header class="space-assign-card-head">
        <div>
            <h4><i class="fa fa-user-plus"></i> Pessoas</h4>
            <p>Adicione pessoas ao espaço e defina o papel de cada uma. Para mudar o papel de quem já
                participa, use o seletor na linha da pessoa.</p>
        </div>
        <span class="space-assign-count"><?= $memberCount ?> <?= $memberCount === 1 ? 'pessoa' : 'pessoas' ?></span>
    </header>

    <div class="space-assign-card-body">
        <?php $form = ActiveForm::begin(['action' => $urls['assignPerson']]); ?>
        <div class="row g-2 align-items-end">
            <div class="col-lg-5">
                <?= $form->field($personForm, 'userGuids')->widget(UserPickerField::class, [
                    'maxSelection' => 1,
                    'placeholder' => 'Buscar pessoa pelo nome...',
                ])->label('Pessoa') ?>
            </div>
            <div class="col-lg-3">
                <?= $form->field($personForm, 'role')->dropDownList($roleOptions)->label('Papel no espaço') ?>
            </div>
            <div class="col-lg-4 space-assign-form-actions">
                <?= Button::primary('Adicionar pessoa')->icon('plus')->submit() ?>
            </div>
        </div>
        <?php ActiveForm::end(); ?>

        <?php if (empty($members)) : ?>
            <p class="space-assign-empty">Ninguém faz parte deste espaço ainda.</p>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table space-assign-table align-middle">
                    <thead>
                    <tr>
                        <th>Pessoa</th>
                        <th>Papel</th>
                        <th class="text-end">Ações</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($members as $membership) : ?>
                        <?php
                        $user = $membership->user;
                        if ($user === null) {
                            continue;
                        }
                        $isOwner = $space->isSpaceOwner($user->id);
                        $isSelf = $user->id === $selfId;
                        $canEditRole = !$isOwner && (!$isSelf || $allowSelfRemoval);
                        $canRemove = !$isOwner && (!$isSelf || $allowSelfRemoval);
                        ?>
                        <tr>
                            <td>
                                <div class="space-assign-person">
                                    <?= UserImage::widget([
                                        'user' => $user,
                                        'width' => 38,
                                        'height' => 38,
                                        'link' => false,
                                        'htmlOptions' => ['class' => 'space-assign-avatar'],
                                        'hideOnlineStatus' => true,
                                    ]) ?>
                                    <div class="space-assign-person-text">
                                        <a class="space-assign-person-name" href="<?= $user->getUrl() ?>"
                                           data-pjax-prevent><?= Html::encode($user->displayName) ?></a>
                                        <span class="space-assign-person-meta">
                                            <?= Html::encode($user->username) ?><?= $isSelf ? ' · você' : '' ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($isOwner) : ?>
                                    <?= Badge::warning($roleLabels[Space::USERGROUP_OWNER] ?? 'Proprietário')->pill() ?>
                                <?php elseif ($canEditRole) : ?>
                                    <?= Html::beginForm($urls['assignPerson'], 'post', ['class' => 'space-assign-inline-form']) ?>
                                    <?= Html::hiddenInput('AssignPersonForm[userGuids][]', $user->guid) ?>
                                    <div class="input-group input-group-sm">
                                        <select name="AssignPersonForm[role]" class="form-select"
                                                aria-label="Papel de <?= Html::encode($user->displayName) ?>">
                                            <?php foreach ($roleOptions as $roleValue => $roleLabel) : ?>
                                                <option value="<?= Html::encode($roleValue) ?>"
                                                    <?= $membership->group_id === $roleValue ? 'selected' : '' ?>>
                                                    <?= Html::encode($roleLabel) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?= Button::light('Salvar')->icon('check')->submit()->sm() ?>
                                    </div>
                                    <?= Html::endForm() ?>
                                <?php else : ?>
                                    <?= Badge::info($roleLabels[$membership->group_id] ?? $membership->group_id)->pill() ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($canRemove) : ?>
                                    <?= Html::beginForm($urls['removePerson'], 'post', ['class' => 'd-inline']) ?>
                                    <?= Html::hiddenInput('userId', $user->id) ?>
                                    <?= Button::danger('Remover')
                                        ->icon('trash')
                                        ->submit()
                                        ->sm()
                                        ->confirm(
                                            'Remover pessoa',
                                            'Remover ' . $user->displayName . ' deste espaço?',
                                            'Remover',
                                        ) ?>
                                    <?= Html::endForm() ?>
                                <?php else : ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?= LinkPager::widget([
                'pagination' => $membersProvider->getPagination(),
                'options' => ['class' => 'pagination justify-content-center space-assign-pagination'],
            ]) ?>
        <?php endif; ?>
    </div>
</section>

<section class="space-assign-card">
    <header class="space-assign-card-head">
        <div>
            <h4><i class="fa fa-users"></i> Grupos padrão</h4>
            <p>Associe grupos de usuários ao espaço. Pessoas que entrarem no grupo depois passam a fazer
                parte deste espaço automaticamente.</p>
        </div>
    </header>

    <div class="space-assign-card-body">
        <?php if (!empty($groupOptions)) : ?>
            <?php $form = ActiveForm::begin(['action' => $urls['assignGroup']]); ?>
            <div class="row g-2 align-items-end">
                <div class="col-lg-6">
                    <?= $form->field($groupForm, 'groupId')
                        ->dropDownList($groupOptions, ['prompt' => 'Selecione um grupo...'])
                        ->label('Grupo de usuários') ?>
                </div>
                <div class="col-lg-6 space-assign-form-actions">
                    <?= Button::primary('Associar grupo')->icon('link')->submit() ?>
                </div>
            </div>
            <div class="space-assign-check">
                <?= $form->field($groupForm, 'addCurrentMembers')->checkbox() ?>
                <p class="help-block">Sem esta opção, apenas as pessoas que entrarem no grupo daqui para
                    frente serão adicionadas ao espaço.</p>
            </div>
            <?php ActiveForm::end(); ?>
        <?php else : ?>
            <p class="space-assign-empty">Todos os grupos de usuários já estão associados a este espaço.</p>
        <?php endif; ?>

        <?php if (empty($groupSpaces)) : ?>
            <p class="space-assign-empty">Nenhum grupo está associado a este espaço.</p>
        <?php else : ?>
            <ul class="space-assign-group-list">
                <?php foreach ($groupSpaces as $groupSpace) : ?>
                    <?php
                    $group = $groupSpace->group;
                    if ($group === null) {
                        continue;
                    }
                    $groupUserCount = $group->getAllGroupUsers()->count();
                    ?>
                    <li class="space-assign-group-item">
                        <div class="space-assign-group-icon"><i class="fa fa-users"></i></div>
                        <div class="space-assign-group-text">
                            <strong><?= Html::encode($group->name) ?></strong>
                            <span><?= $groupUserCount ?> <?= $groupUserCount === 1 ? 'pessoa no grupo' : 'pessoas no grupo' ?>
                                · novas pessoas entram automaticamente</span>
                        </div>
                        <?= Html::beginForm($urls['removeGroup'], 'post', ['class' => 'space-assign-inline-form']) ?>
                        <?= Html::hiddenInput('groupId', $group->id) ?>
                        <?= Button::danger('Desassociar')
                            ->icon('unlink')
                            ->submit()
                            ->sm()
                            ->confirm(
                                'Desassociar grupo',
                                'Desassociar ' . $group->name . '? Quem já entrou no espaço permanece como membro.',
                                'Desassociar',
                            ) ?>
                        <?= Html::endForm() ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="space-assign-note"><i class="fa fa-info-circle"></i> Desassociar um grupo não remove as
                pessoas que já entraram no espaço por causa dele.</p>
        <?php endif; ?>
    </div>
</section>
