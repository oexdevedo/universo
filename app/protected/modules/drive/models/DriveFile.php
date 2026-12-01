<?php

namespace humhub\modules\drive\models;

use humhub\modules\drive\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * File stored in the Drive module with team/user sharing and Courses/Sites usage flags.
 *
 * @property int $id
 * @property int|null $folder_id
 * @property int $owner_id
 * @property string $name
 * @property string $original_name
 * @property string $stored_name
 * @property string $mime_type
 * @property string $extension
 * @property string $media_type
 * @property int $size_bytes
 * @property string|null $description
 * @property string $visibility private|team
 * @property int $use_in_courses
 * @property int $use_in_sites
 * @property string|null $usage_notes
 * @property int $is_starred
 * @property int $is_trashed
 * @property int|null $trashed_at
 * @property int $downloads
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read User $owner
 * @property-read DriveFolder|null $folder
 */
class DriveFile extends ActiveRecord
{
    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_TEAM = 'team';

    public const MEDIA_TYPES = [
        'image' => ['label' => 'Imagem', 'icon' => 'fa-file-image-o', 'tone' => 'image'],
        'video' => ['label' => 'Vídeo', 'icon' => 'fa-file-video-o', 'tone' => 'video'],
        'audio' => ['label' => 'Áudio', 'icon' => 'fa-file-audio-o', 'tone' => 'audio'],
        'pdf' => ['label' => 'PDF', 'icon' => 'fa-file-pdf-o', 'tone' => 'pdf'],
        'document' => ['label' => 'Documento', 'icon' => 'fa-file-text-o', 'tone' => 'doc'],
        'spreadsheet' => ['label' => 'Planilha', 'icon' => 'fa-file-excel-o', 'tone' => 'sheet'],
        'archive' => ['label' => 'Compactado', 'icon' => 'fa-file-archive-o', 'tone' => 'archive'],
        'other' => ['label' => 'Arquivo', 'icon' => 'fa-file-o', 'tone' => 'other'],
    ];

    public static function tableName()
    {
        return 'drive_file';
    }

    public function rules()
    {
        return [
            [['name', 'original_name', 'stored_name'], 'required'],
            [['name'], 'trim'],
            [['name'], 'string', 'max' => 220],
            [['original_name', 'stored_name'], 'string', 'max' => 255],
            [['mime_type'], 'string', 'max' => 120],
            [['extension', 'media_type', 'visibility'], 'string', 'max' => 20],
            [['description'], 'string', 'max' => 500],
            [['usage_notes'], 'string', 'max' => 300],
            [['visibility'], 'in', 'range' => [self::VISIBILITY_PRIVATE, self::VISIBILITY_TEAM]],
            [['media_type'], 'in', 'range' => array_keys(self::MEDIA_TYPES)],
            [[
                'folder_id', 'owner_id', 'size_bytes', 'use_in_courses', 'use_in_sites',
                'is_starred', 'is_trashed', 'trashed_at', 'downloads', 'created_at', 'updated_at',
            ], 'integer'],
        ];
    }

    public function beforeValidate()
    {
        $this->name = trim((string)$this->name);
        $this->description = trim((string)$this->description) !== '' ? trim((string)$this->description) : null;
        $this->usage_notes = trim((string)$this->usage_notes) !== '' ? trim((string)$this->usage_notes) : null;
        if (empty($this->visibility)) {
            $this->visibility = self::VISIBILITY_PRIVATE;
        }
        if (empty($this->media_type) || !isset(self::MEDIA_TYPES[$this->media_type])) {
            $this->media_type = Module::detectMediaType((string)$this->extension);
        }
        $this->use_in_courses = (int)!empty($this->use_in_courses);
        $this->use_in_sites = (int)!empty($this->use_in_sites);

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

    public function getFolder(): ActiveQuery
    {
        return $this->hasOne(DriveFolder::class, ['id' => 'folder_id']);
    }

    public function getShares(): ActiveQuery
    {
        return $this->hasMany(DriveShare::class, ['item_id' => 'id'])
            ->andOnCondition(['item_type' => DriveShare::TYPE_FILE]);
    }

    public function getPublicUrl(): string
    {
        return Module::getUploadUrlPrefix() . basename((string)$this->stored_name);
    }

    public function getDiskPath(): string
    {
        return Module::getUploadPath() . DIRECTORY_SEPARATOR . basename((string)$this->stored_name);
    }

    public function getDownloadUrl(): string
    {
        return Url::to(['/drive/default/download', 'id' => $this->id]);
    }

    public function getSizeLabel(): string
    {
        return Module::formatBytes((int)$this->size_bytes);
    }

    public function getMediaMeta(): array
    {
        return self::MEDIA_TYPES[$this->media_type] ?? self::MEDIA_TYPES['other'];
    }

    public function isImage(): bool
    {
        return $this->media_type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->media_type === 'video';
    }

    public function isAudio(): bool
    {
        return $this->media_type === 'audio';
    }

    public function isPdf(): bool
    {
        return $this->media_type === 'pdf';
    }

    public function isPreviewable(): bool
    {
        return in_array($this->media_type, ['image', 'video', 'audio', 'pdf'], true);
    }

    public function isTeamVisible(): bool
    {
        return $this->visibility === self::VISIBILITY_TEAM;
    }

    public function isUsedInCourses(): bool
    {
        return (int)$this->use_in_courses === 1;
    }

    public function isUsedInSites(): bool
    {
        return (int)$this->use_in_sites === 1;
    }

    public function isStarred(): bool
    {
        return (int)$this->is_starred === 1;
    }

    public function isTrashed(): bool
    {
        return (int)$this->is_trashed === 1;
    }

    public function getShareCount(): int
    {
        return (int)DriveShare::find()
            ->where(['item_type' => DriveShare::TYPE_FILE, 'item_id' => (int)$this->id])
            ->count();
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
        if (DriveShare::findUserPermission((int)$user->id, DriveShare::TYPE_FILE, (int)$this->id) !== null) {
            return true;
        }
        if ($this->folder_id !== null) {
            $folder = $this->folder;
            if ($folder !== null && $folder->canView($user)) {
                return true;
            }
        }
        return false;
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
        if (DriveShare::findUserPermission((int)$user->id, DriveShare::TYPE_FILE, (int)$this->id) === DriveShare::PERM_EDIT) {
            return true;
        }
        if ($this->folder_id !== null) {
            $folder = $this->folder;
            if ($folder !== null && $folder->canEdit($user)) {
                return true;
            }
        }
        return false;
    }

    public function canManageShares(?User $user = null): bool
    {
        $user = $user ?? (Yii::$app->user->isGuest ? null : Yii::$app->user->identity);
        if ($user === null) {
            return false;
        }
        return $user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id;
    }

    public function deletePermanent(): bool
    {
        $path = $this->getDiskPath();
        DriveShare::deleteAll(['item_type' => DriveShare::TYPE_FILE, 'item_id' => (int)$this->id]);

        $deleted = (bool)$this->delete();
        if ($deleted && is_file($path)) {
            @unlink($path);
        }
        return $deleted;
    }

    /**
     * Base query matching all non-trashed files accessible to the user.
     */
    public static function findAccessibleQuery(User $user): ActiveQuery
    {
        $query = static::find()->where(['is_trashed' => 0]);

        if ($user->isSystemAdmin()) {
            return $query;
        }

        $sharedFileIds = DriveShare::getSharedItemIdsForUser((int)$user->id, DriveShare::TYPE_FILE);
        $accessibleFolderIds = DriveFolder::getAccessibleFolderIds($user, true);

        $or = [
            'or',
            ['owner_id' => (int)$user->id],
            ['visibility' => self::VISIBILITY_TEAM],
        ];

        if (!empty($sharedFileIds)) {
            $or[] = ['id' => $sharedFileIds];
        }
        if (!empty($accessibleFolderIds)) {
            $or[] = ['folder_id' => $accessibleFolderIds];
        }

        return $query->andWhere($or);
    }

    public function toApiArray(?User $user = null): array
    {
        $meta = $this->getMediaMeta();
        $ownerName = $this->owner !== null ? $this->owner->displayName : 'Equipe';

        return [
            'id' => (int)$this->id,
            'folder_id' => $this->folder_id !== null ? (int)$this->folder_id : null,
            'folder_name' => $this->folder !== null ? $this->folder->name : 'Meu Drive',
            'name' => $this->name,
            'original_name' => $this->original_name,
            'url' => $this->getPublicUrl(),
            'download_url' => $this->getDownloadUrl(),
            'mime_type' => $this->mime_type,
            'extension' => strtoupper((string)$this->extension),
            'media_type' => $this->media_type,
            'media_label' => $meta['label'],
            'media_icon' => $meta['icon'],
            'size_bytes' => (int)$this->size_bytes,
            'size_label' => $this->getSizeLabel(),
            'description' => (string)($this->description ?? ''),
            'visibility' => $this->visibility,
            'is_team' => $this->isTeamVisible(),
            'use_in_courses' => $this->isUsedInCourses(),
            'use_in_sites' => $this->isUsedInSites(),
            'usage_notes' => (string)($this->usage_notes ?? ''),
            'is_starred' => $this->isStarred(),
            'owner_id' => (int)$this->owner_id,
            'owner_name' => $ownerName,
            'downloads' => (int)$this->downloads,
            'share_count' => $this->getShareCount(),
            'can_edit' => $user !== null ? $this->canEdit($user) : false,
            'can_share' => $user !== null ? $this->canManageShares($user) : false,
            'updated_label' => date('d/m/Y H:i', (int)$this->updated_at),
        ];
    }
}
