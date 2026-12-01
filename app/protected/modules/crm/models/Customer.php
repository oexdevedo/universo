<?php

namespace humhub\modules\crm\models;

use humhub\modules\crm\Module;
use humhub\modules\user\models\User;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string|null $company
 * @property string|null $role_title
 * @property string $account_type
 * @property string|null $document
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $instagram
 * @property string|null $website
 * @property string|null $city
 * @property string|null $state
 * @property string $stage
 * @property string $source
 * @property float $deal_value
 * @property string|null $tags
 * @property string|null $next_followup
 * @property string|null $notes
 * @property int|null $chatwoot_conversation_id
 * @property int|null $owner_id
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property User|null $owner
 * @property Interaction[] $interactions
 */
class Customer extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'crm_customer';
    }

    public function init(): void
    {
        parent::init();
        if ($this->isNewRecord) {
            if (!$this->account_type) {
                $this->account_type = 'personal';
            }
            if (!$this->stage) {
                $this->stage = Module::STAGE_LEAD;
            }
            if (!$this->source) {
                $this->source = 'whatsapp';
            }
            if ($this->deal_value === null) {
                $this->deal_value = 0;
            }
        }
    }

    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(),
            ],
        ];
    }

    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name', 'company', 'role_title', 'document', 'email', 'phone', 'whatsapp', 'instagram', 'website', 'city', 'state', 'tags', 'next_followup'], 'trim'],
            [['name', 'company', 'email'], 'string', 'max' => 180],
            [['role_title', 'instagram'], 'string', 'max' => 120],
            [['document', 'phone', 'whatsapp'], 'string', 'max' => 40],
            [['city'], 'string', 'max' => 100],
            [['state'], 'string', 'max' => 10],
            [['website', 'tags'], 'string', 'max' => 255],
            [['notes'], 'string'],
            [['email'], 'email', 'skipOnEmpty' => true],
            [['website'], 'validateWebsite', 'skipOnEmpty' => true],
            [['account_type'], 'in', 'range' => array_keys(Module::getAccountTypes())],
            [['stage'], 'in', 'range' => array_keys(Module::getStages())],
            [['source'], 'in', 'range' => array_keys(Module::getSources())],
            [['deal_value'], 'filter', 'filter' => static function ($val) {
                if (is_string($val)) {
                    $clean = preg_replace('/[^\d,.-]/', '', $val);
                    if (str_contains((string)$clean, ',') && str_contains((string)$clean, '.')) {
                        $clean = str_replace('.', '', (string)$clean);
                        $clean = str_replace(',', '.', (string)$clean);
                    } elseif (str_contains((string)$clean, ',')) {
                        $clean = str_replace(',', '.', (string)$clean);
                    }
                    return $clean === '' ? 0 : (float)$clean;
                }
                return $val === null || $val === '' ? 0 : (float)$val;
            }],
            [['deal_value'], 'number', 'min' => 0],
            [['owner_id', 'chatwoot_conversation_id'], 'integer'],
            [['next_followup'], 'filter', 'filter' => static fn($v) => trim((string)$v) === '' ? null : trim((string)$v)],
            [['next_followup'], 'date', 'format' => 'php:Y-m-d', 'skipOnEmpty' => true],
        ];
    }

    public function validateWebsite(string $attribute): void
    {
        $url = trim((string)$this->$attribute);
        if ($url !== '' && !preg_match('/^https?:\/\/.+/i', $url)) {
            $this->$attribute = 'https://' . $url;
        }
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Nome completo',
            'company' => 'Empresa / Nome fantasia',
            'role_title' => 'Cargo / Função',
            'account_type' => 'Tipo de conta',
            'document' => 'CPF / CNPJ',
            'email' => 'E-mail',
            'phone' => 'Telefone',
            'whatsapp' => 'WhatsApp (com DDD)',
            'instagram' => 'Instagram',
            'website' => 'Site',
            'city' => 'Cidade',
            'state' => 'UF',
            'stage' => 'Etapa do funil',
            'source' => 'Origem do contato',
            'deal_value' => 'Valor estimado (R$)',
            'tags' => 'Tags (separadas por vírgula)',
            'next_followup' => 'Próximo follow-up',
            'notes' => 'Observações',
            'chatwoot_conversation_id' => 'ID da conversa no Chatwoot (opcional)',
            'owner_id' => 'Responsável',
        ];
    }

    public function getOwner(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'owner_id']);
    }

    public function getInteractions(): ActiveQuery
    {
        return $this->hasMany(Interaction::class, ['customer_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    /**
     * @return string[]
     */
    public function getTagList(): array
    {
        $raw = trim((string)$this->tags);
        if ($raw === '') {
            return [];
        }
        $parts = array_map('trim', explode(',', $raw));
        return array_values(array_filter($parts, static fn(string $t): bool => $t !== ''));
    }

    public function getFormattedValue(): string
    {
        return 'R$ ' . number_format((float)$this->deal_value, 2, ',', '.');
    }

    public function getWhatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string)($this->whatsapp ?: $this->phone));
        if ($digits === null || strlen($digits) < 10) {
            return null;
        }
        if (strlen($digits) <= 11 && !str_starts_with($digits, '55')) {
            $digits = '55' . $digits;
        }
        return 'https://wa.me/' . $digits;
    }

    public function getInitials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        if (empty($parts)) {
            return 'C';
        }
        $first = mb_substr($parts[0], 0, 1);
        $second = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $second);
    }

    public function isFollowupOverdue(): bool
    {
        if (empty($this->next_followup) || in_array($this->stage, [Module::STAGE_WON, Module::STAGE_LOST], true)) {
            return false;
        }
        return $this->next_followup <= date('Y-m-d');
    }
}
