<?php

namespace humhub\modules\sites\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\blog\models\Post as BlogPost;
use humhub\modules\landing\models\LandingPage;
use humhub\modules\linkhub\models\LinkHub;
use humhub\modules\sites\models\CompanySite;
use humhub\modules\sites\models\LeadForm;
use humhub\modules\sites\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $subLayout = '@sites/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex($tab = 'all', $blogType = null, $q = '', $visibility = null)
    {
        $allowedTabs = ['all', 'published', 'company', 'forms', 'landing', 'links', 'blog', 'qrcode'];
        $tab = in_array((string)$tab, $allowedTabs, true) ? (string)$tab : 'all';
        $q = trim((string)$q);
        $visibility = in_array((string)$visibility, [CompanySite::VISIBILITY_EXTERNAL, CompanySite::VISIBILITY_INTERNAL], true)
            ? (string)$visibility
            : null;

        $user = Yii::$app->user->identity;
        $isAdmin = $user !== null && $user->isSystemAdmin();

        // 0. Company Sites (External / Intranet / Home)
        $companySites = [];
        $companyViews = 0;
        $externalCount = 0;
        $internalCount = 0;
        $homeSite = CompanySite::findHomeSite();

        if (Yii::$app->db->schema->getTableSchema(CompanySite::tableName(), false) !== null) {
            $csQuery = CompanySite::find()->orderBy(['is_home' => SORT_DESC, 'updated_at' => SORT_DESC, 'id' => SORT_DESC]);
            if (!$isAdmin && $user !== null) {
                $csQuery->andWhere([
                    'or',
                    ['created_by' => (int)$user->id],
                    ['status' => CompanySite::STATUS_PUBLISHED],
                ]);
            }
            $allSites = (clone $csQuery)->all();
            foreach ($allSites as $st) {
                if ($st->isExternal()) {
                    $externalCount++;
                } else {
                    $internalCount++;
                }
                $companyViews += (int)$st->views;
            }
            if ($visibility !== null) {
                $csQuery->andWhere(['visibility' => $visibility]);
            }
            if ($q !== '') {
                $csQuery->andWhere(['or', ['like', 'title', $q], ['like', 'tagline', $q], ['like', 'hero_title', $q], ['like', 'slug', $q]]);
            }
            $companySites = $csQuery->all();
        }

        // 0b. Lead Capture Forms (-> CRM)
        $leadForms = [];
        $leadsCaptured = 0;
        $formsViews = 0;
        if (LeadForm::tableExists()) {
            $lfQuery = LeadForm::find()->with(['site', 'crmOwner'])->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
            if (!$isAdmin && $user !== null) {
                $lfQuery->andWhere([
                    'or',
                    ['created_by' => (int)$user->id],
                    ['status' => LeadForm::STATUS_PUBLISHED],
                ]);
            }
            if ($q !== '') {
                $lfQuery->andWhere(['or', ['like', 'title', $q], ['like', 'headline', $q], ['like', 'slug', $q], ['like', 'crm_tags', $q]]);
            }
            $leadForms = $lfQuery->all();
            foreach ($leadForms as $lf) {
                $leadsCaptured += (int)$lf->submissions_count;
                $formsViews += (int)$lf->views;
            }
        }

        // 1. Landing Pages
        $landingPages = [];
        $landingViews = 0;
        $landingClicks = 0;
        if (Yii::$app->hasModule('landing') && class_exists(LandingPage::class)) {
            $lpQuery = LandingPage::find()->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
            if (!$isAdmin && $user !== null) {
                $lpQuery->andWhere(['created_by' => (int)$user->id]);
            }
            if ($q !== '') {
                $lpQuery->andWhere(['or', ['like', 'title', $q], ['like', 'headline', $q], ['like', 'slug', $q]]);
            }
            $landingPages = $lpQuery->all();
            foreach ($landingPages as $lp) {
                $landingViews += (int)$lp->views;
                $landingClicks += (int)$lp->clicks;
            }
        }

        // 2. LinkHub (Agregador de Links & QR Code)
        $linkHubs = [];
        $hubLinksCount = 0;
        $hubViews = 0;
        $hubClicks = 0;
        if (Yii::$app->hasModule('linkhub') && class_exists(LinkHub::class)) {
            $lhQuery = LinkHub::find()->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
            if (!$isAdmin && $user !== null) {
                $lhQuery->andWhere(['created_by' => (int)$user->id]);
            }
            if ($q !== '') {
                $lhQuery->andWhere(['or', ['like', 'title', $q], ['like', 'handle', $q], ['like', 'bio', $q], ['like', 'slug', $q]]);
            }
            $linkHubs = $lhQuery->all();
            foreach ($linkHubs as $h) {
                $hubLinksCount += count($h->getLinks());
                $hubViews += (int)$h->views;
                $hubClicks += (int)$h->total_clicks;
            }
        }

        // 3. Blog Posts
        $blogPosts = [];
        $blogViews = 0;
        if (Yii::$app->hasModule('blog') && class_exists(BlogPost::class)) {
            $bQuery = BlogPost::findVisibleTo($user)->orderBy(['featured' => SORT_DESC, 'created_at' => SORT_DESC, 'id' => SORT_DESC]);
            if (is_string($blogType) && $blogType !== '' && in_array($blogType, ['news', 'tutorial', 'video'], true)) {
                $bQuery->andWhere(['type' => $blogType]);
            } else {
                $blogType = null;
            }
            if ($q !== '') {
                $bQuery->andWhere(['or', ['like', 'title', $q], ['like', 'summary', $q]]);
            }
            $blogPosts = $bQuery->limit(24)->all();
            foreach ($blogPosts as $bp) {
                $blogViews += (int)$bp->views;
            }
        }

        // Collect all published sites/pages across types for the "Sites Publicados" view
        $publishedItems = [];
        foreach ($companySites as $cs) {
            if ($cs->isPublished()) {
                $publishedItems[] = [
                    'kind' => $cs->isInternal() ? 'Intranet' : 'Site da Empresa',
                    'icon' => $cs->isInternal() ? 'fa-lock' : 'fa-globe',
                    'title' => (string)$cs->title,
                    'subtitle' => (string)($cs->tagline ?: $cs->hero_title),
                    'path' => $cs->getPublicUrl(false),
                    'url' => $cs->getPublicUrl(true),
                    'views' => (int)$cs->views,
                    'is_home' => !empty($cs->is_home),
                    'edit_url' => $cs->canBeEditedBy() ? \yii\helpers\Url::to(['/sites/default/company-update', 'id' => $cs->id]) : null,
                ];
            }
        }
        foreach ($landingPages as $lp) {
            if (method_exists($lp, 'isPublished') ? $lp->isPublished() : ((string)$lp->status === 'published')) {
                $publishedItems[] = [
                    'kind' => 'Landing Page',
                    'icon' => 'fa-rocket',
                    'title' => (string)$lp->title,
                    'subtitle' => (string)$lp->headline,
                    'path' => $lp->getPublicUrl(false),
                    'url' => $lp->getPublicUrl(true),
                    'views' => (int)$lp->views,
                    'is_home' => false,
                    'edit_url' => \yii\helpers\Url::to(['/landing/default/update', 'id' => $lp->id]),
                ];
            }
        }
        foreach ($linkHubs as $lh) {
            if (method_exists($lh, 'isPublished') ? $lh->isPublished() : ((string)($lh->status ?? 'published') === 'published')) {
                $publishedItems[] = [
                    'kind' => 'Agregador de Links',
                    'icon' => 'fa-link',
                    'title' => (string)$lh->title,
                    'subtitle' => (string)$lh->bio,
                    'path' => $lh->getPublicUrl(false),
                    'url' => $lh->getPublicUrl(true),
                    'views' => (int)$lh->views,
                    'is_home' => false,
                    'edit_url' => \yii\helpers\Url::to(['/linkhub/default/update', 'id' => $lh->id]),
                ];
            }
        }
        foreach ($leadForms as $lf) {
            if ($lf->isPublished()) {
                $publishedItems[] = [
                    'kind' => 'Formulário de Leads',
                    'icon' => 'fa-wpforms',
                    'title' => (string)$lf->title,
                    'subtitle' => (string)$lf->headline,
                    'path' => $lf->getPublicUrl(false),
                    'url' => $lf->getPublicUrl(true),
                    'views' => (int)$lf->views,
                    'is_home' => false,
                    'edit_url' => $lf->canBeEditedBy() ? \yii\helpers\Url::to(['/sites/default/form-update', 'id' => $lf->id]) : null,
                ];
            }
        }

        $this->view->setPageTitle('Sites');

        return $this->render('index', [
            'tab' => $tab,
            'q' => $q,
            'visibility' => $visibility,
            'blogType' => $blogType,
            'companySites' => $companySites,
            'leadForms' => $leadForms,
            'publishedItems' => $publishedItems,
            'homeSite' => $homeSite,
            'blogIsHome' => Yii::$app->getModule('sites')->settings->get('blog_is_home', '0') === '1',
            'landingPages' => $landingPages,
            'linkHubs' => $linkHubs,
            'blogPosts' => $blogPosts,
            'flashMsg' => (string)Yii::$app->request->get('msg', ''),
            'stats' => [
                'publishedCount' => count($publishedItems),
                'companyCount' => $externalCount + $internalCount,
                'externalCount' => $externalCount,
                'internalCount' => $internalCount,
                'formsCount' => count($leadForms),
                'leadsCaptured' => $leadsCaptured,
                'landingCount' => count($landingPages),
                'hubCount' => count($linkHubs),
                'hubLinksCount' => $hubLinksCount,
                'blogCount' => count($blogPosts),
                'totalViews' => $companyViews + $formsViews + $landingViews + $hubViews + $blogViews,
                'totalClicks' => $landingClicks + $hubClicks,
            ],
        ]);
    }

    public function actionCompanyCreate($visibility = 'external', $template = null)
    {
        $isInternal = ($visibility === CompanySite::VISIBILITY_INTERNAL);
        $validTemplate = (is_string($template) && isset(CompanySite::TEMPLATES[$template]))
            ? $template
            : ($isInternal ? CompanySite::TEMPLATE_INTRANET : CompanySite::TEMPLATE_ACADEMY);

        $site = new CompanySite();
        $site->visibility = $isInternal ? CompanySite::VISIBILITY_INTERNAL : CompanySite::VISIBILITY_EXTERNAL;
        $site->template = $validTemplate;
        $site->status = CompanySite::STATUS_PUBLISHED;
        $site->logo_url = '/uploads/icon/icon.png';
        $site->show_blog = 1;
        $site->show_quick_links = $isInternal ? 1 : 0;
        if ($site->hasAttribute('show_lead_form')) {
            $site->show_lead_form = $isInternal ? 0 : 1;
        }

        $preset = CompanySite::getTemplatePreset($validTemplate);
        if ($preset !== null) {
            $site->title = '';
            $site->tagline = $preset['tagline'];
            $site->accent_color = $preset['accent_color'];
            $site->hero_badge = $isInternal ? 'Intranet · ' . $preset['hero_badge'] : $preset['hero_badge'];
            $site->hero_title = $preset['hero_title'];
            $site->hero_subtitle = $preset['hero_subtitle'];
            $site->hero_cta_label = $preset['hero_cta_label'];
            $site->hero_cta_url = $preset['hero_cta_url'];
            $site->hero_secondary_label = $preset['hero_secondary_label'];
            $site->hero_secondary_url = $preset['hero_secondary_url'];
            $site->footer_text = $preset['footer_text'];
            $site->setNavItems($preset['nav']);
            $site->setSections($preset['sections']);
        } else {
            $site->accent_color = '#3d5aff';
            $site->hero_badge = $isInternal ? 'Intranet · Equipe' : 'Site Institucional';
            $site->hero_cta_label = $isInternal ? 'Abrir Tarefas' : 'Falar com a equipe';
            $site->hero_cta_url = $isInternal ? '/tasks' : '#contato';
            $site->footer_text = $isInternal
                ? 'Intranet Corporativa · Acesso interno da equipe.'
                : '© ' . date('Y') . ' · Todos os direitos reservados.';

            $site->setNavItems($isInternal ? [
                ['label' => 'Atalhos', 'url' => '#atalhos'],
                ['label' => 'Comunicados', 'url' => '#secao-1'],
                ['label' => 'Blog', 'url' => '#blog-recente'],
            ] : [
                ['label' => 'Serviços', 'url' => '#secao-1'],
                ['label' => 'Sobre', 'url' => '#secao-2'],
                ['label' => 'Contato', 'url' => '#contato'],
            ]);

            $site->setSections($isInternal ? [
                [
                    'type' => 'announcements',
                    'title' => 'Comunicados Internos',
                    'subtitle' => 'Atualizações e avisos importantes da semana.',
                    'body' => '',
                    'items' => [
                        ['icon' => 'fa-bullhorn', 'title' => 'Aviso da semana', 'text' => 'Escreva aqui os recados prioritários para o time.', 'url' => '/calendar', 'badge' => 'Destaque'],
                    ],
                ],
            ] : [
                [
                    'type' => 'features',
                    'title' => 'Nossos Serviços',
                    'subtitle' => 'Apresente o que a sua empresa entrega de melhor.',
                    'body' => '',
                    'items' => [
                        ['icon' => 'fa-rocket', 'title' => 'Solução Principal', 'text' => 'Descreva o principal diferencial da sua empresa.', 'url' => '', 'badge' => 'Destaque'],
                        ['icon' => 'fa-shield', 'title' => 'Atendimento Dedicado', 'text' => 'Suporte próximo e transparente para seus clientes.', 'url' => '', 'badge' => ''],
                    ],
                ],
                [
                    'type' => 'about',
                    'title' => 'Sobre Nós',
                    'subtitle' => 'Conte a história, missão e valores da empresa.',
                    'body' => 'Compartilhe o propósito da empresa e como vocês ajudam os clientes no dia a dia.',
                    'items' => [],
                ],
            ]);
        }

        if ($this->request->isPost && $this->populateAndSaveSite($site, true)) {
            return $this->redirect(['index', 'tab' => 'company', 'msg' => 'site_created']);
        }

        $this->view->setPageTitle($isInternal ? 'Nova Intranet' : 'Novo Site da Empresa');

        return $this->render('company_form', [
            'site' => $site,
            'isCreate' => true,
            'availableForms' => $this->loadAvailableForms(),
        ]);
    }

    public function actionCompanyUpdate($id)
    {
        $site = $this->findSite((int)$id);
        $this->authorizeSiteEdit($site);

        if ($this->request->isPost && $this->populateAndSaveSite($site, false)) {
            return $this->redirect(['index', 'tab' => 'company', 'msg' => 'site_updated']);
        }

        $this->view->setPageTitle('Editar Site: ' . $site->title);

        return $this->render('company_form', [
            'site' => $site,
            'isCreate' => false,
            'availableForms' => $this->loadAvailableForms(),
        ]);
    }

    public function actionCompanyDelete($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige POST.');
        }

        $site = $this->findSite((int)$id);
        $this->authorizeSiteEdit($site);
        $site->delete();

        return $this->redirect(['index', 'tab' => 'company', 'msg' => 'site_deleted']);
    }

    public function actionCompanyDuplicate($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Duplicar exige POST.');
        }

        $source = $this->findSite((int)$id);
        $this->authorizeSiteEdit($source);

        $copy = new CompanySite();
        $copy->attributes = $source->attributes;
        $copy->id = null;
        $copy->title = $source->title . ' (cópia)';
        $copy->slug = '';
        $copy->is_home = 0;
        $copy->status = CompanySite::STATUS_DRAFT;
        $copy->views = 0;
        $copy->created_by = (int)Yii::$app->user->id;
        $copy->updated_by = (int)Yii::$app->user->id;
        $copy->save();

        return $this->redirect(['company-update', 'id' => $copy->id]);
    }

    /**
     * Sets a Company Site as Home (or unsets it if `unset=1` is passed).
     */
    public function actionCompanySetHome($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }

        $site = $this->findSite((int)$id);
        $this->authorizeSiteEdit($site);

        if ($this->request->post('unset') === '1' || $site->isHome()) {
            $site->is_home = 0;
            $site->save(false, ['is_home', 'updated_at', 'updated_by']);
            return $this->redirect(['index', 'tab' => 'company', 'msg' => 'home_removed']);
        }

        CompanySite::updateAll(['is_home' => 0]);
        Yii::$app->getModule('sites')->settings->set('blog_is_home', '0');
        $site->is_home = 1;
        $site->status = CompanySite::STATUS_PUBLISHED;
        $site->save(false, ['is_home', 'status', 'updated_at', 'updated_by']);

        return $this->redirect(['index', 'tab' => 'company', 'msg' => 'home_set']);
    }

    /**
     * Sets the Blog (/blog) as the main Home page (or restores default Home).
     */
    public function actionBlogSetHome()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }

        $settings = Yii::$app->getModule('sites')->settings;
        $currentlyHome = $settings->get('blog_is_home', '0') === '1';

        if ($this->request->post('unset') === '1' || $currentlyHome) {
            $settings->set('blog_is_home', '0');
            return $this->redirect(['index', 'tab' => 'blog', 'msg' => 'home_removed']);
        }

        if (Yii::$app->db->getTableSchema(CompanySite::tableName(), true) !== null) {
            CompanySite::updateAll(['is_home' => 0]);
        }
        $settings->set('blog_is_home', '1');

        return $this->redirect(['index', 'tab' => 'blog', 'msg' => 'home_set']);
    }

    /**
     * Switches a Company Site between External (public) and Internal (Intranet).
     */
    public function actionCompanyToggleVisibility($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }

        $site = $this->findSite((int)$id);
        $this->authorizeSiteEdit($site);

        $site->visibility = $site->isExternal()
            ? CompanySite::VISIBILITY_INTERNAL
            : CompanySite::VISIBILITY_EXTERNAL;
        $site->updated_by = (int)Yii::$app->user->id;
        $site->save(false, ['visibility', 'updated_by', 'updated_at']);

        return $this->redirect(['index', 'tab' => 'company', 'msg' => 'visibility_changed']);
    }

    /**
     * AJAX image uploader for Company Site logos & hero banners.
     */
    public function actionUploadImage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }

        $file = UploadedFile::getInstanceByName('image');
        if ($file === null) {
            return ['ok' => false, 'error' => 'Nenhuma imagem enviada.'];
        }

        /** @var Module $module */
        $module = $this->module;
        $ext = strtolower((string)$file->extension);
        if (!in_array($ext, $module->getAllowedImageExtensions(), true)) {
            return ['ok' => false, 'error' => 'Use JPG, PNG, WEBP, GIF ou SVG.'];
        }

        if ($file->size > 8 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'A imagem excede 8 MB.'];
        }

        if ($ext !== 'svg' && @getimagesize($file->tempName) === false) {
            return ['ok' => false, 'error' => 'Arquivo não é uma imagem válida.'];
        }

        $uploadDir = $module->getUploadPath();
        FileHelper::createDirectory($uploadDir, 0775, true);

        $filename = 'site_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!$file->saveAs($target)) {
            return ['ok' => false, 'error' => 'Não foi possível salvar a imagem.'];
        }

        return [
            'ok' => true,
            'url' => $module->getUploadUrlPrefix() . $filename,
        ];
    }

    public function actionFormCreate($siteId = null)
    {
        $form = new LeadForm();
        $form->crm_owner_id = (int)Yii::$app->user->id;
        $form->crm_tags = 'Site, Formulário de Leads';
        if ($siteId !== null && (int)$siteId > 0) {
            $form->site_id = (int)$siteId;
        }

        if ($this->request->isPost && $this->populateAndSaveLeadForm($form, true)) {
            return $this->redirect(['index', 'tab' => 'forms', 'msg' => 'form_created']);
        }

        $this->view->setPageTitle('Novo Formulário de Captura de Leads');

        return $this->render('lead_form_editor', [
            'form' => $form,
            'isCreate' => true,
            'sitesList' => CompanySite::find()->orderBy(['title' => SORT_ASC])->all(),
            'owners' => User::find()->where(['status' => User::STATUS_ENABLED])->orderBy(['username' => SORT_ASC])->all(),
        ]);
    }

    public function actionFormUpdate($id)
    {
        $form = $this->findLeadForm((int)$id);
        if (!$form->canBeEditedBy()) {
            throw new ForbiddenHttpException('Você não tem permissão para editar este formulário.');
        }

        if ($this->request->isPost && $this->populateAndSaveLeadForm($form, false)) {
            return $this->redirect(['index', 'tab' => 'forms', 'msg' => 'form_updated']);
        }

        $this->view->setPageTitle('Editar Formulário: ' . $form->title);

        return $this->render('lead_form_editor', [
            'form' => $form,
            'isCreate' => false,
            'sitesList' => CompanySite::find()->orderBy(['title' => SORT_ASC])->all(),
            'owners' => User::find()->where(['status' => User::STATUS_ENABLED])->orderBy(['username' => SORT_ASC])->all(),
        ]);
    }

    public function actionFormDelete($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige POST.');
        }

        $form = $this->findLeadForm((int)$id);
        if (!$form->canBeEditedBy()) {
            throw new ForbiddenHttpException('Você não tem permissão para excluir este formulário.');
        }

        CompanySite::updateAll(['lead_form_id' => null], ['lead_form_id' => (int)$form->id]);
        $form->delete();

        return $this->redirect(['index', 'tab' => 'forms', 'msg' => 'form_deleted']);
    }

    private function populateAndSaveLeadForm(LeadForm $form, bool $isCreate): bool
    {
        $post = $this->request->post();
        $form->load($post);

        $fieldsPost = isset($post['Fields']) && is_array($post['Fields']) ? $post['Fields'] : [];
        $form->setFieldsConfig($fieldsPost);

        $uid = (int)Yii::$app->user->id;
        if ($isCreate) {
            $form->created_by = $uid;
        }
        $form->updated_by = $uid;

        return $form->save();
    }

    private function findLeadForm(int $id): LeadForm
    {
        $form = LeadForm::findOne($id);
        if ($form === null) {
            throw new NotFoundHttpException('Formulário não encontrado.');
        }
        return $form;
    }

    /**
     * @return LeadForm[]
     */
    private function loadAvailableForms(): array
    {
        if (!LeadForm::tableExists()) {
            return [];
        }
        return LeadForm::find()->orderBy(['title' => SORT_ASC])->all();
    }

    private function populateAndSaveSite(CompanySite $site, bool $isCreate): bool
    {
        $post = $this->request->post();
        $site->load($post);

        $site->is_home = !empty($post['CompanySite']['is_home']) ? 1 : 0;
        $site->show_blog = !empty($post['CompanySite']['show_blog']) ? 1 : 0;
        $site->show_quick_links = !empty($post['CompanySite']['show_quick_links']) ? 1 : 0;
        if ($site->hasAttribute('show_lead_form')) {
            $site->show_lead_form = !empty($post['CompanySite']['show_lead_form']) ? 1 : 0;
        }
        if ($site->hasAttribute('lead_form_id')) {
            $rawLfId = (int)($post['CompanySite']['lead_form_id'] ?? 0);
            $site->lead_form_id = $rawLfId > 0 ? $rawLfId : null;
        }

        $navItems = isset($post['Nav']) && is_array($post['Nav']) ? array_values($post['Nav']) : [];
        $sections = isset($post['Sections']) && is_array($post['Sections']) ? array_values($post['Sections']) : [];

        $site->setNavItems($navItems);
        $site->setSections($sections);

        $uid = (int)Yii::$app->user->id;
        if ($isCreate) {
            $site->created_by = $uid;
        }
        $site->updated_by = $uid;

        return $site->save();
    }

    private function authorizeSiteEdit(CompanySite $site): void
    {
        if (!$site->canBeEditedBy()) {
            throw new ForbiddenHttpException('Você não tem permissão para editar este site.');
        }
    }

    private function findSite(int $id): CompanySite
    {
        $site = CompanySite::findOne($id);
        if ($site === null) {
            throw new NotFoundHttpException('Site não encontrado.');
        }
        return $site;
    }
}
