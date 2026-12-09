<?php

use humhub\helpers\Html;
use humhub\modules\drive\widgets\DrivePickerModal;
use humhub\modules\lms\models\Course;
use humhub\modules\lms\models\Lesson;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $course Course */
/* @var $lesson Lesson */

$isNew = $lesson->isNewRecord;
$cancelUrl = Url::to(['/lms/manage/lessons', 'id' => $course->id]);
$uploadVideoUrl = Url::to(['/lms/manage/upload-video']);
$uploadPosterUrl = Url::to(['/lms/manage/upload-poster']);
$videoSpec = $lesson->getVideoSpec();
$hasDrive = Yii::$app->hasModule('drive');
?>
<?php $form = ActiveForm::begin(['options' => ['class' => 'lms-form']]); ?>

<div class="lms-form-grid">
    <div class="lms-form-main">
        <section class="lms-form-card">
            <h2 class="lms-form-section-title"><i class="fa fa-file-text-o"></i> Dados da aula</h2>

            <?= $form->field($lesson, 'title')->textInput([
                'maxlength' => true,
                'placeholder' => 'Ex.: Como ouvir antes de responder',
                'autofocus' => $isNew,
            ]) ?>

            <?= $form->field($lesson, 'module_title')->textInput([
                'maxlength' => true,
                'placeholder' => 'Ex.: Módulo 1 — Fundamentos (opcional para agrupar na barra lateral)',
            ]) ?>

            <?= $form->field($lesson, 'summary')->textInput([
                'maxlength' => true,
                'placeholder' => 'Resumo curto exibido na lista de aulas.',
            ]) ?>

            <?= $form->field($lesson, 'duration_minutes')->input('number', [
                'min' => 0,
                'step' => 1,
                'placeholder' => '10',
                'data-lms-duration-input' => '1',
            ]) ?>
        </section>

        <section
            class="lms-form-card lms-video-editor"
            data-lms-video-editor="1"
            data-upload-video-url="<?= Html::encode($uploadVideoUrl) ?>"
            data-upload-poster-url="<?= Html::encode($uploadPosterUrl) ?>"
            data-course-id="<?= (int)$course->id ?>"
            data-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
            data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>"
        >
            <div class="lms-video-editor-head">
                <div>
                    <h2 class="lms-form-section-title"><i class="fa fa-play-circle"></i> Vídeo da aula</h2>
                    <p class="lms-form-section-hint">
                        Opcional. Cole um link (YouTube, Vimeo, Loom, Google Drive ou MP4/WebM) ou envie um arquivo de vídeo (até 250 MB).
                    </p>
                </div>
                <button
                    type="button"
                    class="lms-video-clear-btn<?= $videoSpec === null ? ' is-hidden' : '' ?>"
                    data-lms-video-clear="1"
                >
                    <i class="fa fa-times"></i> Remover vídeo
                </button>
            </div>

            <?= $form->field($lesson, 'video_url')->textInput([
                'maxlength' => true,
                'placeholder' => 'https://www.youtube.com/watch?v=... ou envie um arquivo abaixo',
                'data-lms-video-input' => '1',
                'autocomplete' => 'off',
            ])->hint('Aceita links do YouTube, Vimeo, Loom, Google Drive, código iframe ou URL direta de vídeo (.mp4, .webm, .ogg, .mov).') ?>

            <div class="lms-video-dropzone" data-lms-video-dropzone="1">
                <input
                    type="file"
                    accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.ogv,.mov,.m4v"
                    class="lms-video-file-input"
                    id="lms-video-file-input"
                    data-lms-video-file="1"
                >
                <div class="lms-video-dropzone-icon">
                    <i class="fa fa-cloud-upload"></i>
                </div>
                <div class="lms-video-dropzone-copy">
                    <strong>Enviar vídeo do computador</strong>
                    <span>Arraste o arquivo aqui ou clique para selecionar · MP4, WebM, OGG ou MOV até 250 MB</span>
                </div>
                <label class="btn btn-light btn-sm lms-video-pick-btn" for="lms-video-file-input">
                    <i class="fa fa-folder-open-o"></i> Escolher do PC
                </label>
                <?php if ($hasDrive): ?>
                    <button type="button"
                            class="btn btn-primary btn-sm lms-video-pick-btn"
                            data-drv-picker-trigger="1"
                            data-drv-picker-usage="courses"
                            data-drv-picker-type="video"
                            data-drv-picker-target="[data-lms-video-input]"
                            data-drv-picker-title="Escolher vídeo do Drive">
                        <i class="fa fa-hdd-o"></i> Do Drive
                    </button>
                <?php endif; ?>
            </div>

            <div class="lms-upload-status is-hidden" data-lms-upload-status="1" role="status" aria-live="polite">
                <div class="lms-upload-status-row">
                    <span data-lms-upload-label="1">Enviando vídeo...</span>
                    <strong data-lms-upload-percent="1">0%</strong>
                </div>
                <div class="lms-upload-bar">
                    <span data-lms-upload-fill="1" style="width: 0%"></span>
                </div>
            </div>

            <div class="lms-upload-feedback is-hidden" data-lms-upload-feedback="1" role="alert"></div>

            <div class="lms-video-poster-row">
                <div class="lms-video-poster-field">
                    <?= $form->field($lesson, 'video_poster')->textInput([
                        'maxlength' => true,
                        'placeholder' => 'Opcional: URL ou upload da capa exibida antes de dar play (para MP4/WebM)',
                        'data-lms-poster-input' => '1',
                        'autocomplete' => 'off',
                    ]) ?>
                </div>
                <div class="lms-video-poster-upload">
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp,image/gif,.jpg,.jpeg,.png,.webp,.gif"
                        class="lms-video-file-input"
                        id="lms-poster-file-input"
                        data-lms-poster-file="1"
                    >
                    <label class="btn btn-light btn-sm lms-poster-pick-btn" for="lms-poster-file-input">
                        <i class="fa fa-picture-o"></i> Enviar capa
                    </label>
                    <?php if ($hasDrive): ?>
                        <button type="button"
                                class="btn btn-light btn-sm lms-poster-pick-btn"
                                data-drv-picker-trigger="1"
                                data-drv-picker-usage="courses"
                                data-drv-picker-type="image"
                                data-drv-picker-target="[data-lms-poster-input]"
                                data-drv-picker-title="Escolher capa do Drive">
                            <i class="fa fa-hdd-o"></i> Do Drive
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="lms-video-preview-wrap<?= $videoSpec === null ? ' is-hidden' : '' ?>" data-lms-video-preview-wrap="1">
                <div class="lms-video-preview-bar">
                    <span class="lms-video-preview-badge" data-lms-preview-provider="1">
                        <i class="fa <?= Html::encode($videoSpec['providerIcon'] ?? 'fa-play-circle') ?>"></i>
                        <?= Html::encode($videoSpec['providerLabel'] ?? 'Pré-visualização') ?>
                    </span>
                    <span class="lms-video-duration-hint is-hidden" data-lms-duration-hint="1"></span>
                </div>
                <div class="lms-video-frame lms-video-frame--preview" data-lms-video-preview="1">
                    <?php if ($videoSpec !== null): ?>
                        <?php if ($videoSpec['type'] === 'html5'): ?>
                            <video
                                class="lms-video-player"
                                controls
                                playsinline
                                preload="metadata"
                                <?= !empty($lesson->video_poster) ? 'poster="' . Html::encode($lesson->video_poster) . '"' : '' ?>
                            >
                                <source src="<?= Html::encode($videoSpec['src']) ?>"<?= !empty($videoSpec['mime']) ? ' type="' . Html::encode($videoSpec['mime']) . '"' : '' ?>>
                            </video>
                        <?php else: ?>
                            <iframe
                                class="lms-video-iframe"
                                src="<?= Html::encode($videoSpec['src']) ?>"
                                title="Pré-visualização do vídeo da aula"
                                loading="lazy"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                                allowfullscreen
                            ></iframe>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="lms-form-card" id="lms-live-section">
            <h2 class="lms-form-section-title"><i class="fa fa-podcast"></i> Aula ao vivo (link de transmissão / sala)</h2>
            <p class="lms-form-section-hint">
                Opcional. Inclua um link de aula ao vivo (Google Meet, Zoom, Nextcloud Talk, YouTube Live, Microsoft Teams ou Jitsi). Os alunos verão um card em destaque com botão direto para entrar na sala.
            </p>

            <?= $form->field($lesson, 'live_url')->textInput([
                'maxlength' => true,
                'placeholder' => 'https://meet.google.com/xxx-xxxx-xxx ou https://zoom.us/j/...',
                'autocomplete' => 'off',
            ]) ?>

            <?= $form->field($lesson, 'live_scheduled_at')->input('datetime-local', [
                'class' => 'form-control',
            ])->hint('Opcional: informe data e horário para exibir na Sala de Aula.') ?>
        </section>

        <section class="lms-form-card">
            <h2 class="lms-form-section-title"><i class="fa fa-align-left"></i> Conteúdo em texto / material de apoio</h2>

            <?= $form->field($lesson, 'content')->textarea([
                'rows' => 10,
                'placeholder' => 'Escreva o conteúdo da aula, resumo, tópicos ou links de apoio. Quebras de linha são preservadas.',
            ])->hint('Opcional quando a aula tiver vídeo. Texto simples com parágrafos e listas curtas.') ?>
        </section>

        <section class="lms-form-card">
            <h2 class="lms-form-section-title"><i class="fa fa-question-circle"></i> Verificação de conhecimento</h2>
            <p class="lms-form-section-hint">Opcional. Se preenchida, o aluno precisa acertar para concluir a aula.</p>

            <?= $form->field($lesson, 'check_question')->textInput([
                'maxlength' => true,
                'placeholder' => 'Ex.: Qual é a primeira atitude ao receber uma reclamação?',
            ]) ?>

            <?= $form->field($lesson, 'check_options_text')->textarea([
                'rows' => 5,
                'placeholder' => "Ouvir com atenção\nPrometer o que não pode cumprir\nTransferir a ligação imediatamente",
            ])->hint('Uma alternativa por linha. Não deixe linhas em branco entre elas.') ?>

            <?= $form->field($lesson, 'check_answer')->input('number', [
                'min' => 1,
                'max' => 20,
                'placeholder' => '1',
            ])->hint('Número da alternativa correta (1 = primeira linha).') ?>
        </section>
    </div>

    <aside class="lms-form-side">
        <section class="lms-form-card lms-form-card--tips">
            <h2 class="lms-form-section-title"><i class="fa fa-lightbulb-o"></i> Dicas</h2>
            <ul class="lms-hint-list">
                <li><i class="fa fa-check"></i> Vídeos curtos de 5 a 15 minutos mantêm melhor atenção.</li>
                <li><i class="fa fa-check"></i> Você pode colar links do YouTube, Vimeo, Loom, Google Drive ou enviar um MP4.</li>
                <li><i class="fa fa-check"></i> Combine o vídeo com um resumo ou checklist no texto de apoio.</li>
                <li><i class="fa fa-check"></i> A verificação deve testar o essencial, não detalhes.</li>
            </ul>
        </section>

        <div class="lms-form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-save"></i> <?= $isNew ? 'Criar aula' : 'Salvar aula' ?>
            </button>
            <a class="btn btn-light" href="<?= $cancelUrl ?>">Cancelar</a>
        </div>
    </aside>
</div>

<?php ActiveForm::end(); ?>
<?php if ($hasDrive): ?>
    <?= DrivePickerModal::widget() ?>
<?php endif; ?>
