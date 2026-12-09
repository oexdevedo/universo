<?php

namespace humhub\modules\notes\models;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveRecord;

/**
 * Markdown note entry usable both personally (space_id = null) and inside Spaces.
 *
 * @property int $id
 * @property int|null $space_id
 * @property int $owner_id
 * @property int|null $updated_by
 * @property string $title
 * @property string $folder
 * @property string|null $tags
 * @property string $color
 * @property string $content_md
 * @property int $is_pinned
 * @property int $is_archived
 * @property int $created_at
 * @property int $updated_at
 */
class NoteEntry extends ActiveRecord
{
    public const COLORS = ['blue', 'lime', 'violet', 'amber', 'rose', 'slate'];

    public static function tableName()
    {
        return 'note_entry';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->getTableSchema(self::tableName(), true) !== null;
    }

    public function rules()
    {
        return [
            [['owner_id', 'title'], 'required'],
            [['space_id', 'owner_id', 'updated_by', 'is_pinned', 'is_archived', 'created_at', 'updated_at'], 'integer'],
            [['title'], 'string', 'max' => 190],
            [['folder'], 'string', 'max' => 80],
            [['tags'], 'string', 'max' => 255],
            [['color'], 'in', 'range' => self::COLORS],
            [['content_md'], 'string'],
            [['folder'], 'default', 'value' => 'Geral'],
            [['color'], 'default', 'value' => 'blue'],
            [['content_md'], 'default', 'value' => ''],
            [['is_pinned', 'is_archived'], 'default', 'value' => 0],
        ];
    }

    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'owner_id']);
    }

    public function getEditor()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    public function getSpace()
    {
        return $this->hasOne(Space::class, ['id' => 'space_id']);
    }

    /**
     * Returns all Space IDs where the given user is a member (or all spaces for admin).
     *
     * @return int[]
     */
    public static function getAccessibleSpaceIds(int $userId): array
    {
        $ids = Membership::find()
            ->select('space_id')
            ->where(['user_id' => $userId, 'status' => Membership::STATUS_MEMBER])
            ->column();
        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * @return Space[]
     */
    public static function getAccessibleSpaces(int $userId): array
    {
        $ids = self::getAccessibleSpaceIds($userId);
        if (empty($ids)) {
            return [];
        }
        return Space::find()
            ->where(['in', 'id', $ids])
            ->orderBy(['name' => SORT_ASC])
            ->all();
    }

    public function canView(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        if ($user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id) {
            return true;
        }
        if ($this->space_id !== null) {
            $space = $this->space;
            if ($space !== null && $space->isMember((int)$user->id)) {
                return true;
            }
        }
        $spaceIds = self::getAccessibleSpaceIds((int)$user->id);
        return NoteShare::getSharePermissionForUser((int)$this->id, (int)$user->id, $spaceIds) !== null;
    }

    public function canEdit(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        if ($user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id) {
            return true;
        }
        if ($this->space_id !== null) {
            $space = $this->space;
            if ($space !== null && $space->isMember((int)$user->id)) {
                return true;
            }
        }
        $spaceIds = self::getAccessibleSpaceIds((int)$user->id);
        return NoteShare::getSharePermissionForUser((int)$this->id, (int)$user->id, $spaceIds) === NoteShare::PERM_EDIT;
    }

    public function canDelete(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        if ($user->isSystemAdmin() || (int)$this->owner_id === (int)$user->id) {
            return true;
        }
        if ($this->space_id !== null) {
            $space = $this->space;
            return $space !== null && $space->isAdmin((int)$user->id);
        }
        return false;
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
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function getExcerpt(int $maxLen = 120): string
    {
        $plain = preg_replace('/[#*`>_~\-\[\]\(\)]+/', ' ', (string)$this->content_md);
        $plain = trim((string)preg_replace('/\s+/', ' ', (string)$plain));
        if ($plain === '') {
            return 'Nota vazia — clique para começar a escrever em Markdown.';
        }
        return mb_strlen($plain) > $maxLen ? (mb_substr($plain, 0, $maxLen) . '…') : $plain;
    }

    public function getSlugFilename(): string
    {
        $slug = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$this->title);
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', (string)$slug), '-'));
        if ($slug === '') {
            $slug = 'nota-' . (int)$this->id;
        }
        return $slug . '.md';
    }

    /**
     * Full exportable Markdown document with title heading and metadata frontmatter comment.
     */
    public function buildMarkdownDocument(): string
    {
        $body = ltrim((string)$this->content_md);
        $title = trim((string)$this->title);
        if ($title !== '' && !preg_match('/^#\s+/', $body)) {
            return "# {$title}\n\n" . $body . "\n";
        }
        return $body . "\n";
    }

    public function toJsonPayload(?User $viewer): array
    {
        $shareCount = NoteShare::tableExists()
            ? (int)NoteShare::find()->where(['note_id' => (int)$this->id])->count()
            : 0;
        $isSharedWithMe = $viewer !== null
            && (int)$this->owner_id !== (int)$viewer->id
            && $this->space_id === null;

        return [
            'id' => (int)$this->id,
            'space_id' => $this->space_id !== null ? (int)$this->space_id : null,
            'space_name' => $this->space ? $this->space->name : null,
            'title' => (string)$this->title,
            'folder' => (string)$this->folder,
            'tags' => (string)($this->tags ?? ''),
            'tag_list' => $this->getTagList(),
            'color' => (string)$this->color,
            'content_md' => (string)$this->content_md,
            'excerpt' => $this->getExcerpt(),
            'is_pinned' => (bool)$this->is_pinned,
            'owner_name' => $this->owner ? $this->owner->displayName : 'Usuário',
            'updated_at_label' => date('d/m/Y H:i', (int)$this->updated_at),
            'can_edit' => $this->canEdit($viewer),
            'can_share' => NoteShare::canManage($this, $viewer),
            'can_delete' => $this->canDelete($viewer),
            'share_count' => $shareCount,
            'is_shared_with_me' => $isSharedWithMe,
        ];
    }
}
