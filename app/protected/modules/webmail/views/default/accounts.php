<?php

use humhub\helpers\Html;
use humhub\modules\webmail\models\EmailAccount;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $accounts EmailAccount[] */
/* @var $providers array<string, array<string, mixed>> */
/* @var $flashMsg string */

$flashLabels = [
    'account_created' => 'Conta de e-mail conectada com sucesso!',
    'account_updated' => 'Configurações da conta atualizadas.',
    'account_deleted' => 'Conta de e-mail desconectada e removida.',
];
?>
<div class="wm-accounts-page">
    <div class="wm-accounts-top">
        <a class="cs-embedded-back" href="<?= Url::to(['/webmail/default/index']) ?>">
            <i class="fa fa-angle-left" aria-hidden="true"></i> Voltar para Caixa de Entrada
        </a>
    </div>

    <?php if ($flashMsg !== '' && isset($flashLabels[$flashMsg])): ?>
        <div class="tasks-alert tasks-alert--success" role="status">
            <i class="fa fa-check-circle"></i> <?= Html::encode($flashLabels[$flashMsg]) ?>
        </div>
    <?php endif; ?>

    <header class="sites-hero wm-accounts-hero">
        <div class="sites-hero-copy">
            <span class="sites-eyebrow"><i class="fa fa-plug"></i> Integrações IMAP &amp; SMTP</span>
            <h1>Contas de E-mail Conectadas</h1>
            <p>Conecte quantas contas quiser — <strong>Hostinger</strong>, <strong>Gmail</strong>, <strong>Outlook</strong>, <strong>Apple iCloud</strong>, Yahoo, Zoho, Locaweb ou qualquer servidor IMAP/SMTP próprio. Todas as senhas são armazenadas criptografadas.</p>
        </div>
        <div class="sites-hero-actions">
            <a class="btn btn-primary" href="<?= Url::to(['/webmail/default/account-create', 'provider' => 'hostinger']) ?>">
                <i class="fa fa-plus"></i> Conectar nova conta
            </a>
            <a class="linkhub-hero-ghost" href="<?= Url::to(['/webmail/default/index']) ?>">
                <i class="fa fa-inbox"></i> Abrir Caixa de Entrada
            </a>
        </div>
    </header>

    <?php if (!empty($accounts)): ?>
        <section class="wm-acc-section">
            <h2 class="wm-section-title"><i class="fa fa-envelope-o"></i> Suas contas conectadas (<?= count($accounts) ?>)</h2>
            <div class="wm-acc-grid">
                <?php foreach ($accounts as $acc): ?>
                    <?php $pMeta = $acc->getProviderMeta(); ?>
                    <article class="wm-acc-card" style="--wm-acc-color: <?= Html::encode($acc->color ?: $pMeta['color']) ?>;">
                        <div class="wm-acc-card-head">
                            <span class="wm-acc-ico">
                                <i class="fa <?= Html::encode($pMeta['icon']) ?>" aria-hidden="true"></i>
                            </span>
                            <div class="wm-acc-meta">
                                <div class="wm-acc-title-row">
                                    <strong><?= Html::encode($acc->label) ?></strong>
                                    <?php if ($acc->is_default): ?>
                                        <span class="wm-pill-default">Padrão</span>
                                    <?php endif; ?>
                                </div>
                                <span><?= Html::encode($acc->email) ?></span>
                            </div>
                            <span class="wm-status-dot <?= $acc->status === EmailAccount::STATUS_ERROR ? 'is-err' : 'is-ok' ?>"
                                  title="<?= $acc->status === EmailAccount::STATUS_ERROR ? Html::encode((string)$acc->last_error) : 'Conectada' ?>">
                                <?= $acc->status === EmailAccount::STATUS_ERROR ? 'Atenção' : 'Ativa' ?>
                            </span>
                        </div>

                        <div class="wm-acc-servers">
                            <div>
                                <small>IMAP (Receber)</small>
                                <code><?= Html::encode($acc->imap_host) ?>:<?= (int)$acc->imap_port ?> (<?= strtoupper(Html::encode($acc->imap_encryption)) ?>)</code>
                            </div>
                            <div>
                                <small>SMTP (Enviar)</small>
                                <code><?= Html::encode($acc->smtp_host) ?>:<?= (int)$acc->smtp_port ?> (<?= strtoupper(Html::encode($acc->smtp_encryption)) ?>)</code>
                            </div>
                        </div>

                        <?php if ($acc->last_error): ?>
                            <div class="wm-acc-error">
                                <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                                <span><?= Html::encode($acc->last_error) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="wm-acc-foot">
                            <span class="wm-acc-sync-time">
                                <i class="fa fa-refresh" aria-hidden="true"></i>
                                <?= $acc->last_sync_at ? ('Sincronizado em ' . date('d/m H:i', (int)$acc->last_sync_at)) : 'Ainda não sincronizado' ?>
                            </span>
                            <div class="wm-acc-actions">
                                <form method="post" action="<?= Url::to(['/webmail/default/sync']) ?>" style="display:inline">
                                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                    <?= Html::hiddenInput('accountId', (int)$acc->id) ?>
                                    <button type="submit" class="btn btn-default btn-xs">
                                        <i class="fa fa-refresh"></i> Sincronizar
                                    </button>
                                </form>
                                <a class="btn btn-default btn-xs" href="<?= Url::to(['/webmail/default/account-edit', 'id' => $acc->id]) ?>">
                                    <i class="fa fa-pencil"></i> Editar
                                </a>
                                <form method="post" action="<?= Url::to(['/webmail/default/account-delete', 'id' => $acc->id]) ?>" style="display:inline">
                                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                    <button type="submit" class="btn btn-default btn-xs wm-btn-danger"
                                            onclick="return confirm('Desconectar a conta &quot;<?= Html::encode($acc->email) ?>&quot; e remover mensagens em cache?');">
                                        <i class="fa fa-trash-o"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="wm-acc-section">
        <h2 class="wm-section-title"><i class="fa fa-plus-circle"></i> Conectar um provedor de e-mail</h2>
        <p class="wm-section-sub">Selecione seu provedor para preencher automaticamente as portas e servidores IMAP/SMTP.</p>

        <div class="wm-provider-grid">
            <?php foreach ($providers as $pKey => $p): ?>
                <a class="wm-provider-card"
                   href="<?= Url::to(['/webmail/default/account-create', 'provider' => $pKey]) ?>"
                   style="--wm-p-color: <?= Html::encode($p['color']) ?>;">
                    <span class="wm-provider-ico">
                        <i class="fa <?= Html::encode($p['icon']) ?>" aria-hidden="true"></i>
                    </span>
                    <div class="wm-provider-copy">
                        <strong><?= Html::encode($p['label']) ?></strong>
                        <small><?= Html::encode($p['subtitle']) ?></small>
                    </div>
                    <i class="fa fa-angle-right wm-provider-arrow" aria-hidden="true"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>
