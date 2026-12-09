<?php

namespace humhub\modules\chat\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveRecord;

/**
 * Shares Chat inboxes (WhatsApp, Suporte Humano) or individual conversations
 * (Internal 1:1 or WhatsApp thread) with specific users or the whole team.
 *
 * @property int $id
 * @property int $owner_id
 * @property int $shared_with_user_id  0 = whole team
 * @property string $target_type       inbox_whatsapp|inbox_support|thread_whatsapp|thread_internal
 * @property string $target_id         '' for inbox, cwId for whatsapp thread, 'minId:maxId' for internal
 * @property string $target_label
 * @property string $permission        view|reply
 * @property int $created_at
 */
class ChatShare extends ActiveRecord
{
    public const TYPE_INBOX_WHATSAPP = 'inbox_whatsapp';
    public const TYPE_INBOX_SUPPORT = 'inbox_support';
    public const TYPE_INBOX_CRM = 'inbox_crm';
    public const TYPE_INBOX_UNNE = 'inbox_unne';
    public const TYPE_THREAD_WHATSAPP = 'thread_whatsapp';
    public const TYPE_THREAD_INTERNAL = 'thread_internal';

    public const PERM_VIEW = 'view';
    public const PERM_REPLY = 'reply';

    public static function tableName()
    {
        return 'chat_share';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->getTableSchema(self::tableName(), true) !== null;
    }

    public function rules()
    {
        return [
            [['owner_id', 'target_type'], 'required'],
            [['owner_id', 'shared_with_user_id', 'created_at'], 'integer'],
            [['target_type'], 'in', 'range' => [
                self::TYPE_INBOX_WHATSAPP,
                self::TYPE_INBOX_SUPPORT,
                self::TYPE_INBOX_CRM,
                self::TYPE_INBOX_UNNE,
                self::TYPE_THREAD_WHATSAPP,
                self::TYPE_THREAD_INTERNAL,
            ]],
            [['permission'], 'in', 'range' => [self::PERM_VIEW, self::PERM_REPLY]],
            [['target_id'], 'string', 'max' => 64],
            [['target_label'], 'string', 'max' => 180],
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
        if ($this->target_id === null) {
            $this->target_id = '';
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

    public static function makeInternalPairKey(int $userA, int $userB): string
    {
        return min($userA, $userB) . ':' . max($userA, $userB);
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    public static function parseInternalPairKey(string $key): ?array
    {
        if (!preg_match('/^(\d+):(\d+)$/', $key, $m)) {
            return null;
        }
        return [(int)$m[1], (int)$m[2]];
    }

    /**
     * Checks whether $user can access the full WhatsApp inbox (either as admin
     * or via an inbox_whatsapp share).
     *
     * @return array{fullAccess: bool, canReply: bool, viaShare: bool, sharedThreadMap: array<int, string>}
     */
    public static function resolveWhatsappAccess(?User $user): array
    {
        if ($user === null) {
            return ['fullAccess' => false, 'canReply' => false, 'viaShare' => false, 'sharedThreadMap' => []];
        }
        if ($user->isSystemAdmin()) {
            return ['fullAccess' => true, 'canReply' => true, 'viaShare' => false, 'sharedThreadMap' => []];
        }
        if (!self::tableExists()) {
            return ['fullAccess' => true, 'canReply' => true, 'viaShare' => false, 'sharedThreadMap' => []];
        }

        $uid = (int)$user->id;
        $rows = self::find()
            ->where(['in', 'shared_with_user_id', [0, $uid]])
            ->andWhere(['in', 'target_type', [self::TYPE_INBOX_WHATSAPP, self::TYPE_THREAD_WHATSAPP]])
            ->all();

        $fullAccess = false;
        $canReply = false;
        $threadMap = [];

        foreach ($rows as $row) {
            if ($row->target_type === self::TYPE_INBOX_WHATSAPP) {
                $fullAccess = true;
                if ($row->permission === self::PERM_REPLY) {
                    $canReply = true;
                }
            } elseif ($row->target_type === self::TYPE_THREAD_WHATSAPP) {
                $tid = (int)$row->target_id;
                if ($tid > 0) {
                    $prev = $threadMap[$tid] ?? null;
                    if ($prev !== self::PERM_REPLY) {
                        $threadMap[$tid] = $row->permission;
                    }
                }
            }
        }

        return [
            'fullAccess' => $fullAccess,
            'canReply' => $canReply,
            'viaShare' => $fullAccess || !empty($threadMap),
            'sharedThreadMap' => $threadMap,
        ];
    }

    /**
     * Returns all shares received by $user (excluding shares they own for internal threads
     * they already participate in, unless team-wide).
     *
     * @return self[]
     */
    public static function findReceivedByUser(?User $user): array
    {
        if ($user === null || !self::tableExists()) {
            return [];
        }
        $uid = (int)$user->id;
        return self::find()
            ->with(['owner', 'recipient'])
            ->where(['in', 'shared_with_user_id', [0, $uid]])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
    }

    /**
     * Returns all shares created by $user (or all shares if admin).
     *
     * @return self[]
     */
    public static function findManagedByUser(?User $user): array
    {
        if ($user === null || !self::tableExists()) {
            return [];
        }
        $q = self::find()->with(['owner', 'recipient'])->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$user->isSystemAdmin()) {
            $q->where(['owner_id' => (int)$user->id]);
        }
        return $q->all();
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

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_INBOX_WHATSAPP => 'Caixa WhatsApp',
            self::TYPE_INBOX_SUPPORT => 'Caixa Suporte Humano',
            self::TYPE_INBOX_CRM => 'Caixa CRM',
            self::TYPE_INBOX_UNNE => 'Caixa WhatsApp (Unne)',
            self::TYPE_THREAD_WHATSAPP => 'Conversa WhatsApp',
            self::TYPE_THREAD_INTERNAL => 'Conversa Interna',
            default => 'Compartilhamento',
        };
    }

    /**
     * Checks whether $user has access to the CRM inbox (as admin or via inbox_crm share).
     *
     * @return array{allowed: bool, canEdit: bool, viaShare: bool}
     */
    public static function resolveCrmAccess(?User $user): array
    {
        if ($user === null) {
            return ['allowed' => false, 'canEdit' => false, 'viaShare' => false];
        }
        if ($user->isSystemAdmin() || !self::tableExists()) {
            return ['allowed' => true, 'canEdit' => true, 'viaShare' => false];
        }
        $uid = (int)$user->id;
        $rows = self::find()
            ->where(['in', 'shared_with_user_id', [0, $uid]])
            ->andWhere(['target_type' => self::TYPE_INBOX_CRM])
            ->all();
        if (empty($rows)) {
            return ['allowed' => false, 'canEdit' => false, 'viaShare' => false];
        }
        $canEdit = false;
        foreach ($rows as $row) {
            if ($row->permission === self::PERM_REPLY) {
                $canEdit = true;
                break;
            }
        }
        return ['allowed' => true, 'canEdit' => $canEdit, 'viaShare' => true];
    }

    /**
     * Checks whether $user has access to the Unne WhatsApp inbox (as admin or via inbox_unne share).
     *
     * @return array{allowed: bool, canReply: bool, viaShare: bool}
     */
    public static function resolveUnneAccess(?User $user): array
    {
        if ($user === null) {
            return ['allowed' => false, 'canReply' => false, 'viaShare' => false];
        }
        if ($user->isSystemAdmin() || !self::tableExists()) {
            return ['allowed' => true, 'canReply' => true, 'viaShare' => false];
        }
        $uid = (int)$user->id;
        $rows = self::find()
            ->where(['in', 'shared_with_user_id', [0, $uid]])
            ->andWhere(['target_type' => self::TYPE_INBOX_UNNE])
            ->all();
        if (empty($rows)) {
            return ['allowed' => false, 'canReply' => false, 'viaShare' => false];
        }
        $canReply = false;
        foreach ($rows as $row) {
            if ($row->permission === self::PERM_REPLY) {
                $canReply = true;
                break;
            }
        }
        return ['allowed' => true, 'canReply' => $canReply, 'viaShare' => true];
    }

    public function toArrayPayload(): array
    {
        $ownerName = $this->owner ? $this->owner->displayName : 'Usuário';
        $recipientName = (int)$this->shared_with_user_id === 0
            ? 'Toda a equipe'
            : ($this->recipient ? $this->recipient->displayName : ('Usuário #' . $this->shared_with_user_id));

        return [
            'id' => (int)$this->id,
            'owner_id' => (int)$this->owner_id,
            'owner_name' => $ownerName,
            'shared_with_user_id' => (int)$this->shared_with_user_id,
            'recipient_name' => $recipientName,
            'target_type' => $this->target_type,
            'target_type_label' => self::typeLabel($this->target_type),
            'target_id' => $this->target_id,
            'target_label' => $this->target_label ?: self::typeLabel($this->target_type),
            'permission' => $this->permission,
            'permission_label' => $this->permission === self::PERM_REPLY ? 'Ver e responder' : 'Somente leitura',
            'created_at_label' => date('d/m/Y H:i', (int)$this->created_at),
            'can_manage' => $this->canManage(),
        ];
    }
}
