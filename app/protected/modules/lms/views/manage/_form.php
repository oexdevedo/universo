<?php

use humhub\helpers\Html;
use humhub\modules\lms\models\Course;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $instructors array<int, string> */
/* @var $isAdmin bool */

$isNew = $course->isNewRecord;
$cancelUrl = $isNew
    ? Url::to(['/lms/manage/index'])
    : Url::to(['/lms/manage/lessons', 'id' => $course->id]);
?>
<?php $form = ActiveForm::begin(['options' => ['class' => 'lms-form']]); ?>

<div class="lms-form-grid">
    <div class="lms-form-main">
        <section class="lms-form-card">
            <h2 class="lms-form-section-title"><i class="fa fa-graduation-cap"></i> Conteúdo do curso</h2>

            <?= $form->field($course, 'title')->textInput([
                'maxlength' => true,
                'placeholder' => 'Ex.: Atendimento ao cliente com empatia',
                'autofocus' => $isNew,
            ]) ?>

            <?= $form->field($course, 'summary')->textInput([
                'maxlength' => true,
                'placeholder' => 'Uma frase que resume o que o aluno vai aprender.',
            ])->hint('Aparece nos cards do catálogo.') ?>

            <?= $form->field($course, 'description')->textarea([
                'rows' => 10,
                'placeholder' => 'Explique o objetivo do curso, para quem ele é indicado e o que será aprendido.',
            ]) ?>
        </section>

        <section class="lms-form-card">
            <h2 class="lms-form-section-title"><i class="fa fa-question-circle"></i> Classificação</h2>

            <?= $form->field($course, 'category')->dropDownList(Course::CATEGORIES) ?>
            <?= $form->field($course, 'level')->dropDownList(Course::LEVELS) ?>

            <div class="lms-form-row">
                <?= $form->field($course, 'duration_minutes')->input('number', [
                    'min' => 0,
                    'step' => 5,
                    'placeholder' => '60',
                ])->hint('Usado quando as aulas não têm duração própria.') ?>

                <?= $form->field($course, 'status')->dropDownList(Course::STATUSES) ?>
            </div>
        </section>
    </div>

    <aside class="lms-form-side">
        <section class="lms-form-card">
            <h2 class="lms-form-section-title"><i class="fa fa-user-o"></i> Instrutor</h2>

            <?php if ($isAdmin): ?>
                <?= $form->field($course, 'instructor_id')->dropDownList($instructors, [
                    'prompt' => 'Escolha um instrutor',
                ])->hint('O instrutor também pode gerenciar este curso.') ?>
            <?php else: ?>
                <p class="lms-form-static">
                    <i class="fa fa-user-circle-o"></i>
                    <?= Html::encode($course->instructor !== null ? $course->instructor->displayName : 'Você') ?>
                </p>
                <p class="lms-form-static-hint">Apenas administradores podem alterar o instrutor.</p>
            <?php endif; ?>
        </section>

        <section class="lms-form-card lms-form-card--tips">
            <h2 class="lms-form-section-title"><i class="fa fa-lightbulb-o"></i> Boas práticas</h2>
            <ul class="lms-hint-list">
                <li><i class="fa fa-check"></i> Aulas curtas, de 5 a 15 minutos, mantêm o ritmo.</li>
                <li><i class="fa fa-check"></i> Use uma verificação ao final das aulas-chave.</li>
                <li><i class="fa fa-check"></i> Publique só quando o conteúdo estiver revisado.</li>
            </ul>
        </section>

        <div class="lms-form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-save"></i> <?= $isNew ? 'Criar curso' : 'Salvar alterações' ?>
            </button>
            <a class="btn btn-light" href="<?= $cancelUrl ?>">Cancelar</a>
        </div>
    </aside>
</div>

<?php ActiveForm::end(); ?>
