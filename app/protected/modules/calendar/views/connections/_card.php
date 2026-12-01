<?php

use humhub\helpers\Html;
use humhub\modules\calendar\models\Connection;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $connection Connection */
/* @var $isCustom bool */

$providerId = (string)$connection->provider;
$label = $connection->getLabel();
$errors = $connection->getErrors();
$isSaved = !$connection->isNewRecord;
$isEnabled = (int)$connection->enabled === 1;
$meta = $connection->getMeta();
$supportsAgenda = $meta === null || !empty($meta['agenda']);
$supportsConference = $meta !== null && !empty($meta['conference']);
$fieldId = preg_replace('~[^a-z0-9_-]+~i', '-', $providerId);
?>
<article class="calendar-connection-card calendar-connection-card--<?= Html::encode($isCustom ? 'custom' : $providerId) ?>">
    <header class="calendar-connection-card-head">
        <span class="calendar-connection-icon calendar-connection-icon--<?= Html::encode($isCustom ? 'custom' : $providerId) ?>">
            <i class="fa <?= Html::encode($connection->getIcon()) ?>"></i>
        </span>

        <div class="calendar-connection-card-title">
            <h2><?= Html::encode($label) ?></h2>
            <span class="calendar-connection-card-status<?= $connection->isConnected() ? ' is-connected' : '' ?>">
                <span class="calendar-connection-dot" aria-hidden="true"></span>
                <?= Html::encode($connection->getStatusLabel()) ?>
            </span>
        </div>
    </header>

    <p class="calendar-connection-card-desc"><?= Html::encode($connection->getDescription()) ?></p>

    <?php if (!empty($errors)): ?>
        <div class="calendar-connection-errors" role="alert">
            <i class="fa fa-exclamation-triangle"></i>
            <ul>
                <?php foreach ($errors as $messages): ?>
                    <?php foreach ($messages as $message): ?>
                        <li><?= Html::encode($message) ?></li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?= Html::beginForm(['/calendar/connections/save'], 'post', ['class' => 'calendar-connection-form']) ?>
        <?= Html::hiddenInput('provider', $providerId) ?>
        <?php if ($isSaved): ?>
            <?= Html::hiddenInput('id', $connection->id) ?>
        <?php endif; ?>

        <?php if ($isCustom): ?>
            <div class="calendar-field">
                <label for="label-<?= Html::encode($fieldId) ?>">Nome da agenda</label>
                <?= Html::textInput('Connection[label]', $connection->label, [
                    'id' => 'label-' . $fieldId,
                    'class' => 'form-control',
                    'placeholder' => 'Ex.: Agenda da equipe',
                    'autocomplete' => 'off',
                    'required' => true,
                ]) ?>
            </div>
        <?php endif; ?>

        <?php if ($supportsAgenda): ?>
            <div class="calendar-field">
                <label for="ics-<?= Html::encode($fieldId) ?>">Endereço .ics da agenda</label>
                <?= Html::textInput('Connection[ics_url]', $connection->ics_url, [
                    'id' => 'ics-' . $fieldId,
                    'class' => 'form-control',
                    'placeholder' => 'https://calendar.google.com/calendar/ical/.../basic.ics',
                    'autocomplete' => 'off',
                ]) ?>
                <small>Cole o endereço iCal. Deixe vazio para não importar eventos.</small>
            </div>
        <?php endif; ?>

        <?php if ($supportsConference): ?>
            <div class="calendar-field">
                <label for="template-<?= Html::encode($fieldId) ?>">Modelo de link da sala</label>
                <?= Html::textInput('Connection[conference_url_template]', $connection->conference_url_template, [
                    'id' => 'template-' . $fieldId,
                    'class' => 'form-control',
                    'placeholder' => 'https://' . $providerId . '.example.com/sala/{sala}',
                    'autocomplete' => 'off',
                ]) ?>
                <small>Variáveis: <code>{sala}</code>, <code>{titulo}</code> e <code>{id}</code>.</small>
            </div>
        <?php endif; ?>

        <div class="calendar-field">
            <label for="key-<?= Html::encode($fieldId) ?>">Chave de API / token <span>(opcional)</span></label>
            <?= Html::textInput('Connection[api_key]', $connection->api_key, [
                'id' => 'key-' . $fieldId,
                'class' => 'form-control',
                'placeholder' => 'Usada apenas se o provedor exigir',
                'autocomplete' => 'off',
            ]) ?>
        </div>

        <label class="calendar-switch" for="enabled-<?= Html::encode($fieldId) ?>">
            <input type="hidden" name="Connection[enabled]" value="0">
            <?= Html::checkbox('Connection[enabled]', $isEnabled, [
                'id' => 'enabled-' . $fieldId,
                'value' => '1',
            ]) ?>
            <span class="calendar-switch-track" aria-hidden="true"></span>
            <span class="calendar-switch-label">Conexão ativa</span>
        </label>

        <div class="calendar-connection-card-actions">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa fa-floppy-o"></i> Salvar
            </button>
        </div>
    <?= Html::endForm() ?>

    <?php if ($isSaved && $connection->hasAgenda()): ?>
        <div class="calendar-connection-card-sync">
            <div class="calendar-connection-card-sync-info">
                <?php if ($connection->getLastSyncLabel() !== null): ?>
                    <i class="fa fa-refresh"></i> Última sincronização: <?= Html::encode($connection->getLastSyncLabel()) ?>
                <?php else: ?>
                    <i class="fa fa-clock-o"></i> Ainda não sincronizada
                <?php endif; ?>

                <?php if (trim((string)$connection->last_status) !== ''): ?>
                    <span class="calendar-connection-card-sync-status"><?= Html::encode($connection->last_status) ?></span>
                <?php endif; ?>
            </div>

            <?= Html::beginForm(['/calendar/connections/test'], 'post', ['class' => 'calendar-inline-form']) ?>
                <?= Html::hiddenInput('id', $connection->id) ?>
                <button type="submit" class="btn btn-light btn-sm">
                    <i class="fa fa-plug"></i> Testar
                </button>
            <?= Html::endForm() ?>

            <?= Html::beginForm(['/calendar/connections/sync'], 'post', ['class' => 'calendar-inline-form']) ?>
                <?= Html::hiddenInput('id', $connection->id) ?>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa fa-refresh"></i> Sincronizar
                </button>
            <?= Html::endForm() ?>
        </div>
    <?php elseif (!$isSaved): ?>
        <p class="calendar-connection-card-hint">
            <i class="fa fa-lightbulb-o"></i>
            Salve a conexão para liberar o teste e a sincronização.
        </p>
    <?php elseif (!$connection->hasAgenda()): ?>
        <p class="calendar-connection-card-hint">
            <i class="fa fa-lightbulb-o"></i>
            Sem endereço .ics, esta conexão serve apenas como modelo de sala.
        </p>
    <?php endif; ?>

    <?php if ($isCustom && $isSaved): ?>
        <?= Html::beginForm(['/calendar/connections/delete'], 'post', ['class' => 'calendar-connection-delete']) ?>
            <?= Html::hiddenInput('id', $connection->id) ?>
            <button type="submit" data-action-confirm="Excluir esta agenda? Os eventos importados dela também serão removidos.">
                <i class="fa fa-trash"></i> Excluir agenda
            </button>
        <?= Html::endForm() ?>
    <?php endif; ?>
</article>
