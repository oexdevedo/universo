<?php

namespace humhub\modules\crm\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveRecord;

/**
 * Shares a user's CRM customer base (customer_id = NULL) or an individual customer
 * with another user or with the whole team (shared_with_user_id = 0).
 *
 * @property int $id
 * @property int $owner_id
 * @property int $shared_with_user_id  0 = toda a equipe
 * @property int|null $customer_id     NULL = toda a base do owner_id
 * @property string $permission        view|edit
 * @property int $created_at
 */
class CrmShare extends ActiveRecord
{
    public const PERM_VIEW = 'view';
    public const PERM_EDIT = 'edit';

    public static function tableName()
    {
        return 'crm_share';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->getTableSchema(self::tableName(), true) !== null;
    }

    public function rules()
    {
        return [
            [['owner_id'], 'required'],
            [['owner_id', 'shared_with_user_id', 'customer_id', 'created_at'], 'integer'],
            [['permission'], 'in', 'range' => [self::PERM_VIEW, self::PERM_EDIT]],
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if ($insert && empty($this->created_at)) {
            $this->created_at = time();
        }
        return true;
    }

    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'owner_id']);
    }

    public function getRecipient()
    {
        return $this->hasOne(User::class, ['id' => 'shared_with_user_id']);
    }

    public function getCustomer()
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }

    public function canManage(?User $user = null): bool
    {
        if ($user === null) {
            $user = Yii::$app->user->identity;
        }
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id;
    }

    /**
     * Resolves which owner IDs and specific customer IDs are visible to $user via shares.
     *
     * @return array{allVisible: bool, ownerIds: int[], customerIds: int[]}
     */
    public static function resolveVisibilityForUser(?User $user): array
    {
        if ($user === null) {
            return ['allVisible' => false, 'ownerIds' => [], 'customerIds' => []];
        }
        if ($user->isSystemAdmin() || !self::tableExists()) {
            return ['allVisible' => true, 'ownerIds' => [], 'customerIds' => []];
        }

        $uid = (int)$user->id;
        $ownerIds = [$uid];
        $customerIds = [];

        $rows = self::find()
            ->where(['in', 'shared_with_user_id', [0, $uid]])
            ->all();

        foreach ($rows as $row) {
            if ($row->customer_id === null) {
                $ownerIds[] = (int)$row->owner_id;
                // If an admin shared the whole base, grant visibility to all
                $owner = User::findOne((int)$row->owner_id);
                if ($owner !== null && $owner->isSystemAdmin()) {
                    return ['allVisible' => true, 'ownerIds' => [], 'customerIds' => []];
                }
            } else {
                $customerIds[] = (int)$row->customer_id;
            }
        }

        return [
            'allVisible' => false,
            'ownerIds' => array_values(array_unique($ownerIds)),
            'customerIds' => array_values(array_unique($customerIds)),
        ];
    }

    public function toArrayPayload(): array
    {
        $ownerName = $this->owner ? $this->owner->displayName : ('Usuário #' . $this->owner_id);
        $recipientName = (int)$this->shared_with_user_id === 0
            ? 'Toda a equipe'
            : ($this->recipient ? $this->recipient->displayName : ('Usuário #' . $this->shared_with_user_id));
        $scopeLabel = $this->customer_id === null
            ? 'Toda a base de clientes'
            : ($this->customer ? ('Cliente: ' . $this->customer->name) : ('Cliente #' . $this->customer_id));

        return [
            'id' => (int)$this->id,
            'owner_name' => $ownerName,
            'recipient_name' => $recipientName,
            'scope_label' => $scopeLabel,
            'permission' => $this->permission,
            'permission_label' => $this->permission === self::PERM_EDIT ? 'Ver e editar' : 'Somente leitura',
            'created_at_label' => date('d/m/Y H:i', (int)$this->created_at),
            'can_manage' => $this->canManage(),
        ];
    }
}
