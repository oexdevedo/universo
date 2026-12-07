<?php

namespace humhub\modules\lms\models;

use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * Shares an LMS Course with HumHub Spaces or User Groups.
 *
 * @property int $id
 * @property int $course_id
 * @property string $target_type  space|group
 * @property int $target_id
 * @property int $shared_by
 * @property int $created_at
 */
class CourseShare extends ActiveRecord
{
    public const TYPE_SPACE = 'space';
    public const TYPE_GROUP = 'group';

    public static function tableName()
    {
        return 'lms_course_share';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->getTableSchema(self::tableName(), true) !== null;
    }

    public function rules()
    {
        return [
            [['course_id', 'target_type', 'target_id', 'shared_by'], 'required'],
            [['course_id', 'target_id', 'shared_by', 'created_at'], 'integer'],
            [['target_type'], 'in', 'range' => [self::TYPE_SPACE, self::TYPE_GROUP]],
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

    public function getTargetName(): string
    {
        if ($this->target_type === self::TYPE_SPACE) {
            $sp = Space::findOne((int)$this->target_id);
            return $sp ? $sp->name : ('Espaço #' . $this->target_id);
        }
        $grp = Group::findOne((int)$this->target_id);
        return $grp ? $grp->name : ('Grupo #' . $this->target_id);
    }

    public function getTargetUrl(): ?string
    {
        if ($this->target_type === self::TYPE_SPACE) {
            $sp = Space::findOne((int)$this->target_id);
            return $sp ? $sp->getUrl() : null;
        }
        return null;
    }

    public function toArrayPayload(): array
    {
        return [
            'id' => (int)$this->id,
            'course_id' => (int)$this->course_id,
            'target_type' => $this->target_type,
            'target_type_label' => $this->target_type === self::TYPE_SPACE ? 'Espaço' : 'Grupo',
            'target_id' => (int)$this->target_id,
            'target_name' => $this->getTargetName(),
            'target_url' => $this->getTargetUrl(),
            'created_at_label' => date('d/m/Y H:i', (int)$this->created_at),
        ];
    }

    /**
     * Publishes a friendly announcement card into a Space's stream linking to the course.
     */
    public static function postAnnouncementToSpace(Course $course, Space $space): bool
    {
        try {
            $courseUrl = Url::to(['/lms/default/view', 'id' => (int)$course->id], true);
            $summary = trim((string)$course->summary);
            $lines = [
                "📚 **Novo curso compartilhado: {$course->title}**",
                "Categoria: {$course->getCategoryLabel()} · Nível: {$course->getLevelLabel()}",
            ];
            if ($summary !== '') {
                $lines[] = '';
                $lines[] = $summary;
            }
            $lines[] = '';
            $lines[] = "👉 [Acessar curso agora]({$courseUrl})";

            $post = new Post($space);
            $post->message = implode("\n", $lines);
            return (bool)$post->save();
        } catch (\Throwable $e) {
            Yii::warning('LMS Space announcement post failed: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Optionally enrolls all active users of a Group into the shared course.
     */
    public static function enrollGroupMembers(Course $course, Group $group): int
    {
        $enrolled = 0;
        try {
            $users = $group->getUsers()->andWhere(['user.status' => User::STATUS_ENABLED])->all();
            foreach ($users as $u) {
                $exists = Enrollment::findOne(['course_id' => (int)$course->id, 'user_id' => (int)$u->id]);
                if ($exists === null) {
                    $en = new Enrollment();
                    $en->course_id = (int)$course->id;
                    $en->user_id = (int)$u->id;
                    $en->status = Enrollment::STATUS_ACTIVE;
                    if ($en->save()) {
                        $enrolled++;
                    }
                }
            }
        } catch (\Throwable $e) {
            Yii::warning('LMS Group enrollment failed: ' . $e->getMessage(), __METHOD__);
        }
        return $enrolled;
    }
}
