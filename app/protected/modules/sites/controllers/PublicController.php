<?php

namespace humhub\modules\sites\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\blog\models\Post as BlogPost;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\sites\models\LeadForm;
use Yii;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Renders public (External) and private (Internal / Intranet) Company Sites,
 * and handles the root `/` entry route when an External site is set as Home.
 */
class PublicController extends Controller
{
    public $access = ControllerAccess::class;

    public function getAccessRules()
    {
        return [];
    }

    /**
     * Root `/` entry point.
     * - Logged-in users go to `/dashboard/dashboard` (which automatically renders
     *   the configured Home site if one is set, or the standard dashboard feed).
     * - Guests see the External Home site directly if one is active; otherwise
     *   they are redirected to the login screen.
     */
    public function actionEntry()
    {
        $sitesModule = Yii::$app->getModule('sites');
        if ($sitesModule !== null && $sitesModule->settings->get('blog_is_home', '0') === '1') {
            return $this->redirect(['/blog/default/index']);
        }

        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['/dashboard/dashboard']);
        }

        $publicHome = CompanySite::findPublicHomeSite();
        if ($publicHome !== null) {
            return $this->renderCompanySite($publicHome, true, true);
        }

        return $this->redirect(['/user/auth/login']);
    }

    /**
     * Renders any Company Site at `/site/<slug>`.
     * Internal (Intranet) sites require authentication and render inside the
     * Modern HumHub layout by default; External sites are publicly viewable.
     */
    public function actionView($slug, $standalone = null)
    {
        $site = CompanySite::findOne(['slug' => (string)$slug]);
        if ($site === null) {
            throw new NotFoundHttpException('Site não encontrado.');
        }

        if ($site->isInternal() && Yii::$app->user->isGuest) {
            Yii::$app->user->setReturnUrl(Yii::$app->request->url);
            return $this->redirect(['/user/auth/login']);
        }

        if (!$site->canBeViewedBy()) {
            throw new NotFoundHttpException('Site não encontrado.');
        }

        $forceStandalone = $site->isExternal() || $standalone === '1' || Yii::$app->user->isGuest;
        return $this->renderCompanySite($site, $forceStandalone, false);
    }

    /**
     * Standalone / embeddable public Lead Capture Form at `/form/<slug>`.
     */
    public function actionLeadForm($slug, $embed = null)
    {
        if (!LeadForm::tableExists()) {
            throw new NotFoundHttpException('Formulário não encontrado.');
        }

        $form = LeadForm::findOne(['slug' => (string)$slug]);
        if ($form === null || (!$form->isPublished() && !$form->canBeEditedBy())) {
            throw new NotFoundHttpException('Formulário não encontrado.');
        }

        if (!$form->canBeEditedBy()) {
            LeadForm::updateAllCounters(['views' => 1], ['id' => (int)$form->id]);
            $form->views++;
        }

        $this->layout = '@sites/views/layouts/public';
        $this->subLayout = null;
        $this->view->setPageTitle($form->headline ?: $form->title);

        return $this->render('lead_form', [
            'form' => $form,
            'site' => $form->site,
            'isEmbed' => ($embed === '1' || $embed === 'true'),
            'canEdit' => $form->canBeEditedBy(),
            'submitted' => Yii::$app->request->get('enviado') === '1',
        ]);
    }

    /**
     * Receives public or embedded Lead Capture Form submissions and forwards them to CRM.
     */
    public function actionLeadSubmit($slug)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        if (!LeadForm::tableExists()) {
            throw new NotFoundHttpException('Formulário não encontrado.');
        }

        $form = LeadForm::findOne(['slug' => (string)$slug]);
        if ($form === null || (!$form->isPublished() && !$form->canBeEditedBy())) {
            throw new NotFoundHttpException('Formulário não encontrado.');
        }

        $payload = $this->request->post('Lead');
        if (!is_array($payload)) {
            $payload = $this->request->post();
        }

        $site = null;
        $siteSlug = trim((string)$this->request->post('siteSlug', ''));
        if ($siteSlug !== '') {
            $site = CompanySite::findOne(['slug' => $siteSlug]);
        }
        if ($site === null && $form->site_id) {
            $site = $form->site;
        }

        $result = $form->submitLead($payload, $site);

        $wantsJson = $this->request->isAjax
            || str_contains((string)$this->request->headers->get('Accept', ''), 'application/json');

        if ($wantsJson) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return $result;
        }

        if (!empty($result['ok'])) {
            Yii::$app->session->setFlash('lead_form_success', (string)($result['message'] ?? $form->success_message));
        } else {
            $errs = isset($result['errors']) && is_array($result['errors']) ? $result['errors'] : [];
            Yii::$app->session->setFlash('lead_form_error', $errs ? reset($errs) : 'Revise os campos obrigatórios.');
        }

        $returnUrl = trim((string)$this->request->post('returnUrl', ''));
        if ($returnUrl !== '' && str_starts_with($returnUrl, '/') && !str_starts_with($returnUrl, '//')) {
            return $this->redirect($returnUrl . (str_contains($returnUrl, '#') ? '' : '#formulario-leads'));
        }

        return $this->redirect(['lead-form', 'slug' => $form->slug, 'enviado' => !empty($result['ok']) ? '1' : null]);
    }

    private function renderCompanySite(CompanySite $site, bool $standalone, bool $isEntryHome)
    {
        if (!$site->canBeEditedBy()) {
            CompanySite::updateAllCounters(['views' => 1], ['id' => (int)$site->id]);
            $site->views++;
        }

        $recentPosts = self::loadRecentBlogPosts($site);

        if ($standalone) {
            $this->layout = '@sites/views/layouts/public';
            $this->subLayout = null;
        } else {
            $this->subLayout = '@sites/views/_layout';
        }

        $this->view->setPageTitle($site->title);

        return $this->render('view', [
            'site' => $site,
            'recentPosts' => $recentPosts,
            'standalone' => $standalone,
            'isEntryHome' => $isEntryHome,
            'canEdit' => $site->canBeEditedBy(),
        ]);
    }

    /**
     * Loads recent blog posts compatible with the site's visibility (public only for guests).
     *
     * @return BlogPost[]
     */
    public static function loadRecentBlogPosts(CompanySite $site, int $limit = 3): array
    {
        if (empty($site->show_blog) || !Yii::$app->hasModule('blog') || !class_exists(BlogPost::class)) {
            return [];
        }

        try {
            if (Yii::$app->user->isGuest) {
                return BlogPost::find()
                    ->where(['visibility' => 'public'])
                    ->orderBy(['featured' => SORT_DESC, 'created_at' => SORT_DESC, 'id' => SORT_DESC])
                    ->limit($limit)
                    ->all();
            }

            return BlogPost::findVisibleTo(Yii::$app->user->identity)
                ->orderBy(['featured' => SORT_DESC, 'created_at' => SORT_DESC, 'id' => SORT_DESC])
                ->limit($limit)
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
