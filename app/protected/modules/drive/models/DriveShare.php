<?php

namespace humhub\modules\drive\models;

use humhub\modules\user\models\User;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Share record granting a specific user access to a Drive file or folder.
 *
 * @property int $id
 * @property string $item_type file|folder
 * @property int $item_id
 * @property int $user_id
 * @property string $permission view|edit
 * @property int $shared_by
 * @property int $created_at
 *
 * @property-read User $user
 * @property-read User $sharedByUser
 */
class DriveShare extends ActiveRecord
{
    public const TYPE_FILE = 'file';
    public const TYPE_FOLDER = 'folder';

    public const PERM_VIEW = 'view';
    public const PERM_EDIT = 'edit';

    public const PERMISSIONS = [
        self::PERM_VIEW => 'Pode visualizar e baixar',
        self::PERM_EDIT => 'Pode editar e organizar',
    ];

    public static function tableName()
    {
        return 'drive_share';
    }

    public function rules()
    {
        return [
            [['item_type', 'item_id', 'user_id', 'shared_by'], 'required'],
            [['item_type'], 'in', 'range' => [self::TYPE_FILE, self::TYPE_FOLDER]],
            [['permission'], 'in', 'range' => [self::PERM_VIEW, self::PERM_EDIT]],
            [['item_id', 'user_id', 'shared_by', 'created_at'], 'integer'],
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if ($insert) {
            $this->created_at = $this->created_at ?: time();
        }
        if (empty($this->permission)) {
            $this->permission = self::PERM_VIEW;
        }
        return true;
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getSharedByUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'shared_by']);
    }

    /**
     * @return self[]
     */
    public static function getSharesFor(string $itemType, int $itemId): array
    {
        return static::find()
            ->where(['item_type' => $itemType, 'item_id' => $itemId])
            ->with(['user', 'user.profile'])
            ->orderBy(['created_at' => SORT_ASC])
            ->all();
    }

    /**
     * @return int[]
     */
    public static function getSharedItemIdsForUser(int $userId, string $itemType): array
    {
        $ids = static::find()
            ->select('item_id')
            ->where(['user_id' => $userId, 'item_type' => $itemType])
            ->column();

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public static function findUserPermission(int $userId, string $itemType, int $itemId): ?string
    {
        $perm = static::find()
            ->select('permission')
            ->where([
                'user_id' => $userId,
                'item_type' => $itemType,
                'item_id' => $itemId,
            ])
            ->scalar();

        return is_string($perm) ? $perm : null;
    }

    /**
     * @param int[] $itemIds
     */
    public static function findBestPermissionIn(int $userId, string $itemType, array $itemIds): ?string
    {
        if (empty($itemIds)) {
            return null;
        }

        $perms = static::find()
            ->select('permission')
            ->where([
                'user_id' => $userId,
                'item_type' => $itemType,
                'item_id' => array_values(array_unique(array_map('intval', $itemIds))),
            ])
            ->column();

        if (in_array(self::PERM_EDIT, $perms, true)) {
            return self::PERM_EDIT;
        }
        if (in_array(self::PERM_VIEW, $perms, true)) {
            return self::PERM_VIEW;
        }

        return null;
    }
}
