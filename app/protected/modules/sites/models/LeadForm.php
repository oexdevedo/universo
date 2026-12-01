<?php

namespace humhub\modules\sites\models;

use humhub\modules\crm\models\Customer;
use humhub\modules\crm\models\Interaction;
use humhub\modules\crm\Module as CrmModule;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * Lead Capture Form in Sites that automatically creates/updates leads in CRM.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property int|null $site_id
 * @property string $status
 * @property string $headline
 * @property string|null $description
 * @property string $button_label
 * @property string $success_message
 * @property string $accent_color
 * @property string|null $fields_json
 * @property string|null $interest_options
 * @property string $crm_stage
 * @property string $crm_source
 * @property string|null $crm_tags
 * @property int|null $crm_owner_id
 * @property int $submissions_count
 * @property int $views
 * @property int $created_by
 * @property int $updated_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property CompanySite|null $site
 * @property User|null $crmOwner
 */
class LeadForm extends ActiveRecord
{
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT = 'draft';

    /**
     * Traditional lead-capture fields catalog mapped directly to CRM Customer fields.
     */
    public static function getFieldCatalog(): array
    {
        return [
            'name' => [
                'label' => 'Nome completo',
                'placeholder' => 'Digite seu nome completo',
                'type' => 'text',
                'icon' => 'fa-user-o',
                'crm_map' => 'Nome do lead',
                'locked' => true,
                'default_enabled' => true,
                'default_required' => true,
            ],
            'email' => [
                'label' => 'E-mail',
                'placeholder' => 'voce@empresa.com.br',
                'type' => 'email',
                'icon' => 'fa-envelope-o',
                'crm_map' => 'E-mail',
                'locked' => false,
                'default_enabled' => true,
                'default_required' => true,
            ],
            'whatsapp' => [
                'label' => 'Telefone / WhatsApp',
                'placeholder' => '(11) 99999-0000',
                'type' => 'tel',
                'icon' => 'fa-whatsapp',
                'crm_map' => 'WhatsApp e Telefone',
                'locked' => false,
                'default_enabled' => true,
                'default_required' => true,
            ],
            'company' => [
                'label' => 'Empresa',
                'placeholder' => 'Nome da sua empresa',
                'type' => 'text',
                'icon' => 'fa-building-o',
                'crm_map' => 'Empresa',
                'locked' => false,
                'default_enabled' => true,
                'default_required' => false,
            ],
            'role_title' => [
                'label' => 'Cargo / Função',
                'placeholder' => 'Ex.: Diretor, Gerente, Sócio',
                'type' => 'text',
                'icon' => 'fa-briefcase',
                'crm_map' => 'Cargo / Função',
                'locked' => false,
                'default_enabled' => true,
                'default_required' => false,
            ],
            'account_type' => [
                'label' => 'Perfil (Pessoa Física / Empresa)',
                'placeholder' => 'Selecione seu perfil',
                'type' => 'select',
                'icon' => 'fa-id-card-o',
                'crm_map' => 'Tipo de conta (PF/PJ)',
                'locked' => false,
                'default_enabled' => false,
                'default_required' => false,
            ],
            'city_state' => [
                'label' => 'Cidade / UF',
                'placeholder' => 'Ex.: São Paulo / SP',
                'type' => 'text',
                'icon' => 'fa-map-marker',
                'crm_map' => 'Cidade e Estado',
                'locked' => false,
                'default_enabled' => false,
                'default_required' => false,
            ],
            'interest' => [
                'label' => 'Assunto / Interesse',
                'placeholder' => 'Selecione uma opção',
                'type' => 'select',
                'icon' => 'fa-tag',
                'crm_map' => 'Tags & Histórico',
                'locked' => false,
                'default_enabled' => true,
                'default_required' => false,
            ],
            'message' => [
                'label' => 'Mensagem / Como podemos ajudar?',
                'placeholder' => 'Conte brevemente o que você precisa...',
                'type' => 'textarea',
                'icon' => 'fa-comment-o',
                'crm_map' => 'Observações & Timeline',
                'locked' => false,
                'default_enabled' => true,
                'default_required' => false,
            ],
            'lgpd_consent' => [
                'label' => 'Consentimento LGPD (autorização de contato)',
                'placeholder' => 'Autorizo o contato da equipe por e-mail ou WhatsApp conforme a LGPD.',
                'type' => 'checkbox',
                'icon' => 'fa-shield',
                'crm_map' => 'Registro de aceite',
                'locked' => false,
                'default_enabled' => true,
                'default_required' => true,
            ],
        ];
    }

    public static function tableName(): string
    {
        return 'site_lead_form';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->schema->getTableSchema(static::tableName(), false) !== null;
    }

    public function init(): void
    {
        parent::init();
        if ($this->isNewRecord) {
            if (!$this->status) {
                $this->status = self::STATUS_PUBLISHED;
            }
            if (!$this->button_label) {
                $this->button_label = 'Enviar dados';
            }
            if (!$this->success_message) {
                $this->success_message = 'Recebemos seus dados! Nossa equipe entrará em contato em breve.';
            }
            if (!$this->accent_color) {
                $this->accent_color = '#3d5aff';
            }
            if (!$this->crm_stage) {
                $this->crm_stage = 'lead';
            }
            if (!$this->crm_source) {
                $this->crm_source = 'website';
            }
            if (!$this->interest_options) {
                $this->interest_options = 'Solicitar orçamento, Conhecer planos, Agendar demonstração, Dúvidas gerais';
            }
        }
    }

    public function rules(): array
    {
        $validStages = class_exists(CrmModule::class) ? array_keys(CrmModule::getStages()) : ['lead', 'contacted', 'proposal', 'negotiation', 'won', 'lost'];
        $validSources = class_exists(CrmModule::class) ? array_keys(CrmModule::getSources()) : ['website', 'landing', 'whatsapp', 'instagram', 'referral', 'manual'];

        return [
            [['title', 'headline'], 'required', 'message' => 'Preencha este campo obrigatório.'],
            [['title', 'slug', 'headline', 'button_label', 'success_message', 'accent_color', 'interest_options', 'crm_tags'], 'trim'],
            [['title'], 'string', 'max' => 160],
            [['slug'], 'string', 'max' => 120],
            [['headline'], 'string', 'max' => 220],
            [['description', 'fields_json'], 'string'],
            [['button_label'], 'string', 'max' => 80],
            [['success_message'], 'string', 'max' => 300],
            [['accent_color'], 'string', 'max' => 16],
            [['interest_options'], 'string', 'max' => 500],
            [['crm_tags'], 'string', 'max' => 255],
            [['status'], 'in', 'range' => [self::STATUS_PUBLISHED, self::STATUS_DRAFT]],
            [['crm_stage'], 'in', 'range' => $validStages],
            [['crm_source'], 'in', 'range' => $validSources],
            [['site_id', 'crm_owner_id', 'submissions_count', 'views', 'created_by', 'updated_by'], 'integer'],
            [['slug'], 'unique', 'message' => 'Este endereço (slug) já está em uso por outro formulário.'],
        ];
    }

    public function beforeValidate(): bool
    {
        $this->title = trim((string)$this->title);
        $this->headline = trim((string)$this->headline) ?: $this->title;

        if (!in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_DRAFT], true)) {
            $this->status = self::STATUS_PUBLISHED;
        }
        if (empty($this->accent_color) || !preg_match('/^#[0-9a-fA-F]{6}$/', (string)$this->accent_color)) {
            $this->accent_color = '#3d5aff';
        }
        if (empty($this->button_label)) {
            $this->button_label = 'Enviar dados';
        }
        if (empty($this->success_message)) {
            $this->success_message = 'Recebemos seus dados! Nossa equipe entrará em contato em breve.';
        }
        if ($this->site_id !== null && (int)$this->site_id <= 0) {
            $this->site_id = null;
        }
        if ($this->crm_owner_id !== null && (int)$this->crm_owner_id <= 0) {
            $this->crm_owner_id = null;
        }

        $baseSlug = trim((string)$this->slug) !== '' ? (string)$this->slug : $this->title;
        $this->slug = $this->ensureUniqueSlug(CompanySite::slugify($baseSlug));

        return parent::beforeValidate();
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        $uid = (int)(Yii::$app->user->id ?: 1);
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            $this->created_by = $this->created_by ?: $uid;
        }
        $this->updated_at = $now;
        $this->updated_by = $uid;

        return true;
    }

    private function ensureUniqueSlug(string $candidate): string
    {
        $slug = $candidate !== '' ? $candidate : 'formulario';
        $n = 2;
        while (true) {
            $q = static::find()->where(['slug' => $slug]);
            if ($this->id) {
                $q->andWhere(['<>', 'id', (int)$this->id]);
            }
            if (!$q->exists()) {
                return $slug;
            }
            $slug = $candidate . '-' . $n;
            $n++;
        }
    }

    public function getSite(): ActiveQuery
    {
        return $this->hasOne(CompanySite::class, ['id' => 'site_id']);
    }

    public function getCrmOwner(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'crm_owner_id']);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function canBeEditedBy(?User $user = null): bool
    {
        $user = $user ?: Yii::$app->user->identity;
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->created_by === (int)$user->id;
    }

    public function getPublicUrl(bool $absolute = false): string
    {
        return Url::to(['/sites/public/lead-form', 'slug' => $this->slug], $absolute);
    }

    public function getEmbedUrl(bool $absolute = true): string
    {
        return Url::to(['/sites/public/lead-form', 'slug' => $this->slug, 'embed' => 1], $absolute);
    }

    public function getSubmitUrl(bool $absolute = false): string
    {
        return Url::to(['/sites/public/lead-submit', 'slug' => $this->slug], $absolute);
    }

    /**
     * Normalized field configuration keyed by field key.
     *
     * @return array<string, array{enabled: bool, required: bool}>
     */
    public function getFieldsConfig(): array
    {
        $catalog = self::getFieldCatalog();
        $decoded = is_string($this->fields_json) && $this->fields_json !== ''
            ? json_decode($this->fields_json, true)
            : null;

        $config = [];
        foreach ($catalog as $key => $meta) {
            if (!empty($meta['locked'])) {
                $config[$key] = ['enabled' => true, 'required' => true];
                continue;
            }
            if (is_array($decoded) && isset($decoded[$key]) && is_array($decoded[$key])) {
                $enabled = !empty($decoded[$key]['enabled']);
                $required = $enabled && !empty($decoded[$key]['required']);
                $config[$key] = ['enabled' => $enabled, 'required' => $required];
            } else {
                $config[$key] = [
                    'enabled' => (bool)$meta['default_enabled'],
                    'required' => (bool)$meta['default_required'],
                ];
            }
        }

        return $config;
    }

    /**
     * @param array<string, mixed> $raw
     */
    public function setFieldsConfig(array $raw): void
    {
        $catalog = self::getFieldCatalog();
        $clean = [];
        foreach ($catalog as $key => $meta) {
            if (!empty($meta['locked'])) {
                $clean[$key] = ['enabled' => true, 'required' => true];
                continue;
            }
            $row = isset($raw[$key]) && is_array($raw[$key]) ? $raw[$key] : [];
            $enabled = !empty($row['enabled']);
            $required = $enabled && !empty($row['required']);
            $clean[$key] = ['enabled' => $enabled, 'required' => $required];
        }
        $this->fields_json = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return string[]
     */
    public function getInterestList(): array
    {
        $raw = trim((string)$this->interest_options);
        if ($raw === '') {
            return [];
        }
        $parts = array_map('trim', explode(',', $raw));
        return array_values(array_filter($parts, static fn(string $p): bool => $p !== ''));
    }

    /**
     * @return string[]
     */
    public function getEnabledFieldLabels(): array
    {
        $catalog = self::getFieldCatalog();
        $cfg = $this->getFieldsConfig();
        $labels = [];
        foreach ($catalog as $key => $meta) {
            if (!empty($cfg[$key]['enabled'])) {
                $labels[] = $meta['label'];
            }
        }
        return $labels;
    }

    /**
     * Finds the best LeadForm to display on a CompanySite.
     */
    public static function resolveForSite(CompanySite $site): ?self
    {
        if (!self::tableExists() || empty($site->show_lead_form)) {
            return null;
        }

        if (!empty($site->lead_form_id)) {
            $explicit = static::findOne(['id' => (int)$site->lead_form_id, 'status' => self::STATUS_PUBLISHED]);
            if ($explicit !== null) {
                return $explicit;
            }
        }

        $linked = static::find()
            ->where(['site_id' => (int)$site->id, 'status' => self::STATUS_PUBLISHED])
            ->orderBy(['id' => SORT_DESC])
            ->one();
        if ($linked !== null) {
            return $linked;
        }

        return static::find()
            ->where(['status' => self::STATUS_PUBLISHED])
            ->orderBy(['id' => SORT_ASC])
            ->one();
    }

    /**
     * Validates a public lead submission and forwards it directly to CRM
     * (creates or updates crm_customer + logs a crm_interaction timeline item).
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors?: array<string, string>, customer_id?: int, is_new?: bool, message?: string}
     */
    public function submitLead(array $input, ?CompanySite $site = null): array
    {
        // Silent honeypot anti-spam trap
        if (trim((string)($input['website_hp'] ?? '')) !== '') {
            return [
                'ok' => true,
                'customer_id' => 0,
                'is_new' => false,
                'message' => $this->success_message,
            ];
        }

        $cfg = $this->getFieldsConfig();
        $errors = [];

        $name = trim((string)($input['name'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $whatsapp = trim((string)($input['whatsapp'] ?? ''));
        $company = trim((string)($input['company'] ?? ''));
        $roleTitle = trim((string)($input['role_title'] ?? ''));
        $accountType = trim((string)($input['account_type'] ?? ''));
        $cityState = trim((string)($input['city_state'] ?? ''));
        $interest = trim((string)($input['interest'] ?? ''));
        $message = trim((string)($input['message'] ?? ''));
        $lgpdConsent = !empty($input['lgpd_consent']);

        if ($name === '' || mb_strlen($name) < 2) {
            $errors['name'] = 'Informe seu nome completo.';
        }

        if (!empty($cfg['email']['enabled'])) {
            if (!empty($cfg['email']['required']) && $email === '') {
                $errors['email'] = 'Informe seu e-mail.';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Informe um e-mail válido.';
            }
        } else {
            $email = '';
        }

        if (!empty($cfg['whatsapp']['enabled'])) {
            $digits = preg_replace('/\D+/', '', $whatsapp) ?: '';
            if (!empty($cfg['whatsapp']['required']) && strlen($digits) < 8) {
                $errors['whatsapp'] = 'Informe um telefone / WhatsApp válido com DDD.';
            } elseif ($whatsapp !== '' && strlen($digits) < 8) {
                $errors['whatsapp'] = 'Informe um telefone / WhatsApp válido com DDD.';
            }
        } else {
            $whatsapp = '';
        }

        if (!empty($cfg['company']['enabled']) && !empty($cfg['company']['required']) && $company === '') {
            $errors['company'] = 'Informe o nome da empresa.';
        }
        if (!empty($cfg['role_title']['enabled']) && !empty($cfg['role_title']['required']) && $roleTitle === '') {
            $errors['role_title'] = 'Informe seu cargo ou função.';
        }
        if (!empty($cfg['city_state']['enabled']) && !empty($cfg['city_state']['required']) && $cityState === '') {
            $errors['city_state'] = 'Informe sua cidade e UF.';
        }
        if (!empty($cfg['interest']['enabled']) && !empty($cfg['interest']['required']) && $interest === '') {
            $errors['interest'] = 'Selecione o assunto ou interesse.';
        }
        if (!empty($cfg['message']['enabled']) && !empty($cfg['message']['required']) && $message === '') {
            $errors['message'] = 'Escreva sua mensagem.';
        }
        if (!empty($cfg['lgpd_consent']['enabled']) && !empty($cfg['lgpd_consent']['required']) && !$lgpdConsent) {
            $errors['lgpd_consent'] = 'É necessário aceitar a autorização de contato (LGPD).';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        if (!Yii::$app->hasModule('crm') || !class_exists(Customer::class)) {
            return [
                'ok' => false,
                'errors' => ['general' => 'O módulo de CRM não está disponível no momento.'],
            ];
        }

        // Parse City / UF cleanly ("São Paulo / SP" or "Campinas - SP")
        $city = null;
        $state = null;
        if ($cityState !== '') {
            if (preg_match('/^(.+?)[\s\-\/,]+([A-Za-z]{2})$/u', $cityState, $m)) {
                $city = trim($m[1]);
                $state = strtoupper(trim($m[2]));
            } else {
                $city = mb_substr($cityState, 0, 100);
            }
        }

        // Deduplicate against existing CRM customer by email or phone digits
        $customer = $this->findExistingCrmCustomer($email, $whatsapp);
        $isNew = ($customer === null);

        if ($customer === null) {
            $customer = new Customer();
            $customer->name = mb_substr($name, 0, 180);
            $customer->stage = $this->crm_stage ?: CrmModule::STAGE_LEAD;
            $customer->source = $this->crm_source ?: 'website';
            $customer->account_type = in_array($accountType, ['personal', 'business'], true)
                ? $accountType
                : ($company !== '' ? 'business' : 'personal');
            $customer->owner_id = $this->crm_owner_id ?: ($this->created_by ?: 1);
            $customer->created_by = $customer->owner_id;
            $customer->updated_by = $customer->owner_id;
        } else {
            if (trim((string)$customer->name) === '') {
                $customer->name = mb_substr($name, 0, 180);
            }
            $customer->updated_by = $this->crm_owner_id ?: ($this->created_by ?: 1);
        }

        if ($email !== '' && trim((string)$customer->email) === '') {
            $customer->email = mb_substr($email, 0, 180);
        }
        if ($whatsapp !== '') {
            if (trim((string)$customer->whatsapp) === '') {
                $customer->whatsapp = mb_substr($whatsapp, 0, 40);
            }
            if (trim((string)$customer->phone) === '') {
                $customer->phone = mb_substr($whatsapp, 0, 40);
            }
        }
        if ($company !== '' && trim((string)$customer->company) === '') {
            $customer->company = mb_substr($company, 0, 180);
        }
        if ($roleTitle !== '' && trim((string)$customer->role_title) === '') {
            $customer->role_title = mb_substr($roleTitle, 0, 120);
        }
        if ($city !== null && trim((string)$customer->city) === '') {
            $customer->city = mb_substr($city, 0, 100);
        }
        if ($state !== null && trim((string)$customer->state) === '') {
            $customer->state = mb_substr($state, 0, 10);
        }

        // Merge tags cleanly
        $tagSet = [];
        foreach ($customer->getTagList() as $t) {
            $tagSet[mb_strtolower($t, 'UTF-8')] = $t;
        }
        foreach (array_filter(array_map('trim', explode(',', (string)$this->crm_tags))) as $t) {
            $tagSet[mb_strtolower($t, 'UTF-8')] = $t;
        }
        if ($interest !== '') {
            $tagSet[mb_strtolower($interest, 'UTF-8')] = mb_substr($interest, 0, 60);
        }
        if ($site !== null && $site->title !== '') {
            $siteTag = 'Site: ' . mb_substr($site->title, 0, 40);
            $tagSet[mb_strtolower($siteTag, 'UTF-8')] = $siteTag;
        }
        $mergedTags = implode(', ', array_values($tagSet));
        if ($mergedTags !== '') {
            $customer->tags = mb_substr($mergedTags, 0, 255);
        }

        // Build clean summary for notes and interaction timeline
        $originLabel = 'Formulário "' . $this->title . '"';
        if ($site !== null) {
            $originLabel .= ' no site "' . $site->title . '"';
        } elseif ($this->site !== null) {
            $originLabel .= ' no site "' . $this->site->title . '"';
        }

        $summaryLines = ['Lead capturado via ' . $originLabel];
        if ($email !== '') {
            $summaryLines[] = 'E-mail: ' . $email;
        }
        if ($whatsapp !== '') {
            $summaryLines[] = 'WhatsApp/Telefone: ' . $whatsapp;
        }
        if ($company !== '') {
            $summaryLines[] = 'Empresa: ' . $company . ($roleTitle !== '' ? ' (' . $roleTitle . ')' : '');
        } elseif ($roleTitle !== '') {
            $summaryLines[] = 'Cargo: ' . $roleTitle;
        }
        if ($cityState !== '') {
            $summaryLines[] = 'Cidade/UF: ' . $cityState;
        }
        if ($interest !== '') {
            $summaryLines[] = 'Interesse: ' . $interest;
        }
        if ($message !== '') {
            $summaryLines[] = 'Mensagem: ' . $message;
        }
        if ($lgpdConsent) {
            $summaryLines[] = 'Consentimento LGPD: aceito em ' . date('d/m/Y H:i');
        }
        $summaryText = implode("\n", $summaryLines);

        if (trim((string)$customer->notes) === '') {
            $customer->notes = $summaryText;
        } else {
            $customer->notes = trim((string)$customer->notes) . "\n\n---\n" . $summaryText;
        }

        if (!$customer->save()) {
            $firstErr = $customer->getFirstErrors();
            return [
                'ok' => false,
                'errors' => ['general' => $firstErr ? reset($firstErr) : 'Não foi possível registrar o lead no CRM.'],
            ];
        }

        // Log a CRM Interaction entry so the full lead submission appears in the customer timeline
        if (class_exists(Interaction::class)) {
            $interaction = new Interaction();
            $interaction->customer_id = (int)$customer->id;
            $interaction->type = 'note';
            $interaction->body = mb_substr($summaryText, 0, 3900);
            $interaction->created_by = $customer->owner_id ?: 1;
            $interaction->created_at = time();
            $interaction->save(false);
        }

        static::updateAllCounters(['submissions_count' => 1], ['id' => (int)$this->id]);

        return [
            'ok' => true,
            'customer_id' => (int)$customer->id,
            'is_new' => $isNew,
            'message' => $this->success_message,
        ];
    }

    private function findExistingCrmCustomer(string $email, string $whatsapp): ?Customer
    {
        if ($email !== '') {
            $byEmail = Customer::find()
                ->where(['LOWER(email)' => mb_strtolower($email, 'UTF-8')])
                ->one();
            if ($byEmail !== null) {
                return $byEmail;
            }
        }

        $digits = preg_replace('/\D+/', '', $whatsapp) ?: '';
        if (strlen($digits) >= 10) {
            $tail = substr($digits, -10);
            $candidates = Customer::find()
                ->where(['or', ['is not', 'whatsapp', null], ['is not', 'phone', null]])
                ->orderBy(['id' => SORT_DESC])
                ->limit(300)
                ->all();
            foreach ($candidates as $cand) {
                $cWa = preg_replace('/\D+/', '', (string)$cand->whatsapp) ?: '';
                $cPh = preg_replace('/\D+/', '', (string)$cand->phone) ?: '';
                if (($cWa !== '' && str_ends_with($cWa, $tail)) || ($cPh !== '' && str_ends_with($cPh, $tail))) {
                    return $cand;
                }
            }
        }

        return null;
    }
}
