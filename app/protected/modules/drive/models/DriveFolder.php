<?php

namespace humhub\modules\drive\models;

use humhub\modules\drive\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Folder inside the Drive module (supports nesting, team visibility and per-user sharing).
 *
 * @property int $id
 * @property int|null $parent_id
 * @property int $owner_id
 * @property string $name
 * @property string $color
 * @property string $visibility private|team
 * @property int $is_starred
 * @property int $is_trashed
 * @property int|null $trashed_at
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read User $owner
 * @property-read DriveFolder|null $parent
 */
class DriveFolder extends ActiveRecord
{
    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_TEAM = 'team';

    public static function tableName()
    {
        return 'drive_folder';
    }

    public function rules()
    {
        return [
            [['name'], 'required', 'message' => 'Informe o nome da pasta.'],
            [['name'], 'trim'],
            [['name'], 'string', 'max' => 180],
            [['color'], 'string', 'max' => 16],
            [['visibility'], 'in', 'range' => [self::VISIBILITY_PRIVATE, self::VISIBILITY_TEAM]],
            [['parent_id', 'owner_id', 'is_starred', 'is_trashed', 'trashed_at', 'created_at', 'updated_at'], 'integer'],
        ];
    }

    public function beforeValidate()
    {
        $this->name = trim((string)$this->name);
        if (empty($this->color) || !preg_match('/^#[0-9a-fA-F]{6}$/', (string)$this->color)) {
            $this->color = '#3d5aff';
        }
        if (empty($this->visibility) || !in_array($this->visibility, [self::VISIBILITY_PRIVATE, self::VISIBILITY_TEAM], true)) {
            $this->visibility = self::VISIBILITY_PRIVATE;
        }
        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        if ($insert) {
            $this->owner_id = $this->owner_id ?: (int)Yii::$app->user->id;
            $this->created_at = $this->created_at ?: $now;
        }
        $this->updated_at = $now;
        return true;
    }

    public function getOwner(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'owner_id']);
    }

    public function getParent(): ActiveQuery
    {
        return $this->hasOne(static::class, ['id' => 'parent_id']);
    }

    public function getSubfolders(): ActiveQuery
    {
        return $this->hasMany(static::class, ['parent_id' => 'id']);
    }

    public function getFiles(): ActiveQuery
    {
        return $this->hasMany(DriveFile::class, ['folder_id' => 'id']);
    }

    public function getShares(): ActiveQuery
    {
        return $this->hasMany(DriveShare::class, ['item_id' => 'id'])
            ->andOnCondition(['item_type' => DriveShare::TYPE_FOLDER]);
    }

    public function isTeamVisible(): bool
    {
        return $this->visibility === self::VISIBILITY_TEAM;
    }

    public function isStarred(): bool
    {
        return (int)$this->is_starred === 1;
    }

    public function isTrashed(): bool
    {
        return (int)$this->is_trashed === 1;
    }

    /**
     * Returns root-to-current breadcrumbs (including $this at the end).
     *
     * @return self[]
     */
    public function getBreadcrumbs(): array
    {
        $chain = [];
        $seen = [];
        $cursor = $this;

        while ($cursor !== null && !isset($seen[(int)$cursor->id])) {
            $seen[(int)$cursor->id] = true;
            $chain[] = $cursor;
            $cursor = $cursor->parent_id ? static::findOne((int)$cursor->parent_id) : null;
        }

        return array_reverse($chain);
    }

    /**
     * Returns this folder's ID plus all ancestor folder IDs.
     *
     * @return int[]
     */
    public function getSelfAndAncestorIds(): array
    {
        return array_map(static fn(self $f) => (int)$f->id, $this->getBreadcrumbs());
    }

    public function isDescendantOf(int $folderId): bool
    {
        return in_array($folderId, $this->getSelfAndAncestorIds(), true);
    }

    public function canView(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        if ($user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id) {
            return true;
        }
        if ($this->isTeamVisible()) {
            return true;
        }

        $chain = $this->getBreadcrumbs();
        $ids = [];
        foreach ($chain as $folder) {
            if ($folder->isTeamVisible() || (int)$folder->owner_id === (int)$user->id) {
                return true;
            }
            $ids[] = (int)$folder->id;
        }

        return DriveShare::findBestPermissionIn((int)$user->id, DriveShare::TYPE_FOLDER, $ids) !== null;
    }

    public function canEdit(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        if ($user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id) {
            return true;
        }

        $ids = $this->getSelfAndAncestorIds();
        return DriveShare::findBestPermissionIn((int)$user->id, DriveShare::TYPE_FOLDER, $ids) === DriveShare::PERM_EDIT;
    }

    public function canManageShares(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id;
    }

    public function getActiveItemCount(): int
    {
        $subCount = (int)static::find()
            ->where(['parent_id' => (int)$this->id, 'is_trashed' => 0])
            ->count();
        $fileCount = (int)DriveFile::find()
            ->where(['folder_id' => (int)$this->id, 'is_trashed' => 0])
            ->count();

        return $subCount + $fileCount;
    }

    public function getShareCount(): int
    {
        return (int)DriveShare::find()
            ->where(['item_type' => DriveShare::TYPE_FOLDER, 'item_id' => (int)$this->id])
            ->count();
    }

    /**
     * Collects all folder IDs accessible to a user (owned, team, shared, and their descendants).
     *
     * @return int[]
     */
    public static function getAccessibleFolderIds(User $user, bool $includeTeam = true): array
    {
        if ($user->isSystemAdmin()) {
            return array_map('intval', static::find()->select('id')->where(['is_trashed' => 0])->column());
        }

        $rows = static::find()
            ->select(['id', 'parent_id', 'owner_id', 'visibility'])
            ->where(['is_trashed' => 0])
            ->asArray()
            ->all();

        $sharedIds = array_flip(DriveShare::getSharedItemIdsForUser((int)$user->id, DriveShare::TYPE_FOLDER));
        $childrenMap = [];
        $roots = [];

        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $pid = $row['parent_id'] !== null ? (int)$row['parent_id'] : 0;
            $childrenMap[$pid][] = $id;

            $isOwner = (int)$row['owner_id'] === (int)$user->id;
            $isTeam = $includeTeam && $row['visibility'] === self::VISIBILITY_TEAM;
            $isShared = isset($sharedIds[$id]);

            if ($isOwner || $isTeam || $isShared) {
                $roots[] = $id;
            }
        }

        $accessible = [];
        $queue = $roots;
        while (!empty($queue)) {
            $curr = array_shift($queue);
            if (isset($accessible[$curr])) {
                continue;
            }
            $accessible[$curr] = true;
            if (!empty($childrenMap[$curr])) {
                foreach ($childrenMap[$curr] as $childId) {
                    if (!isset($accessible[$childId])) {
                        $queue[] = $childId;
                    }
                }
            }
        }

        return array_keys($accessible);
    }

    /**
     * Moves this folder and all nested folders/files to trash.
     */
    public function trashRecursive(): void
    {
        $now = time();
        $this->is_trashed = 1;
        $this->trashed_at = $now;
        $this->save(false, ['is_trashed', 'trashed_at', 'updated_at']);

        DriveFile::updateAll(
            ['is_trashed' => 1, 'trashed_at' => $now, 'updated_at' => $now],
            ['folder_id' => (int)$this->id, 'is_trashed' => 0]
        );

        $children = static::find()->where(['parent_id' => (int)$this->id, 'is_trashed' => 0])->all();
        foreach ($children as $child) {
            $child->trashRecursive();
        }
    }

    /**
     * Restores this folder and its trashed children/files.
     */
    public function restoreRecursive(): void
    {
        if ($this->parent_id !== null) {
            $parent = static::findOne((int)$this->parent_id);
            if ($parent === null || $parent->isTrashed()) {
                $this->parent_id = null;
            }
        }

        $now = time();
        $this->is_trashed = 0;
        $this->trashed_at = null;
        $this->save(false, ['parent_id', 'is_trashed', 'trashed_at', 'updated_at']);

        DriveFile::updateAll(
            ['is_trashed' => 0, 'trashed_at' => null, 'updated_at' => $now],
            ['folder_id' => (int)$this->id, 'is_trashed' => 1]
        );

        $children = static::find()->where(['parent_id' => (int)$this->id, 'is_trashed' => 1])->all();
        foreach ($children as $child) {
            $child->restoreRecursive();
        }
    }

    /**
     * Permanently deletes this folder, all subfolders, files on disk, and shares.
     */
    public function deletePermanentRecursive(): void
    {
        $children = static::find()->where(['parent_id' => (int)$this->id])->all();
        foreach ($children as $child) {
            $child->deletePermanentRecursive();
        }

        $files = DriveFile::find()->where(['folder_id' => (int)$this->id])->all();
        foreach ($files as $file) {
            $file->deletePermanent();
        }

        DriveShare::deleteAll(['item_type' => DriveShare::TYPE_FOLDER, 'item_id' => (int)$this->id]);
        $this->delete();
    }

    public static function getFolderColors(): array
    {
        return Module::FOLDER_COLORS;
    }
}
