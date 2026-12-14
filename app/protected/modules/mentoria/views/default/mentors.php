<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/** @var humhub\modules\user\models\Group|null $group */
/** @var int[] $mentorUserIds */
/** @var humhub\modules\user\models\User[] $allUsers */
/** @var array<int, int> $studentCounts */
?>

<div class="mentoria-page">
    <div class="mentoria-top-nav">
        <a href="<?= Url::to(['index']) ?>" class="mentoria-back-link"><i class="fa fa-arrow-left"></i> Voltar para Mentoria EX Devedor</a>
    </div>

    <div class="mentoria-hero">
        <div class="mentoria-hero-copy">
            <span class="mentoria-eyebrow"><i class="fa fa-users"></i> Equipe de Mentoria</span>
            <h1>Acesso de Mentores</h1>
            <p>Cadastre novos mentores ou promova usuários existentes para o grupo <strong>Mentores EX Devedor</strong>. Mentores acessam o painel <code>/mentoria</code> para acompanhar seus alunos, conduzir encontros, personalizar planos de ação e subir documentos.</p>
        </div>
    </div>

    <div class="mentoria-two-col">
        <!-- Cadastrar Novo Mentor -->
        <div class="mentoria-card">
            <div class="mentoria-card-head">
                <div>
                    <h2><i class="fa fa-user-plus"></i> Cadastrar Novo Mentor</h2>
                    <p>Cria a conta de acesso ao sistema já ativa e vinculada à equipe de mentores.</p>
                </div>
            </div>

            <form method="post" action="<?= Url::to(['create-mentor']) ?>">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                <div class="mentoria-grid-2">
                    <div class="mentoria-col-2">
                        <label>Nome Completo do Mentor</label>
                        <input type="text" name="name" required class="form-control" placeholder="Ex.: Carlos Eduardo Lima">
                    </div>
                    <div>
                        <label>E-mail de Acesso</label>
                        <input type="email" name="email" required class="form-control" placeholder="mentor@exdevedor.com.br">
                    </div>
                    <div>
                        <label>WhatsApp / Telefone (opcional)</label>
                        <input type="text" name="phone" class="form-control" placeholder="(11) 99999-9999">
                    </div>
                    <div class="mentoria-col-2">
                        <label>Senha Inicial de Acesso (mín. 6 caracteres)</label>
                        <input type="password" name="password" required minlength="6" class="form-control" placeholder="Defina a senha inicial do mentor">
                    </div>
                </div>
                <div class="mentoria-card-actions">
                    <button type="submit" class="mentoria-btn-primary">
                        <i class="fa fa-check"></i> Criar Conta de Mentor
                    </button>
                </div>
            </form>
        </div>

        <!-- Lista de Usuários & Permissões de Mentor -->
        <div class="mentoria-card">
            <div class="mentoria-card-head">
                <div>
                    <h2><i class="fa fa-shield"></i> Usuários com Acesso de Mentor</h2>
                    <p>Promova ou remova usuários da equipe de mentores em um clique.</p>
                </div>
            </div>

            <div class="mentoria-doc-list">
                <?php foreach ($allUsers as $u): ?>
                    <?php
                    $isAdmin = $u->isSystemAdmin();
                    $inGroup = in_array((int)$u->id, $mentorUserIds, true);
                    $isMentor = $isAdmin || $inGroup;
                    $cnt = $studentCounts[(int)$u->id] ?? 0;
                    ?>
                    <div class="mentoria-doc-item">
                        <div class="mentoria-avatar is-sm"><?= Html::encode(mb_strtoupper(mb_substr($u->displayName, 0, 2))) ?></div>
                        <div class="mentoria-doc-info">
                            <strong>
                                <?= Html::encode($u->displayName) ?>
                                <?php if ($isAdmin): ?>
                                    <span class="mentoria-month-pill" style="margin-left:6px;">Admin</span>
                                <?php elseif ($inGroup): ?>
                                    <span class="mentoria-status-pill" style="--st-color:#16a34a; margin-left:6px;">Mentor</span>
                                <?php endif; ?>
                            </strong>
                            <span><?= Html::encode($u->email) ?> • <?= $cnt ?> aluno(s) atribuído(s)</span>
                        </div>
                        <div class="mentoria-doc-actions">
                            <?php if (!$isAdmin): ?>
                                <form method="post" action="<?= Url::to(['toggle-mentor', 'id' => $u->id]) ?>" style="margin:0;">
                                    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                                    <?php if ($inGroup): ?>
                                        <button type="submit" class="mentoria-btn-danger-outline btn-xs">Remover Mentor</button>
                                    <?php else: ?>
                                        <button type="submit" class="mentoria-btn-secondary btn-xs"><i class="fa fa-plus"></i> Tornar Mentor</button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
