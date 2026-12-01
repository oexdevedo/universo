<?php

use humhub\helpers\Html;
use humhub\modules\calendar\models\Connection;
use humhub\modules\calendar\models\Event;
use humhub\modules\calendar\Module;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $event Event */
/* @var $connections array<string, Connection> */

$isNew = $event->isNewRecord;
$autoProviders = [];

foreach ($connections as $providerId => $connection) {
    if ($connection->hasConference() && $connection->isEnabled()) {
        $autoProviders[] = $connection->getLabel();
    }
}
?>
<?php $form = ActiveForm::begin(['options' => ['class' => 'calendar-form']]); ?>

<div class="calendar-form-grid">
    <div class="calendar-form-main">
        <div class="calendar-form-card">
            <?= $form->field($event, 'title')->textInput([
                'maxlength' => true,
                'placeholder' => 'Ex.: Reunião de planejamento',
                'autofocus' => $isNew,
            ]) ?>

            <?= $form->field($event, 'description')->textarea([
                'rows' => 8,
                'placeholder' => 'Pauta, participantes ou observações do evento (opcional).',
            ]) ?>
        </div>

        <div class="calendar-form-card">
            <h2 class="calendar-form-section-title"><i class="fa fa-clock-o"></i> Horário</h2>

            <div class="calendar-form-row">
                <?= $form->field($event, 'startLocal')->textInput(['type' => 'datetime-local']) ?>
                <?= $form->field($event, 'endLocal')->textInput(['type' => 'datetime-local']) ?>
            </div>

            <?= $form->field($event, 'all_day')->checkbox()->hint('Eventos de dia inteiro aparecem sem horário na agenda.') ?>

            <?= $form->field($event, 'location')->textInput([
                'maxlength' => true,
                'placeholder' => 'Sala, endereço ou link (opcional)',
            ]) ?>
        </div>
    </div>

    <aside class="calendar-form-side">
        <div class="calendar-form-card">
            <h2 class="calendar-form-section-title"><i class="fa fa-video-camera"></i> Sala de vídeo</h2>

            <?= $form->field($event, 'conference_provider')->dropDownList(
                Module::getConferenceProviders(),
                ['prompt' => 'Nenhuma'],
            )->hint(!empty($autoProviders)
                ? 'Com sala configurada, o link é gerado automaticamente: ' . Html::encode(implode(', ', $autoProviders)) . '.'
                : 'Nenhum provedor tem modelo de link configurado ainda. Peça ao administrador para conectar iCall, Candary ou Call.com.') ?>

            <?= $form->field($event, 'conference_url')->textInput([
                'maxlength' => true,
                'placeholder' => 'https://... (opcional)',
            ])->hint('Cole um link de sala pronto ou deixe vazio para gerar pelo modelo do provedor.') ?>
        </div>

        <div class="calendar-form-card">
            <h2 class="calendar-form-section-title"><i class="fa fa-eye"></i> Visibilidade</h2>

            <?= $form->field($event, 'visibility')->radioList([
                Event::VISIBILITY_PUBLIC => ['icon' => 'globe', 'label' => 'Público'],
                Event::VISIBILITY_PRIVATE => ['icon' => 'lock', 'label' => 'Privado'],
            ], [
                'template' => 'pills',
                'wide' => true,
            ])->hint('Privado: somente você e administradores veem o evento.') ?>
        </div>

        <?php if ($event->isImported()): ?>
            <div class="calendar-form-note">
                <i class="fa fa-info-circle"></i>
                Este evento veio de uma agenda externa e é atualizado automaticamente.
            </div>
        <?php endif; ?>
    </aside>
</div>

<div class="calendar-form-actions">
    <button type="submit" class="btn btn-primary">
        <i class="fa <?= $isNew ? 'fa-paper-plane' : 'fa-check' ?>"></i>
        <?= $isNew ? 'Criar evento' : 'Salvar alterações' ?>
    </button>

    <a class="btn btn-light" href="<?= $isNew
        ? Url::to(['/calendar/default/index'])
        : Url::to(['/calendar/default/view', 'id' => $event->id]) ?>">
        Cancelar
    </a>
</div>

<?php ActiveForm::end() ?>
