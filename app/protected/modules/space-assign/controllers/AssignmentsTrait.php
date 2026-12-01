<?php

namespace humhub\modules\spaceAssign\controllers;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\spaceAssign\models\AssignGroupForm;
use humhub\modules\spaceAssign\models\AssignPersonForm;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupSpace;
use humhub\modules\user\models\User;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Shared actions for the global administration page and the space settings tab.
 */
trait AssignmentsTrait
{
    abstract protected function getAssignmentSpace(): Space;

    abstract protected function assignmentRedirect();

    /**
     * The global page may remove the current user; the in-space page must not,
     * otherwise the administrator would immediately lose access to the tab.
     */
    protected function isSelfRemovalAllowed(): bool
    {
        return true;
    }

    public function actionAssignPerson()
    {
        $this->forcePostRequest();
        $space = $this->getAssignmentSpace();
        $model = new AssignPersonForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $user = $model->getUser();

            if ($user !== null && $user->id === Yii::$app->user->id && !$this->isSelfRemovalAllowed()) {
                $membership = Membership::findMembership($space, $user);
                if ($membership !== null && $membership->isMember() && $membership->group_id !== $model->role) {
                    $this->view->error('Você não pode alterar o seu próprio papel por esta página.');
                    return $this->assignmentRedirect();
                }
            }

            if (!$model->save($space)) {
                $this->view->error($this->getFirstError($model, 'Não foi possível associar a pessoa ao espaço.'));
                return $this->assignmentRedirect();
            }

            $name = $user !== null ? $user->displayName : 'A pessoa';

            if ($model->roleUpdated) {
                $this->view->success($name . ' agora tem o papel de ' . $this->getRoleLabel($model->role) . ' neste espaço.');
            } elseif ($model->wasAlreadyMember) {
                $this->view->info($name . ' já faz parte deste espaço com esse papel.');
            } else {
                $this->view->success($name . ' foi adicionado(a) ao espaço como ' . $this->getRoleLabel($model->role) . '.');
            }
        } else {
            $this->view->error($this->getFirstError($model, 'Não foi possível associar a pessoa ao espaço.'));
        }

        return $this->assignmentRedirect();
    }

    public function actionRemovePerson()
    {
        $this->forcePostRequest();
        $space = $this->getAssignmentSpace();
        $user = User::findOne(['id' => (int)Yii::$app->request->post('userId')]);

        if ($user === null) {
            $this->view->error('Pessoa não encontrada.');
            return $this->assignmentRedirect();
        }

        if ($user->id === Yii::$app->user->id && !$this->isSelfRemovalAllowed()) {
            $this->view->error('Você não pode remover a si mesmo(a) por esta página.');
            return $this->assignmentRedirect();
        }

        if ($space->isSpaceOwner($user->id)) {
            $this->view->error('O proprietário do espaço não pode ser removido.');
            return $this->assignmentRedirect();
        }

        if ($space->removeMember($user->id)) {
            $this->view->success($user->displayName . ' foi removido(a) deste espaço.');
        } else {
            $this->view->error('Não foi possível remover ' . $user->displayName . ' deste espaço.');
        }

        return $this->assignmentRedirect();
    }

    public function actionAssignGroup()
    {
        $this->forcePostRequest();
        $space = $this->getAssignmentSpace();
        $model = new AssignGroupForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->save($space)) {
            $group = $model->getGroup();
            $name = $group !== null ? $group->name : 'O grupo';
            $message = $model->alreadyAssociated
                ? $name . ' já estava associado a este espaço.'
                : $name . ' foi associado como grupo padrão deste espaço.';

            if ($model->processedMembers > 0) {
                $message .= ' ' . $model->processedMembers . ' pessoa(s) do grupo foram adicionadas.';
            }

            if ($model->alreadyAssociated && $model->processedMembers === 0) {
                $this->view->info($message);
            } else {
                $this->view->success($message);
            }
        } else {
            $this->view->error($this->getFirstError($model, 'Não foi possível associar o grupo ao espaço.'));
        }

        return $this->assignmentRedirect();
    }

    public function actionRemoveGroup()
    {
        $this->forcePostRequest();
        $space = $this->getAssignmentSpace();
        $group = Group::findOne(['id' => (int)Yii::$app->request->post('groupId')]);

        if ($group === null) {
            $this->view->error('Grupo não encontrado.');
            return $this->assignmentRedirect();
        }

        $deleted = GroupSpace::deleteAll([
            'space_id' => $space->id,
            'group_id' => $group->id,
        ]);

        if ($deleted) {
            $this->view->success($group->name . ' não é mais um grupo padrão deste espaço. As pessoas que já entraram permanecem.');
        } else {
            $this->view->info($group->name . ' já não estava associado a este espaço.');
        }

        return $this->assignmentRedirect();
    }

    /**
     * @param array<string, mixed> $urls action URLs of the calling controller
     * @return array<string, mixed>
     */
    protected function prepareAssignments(Space $space, array $urls): array
    {
        $membersProvider = new ActiveDataProvider([
            'query' => Membership::find()
                ->where(['space_id' => $space->id, 'status' => Membership::STATUS_MEMBER])
                ->with('user'),
            'pagination' => [
                'pageSize' => 20,
                'pageParam' => 'memberPage',
            ],
            'sort' => [
                'defaultOrder' => ['group_id' => SORT_ASC, 'id' => SORT_ASC],
                'attributes' => ['id', 'group_id'],
            ],
        ]);

        $groupSpaces = GroupSpace::find()
            ->where(['space_id' => $space->id])
            ->with('group')
            ->all();

        usort($groupSpaces, static function (GroupSpace $a, GroupSpace $b): int {
            return strcasecmp((string)($a->group->name ?? ''), (string)($b->group->name ?? ''));
        });

        $associatedGroupIds = array_map(static fn(GroupSpace $groupSpace): int => (int)$groupSpace->group_id, $groupSpaces);

        $availableGroupsQuery = Group::find()->orderBy(['name' => SORT_ASC]);
        if (!empty($associatedGroupIds)) {
            $availableGroupsQuery->andWhere(['not in', 'id', $associatedGroupIds]);
        }

        $groupOptions = [];
        foreach ($availableGroupsQuery->all() as $group) {
            $groupOptions[$group->id] = $this->getGroupLabel($group);
        }

        return [
            'space' => $space,
            'membersProvider' => $membersProvider,
            'groupSpaces' => $groupSpaces,
            'groupOptions' => $groupOptions,
            'personForm' => new AssignPersonForm(),
            'groupForm' => new AssignGroupForm(),
            'roleOptions' => [
                Space::USERGROUP_MEMBER => 'Membro',
                Space::USERGROUP_MODERATOR => 'Moderador',
                Space::USERGROUP_ADMIN => 'Administrador',
            ],
            'roleLabels' => [
                Space::USERGROUP_OWNER => 'Proprietário',
                Space::USERGROUP_ADMIN => 'Administrador',
                Space::USERGROUP_MODERATOR => 'Moderador',
                Space::USERGROUP_MEMBER => 'Membro',
            ],
            'urls' => $urls,
            'allowSelfRemoval' => $this->isSelfRemovalAllowed(),
        ];
    }

    protected function getGroupLabel(Group $group): string
    {
        $label = $group->name;

        if (!empty($group->parent_group_id)) {
            $parent = Group::findOne(['id' => $group->parent_group_id]);
            if ($parent !== null) {
                $label = $parent->name . ' → ' . $label;
            }
        }

        if ($group->is_default_group) {
            $label .= ' (padrão)';
        }

        return $label;
    }

    protected function getRoleLabel(string $role): string
    {
        $labels = [
            Space::USERGROUP_OWNER => 'Proprietário',
            Space::USERGROUP_ADMIN => 'Administrador',
            Space::USERGROUP_MODERATOR => 'Moderador',
            Space::USERGROUP_MEMBER => 'Membro',
        ];

        return $labels[$role] ?? $role;
    }

    protected function getFirstError(Model $model, string $fallback): string
    {
        $errors = $model->getFirstErrors();

        return $errors ? (string)reset($errors) : $fallback;
    }
}
