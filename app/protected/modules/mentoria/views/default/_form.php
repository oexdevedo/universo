<?php

use humhub\helpers\Html;
use humhub\modules\mentoria\Module;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/** @var humhub\modules\mentoria\models\MentoriaStudent $model */
/** @var array<int, string> $mentors */
/** @var bool $isEdit */
?>

<div class="mentoria-page">
    <div class="mentoria-breadcrumb">
        <a href="<?= Url::to(['index']) ?>"><i class="fa fa-arrow-left"></i> Voltar para Alunos</a>
    </div>

    <div class="mentoria-form-card">
        <div class="mentoria-form-head">
            <div>
                <span class="mentoria-eyebrow">Mentoria EX Devedor • 10 Meses</span>
                <h1><?= $isEdit ? 'Editar Cadastro: ' . Html::encode($model->name) : 'Novo Cadastro de Aluno' ?></h1>
                <p>Ao salvar um novo aluno, os <strong>16 encontros</strong> dos 10 meses (3/mês nos primeiros 3 meses e 1/mês nos meses 4 a 10) são gerados automaticamente com protocolos e planos de ação.</p>
            </div>
        </div>

        <?php $form = ActiveForm::begin([
            'options' => ['enctype' => 'multipart/form-data', 'class' => 'mentoria-form'],
        ]); ?>

        <div class="mentoria-form-section">
            <h3><i class="fa fa-user-o"></i> Dados Pessoais & Contato</h3>
            <div class="mentoria-grid-3">
                <div class="mentoria-field mentoria-col-2">
                    <?= $form->field($model, 'name')->textInput(['placeholder' => 'Ex.: Maria Silva Santos']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'cpf_cnpj')->textInput(['placeholder' => '000.000.000-00']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'email')->textInput(['type' => 'email', 'placeholder' => 'aluno@email.com']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'whatsapp')->textInput(['placeholder' => '(11) 99999-9999']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'phone')->textInput(['placeholder' => '(11) 3333-4444']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'profession')->textInput(['placeholder' => 'Ex.: Analista, Autônomo']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'city')->textInput(['placeholder' => 'Cidade']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'state')->textInput(['placeholder' => 'UF', 'maxlength' => 10]) ?>
                </div>
            </div>
        </div>

        <div class="mentoria-form-section">
            <h3><i class="fa fa-file-text-o"></i> Contrato & Vigência (10 Meses)</h3>
            <div class="mentoria-grid-3">
                <div class="mentoria-field">
                    <?= $form->field($model, 'mentor_id')->dropDownList($mentors, ['prompt' => 'Selecione o mentor...']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'status')->dropDownList(array_map(static fn ($s) => $s['label'], Module::getStudentStatuses())) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'contract_months')->textInput(['type' => 'number', 'min' => 1, 'max' => 36]) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'start_date')->textInput(['type' => 'date']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'contract_end_date')->textInput(['type' => 'date']) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'contract_value')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                </div>
                <div class="mentoria-field mentoria-col-2">
                    <label class="control-label" for="contract_file">Arquivar Contrato Assinado (PDF, DOC, Imagem)</label>
                    <input type="file" id="contract_file" name="contract_file" class="form-control">
                    <small class="text-muted">O arquivo ficará salvo no Cofre de Documentos do aluno.</small>
                </div>
                <div class="mentoria-field mentoria-col-3">
                    <?= $form->field($model, 'contract_notes')->textarea(['rows' => 2, 'placeholder' => 'Condições combinadas, forma de pagamento, renovação...']) ?>
                </div>
            </div>
        </div>

        <div class="mentoria-form-section">
            <h3><i class="fa fa-line-chart"></i> Diagnóstico Financeiro Inicial (Linha de Base)</h3>
            <div class="mentoria-grid-3">
                <div class="mentoria-field">
                    <?= $form->field($model, 'monthly_income')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'monthly_expenses')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'initial_debt_total')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'current_debt_total')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'emergency_reserve')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                </div>
                <div class="mentoria-field">
                    <?= $form->field($model, 'total_invested')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                </div>
            </div>
        </div>

        <div class="mentoria-form-section">
            <h3><i class="fa fa-sticky-note-o"></i> Anotações Iniciais do Mentor</h3>
            <div class="mentoria-field">
                <?= $form->field($model, 'mentor_notes')->textarea([
                    'rows' => 4,
                    'placeholder' => 'Registre histórico do aluno, crenças financeiras, contexto familiar, principais dores e metas para os 10 meses...',
                ])->label(false) ?>
            </div>
        </div>

        <div class="mentoria-form-actions">
            <a href="<?= Url::to($isEdit ? ['view', 'id' => $model->id] : ['index']) ?>" class="btn btn-default">Cancelar</a>
            <button type="submit" class="mentoria-btn-primary">
                <i class="fa fa-check"></i> <?= $isEdit ? 'Salvar Alterações' : 'Cadastrar Aluno & Gerar 16 Encontros' ?>
            </button>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
