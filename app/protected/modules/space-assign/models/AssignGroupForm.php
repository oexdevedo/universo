<?php

namespace humhub\modules\spaceAssign\models;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupSpace;
use yii\base\Model;

/**
 * Associates a user group with a space as a default group.
 */
class AssignGroupForm extends Model
{
    /**
     * @var int|null
     */
    public $groupId;

    /**
     * @var bool add the people that already belong to the group right away
     */
    public $addCurrentMembers = false;

    /**
     * @var bool whether the group was already associated with the space
     */
    public $alreadyAssociated = false;

    /**
     * @var int number of people effectively added by this request
     */
    public $processedMembers = 0;

    public function rules()
    {
        return [
            [['groupId'], 'required'],
            [['groupId'], 'integer'],
            [['groupId'], 'exist', 'skipOnError' => true, 'targetClass' => Group::class, 'targetAttribute' => ['groupId' => 'id']],
            [['addCurrentMembers'], 'boolean'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'groupId' => 'Grupo',
            'addCurrentMembers' => 'Adicionar também as pessoas que já fazem parte do grupo',
        ];
    }

    public function getGroup(): ?Group
    {
        return Group::findOne(['id' => $this->groupId]);
    }

    public function save(Space $space): bool
    {
        $group = $this->getGroup();
        if ($group === null) {
            return false;
        }

        $groupSpace = GroupSpace::findOne(['space_id' => $space->id, 'group_id' => $group->id]);

        if ($groupSpace === null) {
            $groupSpace = new GroupSpace([
                'space_id' => $space->id,
                'group_id' => $group->id,
            ]);

            if (!$groupSpace->save()) {
                $this->addErrors($groupSpace->getErrors());
                return false;
            }
        } else {
            $this->alreadyAssociated = true;
        }

        if ($this->addCurrentMembers) {
            foreach ($group->getAllGroupUsers()->each() as $groupUser) {
                $membership = Membership::findMembership($space, $groupUser->user_id);

                if ($membership !== null && $membership->isMember()) {
                    continue;
                }

                if ($space->addMember($groupUser->user_id, 1, true)) {
                    $this->processedMembers++;
                }
            }
        }

        return true;
    }
}
