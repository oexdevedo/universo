<?php

namespace humhub\modules\finance\models;

use humhub\modules\crm\models\Customer;
use Yii;
use yii\db\ActiveRecord;
use yii\db\Query;

/**
 * Startup Financial Transaction (Income / Expense, One-off or Recurring MRR).
 *
 * @property int $id
 * @property string $type           income|expense
 * @property string $title
 * @property string $category
 * @property int $amount_cents
 * @property string $status         paid|pending
 * @property string $due_date       YYYY-MM-DD
 * @property int|null $paid_at
 * @property int $is_recurring      1 = contributes to MRR / recurring burn
 * @property int|null $crm_customer_id
 * @property string|null $notes
 * @property int $created_by
 * @property int $created_at
 * @property int $updated_at
 */
class Transaction extends ActiveRecord
{
    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    public const STATUS_PAID = 'paid';
    public const STATUS_PENDING = 'pending';

    public static function tableName()
    {
        return 'finance_transaction';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->getTableSchema(self::tableName(), true) !== null;
    }

    public static function categoriesByType(): array
    {
        return [
            self::TYPE_INCOME => [
                'Assinatura / MRR',
                'Serviços / Projetos',
                'Setup / Implantação',
                'Investimento / Aporte',
                'Outras Receitas',
            ],
            self::TYPE_EXPENSE => [
                'Equipe / Folha',
                'Infraestrutura & Cloud',
                'Marketing & Aquisição',
                'Ferramentas SaaS',
                'Impostos & Jurídico',
                'Operacional & Escritório',
                'Outras Despesas',
            ],
        ];
    }

    public function rules()
    {
        return [
            [['type', 'title', 'category', 'amount_cents', 'due_date', 'created_by'], 'required'],
            [['type'], 'in', 'range' => [self::TYPE_INCOME, self::TYPE_EXPENSE]],
            [['status'], 'in', 'range' => [self::STATUS_PAID, self::STATUS_PENDING]],
            [['title'], 'string', 'max' => 190],
            [['category'], 'string', 'max' => 64],
            [['source'], 'string', 'max' => 24],
            [['external_id'], 'string', 'max' => 120],
            [['notes'], 'string'],
            [['due_date'], 'match', 'pattern' => '/^\d{4}-\d{2}-\d{2}$/'],
            [['amount_cents'], 'integer', 'min' => 1],
            [['is_recurring'], 'boolean'],
            [['crm_customer_id', 'paid_at', 'created_by', 'created_at', 'updated_at'], 'integer'],
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
        }
        $this->updated_at = $now;
        if ($this->status === self::STATUS_PAID && empty($this->paid_at)) {
            $this->paid_at = $now;
        } elseif ($this->status === self::STATUS_PENDING) {
            $this->paid_at = null;
        }
        return true;
    }

    public function getCustomer()
    {
        if (class_exists(Customer::class)) {
            return $this->hasOne(Customer::class, ['id' => 'crm_customer_id']);
        }
        return null;
    }

    public static function parseBrlToCents(string $raw): int
    {
        $clean = preg_replace('/[^\d,\.]/', '', trim($raw));
        if ($clean === '' || $clean === null) {
            return 0;
        }
        // Handle Brazilian format "1.250,50" vs US "1250.50"
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }
        return (int)round(((float)$clean) * 100);
    }

    public static function formatBrl(int $cents, bool $signed = false): string
    {
        $neg = $cents < 0;
        $abs = abs($cents) / 100;
        $formatted = 'R$ ' . number_format($abs, 2, ',', '.');
        if ($neg) {
            return '-' . $formatted;
        }
        return ($signed && $cents > 0) ? ('+' . $formatted) : $formatted;
    }

    public static function getInitialCashCents(): int
    {
        if (Yii::$app->db->getTableSchema('finance_setting', true) === null) {
            return 0;
        }
        $val = (new Query())
            ->select('value_text')
            ->from('finance_setting')
            ->where(['key_name' => 'initial_cash_cents'])
            ->scalar();
        return $val !== false ? (int)$val : 0;
    }

    public static function setInitialCashCents(int $cents): void
    {
        if (Yii::$app->db->getTableSchema('finance_setting', true) === null) {
            return;
        }
        $exists = (new Query())
            ->from('finance_setting')
            ->where(['key_name' => 'initial_cash_cents'])
            ->exists();
        if ($exists) {
            Yii::$app->db->createCommand()->update('finance_setting', [
                'value_text' => (string)$cents,
                'updated_at' => time(),
            ], ['key_name' => 'initial_cash_cents'])->execute();
        } else {
            Yii::$app->db->createCommand()->insert('finance_setting', [
                'key_name' => 'initial_cash_cents',
                'value_text' => (string)$cents,
                'updated_at' => time(),
            ])->execute();
        }
    }

    /**
     * Computes live Startup financial KPIs for the given YYYY-MM month and overall runway.
     *
     * @return array<string, mixed>
     */
    public static function computeStartupMetrics(string $monthYm): array
    {
        if (!self::tableExists()) {
            return [
                'initialCash' => 0,
                'cashBalance' => 0,
                'monthIncome' => 0,
                'monthExpense' => 0,
                'monthNet' => 0,
                'mrr' => 0,
                'arr' => 0,
                'burnRate' => 0,
                'runwayMonths' => null,
                'pendingReceivable' => 0,
                'pendingPayable' => 0,
                'monthlySeries' => [],
                'expenseByCategory' => [],
            ];
        }

        $initialCash = self::getInitialCashCents();
        $paidIncomeAll = (int)(new Query())->from(self::tableName())
            ->where(['type' => self::TYPE_INCOME, 'status' => self::STATUS_PAID])
            ->sum('amount_cents');
        $paidExpenseAll = (int)(new Query())->from(self::tableName())
            ->where(['type' => self::TYPE_EXPENSE, 'status' => self::STATUS_PAID])
            ->sum('amount_cents');
        $cashBalance = $initialCash + $paidIncomeAll - $paidExpenseAll;

        $monthStart = $monthYm . '-01';
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        $monthIncome = (int)(new Query())->from(self::tableName())
            ->where(['type' => self::TYPE_INCOME])
            ->andWhere(['between', 'due_date', $monthStart, $monthEnd])
            ->sum('amount_cents');
        $monthExpense = (int)(new Query())->from(self::tableName())
            ->where(['type' => self::TYPE_EXPENSE])
            ->andWhere(['between', 'due_date', $monthStart, $monthEnd])
            ->sum('amount_cents');
        $monthNet = $monthIncome - $monthExpense;

        // MRR: recurring income in selected month (or latest active recurring income)
        $mrr = (int)(new Query())->from(self::tableName())
            ->where(['type' => self::TYPE_INCOME, 'is_recurring' => 1])
            ->andWhere(['between', 'due_date', $monthStart, $monthEnd])
            ->sum('amount_cents');
        if ($mrr === 0) {
            $mrr = (int)(new Query())->from(self::tableName())
                ->where(['type' => self::TYPE_INCOME, 'is_recurring' => 1])
                ->sum('amount_cents');
        }
        $arr = $mrr * 12;

        // Net Burn Rate (monthly cash outflow > inflow)
        $netBurn = max(0, $monthExpense - $monthIncome);
        $runwayMonths = null;
        if ($netBurn > 0 && $cashBalance > 0) {
            $runwayMonths = round($cashBalance / $netBurn, 1);
        }

        $pendingReceivable = (int)(new Query())->from(self::tableName())
            ->where(['type' => self::TYPE_INCOME, 'status' => self::STATUS_PENDING])
            ->sum('amount_cents');
        $pendingPayable = (int)(new Query())->from(self::tableName())
            ->where(['type' => self::TYPE_EXPENSE, 'status' => self::STATUS_PENDING])
            ->sum('amount_cents');

        // Last 6 months series
        $series = [];
        $baseTs = strtotime($monthStart);
        $maxVal = 1;
        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months", $baseTs));
            $s = $ym . '-01';
            $e = date('Y-m-t', strtotime($s));
            $inc = (int)(new Query())->from(self::tableName())
                ->where(['type' => self::TYPE_INCOME])
                ->andWhere(['between', 'due_date', $s, $e])
                ->sum('amount_cents');
            $exp = (int)(new Query())->from(self::tableName())
                ->where(['type' => self::TYPE_EXPENSE])
                ->andWhere(['between', 'due_date', $s, $e])
                ->sum('amount_cents');
            $maxVal = max($maxVal, $inc, $exp);
            $series[] = [
                'ym' => $ym,
                'label' => date('m/y', strtotime($s)),
                'income' => $inc,
                'expense' => $exp,
            ];
        }
        foreach ($series as &$pt) {
            $pt['income_pct'] = (int)round(($pt['income'] / $maxVal) * 100);
            $pt['expense_pct'] = (int)round(($pt['expense'] / $maxVal) * 100);
        }
        unset($pt);

        // Expense breakdown by category for the selected month
        $catRows = (new Query())
            ->select(['category', 'total' => 'SUM(amount_cents)'])
            ->from(self::tableName())
            ->where(['type' => self::TYPE_EXPENSE])
            ->andWhere(['between', 'due_date', $monthStart, $monthEnd])
            ->groupBy(['category'])
            ->orderBy(['total' => SORT_DESC])
            ->all();

        $expenseByCategory = [];
        foreach ($catRows as $cr) {
            $tot = (int)$cr['total'];
            $expenseByCategory[] = [
                'category' => (string)$cr['category'],
                'total' => $tot,
                'pct' => $monthExpense > 0 ? (int)round(($tot / $monthExpense) * 100) : 0,
            ];
        }

        return [
            'initialCash' => $initialCash,
            'cashBalance' => $cashBalance,
            'monthIncome' => $monthIncome,
            'monthExpense' => $monthExpense,
            'monthNet' => $monthNet,
            'mrr' => $mrr,
            'arr' => $arr,
            'burnRate' => $netBurn,
            'runwayMonths' => $runwayMonths,
            'pendingReceivable' => $pendingReceivable,
            'pendingPayable' => $pendingPayable,
            'monthlySeries' => $series,
            'expenseByCategory' => $expenseByCategory,
        ];
    }
}
