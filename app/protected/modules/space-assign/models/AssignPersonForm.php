<?php

namespace humhub\modules\spaceAssign\models;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\space\notifications\ChangedRolesMembership;
use humhub\modules\user\models\User;
use Yii;
use yii\base\Model;

/**
 * Adds a person to a space or updates the role of an existing member.
 */
class AssignPersonForm extends Model
{
    /**
     * UserPickerField submits its selection as an array even when limited to one user.
     * @var array|string
     */
    public $userGuids = [];

    /**
     * @var string one of Membership::getAssignableUserGroups()
     */
    public $role = Space::USERGROUP_MEMBER;

    /**
     * @var bool whether the person was already an accepted member
     */
    public $wasAlreadyMember = false;

    /**
     * @var bool whether only the role of an existing membership changed
     */
    public $roleUpdated = false;

    public function rules()
    {
        return [
            [['userGuids', 'role'], 'required'],
            [['role'], 'in', 'range' => Membership::getAssignableUserGroups()],
            [['userGuids'], 'validateUserGuids'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'userGuids' => 'Pessoa',
            'role' => 'Papel no espaço',
        ];
    }

    public function validateUserGuids($attribute): void
    {
        if ($this->getUser() === null) {
            $this->addError($attribute, 'Selecione uma pessoa válida.');
        }
    }

    public function getUser(): ?User
    {
        $guids = is_array($this->userGuids) ? array_values(array_filter($this->userGuids)) : [$this->userGuids];
        $guid = reset($guids);

        if (empty($guid)) {
            return null;
        }

        return User::findOne(['guid' => $guid]);
    }

    public function save(Space $space): bool
    {
        $user = $this->getUser();
        if ($user === null) {
            return false;
        }

        $membership = Membership::findMembership($space, $user);

        if ($membership !== null && $membership->isMember()) {
            $this->wasAlreadyMember = true;

            if ($membership->group_id === $this->role) {
                return true;
            }

            if ($space->isSpaceOwner($user->id)) {
                $this->addError('role', 'O papel do proprietário do espaço não pode ser alterado.');
                return false;
            }

            $membership->scenario = Membership::SCENARIO_EDIT_ROLE;
            $membership->group_id = $this->role;

            if (!$membership->save()) {
                $this->addErrors($membership->getErrors());
                return false;
            }

            $this->roleUpdated = true;

            ChangedRolesMembership::instance()
                ->about($membership)
                ->from(Yii::$app->user->identity)
                ->send($membership->user);

            return true;
        }

        if (!$space->addMember($user->id, 1, false, $this->role)) {
            $this->addError('userGuids', 'Não foi possível adicionar a pessoa ao espaço.');
            return false;
        }

        return true;
    }
}
