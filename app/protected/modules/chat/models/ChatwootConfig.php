<?php

namespace humhub\modules\chat\models;

use Yii;
use yii\base\Model;

/**
 * Settings model for connecting the Chat module to Chatwoot (WhatsApp inboxes).
 *
 * Reads persisted HumHub module settings first and falls back to environment
 * variables (CHATWOOT_URL, CHATWOOT_ACCOUNT_ID, CHATWOOT_API_TOKEN, etc.).
 */
class ChatwootConfig extends Model
{
    public string $baseUrl = '';
    public int $accountId = 1;
    public string $apiToken = '';
    public int $inboxId = 0;
    /** @var int[] Selected Chatwoot Inbox IDs (empty = all inboxes) */
    public array $inboxIds = [];
    public bool $onlyWhatsapp = true;
    public string $webhookToken = '';
    public bool $demoMode = false;

    public static function loadCurrent(): self
    {
        $model = new self();
        $settings = Yii::$app->getModule('chat')->settings;

        $baseUrl = (string)$settings->get('chatwoot_base_url', '');
        if ($baseUrl === '') {
            $baseUrl = (string)(getenv('CHATWOOT_URL') ?: '');
        }
        $model->baseUrl = rtrim(trim($baseUrl), '/');

        $accountId = (int)$settings->get('chatwoot_account_id', 0);
        if ($accountId <= 0) {
            $accountId = (int)(getenv('CHATWOOT_ACCOUNT_ID') ?: 1);
        }
        $model->accountId = max(1, $accountId);

        $apiToken = (string)$settings->get('chatwoot_api_token', '');
        if ($apiToken === '') {
            $apiToken = (string)(getenv('CHATWOOT_API_TOKEN') ?: '');
        }
        $model->apiToken = trim($apiToken);

        $inboxRaw = $settings->get('chatwoot_inbox_id', null);
        if ($inboxRaw === null || $inboxRaw === '') {
            $inboxRaw = getenv('CHATWOOT_INBOX_ID') ?: '0';
        }
        $model->inboxId = max(0, (int)$inboxRaw);

        $inboxesRaw = $settings->get('chatwoot_inbox_ids', null);
        if ($inboxesRaw !== null && trim((string)$inboxesRaw) !== '') {
            $model->inboxIds = self::parseInboxIds($inboxesRaw);
        } elseif ($model->inboxId > 0) {
            $model->inboxIds = [$model->inboxId];
        } else {
            $model->inboxIds = [];
        }

        $onlyWa = $settings->get('chatwoot_only_whatsapp', null);
        if ($onlyWa === null || $onlyWa === '') {
            $envWa = getenv('CHATWOOT_ONLY_WHATSAPP');
            $model->onlyWhatsapp = $envWa === false ? true : in_array(strtolower((string)$envWa), ['1', 'true', 'yes'], true);
        } else {
            $model->onlyWhatsapp = (bool)(int)$onlyWa;
        }

        $webhookToken = (string)$settings->get('chatwoot_webhook_token', '');
        if ($webhookToken === '') {
            $webhookToken = (string)(getenv('CHATWOOT_WEBHOOK_TOKEN') ?: '');
        }
        $model->webhookToken = trim($webhookToken);

        $demoRaw = $settings->get('chatwoot_demo_mode', null);
        if ($demoRaw === null || $demoRaw === '') {
            $envDemo = getenv('CHATWOOT_DEMO_MODE');
            $model->demoMode = $envDemo !== false && in_array(strtolower((string)$envDemo), ['1', 'true', 'yes'], true);
        } else {
            $model->demoMode = (bool)(int)$demoRaw;
        }

        return $model;
    }

    public function rules(): array
    {
        return [
            [['baseUrl', 'apiToken', 'webhookToken'], 'trim'],
            [['baseUrl'], 'string', 'max' => 300],
            [['baseUrl'], 'validateBaseUrl', 'skipOnEmpty' => true],
            [['apiToken', 'webhookToken'], 'string', 'max' => 255],
            [['accountId'], 'integer', 'min' => 1],
            [['inboxId'], 'integer', 'min' => 0],
            [['inboxIds'], 'normalizeInboxIds'],
            [['onlyWhatsapp', 'demoMode'], 'boolean'],
        ];
    }

    /**
     * @param mixed $raw
     * @return int[]
     */
    public static function parseInboxIds($raw): array
    {
        if (is_string($raw)) {
            $raw = $raw === '' ? [] : explode(',', $raw);
        }
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $v) {
            $n = (int)$v;
            if ($n > 0) {
                $ids[$n] = $n;
            }
        }
        return array_values($ids);
    }

    public function normalizeInboxIds(string $attribute): void
    {
        $this->$attribute = self::parseInboxIds($this->$attribute);
    }

    /**
     * @return int[]
     */
    public function getSelectedInboxIds(): array
    {
        $ids = self::parseInboxIds($this->inboxIds);
        if (empty($ids) && $this->inboxId > 0) {
            return [$this->inboxId];
        }
        return $ids;
    }

    public function validateBaseUrl(string $attribute): void
    {
        $url = rtrim(trim((string)$this->$attribute), '/');
        if ($url !== '' && !preg_match('/^https?:\/\/[^\/\s]+/i', $url)) {
            $this->addError($attribute, 'Informe uma URL válida do Chatwoot começando com https:// ou http://.');
        }
        $this->$attribute = $url;
    }

    public function attributeLabels(): array
    {
        return [
            'baseUrl' => 'URL do Chatwoot',
            'accountId' => 'ID da Conta (Account ID)',
            'apiToken' => 'Token de Acesso da API (api_access_token)',
            'inboxId' => 'Caixa de Entrada WhatsApp (Inbox ID)',
            'inboxIds' => 'Caixas de Entrada selecionadas',
            'onlyWhatsapp' => 'Filtrar apenas conversas de WhatsApp',
            'webhookToken' => 'Token secreto do Webhook (opcional)',
            'demoMode' => 'Modo demonstração (conversas simuladas para teste)',
        ];
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $settings = Yii::$app->getModule('chat')->settings;
        $settings->set('chatwoot_base_url', rtrim(trim($this->baseUrl), '/'));
        $settings->set('chatwoot_account_id', (string)max(1, (int)$this->accountId));
        if (trim($this->apiToken) !== '') {
            $settings->set('chatwoot_api_token', trim($this->apiToken));
        }
        $selectedIds = self::parseInboxIds($this->inboxIds);
        $this->inboxIds = $selectedIds;
        $this->inboxId = !empty($selectedIds) ? (int)$selectedIds[0] : 0;

        $settings->set('chatwoot_inbox_ids', implode(',', $selectedIds));
        $settings->set('chatwoot_inbox_id', (string)$this->inboxId);
        $settings->set('chatwoot_only_whatsapp', $this->onlyWhatsapp ? '1' : '0');
        $settings->set('chatwoot_webhook_token', trim($this->webhookToken));
        $settings->set('chatwoot_demo_mode', $this->demoMode ? '1' : '0');

        return true;
    }

    public function clearToken(): void
    {
        $settings = Yii::$app->getModule('chat')->settings;
        $settings->set('chatwoot_api_token', '');
        $this->apiToken = '';
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->apiToken !== '' && $this->accountId > 0;
    }

    public function isActive(): bool
    {
        return $this->isConfigured() || $this->demoMode;
    }

    public function getMaskedToken(): string
    {
        if ($this->apiToken === '') {
            return '';
        }
        $len = strlen($this->apiToken);
        if ($len <= 6) {
            return str_repeat('•', $len);
        }
        return substr($this->apiToken, 0, 4) . str_repeat('•', min(12, $len - 6)) . substr($this->apiToken, -2);
    }
}
