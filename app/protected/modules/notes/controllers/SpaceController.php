<?php

namespace humhub\modules\notes\controllers;

use humhub\modules\content\components\ContentContainerController;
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
 * Space-scoped Markdown Notepad controller.
 * Accessible from the "Notas" tab inside any Space.
 */
class SpaceController extends ContentContainerController
{
    public $validContentContainerClasses = [Space::class];

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $user = Yii::$app->user->identity;
        if ($user === null) {
            throw new ForbiddenHttpException('Faça login para acessar as notas do Espaço.');
        }
        /** @var Space $space */
        $space = $this->contentContainer;
        if (!$space->isMember((int)$user->id) && !$user->isSystemAdmin()) {
            throw new ForbiddenHttpException('Apenas membros deste Espaço podem acessar suas notas.');
        }
        return true;
    }

    public function actionIndex()
    {
        /** @var Space $space */
        $space = $this->contentContainer;
        $folder = trim((string)$this->request->get('folder', ''));
        $search = trim((string)$this->request->get('q', ''));
        $activeId = (int)$this->request->get('id', 0);

        $notes = [];
        $folders = [];
        if (NoteEntry::tableExists()) {
            $query = NoteEntry::find()->where([
                'space_id' => (int)$space->id,
                'is_archived' => 0,
            ]);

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

        $userId = (int)Yii::$app->user->id;
        $shareUsers = User::find()
            ->active()
            ->andWhere(['!=', 'id', $userId])
            ->orderBy(['username' => SORT_ASC])
            ->limit(200)
            ->all();

        $this->view->setPageTitle('Notas · ' . $space->name);

        return $this->render('@notes/views/_workspace', [
            'space' => $space,
            'notes' => $notes,
            'activeNote' => $activeNote,
            'spaces' => NoteEntry::getAccessibleSpaces($userId),
            'shareUsers' => $shareUsers,
            'sharedCount' => 0,
            'folders' => $folders,
            'scope' => 'space:' . (int)$space->id,
            'folder' => $folder,
            'search' => $search,
            'indexUrl' => $space->createUrl('/notes/space/index'),
            'saveUrl' => $space->createUrl('/notes/space/save'),
            'deleteBaseUrl' => $space->createUrl('/notes/space/delete', ['id' => 0]),
            'pinBaseUrl' => $space->createUrl('/notes/space/toggle-pin', ['id' => 0]),
            'downloadBaseUrl' => $space->createUrl('/notes/space/download', ['id' => 0]),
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

        /** @var Space $space */
        $space = $this->contentContainer;
        $user = Yii::$app->user->identity;
        $userId = (int)Yii::$app->user->id;
        $id = (int)$this->request->post('id', 0);

        if ($id > 0) {
            $note = NoteEntry::findOne(['id' => $id, 'space_id' => (int)$space->id]);
            if ($note === null) {
                return ['ok' => false, 'error' => 'Nota não encontrada neste Espaço.'];
            }
        } else {
            $note = new NoteEntry();
            $note->space_id = (int)$space->id;
            $note->owner_id = $userId;
            $note->created_at = time();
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
            'message' => 'Nota salva no Espaço em Markdown!',
            'note' => $note->toJsonPayload($user),
        ];
    }

    public function actionTogglePin(int $id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        /** @var Space $space */
        $space = $this->contentContainer;
        $note = NoteEntry::findOne(['id' => $id, 'space_id' => (int)$space->id]);
        if ($note === null) {
            return ['ok' => false, 'error' => 'Nota não encontrada.'];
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
        /** @var Space $space */
        $space = $this->contentContainer;
        $note = NoteEntry::findOne(['id' => $id, 'space_id' => (int)$space->id]);
        if ($note === null || !$note->canDelete(Yii::$app->user->identity)) {
            return ['ok' => false, 'error' => 'Sem permissão para excluir esta nota.'];
        }
        if (NoteShare::tableExists()) {
            NoteShare::deleteAll(['note_id' => (int)$note->id]);
        }
        $note->delete();
        return ['ok' => true];
    }

    public function actionDownload(int $id)
    {
        /** @var Space $space */
        $space = $this->contentContainer;
        $note = NoteEntry::findOne(['id' => $id, 'space_id' => (int)$space->id]);
        if ($note === null) {
            throw new NotFoundHttpException('Nota não encontrada.');
        }

        return Yii::$app->response->sendContentAsFile(
            $note->buildMarkdownDocument(),
            $note->getSlugFilename(),
            ['mimeType' => 'text/markdown; charset=UTF-8']
        );
    }
}
