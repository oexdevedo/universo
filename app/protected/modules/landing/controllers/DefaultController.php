<?php

namespace humhub\modules\landing\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\landing\models\LandingPage;
use humhub\modules\landing\Module;
use Yii;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $access = ControllerAccess::class;
    public $subLayout = '@landing/views/_layout';

    public function getAccessRules()
    {
        return [
            ['login' => ['index', 'create', 'update', 'delete', 'duplicate', 'toggle-publish', 'upload-image']],
        ];
    }

    public function beforeAction($action)
    {
        if ($action->id === 'click') {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionIndex($filter = 'all')
    {
        $user = Yii::$app->user->identity;
        $isAdmin = $user !== null && $user->isSystemAdmin();

        $query = LandingPage::find()->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$isAdmin && $user !== null) {
            $query->andWhere(['created_by' => (int)$user->id]);
        }

        $allPages = (clone $query)->all();
        $totalCount = count($allPages);
        $publishedCount = 0;
        $draftCount = 0;
        $totalViews = 0;
        $totalClicks = 0;

        foreach ($allPages as $p) {
            if ($p->isPublished()) {
                $publishedCount++;
            } else {
                $draftCount++;
            }
            $totalViews += (int)$p->views;
            $totalClicks += (int)$p->clicks;
        }

        if ($filter === 'published') {
            $query->andWhere(['status' => LandingPage::STATUS_PUBLISHED]);
        } elseif ($filter === 'draft') {
            $query->andWhere(['status' => LandingPage::STATUS_DRAFT]);
        } else {
            $filter = 'all';
        }

        $pages = $query->all();

        $this->view->setPageTitle('Landing Pages');

        return $this->render('index', [
            'pages' => $pages,
            'filter' => $filter,
            'totalCount' => $totalCount,
            'publishedCount' => $publishedCount,
            'draftCount' => $draftCount,
            'totalViews' => $totalViews,
            'totalClicks' => $totalClicks,
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'deleted' => Yii::$app->request->get('deleted') === '1',
        ]);
    }

    public function actionCreate()
    {
        $page = new LandingPage();
        $page->template = Module::TEMPLATE_STUDIO;
        $page->status = LandingPage::STATUS_PUBLISHED;
        $page->primary_cta_label = 'Comprar agora';
        $page->footer_headline = 'Pronto para começar?';
        $page->footer_cta_label = 'Garantir acesso agora';
        $page->footer_note = 'Pagamento 100% seguro';

        if ($this->request->isPost && $this->populateAndSave($page, true)) {
            return $this->redirect(['index', 'created' => '1']);
        }

        $this->view->setPageTitle('Nova Landing Page');

        return $this->render('create', [
            'page' => $page,
        ]);
    }

    public function actionUpdate($id)
    {
        $page = $this->findModel((int)$id);
        $this->authorizeEdit($page);

        if ($this->request->isPost && $this->populateAndSave($page, false)) {
            return $this->redirect(['index', 'updated' => '1']);
        }

        $this->view->setPageTitle('Editar: ' . $page->title);

        return $this->render('update', [
            'page' => $page,
        ]);
    }

    public function actionDelete($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige uma requisição POST.');
        }

        $page = $this->findModel((int)$id);
        $this->authorizeEdit($page);
        $page->delete();

        return $this->redirect(['index', 'deleted' => '1']);
    }

    public function actionDuplicate($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Duplicar exige uma requisição POST.');
        }

        $source = $this->findModel((int)$id);
        $this->authorizeEdit($source);

        $copy = new LandingPage();
        $copy->attributes = $source->attributes;
        $copy->id = null;
        $copy->title = $source->title . ' (cópia)';
        $copy->slug = '';
        $copy->status = LandingPage::STATUS_DRAFT;
        $copy->views = 0;
        $copy->clicks = 0;
        $copy->created_by = (int)Yii::$app->user->id;
        $copy->updated_by = (int)Yii::$app->user->id;
        $copy->save();

        return $this->redirect(['update', 'id' => $copy->id]);
    }

    public function actionTogglePublish($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }

        $page = $this->findModel((int)$id);
        $this->authorizeEdit($page);

        $page->status = $page->isPublished() ? LandingPage::STATUS_DRAFT : LandingPage::STATUS_PUBLISHED;
        $page->updated_by = (int)Yii::$app->user->id;
        $page->save(false, ['status', 'updated_by', 'updated_at']);

        return $this->redirect(['index', 'updated' => '1']);
    }

    /**
     * AJAX image upload endpoint used by the Landing Page builder.
     */
    public function actionUploadImage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }

        $file = UploadedFile::getInstanceByName('image');
        if ($file === null) {
            return ['ok' => false, 'error' => 'Nenhuma imagem recebida.'];
        }

        /** @var Module $module */
        $module = $this->module;
        $ext = strtolower((string)$file->extension);
        if (!in_array($ext, $module->getAllowedImageExtensions(), true)) {
            return ['ok' => false, 'error' => 'Formato não suportado. Use JPG, PNG, WEBP ou GIF.'];
        }

        if ($file->size > 8 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'A imagem excede o limite de 8 MB.'];
        }

        $imageInfo = @getimagesize($file->tempName);
        if ($imageInfo === false) {
            return ['ok' => false, 'error' => 'Arquivo não é uma imagem válida.'];
        }

        $uploadDir = $module->getUploadPath();
        FileHelper::createDirectory($uploadDir, 0775, true);

        $filename = 'lp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!$file->saveAs($target)) {
            return ['ok' => false, 'error' => 'Não foi possível salvar a imagem no servidor.'];
        }

        return [
            'ok' => true,
            'url' => $module->getUploadUrlPrefix() . $filename,
        ];
    }

    /**
     * Public standalone sales page renderer.
     */
    public function actionView($slug)
    {
        $page = LandingPage::findOne(['slug' => (string)$slug]);
        if ($page === null || !$page->canBeViewedBy()) {
            throw new NotFoundHttpException('Página de vendas não encontrada.');
        }

        if (!$page->canBeEditedBy()) {
            LandingPage::updateAllCounters(['views' => 1], ['id' => $page->id]);
            $page->views++;
        }

        $this->layout = '@landing/views/layouts/public';
        $this->subLayout = null;
        $this->view->setPageTitle($page->title . ' — ' . $page->headline);

        return $this->render('view', [
            'page' => $page,
            'canEdit' => $page->canBeEditedBy(),
        ]);
    }

    /**
     * Lightweight click counter for payment/CTA buttons on public pages.
     */
    public function actionClick($slug)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false];
        }

        $page = LandingPage::findOne(['slug' => (string)$slug, 'status' => LandingPage::STATUS_PUBLISHED]);
        if ($page !== null) {
            LandingPage::updateAllCounters(['clicks' => 1], ['id' => $page->id]);
        }

        return ['ok' => true];
    }

    private function populateAndSave(LandingPage $page, bool $isCreate): bool
    {
        $post = $this->request->post();
        $page->load($post);

        $gallery = isset($post['Gallery']) && is_array($post['Gallery']) ? $post['Gallery'] : [];
        $cards = isset($post['Cards']) && is_array($post['Cards']) ? $post['Cards'] : [];
        $buttons = isset($post['Buttons']) && is_array($post['Buttons']) ? $post['Buttons'] : [];

        $page->setGallery(array_values($gallery));
        $page->setCards(array_values($cards));
        $page->setButtons(array_values($buttons));

        $userId = (int)Yii::$app->user->id;
        if ($isCreate) {
            $page->created_by = $userId;
        }
        $page->updated_by = $userId;

        return $page->save();
    }

    private function authorizeEdit(LandingPage $page): void
    {
        if (!$page->canBeEditedBy()) {
            throw new ForbiddenHttpException('Você não tem permissão para editar esta landing page.');
        }
    }

    private function findModel(int $id): LandingPage
    {
        $page = LandingPage::findOne(['id' => $id]);
        if ($page === null) {
            throw new NotFoundHttpException('Landing page não encontrada.');
        }
        return $page;
    }
}
