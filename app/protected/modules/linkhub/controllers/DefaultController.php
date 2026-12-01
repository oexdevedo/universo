<?php

namespace humhub\modules\linkhub\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\landing\models\LandingPage;
use humhub\modules\linkhub\components\QrCodeGenerator;
use humhub\modules\linkhub\models\LinkHub;
use humhub\modules\linkhub\Module;
use Yii;
use yii\helpers\FileHelper;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $access = ControllerAccess::class;
    public $subLayout = '@linkhub/views/_layout';

    public function getAccessRules()
    {
        return [
            ['login' => ['index', 'create', 'update', 'delete', 'duplicate', 'toggle-publish', 'upload-avatar', 'qrcode', 'qr-render']],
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

        $query = LinkHub::find()->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$isAdmin && $user !== null) {
            $query->andWhere(['created_by' => (int)$user->id]);
        }

        $allHubs = (clone $query)->all();
        $totalCount = count($allHubs);
        $publishedCount = 0;
        $draftCount = 0;
        $totalLinks = 0;
        $totalViews = 0;
        $totalClicks = 0;

        foreach ($allHubs as $h) {
            if ($h->isPublished()) {
                $publishedCount++;
            } else {
                $draftCount++;
            }
            $totalLinks += count($h->getLinks());
            $totalViews += (int)$h->views;
            $totalClicks += (int)$h->total_clicks;
        }

        if ($filter === 'published') {
            $query->andWhere(['status' => LinkHub::STATUS_PUBLISHED]);
        } elseif ($filter === 'draft') {
            $query->andWhere(['status' => LinkHub::STATUS_DRAFT]);
        } else {
            $filter = 'all';
        }

        $hubs = $query->all();

        $this->view->setPageTitle('Links & QR Code');

        return $this->render('index', [
            'hubs' => $hubs,
            'filter' => $filter,
            'totalCount' => $totalCount,
            'publishedCount' => $publishedCount,
            'draftCount' => $draftCount,
            'totalLinks' => $totalLinks,
            'totalViews' => $totalViews,
            'totalClicks' => $totalClicks,
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'deleted' => Yii::$app->request->get('deleted') === '1',
        ]);
    }

    public function actionCreate()
    {
        $hub = new LinkHub();
        $hub->theme = Module::THEME_LIGHT;
        $hub->status = LinkHub::STATUS_PUBLISHED;
        $hub->footer_note = 'Canais oficiais da empresa';

        if ($this->request->isPost && $this->populateAndSave($hub, true)) {
            return $this->redirect(['index', 'created' => '1']);
        }

        $this->view->setPageTitle('Novo Agregador de Links');

        return $this->render('create', [
            'hub' => $hub,
            'landingPages' => $this->getAvailableLandingPages(),
        ]);
    }

    public function actionUpdate($id)
    {
        $hub = $this->findModel((int)$id);
        $this->authorizeEdit($hub);

        if ($this->request->isPost && $this->populateAndSave($hub, false)) {
            return $this->redirect(['index', 'updated' => '1']);
        }

        $this->view->setPageTitle('Editar: ' . $hub->title);

        return $this->render('update', [
            'hub' => $hub,
            'landingPages' => $this->getAvailableLandingPages(),
        ]);
    }

    public function actionDelete($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige uma requisição POST.');
        }

        $hub = $this->findModel((int)$id);
        $this->authorizeEdit($hub);
        $hub->delete();

        return $this->redirect(['index', 'deleted' => '1']);
    }

    public function actionDuplicate($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Duplicar exige uma requisição POST.');
        }

        $source = $this->findModel((int)$id);
        $this->authorizeEdit($source);

        $copy = new LinkHub();
        $copy->attributes = $source->attributes;
        $copy->id = null;
        $copy->title = $source->title . ' (cópia)';
        $copy->slug = '';
        $copy->status = LinkHub::STATUS_DRAFT;
        $copy->views = 0;
        $copy->total_clicks = 0;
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

        $hub = $this->findModel((int)$id);
        $this->authorizeEdit($hub);

        $hub->status = $hub->isPublished() ? LinkHub::STATUS_DRAFT : LinkHub::STATUS_PUBLISHED;
        $hub->updated_by = (int)Yii::$app->user->id;
        $hub->save(false, ['status', 'updated_by', 'updated_at']);

        return $this->redirect(['index', 'updated' => '1']);
    }

    public function actionUploadAvatar()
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
            return ['ok' => false, 'error' => 'Formato inválido. Use JPG, PNG, WEBP ou GIF.'];
        }

        if ($file->size > 8 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'A imagem excede 8 MB.'];
        }

        if (@getimagesize($file->tempName) === false) {
            return ['ok' => false, 'error' => 'Arquivo não é uma imagem válida.'];
        }

        $uploadDir = $module->getUploadPath();
        FileHelper::createDirectory($uploadDir, 0775, true);

        $filename = 'lh_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!$file->saveAs($target)) {
            return ['ok' => false, 'error' => 'Falha ao salvar a imagem.'];
        }

        return [
            'ok' => true,
            'url' => $module->getUploadUrlPrefix() . $filename,
        ];
    }

    /**
     * Interactive QR Code Generator Studio for company hubs, individual links, landing pages, or custom URLs.
     */
    public function actionQrcode($url = '', $label = '')
    {
        $user = Yii::$app->user->identity;
        $isAdmin = $user !== null && $user->isSystemAdmin();

        $hubQuery = LinkHub::find()->orderBy(['updated_at' => SORT_DESC]);
        if (!$isAdmin && $user !== null) {
            $hubQuery->andWhere(['created_by' => (int)$user->id]);
        }
        $hubs = $hubQuery->all();
        $landingPages = $this->getAvailableLandingPages();

        $initialUrl = trim((string)$url);
        $initialLabel = trim((string)$label);
        if ($initialUrl === '' && !empty($hubs)) {
            $initialUrl = $hubs[0]->getPublicUrl(true);
            $initialLabel = $hubs[0]->title;
        }

        $this->view->setPageTitle('Gerador de QR Code');

        return $this->render('qrcode', [
            'hubs' => $hubs,
            'landingPages' => $landingPages,
            'initialUrl' => $initialUrl,
            'initialLabel' => $initialLabel,
        ]);
    }

    /**
     * Authenticated QR renderer for arbitrary company URLs (SVG or PNG).
     */
    public function actionQrRender($url = '', $format = 'svg', $fg = '05001a', $bg = 'ffffff', $caption = '', $download = '0', $size = 720)
    {
        $targetUrl = trim((string)$url);
        if ($targetUrl === '' || !LinkHub::isSafeLinkUrl($targetUrl)) {
            throw new BadRequestHttpException('Informe uma URL válida para gerar o QR Code.');
        }

        if (str_starts_with($targetUrl, '/')) {
            $targetUrl = Yii::$app->request->hostInfo . $targetUrl;
        }

        return $this->sendQrResponse($targetUrl, (string)$format, (string)$fg, (string)$bg, (string)$caption, $download === '1', (int)$size, 'qrcode-link');
    }

    /**
     * Public QR endpoint for a published LinkHub (/l/<slug>/qr).
     */
    public function actionHubQr($slug, $format = 'svg', $fg = '05001a', $bg = 'ffffff', $caption = '', $download = '0', $size = 720)
    {
        $hub = LinkHub::findOne(['slug' => (string)$slug]);
        if ($hub === null || !$hub->canBeViewedBy()) {
            throw new NotFoundHttpException('Agregador de links não encontrado.');
        }

        $targetUrl = $hub->getPublicUrl(true);
        $fileBase = 'qrcode-' . $hub->slug;

        return $this->sendQrResponse($targetUrl, (string)$format, (string)$fg, (string)$bg, (string)$caption, $download === '1', (int)$size, $fileBase);
    }

    /**
     * Public standalone company Link-in-Bio page (/l/<slug>).
     */
    public function actionView($slug)
    {
        $hub = LinkHub::findOne(['slug' => (string)$slug]);
        if ($hub === null || !$hub->canBeViewedBy()) {
            throw new NotFoundHttpException('Página de links não encontrada.');
        }

        if (!$hub->canBeEditedBy()) {
            LinkHub::updateAllCounters(['views' => 1], ['id' => $hub->id]);
            $hub->views++;
        }

        $this->layout = '@linkhub/views/layouts/public';
        $this->subLayout = null;
        $this->view->setPageTitle($hub->title);

        return $this->render('view', [
            'hub' => $hub,
            'canEdit' => $hub->canBeEditedBy(),
        ]);
    }

    /**
     * Lightweight per-link click tracker.
     */
    public function actionClick($slug)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false];
        }

        $hub = LinkHub::findOne(['slug' => (string)$slug, 'status' => LinkHub::STATUS_PUBLISHED]);
        if ($hub !== null) {
            $linkId = trim((string)$this->request->post('link_id', ''));
            $hub->recordLinkClick($linkId);
        }

        return ['ok' => true];
    }

    private function sendQrResponse(string $targetUrl, string $format, string $fg, string $bg, string $caption, bool $download, int $size, string $fileBase): Response
    {
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '', $fileBase) ?: 'qrcode';

        if (strtolower($format) === 'png') {
            $png = QrCodeGenerator::renderPng($targetUrl, $fg, $bg, $size);
            $response->headers->set('Content-Type', 'image/png');
            $response->headers->set('Cache-Control', 'no-store');
            if ($download) {
                $response->headers->set('Content-Disposition', 'attachment; filename="' . $safeBase . '.png"');
            }
            $response->content = $png;
            return $response;
        }

        $svg = QrCodeGenerator::renderSvg($targetUrl, $fg, $bg, $size, $caption);
        $response->headers->set('Content-Type', 'image/svg+xml; charset=UTF-8');
        $response->headers->set('Cache-Control', 'no-store');
        if ($download) {
            $response->headers->set('Content-Disposition', 'attachment; filename="' . $safeBase . '.svg"');
        }
        $response->content = $svg;
        return $response;
    }

    private function populateAndSave(LinkHub $hub, bool $isCreate): bool
    {
        $post = $this->request->post();
        $hub->load($post);

        $links = isset($post['Links']) && is_array($post['Links']) ? $post['Links'] : [];
        $socials = isset($post['Socials']) && is_array($post['Socials']) ? $post['Socials'] : [];

        $hub->setLinks(array_values($links));
        $hub->setSocials($socials);

        $userId = (int)Yii::$app->user->id;
        if ($isCreate) {
            $hub->created_by = $userId;
        }
        $hub->updated_by = $userId;

        return $hub->save();
    }

    /**
     * @return array<int, array{title: string, url: string}>
     */
    private function getAvailableLandingPages(): array
    {
        if (!Yii::$app->hasModule('landing') || !class_exists(LandingPage::class)) {
            return [];
        }

        try {
            $rows = LandingPage::find()
                ->where(['status' => LandingPage::STATUS_PUBLISHED])
                ->orderBy(['updated_at' => SORT_DESC])
                ->limit(25)
                ->all();
            $out = [];
            foreach ($rows as $lp) {
                $out[] = [
                    'title' => $lp->title . ' — ' . $lp->headline,
                    'url' => $lp->getPublicUrl(true),
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function authorizeEdit(LinkHub $hub): void
    {
        if (!$hub->canBeEditedBy()) {
            throw new ForbiddenHttpException('Você não tem permissão para editar este agregador.');
        }
    }

    private function findModel(int $id): LinkHub
    {
        $hub = LinkHub::findOne(['id' => $id]);
        if ($hub === null) {
            throw new NotFoundHttpException('Agregador de links não encontrado.');
        }
        return $hub;
    }
}
