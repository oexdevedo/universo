<?php

use humhub\helpers\Html;
use humhub\modules\calendar\models\Connection;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $presets array<string, Connection> */
/* @var $custom Connection[] */
/* @var $newConnection Connection */
/* @var $notice array{type: string, message: string}|null */

$notice = $notice ?? null;
$newErrors = $newConnection->getErrors();
?>
<div class="calendar-page calendar-connections-page">
    <a class="calendar-back" href="<?= Url::to(['/calendar/default/index']) ?>">
        <i class="fa fa-angle-left"></i> Voltar à agenda
    </a>

    <header class="calendar-hero">
        <div class="calendar-hero-copy">
            <span class="calendar-eyebrow"><i class="fa fa-plug"></i> Conexões</span>
            <h1>Agenda e salas de vídeo</h1>
            <p>Conecte qualquer agenda externa por endereço .ics e configure o modelo de link das salas de videoconferência.</p>
        </div>

        <div class="calendar-hero-actions">
            <a class="calendar-hero-ghost" href="<?= Url::to(['/calendar/default/index']) ?>">
                <i class="fa fa-calendar-o"></i> Ir para a agenda
            </a>
        </div>
    </header>

    <?php if ($notice !== null): ?>
        <div class="calendar-alert calendar-alert--<?= $notice['type'] === 'success' ? 'success' : 'error' ?>" role="status">
            <i class="fa <?= $notice['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <?= Html::encode($notice['message']) ?>
        </div>
    <?php endif; ?>

    <div class="calendar-connections-note">
        <i class="fa fa-info-circle"></i>
        <div>
            <strong>Importação somente leitura.</strong>
            Os eventos da agenda externa são copiados para o HumHub e atualizados pelo botão
            <em>Sincronizar</em>. A edição continua sendo feita na agenda de origem. Endereços
            <code>webcal://</code> também são aceitos.
        </div>
    </div>

    <section class="calendar-connections-section">
        <div class="calendar-section-head">
            <h2>Serviços de agenda e sala</h2>
            <p>Integrações prontas para Google Agenda, iCall, Candary e Call.com.</p>
        </div>

        <div class="calendar-connections-grid">
            <?php foreach ($presets as $providerId => $connection): ?>
                <?= $this->render('_card', [
                    'connection' => $connection,
                    'isCustom' => false,
                ]) ?>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="calendar-connections-section" id="outras-agendas">
        <div class="calendar-section-head">
            <h2>Outras agendas</h2>
            <p>Google, Outlook, iCloud ou qualquer serviço que ofereça um endereço iCal.</p>
        </div>

        <div class="calendar-connections-grid">
            <?php foreach ($custom as $connection): ?>
                <?= $this->render('_card', [
                    'connection' => $connection,
                    'isCustom' => true,
                ]) ?>
            <?php endforeach; ?>

            <article class="calendar-connection-card calendar-connection-card--add<?= !empty($newErrors) ? ' has-errors' : '' ?>">
                <header class="calendar-connection-card-head">
                    <span class="calendar-connection-icon calendar-connection-icon--add">
                        <i class="fa fa-plus"></i>
                    </span>

                    <div class="calendar-connection-card-title">
                        <h2>Adicionar agenda</h2>
                        <span class="calendar-connection-card-status">Qualquer endereço .ics</span>
                    </div>
                </header>

                <p class="calendar-connection-card-desc">Dê um nome à agenda e cole o endereço iCal fornecido pelo serviço.</p>

                <?php if (!empty($newErrors)): ?>
                    <div class="calendar-connection-errors" role="alert">
                        <i class="fa fa-exclamation-triangle"></i>
                        <ul>
                            <?php foreach ($newErrors as $messages): ?>
                                <?php foreach ($messages as $message): ?>
                                    <li><?= Html::encode($message) ?></li>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?= Html::beginForm(['/calendar/connections/add'], 'post', ['class' => 'calendar-connection-form']) ?>
                    <div class="calendar-field">
                        <label for="new-label">Nome da agenda</label>
                        <?= Html::textInput('Connection[label]', $newConnection->label, [
                            'id' => 'new-label',
                            'class' => 'form-control',
                            'placeholder' => 'Ex.: Agenda da equipe',
                            'autocomplete' => 'off',
                            'required' => true,
                        ]) ?>
                    </div>

                    <div class="calendar-field">
                        <label for="new-ics">Endereço .ics da agenda</label>
                        <?= Html::textInput('Connection[ics_url]', $newConnection->ics_url, [
                            'id' => 'new-ics',
                            'class' => 'form-control',
                            'placeholder' => 'https://exemplo.com/agenda.ics',
                            'autocomplete' => 'off',
                            'required' => true,
                        ]) ?>
                        <small>Endereços <code>webcal://</code> são convertidos automaticamente.</small>
                    </div>

                    <label class="calendar-switch" for="new-enabled">
                        <input type="hidden" name="Connection[enabled]" value="0">
                        <?= Html::checkbox('Connection[enabled]', true, [
                            'id' => 'new-enabled',
                            'value' => '1',
                        ]) ?>
                        <span class="calendar-switch-track" aria-hidden="true"></span>
                        <span class="calendar-switch-label">Conexão ativa</span>
                    </label>

                    <div class="calendar-connection-card-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Adicionar agenda
                        </button>
                    </div>
                <?= Html::endForm() ?>
            </article>
        </div>
    </section>
</div>
