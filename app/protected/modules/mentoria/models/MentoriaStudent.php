<?php

namespace humhub\modules\mentoria\models;

use humhub\modules\mentoria\components\ProtocolCatalog;
use humhub\modules\mentoria\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $cpf_cnpj
 * @property string|null $profession
 * @property string|null $city
 * @property string|null $state
 * @property int|null $mentor_id
 * @property int|null $crm_customer_id
 * @property string $status
 * @property string $start_date
 * @property string $contract_end_date
 * @property int $contract_months
 * @property float $contract_value
 * @property string|null $contract_notes
 * @property float $monthly_income
 * @property float $monthly_expenses
 * @property float $initial_debt_total
 * @property float $current_debt_total
 * @property float $settled_debt_total
 * @property float $negotiated_savings_total
 * @property float $emergency_reserve
 * @property float $monthly_investment
 * @property float $total_invested
 * @property int $score_planning
 * @property int $score_debts
 * @property int $score_negotiation
 * @property int $score_investments
 * @property string|null $mentor_notes
 * @property string|null $questionnaire_json
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User|null $mentor
 * @property MentoriaEncounter[] $encounters
 * @property MentoriaDocument[] $documents
 */
class MentoriaStudent extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'mentoria_student';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function beforeValidate()
    {
        foreach ([
            'contract_value', 'monthly_income', 'monthly_expenses', 'initial_debt_total', 'current_debt_total',
            'settled_debt_total', 'negotiated_savings_total', 'emergency_reserve', 'monthly_investment', 'total_invested',
            'score_planning', 'score_debts', 'score_negotiation', 'score_investments',
        ] as $f) {
            if ($this->$f === null || $this->$f === '') {
                $this->$f = 0;
            }
        }
        if ($this->contract_months === null || $this->contract_months === '') {
            $this->contract_months = 10;
        }
        return parent::beforeValidate();
    }

    public function rules(): array
    {
        return [
            [['name', 'start_date', 'contract_end_date'], 'required'],
            [['name', 'email', 'profession'], 'string', 'max' => 160],
            [['phone', 'whatsapp'], 'string', 'max' => 60],
            [['cpf_cnpj'], 'string', 'max' => 40],
            [['city'], 'string', 'max' => 100],
            [['state'], 'string', 'max' => 30],
            [['email'], 'email'],
            [['status'], 'in', 'range' => array_keys(Module::getStudentStatuses())],
            [['mentor_id', 'crm_customer_id', 'contract_months', 'created_by', 'updated_by'], 'integer'],
            [['contract_months'], 'integer', 'min' => 1, 'max' => 36],
            [['score_planning', 'score_debts', 'score_negotiation', 'score_investments'], 'integer', 'min' => 0, 'max' => 100],
            [[
                'contract_value',
                'monthly_income',
                'monthly_expenses',
                'initial_debt_total',
                'current_debt_total',
                'settled_debt_total',
                'negotiated_savings_total',
                'emergency_reserve',
                'monthly_investment',
                'total_invested',
            ], 'number', 'min' => 0],
            [['contract_notes', 'mentor_notes', 'questionnaire_json'], 'string'],
            [['start_date', 'contract_end_date'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Nome Completo do Aluno',
            'email' => 'E-mail',
            'phone' => 'Telefone',
            'whatsapp' => 'WhatsApp',
            'cpf_cnpj' => 'CPF / CNPJ',
            'profession' => 'Profissão / Ocupação',
            'city' => 'Cidade',
            'state' => 'UF',
            'mentor_id' => 'Mentor Responsável',
            'status' => 'Status na Mentoria',
            'start_date' => 'Início da Mentoria',
            'contract_end_date' => 'Fim do Contrato',
            'contract_months' => 'Duração (meses)',
            'contract_value' => 'Valor do Contrato (R$)',
            'contract_notes' => 'Observações do Contrato',
            'monthly_income' => 'Renda Mensal (R$)',
            'monthly_expenses' => 'Despesas Mensais (R$)',
            'initial_debt_total' => 'Dívida Inicial Total (R$)',
            'current_debt_total' => 'Dívida Atual Restante (R$)',
            'settled_debt_total' => 'Dívidas Quitadas (R$)',
            'negotiated_savings_total' => 'Economia em Negociações (R$)',
            'emergency_reserve' => 'Reserva de Emergência (R$)',
            'monthly_investment' => 'Aporte Mensal Atual (R$)',
            'total_invested' => 'Patrimônio Investido (R$)',
            'score_planning' => 'Planejamento Financeiro (0-100)',
            'score_debts' => 'Execução de Dívidas (0-100)',
            'score_negotiation' => 'Resultados em Negociações (0-100)',
            'score_investments' => 'Prática em Investimentos (0-100)',
            'mentor_notes' => 'Anotações Gerais do Mentor sobre o Aluno',
        ];
    }

    public function getMentor(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'mentor_id']);
    }

    public function getEncounters(): ActiveQuery
    {
        return $this->hasMany(MentoriaEncounter::class, ['student_id' => 'id'])
            ->orderBy(['encounter_number' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getDocuments(): ActiveQuery
    {
        return $this->hasMany(MentoriaDocument::class, ['student_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public function getInitials(): string
    {
        $parts = preg_split('/\s+/', trim((string)$this->name)) ?: [];
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
        }
        return mb_strtoupper(mb_substr((string)$this->name, 0, 2));
    }

    /**
     * Mês atual do aluno na jornada de 10 meses (1..10).
     */
    public function getCurrentMonthNumber(): int
    {
        if (empty($this->start_date)) {
            return 1;
        }
        $start = strtotime($this->start_date);
        if ($start === false) {
            return 1;
        }
        $days = (int)floor((time() - $start) / 86400);
        if ($days < 0) {
            return 1;
        }
        $month = (int)floor($days / 30) + 1;
        $maxMonths = max(1, (int)$this->contract_months);
        return min($maxMonths, max(1, $month));
    }

    public function getCurrentPhase(): string
    {
        return $this->getCurrentMonthNumber() <= 3 ? Module::PHASE_DEBTS : Module::PHASE_INVESTMENTS;
    }

    /**
     * Dias restantes até o fim do contrato (negativo se vencido).
     */
    public function getDaysToContractEnd(): ?int
    {
        if (empty($this->contract_end_date)) {
            return null;
        }
        $end = strtotime($this->contract_end_date . ' 23:59:59');
        if ($end === false) {
            return null;
        }
        return (int)floor(($end - strtotime(date('Y-m-d') . ' 00:00:00')) / 86400);
    }

    public function isContractExpired(): bool
    {
        $days = $this->getDaysToContractEnd();
        return $days !== null && $days < 0 && $this->status === Module::STATUS_ACTIVE;
    }

    public function isNearContractEnd(int $thresholdDays = 30): bool
    {
        $days = $this->getDaysToContractEnd();
        return $days !== null && $days >= 0 && $days <= $thresholdDays && $this->status === Module::STATUS_ACTIVE;
    }

    /**
     * Progresso esperado (%) para o mês atual do aluno.
     */
    public function getExpectedProgressPct(): int
    {
        $month = $this->getCurrentMonthNumber();
        $totalMonths = max(1, (int)$this->contract_months);
        return (int)min(100, round(($month / $totalMonths) * 100));
    }

    /**
     * Quantidade de encontros esperados até o mês atual:
     * Meses 1-3 = 3/mês; Meses 4-10 = 1/mês.
     */
    public function getExpectedEncountersCount(): int
    {
        $m = $this->getCurrentMonthNumber();
        if ($m <= 3) {
            return $m * 3;
        }
        return 9 + ($m - 3);
    }

    public function getCompletedEncountersCount(): int
    {
        $count = 0;
        foreach ($this->encounters as $enc) {
            if ($enc->status === 'concluido') {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Medidor de Evolução (0–100%):
     * - 25% Encontros concluídos vs total (16)
     * - 25% Resultado em dívidas (quitadas/inicial + score_debts)
     * - 25% Planejamento financeiro (score_planning)
     * - 25% Negociação & Investimentos (score_negotiation + score_investments conforme fase)
     */
    public function getEvolutionScore(): int
    {
        $encounters = $this->encounters;
        $totalEnc = max(1, count($encounters));
        $doneEnc = $this->getCompletedEncountersCount();
        $encPct = ($doneEnc / $totalEnc) * 100;

        $debtRatioPct = 0.0;
        if ((float)$this->initial_debt_total > 0) {
            $debtRatioPct = min(100.0, (((float)$this->settled_debt_total / (float)$this->initial_debt_total) * 100.0));
        } elseif ((float)$this->settled_debt_total > 0 || (float)$this->negotiated_savings_total > 0) {
            $debtRatioPct = 100.0;
        }
        $debtPillar = ((float)$this->score_debts * 0.6) + ($debtRatioPct * 0.4);

        $planningPillar = (float)$this->score_planning;

        $month = $this->getCurrentMonthNumber();
        if ($month <= 3) {
            $practicePillar = ((float)$this->score_negotiation * 0.8) + ((float)$this->score_investments * 0.2);
        } else {
            $practicePillar = ((float)$this->score_negotiation * 0.45) + ((float)$this->score_investments * 0.55);
        }

        $total = ($encPct * 0.25) + ($debtPillar * 0.25) + ($planningPillar * 0.25) + ($practicePillar * 0.25);
        return (int)max(0, min(100, round($total)));
    }

    /**
     * Compara a evolução real com a esperada para o nível/mês atual.
     *
     * @return array{key: string, label: string, color: string, diff: int}
     */
    public function getEvolutionStatus(): array
    {
        $actual = $this->getEvolutionScore();
        $expected = $this->getExpectedProgressPct();
        $diff = $actual - $expected;

        if ($diff >= 10) {
            return [
                'key' => 'acima',
                'label' => 'Acima do Esperado',
                'color' => '#16a34a',
                'diff' => $diff,
            ];
        }
        if ($diff >= -12) {
            return [
                'key' => 'alinhado',
                'label' => 'No Ritmo Esperado',
                'color' => '#2563eb',
                'diff' => $diff,
            ];
        }
        return [
            'key' => 'atencao',
            'label' => 'Abaixo do Esperado — Atenção',
            'color' => '#dc2626',
            'diff' => $diff,
        ];
    }

    /**
     * Cria os 16 encontros padrão (3/mês nos meses 1-3 e 1/mês nos meses 4-10)
     * com protocolo, pontos de atenção e plano de ação predeterminado.
     */
    public function initializeDefaultEncounters(): void
    {
        if (MentoriaEncounter::find()->where(['student_id' => $this->id])->exists()) {
            return;
        }

        $now = time();
        $catalog = ProtocolCatalog::getDefaultEncounters();
        foreach ($catalog as $item) {
            $enc = new MentoriaEncounter();
            $enc->student_id = $this->id;
            $enc->encounter_number = $item['encounter_number'];
            $enc->month_number = $item['month_number'];
            $enc->phase = $item['phase'];
            $enc->protocol_code = $item['protocol_code'];
            $enc->title = $item['title'];
            $enc->status = 'pendente';
            $enc->mentor_protocol = $item['mentor_protocol'];
            $enc->attention_points = $item['attention_points'];
            $enc->action_plan = $item['default_action_plan'];
            $enc->created_at = $now;
            $enc->updated_at = $now;
            $enc->save(false);
        }
    }

    /**
     * Recalcula totais de dívidas quitadas e economia a partir de encontros e documentos.
     */
    public function syncResultsFromRecords(): void
    {
        $encSettled = (float)MentoriaEncounter::find()->where(['student_id' => $this->id])->sum('debt_settled_in_session');
        $encSavings = (float)MentoriaEncounter::find()->where(['student_id' => $this->id])->sum('savings_in_session');
        $docSettled = (float)MentoriaDocument::find()->where(['student_id' => $this->id])->sum('impact_debt_settled');
        $docSavings = (float)MentoriaDocument::find()->where(['student_id' => $this->id])->sum('impact_savings');

        $totalSettled = $encSettled + $docSettled;
        $totalSavings = $encSavings + $docSavings;

        if ($totalSettled > (float)$this->settled_debt_total) {
            $this->settled_debt_total = $totalSettled;
        }
        if ($totalSavings > (float)$this->negotiated_savings_total) {
            $this->negotiated_savings_total = $totalSavings;
        }
        if ((float)$this->initial_debt_total > 0) {
            $remaining = max(0.0, (float)$this->initial_debt_total - (float)$this->settled_debt_total - (float)$this->negotiated_savings_total);
            $this->current_debt_total = $remaining;
        }
        $this->save(false, ['settled_debt_total', 'negotiated_savings_total', 'current_debt_total', 'updated_at']);
    }
}
