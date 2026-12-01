<?php

use humhub\helpers\Html;
use humhub\modules\blog\Module;
use humhub\modules\blog\models\Post;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $model Post */
/* @var $isNew bool */

$isNew = $isNew ?? $model->isNewRecord;
$currentVideoUrl = $model->getVideoFileUrl();
$currentCoverUrl = $model->getCoverImageUrl();
?>
<?php $form = ActiveForm::begin([
    'options' => [
        'enctype' => 'multipart/form-data',
        'class' => 'blog-form',
    ],
]); ?>

<div class="blog-form-grid">
    <div class="blog-form-main">
        <?= $form->field($model, 'title')->textInput([
            'maxlength' => true,
            'placeholder' => 'Um título claro e objetivo',
            'autofocus' => $isNew,
        ]) ?>

        <?= $form->field($model, 'summary')->textarea([
            'rows' => 2,
            'maxlength' => 1000,
            'placeholder' => 'Um resumo curto que aparece nos cards do blog (opcional).',
        ])->hint('Até 1000 caracteres. Se ficar vazio, o início do conteúdo será usado.') ?>

        <?= $form->field($model, 'body')->textarea([
            'rows' => 14,
            'placeholder' => "Escreva aqui...\n\nVocê pode usar Markdown: **negrito**, *itálico*, listas, links e imagens.",
            'class' => 'form-control blog-markdown-input',
        ])->hint('Aceita Markdown. Para vídeos, prefira o campo de vídeo abaixo.') ?>
    </div>

    <aside class="blog-form-side">
        <div class="blog-side-card">
            <h2>Publicação</h2>

            <?= $form->field($model, 'type')->dropDownList(Module::getTypes(), [
                'id' => 'blog-post-type',
                'prompt' => 'Selecione o tipo',
            ]) ?>

            <div class="blog-form-label">
                <i class="fa fa-eye"></i> Visibilidade
            </div>
            <?= $form->field($model, 'visibility')->radioList([
                Post::VISIBILITY_PUBLIC => ['icon' => 'globe', 'label' => 'Público'],
                Post::VISIBILITY_PRIVATE => ['icon' => 'lock', 'label' => 'Privado'],
            ], [
                'template' => 'pills',
                'wide' => true,
            ])->hint('Público: todos podem ver. Privado: somente você e administradores.') ?>

            <?= $form->field($model, 'featured')->checkbox()->hint('A publicação em destaque aparece no topo do blog, em tamanho maior. Apenas uma fica em destaque por vez.') ?>

            <div id="blog-video-fields" class="blog-video-fields">
                <?= $form->field($model, 'video_url')->textInput([
                    'maxlength' => true,
                    'placeholder' => 'https://www.youtube.com/watch?v=...',
                ])->hint('YouTube, Vimeo ou link direto para um arquivo MP4/WebM.') ?>

                <?= $form->field($model, 'videoFileUpload')->fileInput([
                    'accept' => 'video/mp4,video/webm,video/ogg,video/quicktime,video/x-m4v',
                ])->hint('MP4, WebM, OGG, MOV ou M4V. Tamanho máximo: 512 MB.') ?>

                <?php if (!$isNew && $currentVideoUrl !== null): ?>
                    <div class="blog-current-video">
                        <span><i class="fa fa-film"></i> Vídeo atual</span>
                        <a href="<?= Html::encode($currentVideoUrl) ?>" target="_blank" rel="noopener">
                            Abrir arquivo enviado
                        </a>
                        <small>Enviar um novo arquivo substitui o atual.</small>
                    </div>
                <?php endif; ?>
            </div>

            <?= $form->field($model, 'coverImageUpload')->fileInput([
                'accept' => 'image/jpeg,image/png,image/webp,image/gif',
            ])->hint('JPG, PNG, WebP ou GIF (até 8 MB). Usada no destaque e nos cards. Opcional.') ?>

            <?php if (!$isNew && $currentCoverUrl !== null): ?>
                <div class="blog-current-cover">
                    <img src="<?= Html::encode($currentCoverUrl) ?>" alt="">
                    <small>Enviar uma nova imagem substitui a atual.</small>
                </div>
            <?php endif; ?>

            <div class="blog-form-help">
                <p><strong>Notícia:</strong> novidades e comunicados.</p>
                <p><strong>Tutorial:</strong> passo a passo ou guia.</p>
                <p><strong>Vídeo:</strong> envie um arquivo ou informe um link.</p>
                <p><strong>Destaque:</strong> mantenha a publicação no topo do blog.</p>
                <p><strong>Visibilidade:</strong> privado fica restrito a você e aos administradores.</p>
            </div>
        </div>
    </aside>
</div>

<div class="blog-form-actions">
    <button type="submit" class="btn btn-primary">
        <i class="fa <?= $isNew ? 'fa-paper-plane' : 'fa-check' ?>"></i>
        <?= $isNew ? 'Publicar' : 'Salvar alterações' ?>
    </button>

    <a class="btn btn-light" href="<?= $isNew
        ? Url::to(['/blog/default/index'])
        : Url::to(['/blog/default/view', 'id' => $model->id]) ?>">
        Cancelar
    </a>
</div>

<?php ActiveForm::end() ?>

<?php $this->registerJs(<<<'JS'
(function () {
    var type = document.getElementById('blog-post-type');
    var fields = document.getElementById('blog-video-fields');

    if (!type || !fields) {
        return;
    }

    function sync() {
        fields.classList.toggle('is-hidden', type.value !== 'video');
    }

    type.addEventListener('change', sync);
    sync();
})();
JS);
