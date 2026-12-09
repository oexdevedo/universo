<?php

namespace humhub\modules\notes\models;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveRecord;

/**
 * Sharing record for a Markdown note (with a specific user, a Space, or the entire team).
 *
 * @property int $id
 * @property int $note_id
 * @property int $owner_id
 * @property int|null $shared_with_user_id  0 = toda a equipe, >0 = usuário específico, null = espaço
 * @property int|null $shared_with_space_id
 * @property string $permission             view|edit
 * @property int $created_at
 */
class NoteShare extends ActiveRecord
{
    public const PERM_VIEW = 'view';
    public const PERM_EDIT = 'edit';

    public static function tableName()
    {
        return 'note_share';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->getTableSchema(self::tableName(), true) !== null;
    }

    public function rules()
    {
        return [
            [['note_id', 'owner_id', 'created_at'], 'required'],
            [['note_id', 'owner_id', 'shared_with_user_id', 'shared_with_space_id', 'created_at'], 'integer'],
            [['permission'], 'in', 'range' => [self::PERM_VIEW, self::PERM_EDIT]],
            [['permission'], 'default', 'value' => self::PERM_VIEW],
        ];
    }

    public function getRecipientUser()
    {
        return $this->hasOne(User::class, ['id' => 'shared_with_user_id']);
    }

    public function getRecipientSpace()
    {
        return $this->hasOne(Space::class, ['id' => 'shared_with_space_id']);
    }

    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'owner_id']);
    }

    /**
     * Returns all note IDs explicitly shared with this user (directly, via team=0, or via Space membership).
     *
     * @param int[] $accessibleSpaceIds
     * @return int[]
     */
    public static function getSharedNoteIdsForUser(int $userId, array $accessibleSpaceIds): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $or = [
            'or',
            ['shared_with_user_id' => 0],
            ['shared_with_user_id' => $userId],
        ];
        if (!empty($accessibleSpaceIds)) {
            $or[] = ['in', 'shared_with_space_id', $accessibleSpaceIds];
        }

        $ids = self::find()
            ->select('note_id')
            ->where($or)
            ->andWhere(['!=', 'owner_id', $userId])
            ->distinct()
            ->column();

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Resolves the highest share permission ('edit' > 'view' > null) a user has on a given note.
     */
    public static function getSharePermissionForUser(int $noteId, int $userId, array $accessibleSpaceIds): ?string
    {
        if (!self::tableExists() || $noteId <= 0) {
            return null;
        }

        $or = [
            'or',
            ['shared_with_user_id' => 0],
            ['shared_with_user_id' => $userId],
        ];
        if (!empty($accessibleSpaceIds)) {
            $or[] = ['in', 'shared_with_space_id', $accessibleSpaceIds];
        }

        $perms = self::find()
            ->select('permission')
            ->where(['note_id' => $noteId])
            ->andWhere($or)
            ->column();

        if (empty($perms)) {
            return null;
        }
        return in_array(self::PERM_EDIT, $perms, true) ? self::PERM_EDIT : self::PERM_VIEW;
    }

    public static function canManage(NoteEntry $note, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        if ($user->isSystemAdmin() || (int)$note->owner_id === (int)$user->id) {
            return true;
        }
        if ($note->space_id !== null) {
            $sp = $note->space;
            return $sp !== null && $sp->isMember((int)$user->id);
        }
        return false;
    }

    public function toArrayPayload(?User $viewer): array
    {
        if ($this->shared_with_space_id !== null && (int)$this->shared_with_space_id > 0) {
            $targetLabel = 'Espaço: ' . ($this->recipientSpace ? $this->recipientSpace->name : ('#' . $this->shared_with_space_id));
            $targetKind = 'space';
        } elseif ($this->shared_with_user_id !== null && (int)$this->shared_with_user_id === 0) {
            $targetLabel = 'Toda a equipe';
            $targetKind = 'team';
        } else {
            $targetLabel = $this->recipientUser ? $this->recipientUser->displayName : ('Usuário #' . $this->shared_with_user_id);
            $targetKind = 'user';
        }

        $canRemove = $viewer !== null && ($viewer->isSystemAdmin() || (int)$this->owner_id === (int)$viewer->id);

        return [
            'id' => (int)$this->id,
            'note_id' => (int)$this->note_id,
            'target_kind' => $targetKind,
            'target_label' => $targetLabel,
            'permission' => (string)$this->permission,
            'permission_label' => $this->permission === self::PERM_EDIT ? 'Leitura e edição' : 'Somente leitura',
            'created_at_label' => date('d/m/Y H:i', (int)$this->created_at),
            'can_remove' => $canRemove,
        ];
    }
}
