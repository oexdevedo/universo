<?php

namespace humhub\modules\notes\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\notes\models\NoteEntry;
use humhub\modules\notes\models\NoteShare;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\Url;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Global Markdown Notepad controller (/notas).
 * Shows personal notes + notes from Spaces the user belongs to.
 */
class DefaultController extends Controller
{
    public $subLayout = '@notes/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $userId = (int)Yii::$app->user->id;
        $scope = (string)$this->request->get('scope', 'all'); // all | personal | space:<id>
        $folder = trim((string)$this->request->get('folder', ''));
        $search = trim((string)$this->request->get('q', ''));
        $activeId = (int)$this->request->get('id', 0);

        $spaces = NoteEntry::getAccessibleSpaces($userId);
        $accessibleSpaceIds = array_map(static fn (Space $s): int => (int)$s->id, $spaces);
        $sharedNoteIds = NoteShare::getSharedNoteIdsForUser($userId, $accessibleSpaceIds);

        $notes = [];
        $folders = [];
        if (NoteEntry::tableExists()) {
            $query = NoteEntry::find()->where(['is_archived' => 0]);

            if ($scope === 'personal') {
                $query->andWhere(['space_id' => null, 'owner_id' => $userId]);
            } elseif ($scope === 'shared') {
                if (empty($sharedNoteIds)) {
                    $query->andWhere('1=0');
                } else {
                    $query->andWhere(['in', 'id', $sharedNoteIds]);
                }
            } elseif (str_starts_with($scope, 'space:')) {
                $targetSpaceId = (int)substr($scope, 6);
                if (!in_array($targetSpaceId, $accessibleSpaceIds, true) && !$user->isSystemAdmin()) {
                    throw new ForbiddenHttpException('Você não tem acesso a este Espaço.');
                }
                $query->andWhere(['space_id' => $targetSpaceId]);
            } else {
                // all = personal + accessible spaces + notes explicitly shared with me
                $or = [
                    'or',
                    ['and', ['space_id' => null], ['owner_id' => $userId]],
                ];
                if (!empty($accessibleSpaceIds)) {
                    $or[] = ['in', 'space_id', $accessibleSpaceIds];
                }
                if (!empty($sharedNoteIds)) {
                    $or[] = ['in', 'id', $sharedNoteIds];
                }
                $query->andWhere($or);
            }

            $folders = (clone $query)
                ->select('folder')
                ->distinct()
                ->orderBy(['folder' => SORT_ASC])
                ->column();

            if ($folder !== '') {
                $query->andWhere(['folder' => $folder]);
            }
            if ($search !== '') {
                $query->andWhere([
                    'or',
                    ['like', 'title', $search],
                    ['like', 'content_md', $search],
                    ['like', 'tags', $search],
                    ['like', 'folder', $search],
                ]);
            }

            $notes = $query
                ->with(['owner', 'space'])
                ->orderBy(['is_pinned' => SORT_DESC, 'updated_at' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(250)
                ->all();
        }

        $activeNote = null;
        if ($activeId > 0) {
            foreach ($notes as $n) {
                if ((int)$n->id === $activeId) {
                    $activeNote = $n;
                    break;
                }
            }
        }
        if ($activeNote === null && !empty($notes)) {
            $activeNote = $notes[0];
        }

        $shareUsers = User::find()
            ->active()
            ->andWhere(['!=', 'id', $userId])
            ->orderBy(['username' => SORT_ASC])
            ->limit(200)
            ->all();

        $this->view->setPageTitle('Bloco de Notas');

        return $this->render('@notes/views/_workspace', [
            'space' => null,
            'notes' => $notes,
            'activeNote' => $activeNote,
            'spaces' => $spaces,
            'shareUsers' => $shareUsers,
            'sharedCount' => count($sharedNoteIds),
            'folders' => $folders,
            'scope' => $scope,
            'folder' => $folder,
            'search' => $search,
            'indexUrl' => Url::to(['/notes/default/index']),
            'saveUrl' => Url::to(['/notes/default/save']),
            'deleteBaseUrl' => Url::to(['/notes/default/delete', 'id' => 0]),
            'pinBaseUrl' => Url::to(['/notes/default/toggle-pin', 'id' => 0]),
            'downloadBaseUrl' => Url::to(['/notes/default/download', 'id' => 0]),
            'shareListUrl' => Url::to(['/notes/default/share-list']),
            'shareAddUrl' => Url::to(['/notes/default/share-add']),
            'shareRemoveUrl' => Url::to(['/notes/default/share-remove']),
        ]);
    }

    public function actionSave()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        if (!NoteEntry::tableExists()) {
            return ['ok' => false, 'error' => 'Tabela note_entry ainda não foi migrada.'];
        }

        $user = Yii::$app->user->identity;
        $userId = (int)Yii::$app->user->id;
        $id = (int)$this->request->post('id', 0);

        if ($id > 0) {
            $note = NoteEntry::findOne($id);
            if ($note === null) {
                return ['ok' => false, 'error' => 'Nota não encontrada.'];
            }
            if (!$note->canEdit($user)) {
                return ['ok' => false, 'error' => 'Sem permissão para editar esta nota.'];
            }
        } else {
            $note = new NoteEntry();
            $note->owner_id = $userId;
            $note->created_at = time();
        }

        $rawSpaceId = (int)$this->request->post('space_id', 0);
        if ($rawSpaceId > 0) {
            $targetSpace = Space::findOne($rawSpaceId);
            if ($targetSpace === null || (!$targetSpace->isMember($userId) && !$user->isSystemAdmin())) {
                return ['ok' => false, 'error' => 'Você não é membro do Espaço selecionado.'];
            }
            $note->space_id = $rawSpaceId;
        } else {
            $note->space_id = null;
        }

        $title = trim((string)$this->request->post('title', ''));
        $note->title = $title !== '' ? mb_substr($title, 0, 190) : 'Nota sem título';
        $folder = trim((string)$this->request->post('folder', 'Geral'));
        $note->folder = $folder !== '' ? mb_substr($folder, 0, 80) : 'Geral';
        $tags = trim((string)$this->request->post('tags', ''));
        $note->tags = $tags !== '' ? mb_substr($tags, 0, 255) : null;
        $color = (string)$this->request->post('color', 'blue');
        $note->color = in_array($color, NoteEntry::COLORS, true) ? $color : 'blue';
        $note->content_md = (string)$this->request->post('content_md', '');
        $note->updated_by = $userId;
        $note->updated_at = time();

        if (!$note->save()) {
            return ['ok' => false, 'error' => 'Não foi possível salvar a nota.'];
        }

        return [
            'ok' => true,
            'message' => 'Nota salva em Markdown!',
            'note' => $note->toJsonPayload($user),
        ];
    }

    public function actionTogglePin(int $id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $note = NoteEntry::findOne($id);
        if ($note === null || !$note->canEdit(Yii::$app->user->identity)) {
            return ['ok' => false, 'error' => 'Nota não encontrada ou sem permissão.'];
        }
        $note->is_pinned = $note->is_pinned ? 0 : 1;
        $note->updated_at = time();
        $note->save(false);

        return ['ok' => true, 'is_pinned' => (bool)$note->is_pinned];
    }

    public function actionDelete(int $id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $note = NoteEntry::findOne($id);
        if ($note === null || !$note->canDelete(Yii::$app->user->identity)) {
            return ['ok' => false, 'error' => 'Sem permissão para excluir esta nota.'];
        }
        if (NoteShare::tableExists()) {
            NoteShare::deleteAll(['note_id' => (int)$note->id]);
        }
        $note->delete();
        return ['ok' => true];
    }

    public function actionShareList()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!NoteShare::tableExists()) {
            return ['ok' => true, 'shares' => []];
        }
        $noteId = (int)$this->request->get('noteId', 0);
        $note = NoteEntry::findOne($noteId);
        $user = Yii::$app->user->identity;
        if ($note === null || !$note->canView($user)) {
            return ['ok' => false, 'error' => 'Nota não encontrada ou sem permissão.'];
        }

        $rows = NoteShare::find()
            ->where(['note_id' => $noteId])
            ->with(['recipientUser', 'recipientSpace'])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        $shares = array_map(static fn (NoteShare $s): array => $s->toArrayPayload($user), $rows);
        return ['ok' => true, 'shares' => $shares];
    }

    public function actionShareAdd()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        if (!NoteShare::tableExists()) {
            return ['ok' => false, 'error' => 'Tabela note_share ainda não foi migrada.'];
        }

        $user = Yii::$app->user->identity;
        $userId = (int)Yii::$app->user->id;
        $noteId = (int)$this->request->post('noteId', 0);
        $note = NoteEntry::findOne($noteId);
        if ($note === null || !NoteShare::canManage($note, $user)) {
            return ['ok' => false, 'error' => 'Sem permissão para compartilhar esta nota.'];
        }

        $target = trim((string)$this->request->post('target', 'team')); // team | user:<id> | space:<id>
        $permission = (string)$this->request->post('permission', NoteShare::PERM_VIEW) === NoteShare::PERM_EDIT
            ? NoteShare::PERM_EDIT
            : NoteShare::PERM_VIEW;

        $sharedUserId = null;
        $sharedSpaceId = null;
        if ($target === 'team') {
            $sharedUserId = 0;
        } elseif (str_starts_with($target, 'user:')) {
            $uid = (int)substr($target, 5);
            if ($uid <= 0 || $uid === $userId) {
                return ['ok' => false, 'error' => 'Selecione um colega válido para compartilhar.'];
            }
            $sharedUserId = $uid;
        } elseif (str_starts_with($target, 'space:')) {
            $sid = (int)substr($target, 6);
            if ($sid <= 0) {
                return ['ok' => false, 'error' => 'Selecione um Espaço válido.'];
            }
            $sharedSpaceId = $sid;
        } else {
            return ['ok' => false, 'error' => 'Destino de compartilhamento inválido.'];
        }

        $existing = NoteShare::findOne([
            'note_id' => $noteId,
            'shared_with_user_id' => $sharedUserId,
            'shared_with_space_id' => $sharedSpaceId,
        ]);
        if ($existing !== null) {
            $existing->permission = $permission;
            $existing->save(false);
            $share = $existing;
        } else {
            $share = new NoteShare();
            $share->note_id = $noteId;
            $share->owner_id = $userId;
            $share->shared_with_user_id = $sharedUserId;
            $share->shared_with_space_id = $sharedSpaceId;
            $share->permission = $permission;
            $share->created_at = time();
            if (!$share->save()) {
                return ['ok' => false, 'error' => 'Não foi possível salvar o compartilhamento.'];
            }
        }

        return [
            'ok' => true,
            'message' => 'Nota compartilhada com sucesso!',
            'share' => $share->toArrayPayload($user),
        ];
    }

    public function actionShareRemove()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $id = (int)$this->request->post('id', 0);
        $share = NoteShare::findOne($id);
        $user = Yii::$app->user->identity;
        if ($share === null) {
            return ['ok' => false, 'error' => 'Compartilhamento não encontrado.'];
        }
        $note = NoteEntry::findOne((int)$share->note_id);
        if (!$user->isSystemAdmin() && (int)$share->owner_id !== (int)$user->id && ($note === null || (int)$note->owner_id !== (int)$user->id)) {
            return ['ok' => false, 'error' => 'Sem permissão para remover este compartilhamento.'];
        }
        $share->delete();
        return ['ok' => true];
    }

    public function actionDownload(int $id)
    {
        $note = NoteEntry::findOne($id);
        if ($note === null) {
            throw new NotFoundHttpException('Nota não encontrada.');
        }
        if (!$note->canView(Yii::$app->user->identity)) {
            throw new ForbiddenHttpException('Sem permissão para baixar esta nota.');
        }

        return Yii::$app->response->sendContentAsFile(
            $note->buildMarkdownDocument(),
            $note->getSlugFilename(),
            ['mimeType' => 'text/markdown; charset=UTF-8']
        );
    }
}
