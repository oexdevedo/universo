<?php

namespace humhub\modules\blog\controllers;

use humhub\components\Controller;
use humhub\modules\blog\models\Post;
use humhub\modules\blog\Module;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\post\models\Post as StreamPost;
use Yii;
use yii\data\Pagination;
use yii\helpers\FileHelper;
use yii\helpers\StringHelper;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $subLayout = '@blog/views/_layout';

    public function getAccessRules()
    {
        return [
            ['login' => ['create', 'update', 'delete', 'feature']],
            ['guestAccess' => ['index', 'view', 'media']],
        ];
    }

    public function actionIndex($type = null)
    {
        $types = Module::getTypes();

        if (!is_string($type) || !array_key_exists($type, $types)) {
            $type = null;
        }

        $featuredPost = null;
        $latestPosts = [];

        $query = Post::findVisibleTo()
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);

        if ($type !== null) {
            $query->andWhere(['type' => $type]);
        } else {
            // Apenas uma publicação fica em destaque por vez.
            $featuredPost = Post::findVisibleTo()
                ->andWhere(['featured' => 1])
                ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
                ->one();

            if ($featuredPost !== null) {
                // O destaque não se repete na grade; a lista "Últimas" traz as recentes.
                $query->andWhere(['featured' => 0]);

                $latestPosts = Post::findVisibleTo()
                    ->andWhere(['featured' => 0])
                    ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
                    ->limit(4)
                    ->all();
            }
        }

        $pagination = new Pagination([
            'totalCount' => (int)(clone $query)->count(),
            'pageSize' => 9,
        ]);

        $posts = $query
            ->offset($pagination->offset)
            ->limit($pagination->limit)
            ->all();

        $counts = [];
        $countRows = Post::findVisibleTo()
            ->select(['type', 'total' => 'COUNT(*)'])
            ->groupBy('type')
            ->asArray()
            ->all();

        foreach ($countRows as $row) {
            $counts[$row['type']] = (int)$row['total'];
        }

        $this->view->setPageTitle('Blog');

        return $this->render('index', [
            'posts' => $posts,
            'pagination' => $pagination,
            'currentType' => $type,
            'types' => $types,
            'counts' => $counts,
            'featuredPost' => $featuredPost,
            'latestPosts' => $latestPosts,
            'deleted' => Yii::$app->request->get('deleted') === '1',
            'created' => Yii::$app->request->get('created') === '1',
        ]);
    }

    public function actionView($id)
    {
        $post = $this->findModel($id);

        if (!$post->canBeViewedBy()) {
            throw new NotFoundHttpException('Publicação não encontrada.');
        }

        Post::updateAllCounters(['views' => 1], ['id' => $post->id]);
        $post->views++;

        $this->view->setPageTitle($post->title);

        return $this->render('view', [
            'post' => $post,
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
        ]);
    }

    /**
     * Serves a post cover/video through a permission check, so private posts
     * do not expose their uploaded files by direct URL.
     */
    public function actionMedia($id, $file = 'cover')
    {
        $post = $this->findModel($id);

        if (!$post->canBeViewedBy()) {
            throw new NotFoundHttpException('Arquivo não encontrado.');
        }

        $name = $file === 'video' ? $post->video_file : $post->cover_image;

        if (!is_string($name) || trim($name) === '') {
            throw new NotFoundHttpException('Arquivo não encontrado.');
        }

        /** @var Module $module */
        $module = Yii::$app->getModule('blog');
        $directory = $module ? $module->getUploadPath() : Yii::getAlias('@webroot/uploads/blog');
        $path = $directory . DIRECTORY_SEPARATOR . basename($name);

        if (!is_file($path)) {
            throw new NotFoundHttpException('Arquivo não encontrado.');
        }

        return Yii::$app->response->sendFile($path, basename($name), ['inline' => true]);
    }

    public function actionCreate()
    {
        $post = new Post();
        $post->type = Module::TYPE_NEWS;
        $post->visibility = Post::VISIBILITY_PUBLIC;

        $sourcePost = $this->findSourcePost();

        // Pre-fills the editor when the user chose "Transformar em artigo" on a
        // feed post. Never overwrite the submitted values on a POST request.
        if ($sourcePost !== null && !$this->request->isPost) {
            $this->prefillFromStreamPost($post, $sourcePost);
        }

        if ($this->request->isPost && $this->savePost($post)) {
            return $this->redirect(['view', 'id' => $post->id, 'created' => '1']);
        }

        $this->view->setPageTitle($sourcePost !== null ? 'Transformar em artigo' : 'Novo post');

        return $this->render('create', [
            'post' => $post,
            'sourcePost' => $sourcePost,
        ]);
    }

    public function actionUpdate($id)
    {
        $post = $this->findModel($id);
        $this->authorizePost($post);
        $this->view->setPageTitle('Editar: ' . $post->title);

        if ($this->request->isPost && $this->savePost($post)) {
            return $this->redirect(['view', 'id' => $post->id, 'updated' => '1']);
        }

        return $this->render('update', [
            'post' => $post,
        ]);
    }

    public function actionDelete($id)
    {
        $post = $this->findModel($id);
        $this->authorizePost($post);

        if (!$this->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Excluir exige uma requisição POST.');
        }

        $this->deleteUploadFile($post->video_file);
        $this->deleteUploadFile($post->cover_image);
        $post->delete();

        return $this->redirect(['index', 'deleted' => '1']);
    }

    /**
     * Puts a post in (or removes it from) the featured spotlight.
     * Only one post is featured at a time. Author or admin only.
     */
    public function actionFeature($id)
    {
        $post = $this->findModel($id);
        $this->authorizePost($post);

        if (!$this->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException('Destacar exige uma requisição POST.');
        }

        $feature = $post->featured ? 0 : 1;

        if ($feature === 1) {
            Post::updateAll(['featured' => 0], ['<>', 'id', $post->id]);
        }

        $post->featured = $feature;
        $post->save(false);

        $params = ['view', 'id' => $post->id];
        $params[$feature === 1 ? 'featured' : 'unfeatured'] = '1';

        return $this->redirect($params);
    }

    /**
     * Loads, validates, stores the optional upload and persists the post.
     */
    private function savePost(Post $post): bool
    {
        $post->load($this->request->post());
        $post->videoFileUpload = UploadedFile::getInstance($post, 'videoFileUpload');
        $post->coverImageUpload = UploadedFile::getInstance($post, 'coverImageUpload');

        $oldVideoFile = $post->getOldAttribute('video_file');
        $oldCoverImage = $post->getOldAttribute('cover_image');
        $newVideoFile = null;
        $newCoverImage = null;

        if (!$post->validate()) {
            return false;
        }

        if ($post->type !== Module::TYPE_VIDEO) {
            $post->video_url = null;
            $post->video_file = null;
        } elseif ($post->videoFileUpload !== null) {
            $newVideoFile = $this->storeUploadFile($post->videoFileUpload, 'video');

            if ($newVideoFile === null) {
                $post->addError('videoFileUpload', 'Não foi possível salvar o vídeo enviado. Verifique as permissões da pasta de uploads.');
                return false;
            }

            $post->video_file = $newVideoFile;
        }

        if ($post->coverImageUpload !== null) {
            $newCoverImage = $this->storeUploadFile($post->coverImageUpload, 'cover');

            if ($newCoverImage === null) {
                if ($newVideoFile !== null) {
                    $this->deleteUploadFile($newVideoFile);
                }

                $post->addError('coverImageUpload', 'Não foi possível salvar a imagem de destaque. Verifique as permissões da pasta de uploads.');
                return false;
            }

            $post->cover_image = $newCoverImage;
        }

        if (!$post->save(false)) {
            if ($newVideoFile !== null) {
                $this->deleteUploadFile($newVideoFile);
            }
            if ($newCoverImage !== null) {
                $this->deleteUploadFile($newCoverImage);
            }

            $post->addError('title', 'Não foi possível salvar a publicação. Tente novamente.');
            return false;
        }

        if ($oldVideoFile && $oldVideoFile !== $post->video_file) {
            $this->deleteUploadFile($oldVideoFile);
        }

        if ($oldCoverImage && $oldCoverImage !== $post->cover_image) {
            $this->deleteUploadFile($oldCoverImage);
        }

        // Só uma publicação fica em destaque por vez.
        if ($post->featured) {
            Post::updateAll(['featured' => 0], ['<>', 'id', $post->id]);
        }

        return true;
    }

    private function storeUploadFile(UploadedFile $file, string $prefix): ?string
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('blog');
        $directory = $module ? $module->getUploadPath() : Yii::getAlias('@webroot/uploads/blog');

        if (!is_dir($directory)) {
            FileHelper::createDirectory($directory, 0775, true);
        }

        if (!is_dir($directory) || !is_writable($directory)) {
            return null;
        }

        $fallback = $prefix === 'cover' ? 'jpg' : 'mp4';
        $extension = strtolower($file->extension ?: $fallback);
        $name = $prefix . '-' . date('Ymd-His') . '-' . Yii::$app->security->generateRandomString(10) . '.' . $extension;

        if (!$file->saveAs($directory . DIRECTORY_SEPARATOR . $name)) {
            return null;
        }

        return $name;
    }

    private function deleteUploadFile(?string $name): void
    {
        if (!$name) {
            return;
        }

        /** @var Module $module */
        $module = Yii::$app->getModule('blog');
        $directory = $module ? $module->getUploadPath() : Yii::getAlias('@webroot/uploads/blog');
        $path = $directory . DIRECTORY_SEPARATOR . basename($name);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function authorizePost(Post $post): void
    {
        if (!$post->isOwnedBy()) {
            throw new ForbiddenHttpException('Você só pode editar ou excluir as suas próprias publicações.');
        }
    }

    private function findModel($id): Post
    {
        $post = Post::findOne(['id' => (int)$id]);

        if ($post === null) {
            throw new NotFoundHttpException('Publicação não encontrada.');
        }

        return $post;
    }

    /**
     * Loads the feed post referenced by the `fromPost` query parameter.
     */
    private function findSourcePost(): ?StreamPost
    {
        $id = (int)$this->request->get('fromPost', 0);

        if ($id <= 0) {
            return null;
        }

        $source = StreamPost::findOne(['id' => $id]);

        if ($source === null || $source->content === null) {
            throw new NotFoundHttpException('Post do feed não encontrado.');
        }

        if (!$source->content->canEdit()) {
            throw new ForbiddenHttpException('Você não tem permissão para transformar este post em artigo.');
        }

        return $source;
    }

    /**
     * Copies the feed post title and content into the blog editor model.
     */
    private function prefillFromStreamPost(Post $post, StreamPost $source): void
    {
        $message = (string)$source->message;
        $markdown = trim(RichText::convert($message, RichText::FORMAT_MARKDOWN));
        $plainRaw = trim(RichText::convert($message, RichText::FORMAT_PLAINTEXT));
        $plain = preg_replace('/\s+/u', ' ', $plainRaw) ?? '';

        $title = trim((string)$source->title);

        if ($title === '') {
            $title = $this->buildArticleTitle($plainRaw);
        }

        $summarySource = trim(preg_replace('/\s+/u', ' ', preg_replace('~https?://\S+~u', ' ', $plain) ?? '') ?? '');

        if ($summarySource === '') {
            $summarySource = $plain;
        }

        $post->title = $title !== '' ? $title : 'Artigo do feed';
        $post->summary = $summarySource !== '' ? StringHelper::truncate($summarySource, 220, '…') : null;
        $post->body = $markdown;
    }

    /**
     * Builds a readable article title from a feed post's plain text.
     */
    private function buildArticleTitle(string $plainRaw): string
    {
        $text = preg_replace('~https?://\S+~u', ' ', $plainRaw) ?? '';
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        if ($text === '') {
            return '';
        }

        $sentences = preg_split('/(?<=[.!?])\s+/u', $text) ?: [$text];
        $title = trim((string)($sentences[0] ?? ''));

        if (mb_strlen($title, 'UTF-8') < 25 && isset($sentences[1])) {
            $title = trim($title . ' ' . $sentences[1]);
        }

        if (mb_strlen($title, 'UTF-8') > 120) {
            $cut = mb_substr($title, 0, 120, 'UTF-8');
            $space = mb_strrpos($cut, ' ');

            if ($space !== false && $space > 40) {
                $cut = mb_substr($cut, 0, $space, 'UTF-8');
            }

            $title = rtrim($cut, " \t\n\r\0\x0B,.;:-") . '…';
        }

        return $title;
    }
}
