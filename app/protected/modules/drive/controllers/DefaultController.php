<?php

namespace humhub\modules\drive\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\drive\Module;
use humhub\modules\drive\models\DriveFile;
use humhub\modules\drive\models\DriveFolder;
use humhub\modules\drive\models\DriveShare;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $subLayout = '@drive/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex(
        $view = 'my',
        $folder = null,
        $type = 'all',
        $q = '',
        $sort = 'recent',
        $layout = 'grid'
    ) {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $allowedViews = ['my', 'shared', 'courses', 'sites', 'starred', 'recent', 'trash'];
        $view = in_array((string)$view, $allowedViews, true) ? (string)$view : 'my';
        $allowedTypes = ['all', 'image', 'video', 'document', 'audio', 'other'];
        $type = in_array((string)$type, $allowedTypes, true) ? (string)$type : 'all';
        $allowedSorts = ['recent', 'name', 'size'];
        $sort = in_array((string)$sort, $allowedSorts, true) ? (string)$sort : 'recent';
        $layout = $layout === 'list' ? 'list' : 'grid';
        $q = trim((string)$q);

        $currentFolder = null;
        $breadcrumbs = [];
        $folderId = $folder !== null && $folder !== '' ? (int)$folder : null;

        if ($folderId !== null && $folderId > 0) {
            $currentFolder = DriveFolder::findOne(['id' => $folderId, 'is_trashed' => 0]);
            if ($currentFolder === null || !$currentFolder->canView($user)) {
                throw new NotFoundHttpException('Pasta não encontrada ou sem permissão de acesso.');
            }
            $breadcrumbs = $currentFolder->getBreadcrumbs();
            if ($view !== 'my' && $view !== 'shared') {
                $view = 'my';
            }
        }

        $folders = [];
        $filesQuery = DriveFile::findAccessibleQuery($user)->with(['owner', 'owner.profile', 'folder']);

        if ($view === 'trash') {
            $trashFolderQuery = DriveFolder::find()->where(['is_trashed' => 1])->with(['owner', 'owner.profile']);
            $trashFileQuery = DriveFile::find()->where(['is_trashed' => 1])->with(['owner', 'owner.profile', 'folder']);
            if (!$user->isSystemAdmin()) {
                $trashFolderQuery->andWhere(['owner_id' => (int)$user->id]);
                $trashFileQuery->andWhere(['owner_id' => (int)$user->id]);
            }
            if ($q !== '') {
                $trashFolderQuery->andWhere(['like', 'name', $q]);
                $trashFileQuery->andWhere(['or', ['like', 'name', $q], ['like', 'original_name', $q]]);
            }
            $folders = $trashFolderQuery->orderBy(['trashed_at' => SORT_DESC, 'id' => SORT_DESC])->all();
            $filesQuery = $trashFileQuery;
        } elseif ($currentFolder !== null) {
            $folderQuery = DriveFolder::find()
                ->where(['parent_id' => (int)$currentFolder->id, 'is_trashed' => 0])
                ->with(['owner', 'owner.profile']);
            if ($q !== '') {
                $folderQuery->andWhere(['like', 'name', $q]);
            }
            $folders = $folderQuery->orderBy(['name' => SORT_ASC])->all();
            $folders = array_values(array_filter($folders, static fn(DriveFolder $f) => $f->canView($user)));

            $filesQuery = DriveFile::find()
                ->where(['folder_id' => (int)$currentFolder->id, 'is_trashed' => 0])
                ->with(['owner', 'owner.profile', 'folder']);
        } elseif ($view === 'shared') {
            $sharedFolderIds = DriveShare::getSharedItemIdsForUser((int)$user->id, DriveShare::TYPE_FOLDER);
            $sharedFileIds = DriveShare::getSharedItemIdsForUser((int)$user->id, DriveShare::TYPE_FILE);

            $folderCond = ['or', ['visibility' => DriveFolder::VISIBILITY_TEAM]];
            if (!empty($sharedFolderIds)) {
                $folderCond[] = ['id' => $sharedFolderIds];
            }
            $fq = DriveFolder::find()
                ->where(['is_trashed' => 0, 'parent_id' => null])
                ->andWhere($folderCond)
                ->with(['owner', 'owner.profile']);
            if ($q !== '') {
                $fq->andWhere(['like', 'name', $q]);
            }
            $folders = $fq->orderBy(['updated_at' => SORT_DESC])->all();

            $fileCond = ['or', ['visibility' => DriveFile::VISIBILITY_TEAM]];
            if (!empty($sharedFileIds)) {
                $fileCond[] = ['id' => $sharedFileIds];
            }
            $filesQuery->andWhere($fileCond);
        } elseif ($view === 'courses') {
            $filesQuery->andWhere(['use_in_courses' => 1]);
        } elseif ($view === 'sites') {
            $filesQuery->andWhere(['use_in_sites' => 1]);
        } elseif ($view === 'starred') {
            $accessibleFolderIds = DriveFolder::getAccessibleFolderIds($user, true);
            if (!empty($accessibleFolderIds)) {
                $fq = DriveFolder::find()
                    ->where(['id' => $accessibleFolderIds, 'is_trashed' => 0, 'is_starred' => 1])
                    ->with(['owner', 'owner.profile']);
                if ($q !== '') {
                    $fq->andWhere(['like', 'name', $q]);
                }
                $folders = $fq->orderBy(['name' => SORT_ASC])->all();
            }
            $filesQuery->andWhere(['is_starred' => 1]);
        } elseif ($view === 'recent') {
            $filesQuery->limit(60);
        } else {
            // Meu Drive root: own root folders + team root folders + own/team root files (or global search)
            if ($q !== '') {
                $accessibleFolderIds = DriveFolder::getAccessibleFolderIds($user, true);
                if (!empty($accessibleFolderIds)) {
                    $folders = DriveFolder::find()
                        ->where(['id' => $accessibleFolderIds, 'is_trashed' => 0])
                        ->andWhere(['like', 'name', $q])
                        ->with(['owner', 'owner.profile'])
                        ->orderBy(['name' => SORT_ASC])
                        ->all();
                }
            } else {
                $fq = DriveFolder::find()
                    ->where(['parent_id' => null, 'is_trashed' => 0])
                    ->with(['owner', 'owner.profile']);
                if (!$user->isSystemAdmin()) {
                    $sharedFolderIds = DriveShare::getSharedItemIdsForUser((int)$user->id, DriveShare::TYPE_FOLDER);
                    $cond = [
                        'or',
                        ['owner_id' => (int)$user->id],
                        ['visibility' => DriveFolder::VISIBILITY_TEAM],
                    ];
                    if (!empty($sharedFolderIds)) {
                        $cond[] = ['id' => $sharedFolderIds];
                    }
                    $fq->andWhere($cond);
                }
                $folders = $fq->orderBy(['is_starred' => SORT_DESC, 'name' => SORT_ASC])->all();
                $filesQuery->andWhere(['folder_id' => null]);
            }
        }

        if ($type !== 'all') {
            $filesQuery = $this->applyTypeFilter($filesQuery, $type);
        }

        if ($q !== '' && $view !== 'trash') {
            $filesQuery->andWhere([
                'or',
                ['like', 'name', $q],
                ['like', 'original_name', $q],
                ['like', 'description', $q],
                ['like', 'usage_notes', $q],
            ]);
        }

        if ($sort === 'name') {
            $filesQuery->orderBy(['name' => SORT_ASC, 'id' => SORT_DESC]);
        } elseif ($sort === 'size') {
            $filesQuery->orderBy(['size_bytes' => SORT_DESC, 'id' => SORT_DESC]);
        } else {
            $filesQuery->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
        }

        $files = $filesQuery->all();

        // Sidebar counts & storage stats
        $accessibleStatsRows = DriveFile::findAccessibleQuery($user)
            ->select(['media_type', 'size_bytes', 'use_in_courses', 'use_in_sites', 'is_starred', 'visibility', 'owner_id'])
            ->asArray()
            ->all();

        $totalBytes = 0;
        $videoBytes = 0;
        $imageBytes = 0;
        $otherBytes = 0;
        $coursesCount = 0;
        $sitesCount = 0;
        $starredCount = 0;

        foreach ($accessibleStatsRows as $row) {
            $sz = (int)$row['size_bytes'];
            $totalBytes += $sz;
            if ($row['media_type'] === 'video') {
                $videoBytes += $sz;
            } elseif ($row['media_type'] === 'image') {
                $imageBytes += $sz;
            } else {
                $otherBytes += $sz;
            }
            if ((int)$row['use_in_courses'] === 1) {
                $coursesCount++;
            }
            if ((int)$row['use_in_sites'] === 1) {
                $sitesCount++;
            }
            if ((int)$row['is_starred'] === 1) {
                $starredCount++;
            }
        }

        $trashCount = (int)DriveFile::find()
            ->where(['is_trashed' => 1])
            ->andFilterWhere($user->isSystemAdmin() ? [] : ['owner_id' => (int)$user->id])
            ->count()
            + (int)DriveFolder::find()
                ->where(['is_trashed' => 1])
                ->andFilterWhere($user->isSystemAdmin() ? [] : ['owner_id' => (int)$user->id])
                ->count();

        $sharedFileIdsAll = DriveShare::getSharedItemIdsForUser((int)$user->id, DriveShare::TYPE_FILE);
        $sharedCount = (int)DriveFile::findAccessibleQuery($user)
            ->andWhere(
                empty($sharedFileIdsAll)
                    ? ['visibility' => DriveFile::VISIBILITY_TEAM]
                    : ['or', ['visibility' => DriveFile::VISIBILITY_TEAM], ['id' => $sharedFileIdsAll]]
            )
            ->count();

        // All editable folders for Move modal
        $moveFolderIds = DriveFolder::getAccessibleFolderIds($user, true);
        $allFolders = !empty($moveFolderIds)
            ? DriveFolder::find()->where(['id' => $moveFolderIds, 'is_trashed' => 0])->orderBy(['name' => SORT_ASC])->all()
            : [];
        $editableFolders = array_values(array_filter($allFolders, static fn(DriveFolder $f) => $f->canEdit($user)));

        // Team users for Share modal
        $teamUsers = User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->with('profile')
            ->orderBy(['username' => SORT_ASC])
            ->all();

        $this->view->setPageTitle($currentFolder !== null ? $currentFolder->name . ' — Arquivos' : 'Arquivos');

        return $this->render('index', [
            'user' => $user,
            'view' => $view,
            'type' => $type,
            'q' => $q,
            'sort' => $sort,
            'layout' => $layout,
            'currentFolder' => $currentFolder,
            'breadcrumbs' => $breadcrumbs,
            'folders' => $folders,
            'files' => $files,
            'editableFolders' => $editableFolders,
            'teamUsers' => $teamUsers,
            'counts' => [
                'totalFiles' => count($accessibleStatsRows),
                'courses' => $coursesCount,
                'sites' => $sitesCount,
                'shared' => $sharedCount,
                'starred' => $starredCount,
                'trash' => $trashCount,
            ],
            'storage' => [
                'totalBytes' => $totalBytes,
                'totalLabel' => Module::formatBytes($totalBytes),
                'videoBytes' => $videoBytes,
                'videoLabel' => Module::formatBytes($videoBytes),
                'imageBytes' => $imageBytes,
                'imageLabel' => Module::formatBytes($imageBytes),
                'otherBytes' => $otherBytes,
                'otherLabel' => Module::formatBytes($otherBytes),
            ],
        ]);
    }

    public function actionFolderCreate()
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $req = Yii::$app->request;

        $parentId = $req->post('parent_id');
        $parentId = ($parentId !== null && $parentId !== '' && (int)$parentId > 0) ? (int)$parentId : null;

        $parentFolder = null;
        if ($parentId !== null) {
            $parentFolder = DriveFolder::findOne(['id' => $parentId, 'is_trashed' => 0]);
            if ($parentFolder === null || !$parentFolder->canEdit($user)) {
                return $this->respondError('Você não tem permissão para criar subpastas aqui.', 403);
            }
        }

        $folder = new DriveFolder();
        $folder->parent_id = $parentId;
        $folder->owner_id = (int)$user->id;
        $folder->name = trim((string)$req->post('name', ''));
        $folder->color = (string)$req->post('color', '#3d5aff');
        $visibility = (string)$req->post('visibility', $parentFolder !== null && $parentFolder->isTeamVisible() ? DriveFolder::VISIBILITY_TEAM : DriveFolder::VISIBILITY_PRIVATE);
        $folder->visibility = $visibility;

        if (!$folder->save()) {
            $err = implode(' ', $folder->getFirstErrors()) ?: 'Não foi possível criar a pasta.';
            return $this->respondError($err);
        }

        if ($req->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'folder_id' => (int)$folder->id, 'name' => $folder->name];
        }

        return $this->redirect(['index', 'folder' => $parentId]);
    }

    public function actionFolderRename($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $folder = $this->findFolder((int)$id);

        if (!$folder->canEdit($user)) {
            return $this->respondError('Sem permissão para editar esta pasta.', 403);
        }

        $req = Yii::$app->request;
        $name = trim((string)$req->post('name', $folder->name));
        if ($name !== '') {
            $folder->name = $name;
        }
        $color = trim((string)$req->post('color', ''));
        if ($color !== '') {
            $folder->color = $color;
        }
        if ($folder->canManageShares($user) && $req->post('visibility') !== null) {
            $folder->visibility = (string)$req->post('visibility');
        }

        if (!$folder->save()) {
            return $this->respondError(implode(' ', $folder->getFirstErrors()) ?: 'Erro ao atualizar pasta.');
        }

        if ($req->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'name' => $folder->name, 'color' => $folder->color];
        }

        return $this->redirect($req->referrer ?: ['index', 'folder' => $folder->parent_id]);
    }

    public function actionFolderStar($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $folder = $this->findFolder((int)$id);

        if (!$folder->canView($user)) {
            return $this->respondError('Sem permissão.', 403);
        }

        $folder->is_starred = $folder->isStarred() ? 0 : 1;
        $folder->save(false, ['is_starred', 'updated_at']);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'is_starred' => $folder->isStarred()];
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    public function actionFolderTrash($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $folder = $this->findFolder((int)$id);

        if (!$folder->canEdit($user)) {
            return $this->respondError('Sem permissão para excluir esta pasta.', 403);
        }

        $parentId = $folder->parent_id;
        $folder->trashRecursive();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }

        return $this->redirect(['index', 'folder' => $parentId]);
    }

    public function actionFolderRestore($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $folder = $this->findFolder((int)$id);

        if (!$folder->canEdit($user)) {
            return $this->respondError('Sem permissão para restaurar esta pasta.', 403);
        }

        $folder->restoreRecursive();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }

        return $this->redirect(['index', 'view' => 'trash']);
    }

    public function actionFolderDelete($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $folder = $this->findFolder((int)$id);

        if (!$folder->canManageShares($user)) {
            return $this->respondError('Apenas o proprietário ou administrador pode excluir permanentemente.', 403);
        }

        $folder->deletePermanentRecursive();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }

        return $this->redirect(['index', 'view' => 'trash']);
    }

    public function actionUpload()
    {
        $this->requirePost();
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $req = Yii::$app->request;

        $folderId = $req->post('folder_id');
        $folderId = ($folderId !== null && $folderId !== '' && (int)$folderId > 0) ? (int)$folderId : null;
        $folder = null;

        if ($folderId !== null) {
            $folder = DriveFolder::findOne(['id' => $folderId, 'is_trashed' => 0]);
            if ($folder === null || !$folder->canEdit($user)) {
                return ['ok' => false, 'error' => 'Você não tem permissão para enviar arquivos nesta pasta.'];
            }
        }

        $uploaded = UploadedFile::getInstanceByName('file');
        if ($uploaded === null) {
            $rawError = (int)($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($rawError === UPLOAD_ERR_INI_SIZE || $rawError === UPLOAD_ERR_FORM_SIZE) {
                return ['ok' => false, 'error' => 'O arquivo excede o limite de 250 MB do servidor.'];
            }
            return ['ok' => false, 'error' => 'Nenhum arquivo recebido.'];
        }

        if ($uploaded->hasError) {
            return ['ok' => false, 'error' => 'Falha ao receber o arquivo (código ' . (int)$uploaded->error . ').'];
        }

        $ext = strtolower((string)$uploaded->extension);
        if (!in_array($ext, Module::getAllowedExtensions(), true)) {
            return [
                'ok' => false,
                'error' => 'Formato ".' . $ext . '" não permitido. Use imagens, vídeos, áudio, PDF, documentos, planilhas ou ZIP.',
            ];
        }

        if ($uploaded->size <= 0 || $uploaded->size > Module::MAX_FILE_BYTES) {
            return ['ok' => false, 'error' => 'O arquivo deve ter entre 1 byte e 250 MB.'];
        }

        $mime = $this->detectMimeType($uploaded->tempName, (string)$uploaded->type);
        if ($this->isForbiddenMime($mime)) {
            return ['ok' => false, 'error' => 'Tipo de arquivo bloqueado por segurança.'];
        }

        $mediaType = Module::detectMediaType($ext);
        if ($mediaType === 'image' && $ext !== 'avif' && @getimagesize($uploaded->tempName) === false) {
            return ['ok' => false, 'error' => 'O arquivo enviado não é uma imagem válida.'];
        }

        $targetDir = Module::getUploadPath();
        FileHelper::createDirectory($targetDir, 0775, true);

        $storedName = 'drv_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $storedName;

        if (!$uploaded->saveAs($targetPath)) {
            return ['ok' => false, 'error' => 'Não foi possível gravar o arquivo no servidor.'];
        }
        @chmod($targetPath, 0664);

        $baseName = trim((string)$req->post('name', ''));
        if ($baseName === '') {
            $baseName = pathinfo((string)$uploaded->name, PATHINFO_FILENAME) ?: (string)$uploaded->name;
        }

        $visibilityParam = $req->post('visibility');
        if ($visibilityParam === DriveFile::VISIBILITY_TEAM || $visibilityParam === DriveFile::VISIBILITY_PRIVATE) {
            $visibility = $visibilityParam;
        } else {
            $visibility = ($folder !== null && $folder->isTeamVisible())
                ? DriveFile::VISIBILITY_TEAM
                : DriveFile::VISIBILITY_PRIVATE;
        }

        $useCourses = !empty($req->post('use_in_courses')) ? 1 : 0;
        $useSites = !empty($req->post('use_in_sites')) ? 1 : 0;

        // If marked for Cursos or Sites and no explicit private override, share with team so editors can pick it
        if (($useCourses === 1 || $useSites === 1) && $visibilityParam === null) {
            $visibility = DriveFile::VISIBILITY_TEAM;
        }

        // Support folder/directory uploads via relative_path (e.g. "Projeto/docs/manual.md")
        $relativePath = trim((string)$req->post('relative_path', ''));
        $resolvedFolderPath = '';
        if ($relativePath !== '') {
            $relativePath = str_replace('\\', '/', $relativePath);
            $segments = array_values(array_filter(explode('/', $relativePath), static fn($s) => $s !== '' && $s !== '.' && $s !== '..'));
            // Drop the trailing filename segment; keep directory segments
            if (count($segments) > 1) {
                array_pop($segments);
                $folderVisibility = ($visibility === DriveFile::VISIBILITY_TEAM)
                    ? DriveFolder::VISIBILITY_TEAM
                    : DriveFolder::VISIBILITY_PRIVATE;
                $resolved = $this->resolveOrCreateSubfolderPath($user, $folder, $segments, $folderVisibility);
                if ($resolved !== null) {
                    $folder = $resolved;
                    $folderId = (int)$resolved->id;
                    $resolvedFolderPath = implode(' / ', $segments);
                }
            }
        }

        $file = new DriveFile();
        $file->folder_id = $folderId;
        $file->owner_id = (int)$user->id;
        $file->name = mb_substr($baseName, 0, 220, 'UTF-8');
        $file->original_name = mb_substr((string)$uploaded->name, 0, 255, 'UTF-8');
        $file->stored_name = $storedName;
        $file->mime_type = mb_substr($mime ?: 'application/octet-stream', 0, 120, 'UTF-8');
        $file->extension = $ext;
        $file->media_type = $mediaType;
        $file->size_bytes = (int)$uploaded->size;
        $file->description = trim((string)$req->post('description', '')) ?: null;
        $file->visibility = $visibility;
        $file->use_in_courses = $useCourses;
        $file->use_in_sites = $useSites;
        $file->usage_notes = trim((string)$req->post('usage_notes', '')) ?: null;

        if (!$file->save()) {
            @unlink($targetPath);
            return ['ok' => false, 'error' => implode(' ', $file->getFirstErrors()) ?: 'Erro ao salvar registro do arquivo.'];
        }

        return [
            'ok' => true,
            'file' => $file->toApiArray($user),
            'folder_path' => $resolvedFolderPath,
        ];
    }

    /**
     * Walks or creates nested DriveFolder records matching a directory upload path.
     *
     * @param string[] $segments
     */
    private function resolveOrCreateSubfolderPath(User $user, ?DriveFolder $baseFolder, array $segments, string $visibility): ?DriveFolder
    {
        $current = $baseFolder;
        $depth = 0;

        foreach ($segments as $rawName) {
            if ($depth >= 12) {
                break;
            }
            $name = trim(mb_substr((string)$rawName, 0, 180, 'UTF-8'));
            if ($name === '' || $name === '.' || $name === '..') {
                continue;
            }
            $parentId = $current !== null ? (int)$current->id : null;
            $existing = DriveFolder::find()
                ->where([
                    'parent_id' => $parentId,
                    'name' => $name,
                    'is_trashed' => 0,
                ])
                ->andFilterWhere($user->isSystemAdmin() ? [] : ['owner_id' => (int)$user->id])
                ->one();

            if ($existing !== null && $existing->canEdit($user)) {
                $current = $existing;
            } else {
                $newFolder = new DriveFolder();
                $newFolder->parent_id = $parentId;
                $newFolder->owner_id = (int)$user->id;
                $newFolder->name = $name;
                $newFolder->color = '#3d5aff';
                $newFolder->visibility = $visibility;
                if (!$newFolder->save()) {
                    return $current;
                }
                $current = $newFolder;
            }
            $depth++;
        }

        return $current;
    }

    /**
     * Returns UTF-8 text content for Markdown (.md) and plain-text files in the preview modal.
     */
    public function actionFileContent($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canView($user)) {
            return ['ok' => false, 'error' => 'Sem permissão para visualizar este arquivo.'];
        }

        $ext = strtolower((string)$file->extension);
        if (!in_array($ext, Module::TEXT_PREVIEW_EXTENSIONS, true)) {
            return ['ok' => false, 'error' => 'Visualização de texto indisponível para o formato .' . $ext];
        }

        $path = $file->getDiskPath();
        if (!is_file($path) || !is_readable($path)) {
            return ['ok' => false, 'error' => 'Arquivo não encontrado no servidor.'];
        }

        $maxBytes = 1048576; // 1 MB
        $raw = @file_get_contents($path, false, null, 0, $maxBytes);
        if ($raw === false) {
            return ['ok' => false, 'error' => 'Não foi possível ler o arquivo.'];
        }
        $truncated = filesize($path) > $maxBytes;

        return [
            'ok' => true,
            'name' => (string)$file->name,
            'original_name' => (string)$file->original_name,
            'extension' => $ext,
            'is_markdown' => in_array($ext, ['md', 'markdown'], true),
            'truncated' => $truncated,
            'content' => $raw,
        ];
    }

    public function actionFileUpdate($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canEdit($user)) {
            return $this->respondError('Sem permissão para editar este arquivo.', 403);
        }

        $req = Yii::$app->request;
        if ($req->post('name') !== null) {
            $name = trim((string)$req->post('name'));
            if ($name !== '') {
                $file->name = $name;
            }
        }
        if ($req->post('description') !== null) {
            $file->description = trim((string)$req->post('description'));
        }
        if ($req->post('usage_notes') !== null) {
            $file->usage_notes = trim((string)$req->post('usage_notes'));
        }
        if ($req->post('use_in_courses') !== null) {
            $file->use_in_courses = !empty($req->post('use_in_courses')) ? 1 : 0;
        }
        if ($req->post('use_in_sites') !== null) {
            $file->use_in_sites = !empty($req->post('use_in_sites')) ? 1 : 0;
        }
        if ($file->canManageShares($user) && $req->post('visibility') !== null) {
            $file->visibility = (string)$req->post('visibility');
        }

        if (!$file->save()) {
            return $this->respondError(implode(' ', $file->getFirstErrors()) ?: 'Erro ao atualizar arquivo.');
        }

        if ($req->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'file' => $file->toApiArray($user)];
        }

        return $this->redirect($req->referrer ?: ['index', 'folder' => $file->folder_id]);
    }

    public function actionFileUsage($id)
    {
        $this->requirePost();
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canEdit($user)) {
            return ['ok' => false, 'error' => 'Sem permissão para alterar o destino de uso deste arquivo.'];
        }

        $req = Yii::$app->request;
        if ($req->post('use_in_courses') !== null) {
            $file->use_in_courses = !empty($req->post('use_in_courses')) ? 1 : 0;
        }
        if ($req->post('use_in_sites') !== null) {
            $file->use_in_sites = !empty($req->post('use_in_sites')) ? 1 : 0;
        }
        if ($req->post('usage_notes') !== null) {
            $file->usage_notes = trim((string)$req->post('usage_notes')) ?: null;
        }
        if (($file->isUsedInCourses() || $file->isUsedInSites()) && $file->canManageShares($user) && $req->post('auto_team') === '1') {
            $file->visibility = DriveFile::VISIBILITY_TEAM;
        }

        $file->save(false, ['use_in_courses', 'use_in_sites', 'usage_notes', 'visibility', 'updated_at']);

        return ['ok' => true, 'file' => $file->toApiArray($user)];
    }

    public function actionFileMove($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canEdit($user)) {
            return $this->respondError('Sem permissão para mover este arquivo.', 403);
        }

        $targetFolderId = Yii::$app->request->post('folder_id');
        $targetFolderId = ($targetFolderId !== null && $targetFolderId !== '' && (int)$targetFolderId > 0)
            ? (int)$targetFolderId
            : null;

        if ($targetFolderId !== null) {
            $target = DriveFolder::findOne(['id' => $targetFolderId, 'is_trashed' => 0]);
            if ($target === null || !$target->canEdit($user)) {
                return $this->respondError('Pasta de destino inválida ou sem permissão.', 403);
            }
        }

        $file->folder_id = $targetFolderId;
        $file->save(false, ['folder_id', 'updated_at']);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'folder_id' => $targetFolderId];
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index', 'folder' => $targetFolderId]);
    }

    public function actionFileStar($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canView($user)) {
            return $this->respondError('Sem permissão.', 403);
        }

        $file->is_starred = $file->isStarred() ? 0 : 1;
        $file->save(false, ['is_starred', 'updated_at']);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'is_starred' => $file->isStarred()];
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    public function actionFileTrash($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canEdit($user)) {
            return $this->respondError('Sem permissão para mover para a lixeira.', 403);
        }

        $folderId = $file->folder_id;
        $file->is_trashed = 1;
        $file->trashed_at = time();
        $file->save(false, ['is_trashed', 'trashed_at', 'updated_at']);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index', 'folder' => $folderId]);
    }

    public function actionFileRestore($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canEdit($user)) {
            return $this->respondError('Sem permissão para restaurar.', 403);
        }

        if ($file->folder_id !== null) {
            $parent = DriveFolder::findOne((int)$file->folder_id);
            if ($parent === null || $parent->isTrashed()) {
                $file->folder_id = null;
            }
        }

        $file->is_trashed = 0;
        $file->trashed_at = null;
        $file->save(false, ['folder_id', 'is_trashed', 'trashed_at', 'updated_at']);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }

        return $this->redirect(['index', 'view' => 'trash']);
    }

    public function actionFileDelete($id)
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canManageShares($user)) {
            return $this->respondError('Apenas o proprietário ou administrador pode excluir permanentemente.', 403);
        }

        $file->deletePermanent();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }

        return $this->redirect(['index', 'view' => 'trash']);
    }

    public function actionEmptyTrash()
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $folderQuery = DriveFolder::find()->where(['is_trashed' => 1]);
        $fileQuery = DriveFile::find()->where(['is_trashed' => 1]);

        if (!$user->isSystemAdmin()) {
            $folderQuery->andWhere(['owner_id' => (int)$user->id]);
            $fileQuery->andWhere(['owner_id' => (int)$user->id]);
        }

        foreach ($fileQuery->all() as $file) {
            $file->deletePermanent();
        }
        foreach ($folderQuery->all() as $folder) {
            $folder->deletePermanentRecursive();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }

        return $this->redirect(['index', 'view' => 'trash']);
    }

    public function actionDownload($id)
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $file = $this->findFile((int)$id);

        if (!$file->canView($user)) {
            throw new ForbiddenHttpException('Você não tem permissão para baixar este arquivo.');
        }

        $path = $file->getDiskPath();
        if (!is_file($path)) {
            throw new NotFoundHttpException('Arquivo físico não encontrado no servidor.');
        }

        $file->updateCounters(['downloads' => 1]);

        return Yii::$app->response->sendFile($path, $file->original_name, [
            'mimeType' => $file->mime_type ?: 'application/octet-stream',
            'inline' => false,
        ]);
    }

    public function actionShareInfo()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $itemType = (string)Yii::$app->request->get('item_type', 'file');
        $itemId = (int)Yii::$app->request->get('item_id', 0);

        if (!in_array($itemType, [DriveShare::TYPE_FILE, DriveShare::TYPE_FOLDER], true) || $itemId <= 0) {
            return ['ok' => false, 'error' => 'Item inválido.'];
        }

        if ($itemType === DriveShare::TYPE_FILE) {
            $item = $this->findFile($itemId);
        } else {
            $item = $this->findFolder($itemId);
        }

        if (!$item->canView($user)) {
            return ['ok' => false, 'error' => 'Sem permissão para visualizar compartilhamentos.'];
        }

        $shares = [];
        foreach (DriveShare::getSharesFor($itemType, $itemId) as $share) {
            if ($share->user === null) {
                continue;
            }
            $shares[] = [
                'user_id' => (int)$share->user_id,
                'name' => $share->user->displayName,
                'username' => $share->user->username,
                'permission' => $share->permission,
            ];
        }

        $payload = [
            'ok' => true,
            'item_type' => $itemType,
            'item_id' => $itemId,
            'name' => $item->name,
            'visibility' => $item->visibility,
            'owner_id' => (int)$item->owner_id,
            'can_manage' => $item->canManageShares($user),
            'can_edit' => $item->canEdit($user),
            'shares' => $shares,
        ];

        if ($item instanceof DriveFile) {
            $payload['use_in_courses'] = $item->isUsedInCourses();
            $payload['use_in_sites'] = $item->isUsedInSites();
            $payload['usage_notes'] = (string)($item->usage_notes ?? '');
            $payload['url'] = $item->getPublicUrl();
            $payload['media_type'] = $item->media_type;
        }

        return $payload;
    }

    public function actionShareSave()
    {
        $this->requirePost();
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $req = Yii::$app->request;

        $itemType = (string)$req->post('item_type', 'file');
        $itemId = (int)$req->post('item_id', 0);

        if (!in_array($itemType, [DriveShare::TYPE_FILE, DriveShare::TYPE_FOLDER], true) || $itemId <= 0) {
            return ['ok' => false, 'error' => 'Item inválido.'];
        }

        $item = $itemType === DriveShare::TYPE_FILE
            ? $this->findFile($itemId)
            : $this->findFolder($itemId);

        if (!$item->canManageShares($user) && !$item->canEdit($user)) {
            return ['ok' => false, 'error' => 'Sem permissão para alterar compartilhamento ou uso deste item.'];
        }

        if ($item->canManageShares($user)) {
            $visibility = (string)$req->post('visibility', $item->visibility);
            if (in_array($visibility, ['private', 'team'], true)) {
                $item->visibility = $visibility;
            }

            $sharesRaw = $req->post('shares_json');
            if (is_string($sharesRaw)) {
                $decoded = json_decode($sharesRaw, true);
                if (is_array($decoded)) {
                    DriveShare::deleteAll(['item_type' => $itemType, 'item_id' => $itemId]);
                    $seenUsers = [];
                    foreach ($decoded as $entry) {
                        if (!is_array($entry)) {
                            continue;
                        }
                        $targetUid = (int)($entry['user_id'] ?? 0);
                        $perm = (string)($entry['permission'] ?? DriveShare::PERM_VIEW);
                        if ($targetUid <= 0 || $targetUid === (int)$item->owner_id || isset($seenUsers[$targetUid])) {
                            continue;
                        }
                        if (!in_array($perm, [DriveShare::PERM_VIEW, DriveShare::PERM_EDIT], true)) {
                            $perm = DriveShare::PERM_VIEW;
                        }
                        if (!User::find()->where(['id' => $targetUid, 'status' => User::STATUS_ENABLED])->exists()) {
                            continue;
                        }
                        $seenUsers[$targetUid] = true;
                        $share = new DriveShare();
                        $share->item_type = $itemType;
                        $share->item_id = $itemId;
                        $share->user_id = $targetUid;
                        $share->permission = $perm;
                        $share->shared_by = (int)$user->id;
                        $share->save(false);
                    }
                }
            }
        }

        if ($item instanceof DriveFile) {
            if ($req->post('use_in_courses') !== null) {
                $item->use_in_courses = !empty($req->post('use_in_courses')) ? 1 : 0;
            }
            if ($req->post('use_in_sites') !== null) {
                $item->use_in_sites = !empty($req->post('use_in_sites')) ? 1 : 0;
            }
            if ($req->post('usage_notes') !== null) {
                $item->usage_notes = trim((string)$req->post('usage_notes')) ?: null;
            }
            $item->save(false, ['visibility', 'use_in_courses', 'use_in_sites', 'usage_notes', 'updated_at']);
        } else {
            $item->save(false, ['visibility', 'updated_at']);
        }

        return [
            'ok' => true,
            'visibility' => $item->visibility,
            'share_count' => $item->getShareCount(),
            'use_in_courses' => $item instanceof DriveFile ? $item->isUsedInCourses() : false,
            'use_in_sites' => $item instanceof DriveFile ? $item->isUsedInSites() : false,
        ];
    }

    /**
     * JSON Media Library endpoint consumed by Cursos (LMS) and Sites / Landing Pages
     * so users can pick videos and images directly from Arquivos (Drive).
     */
    public function actionLibrary($usage = 'all', $type = 'all', $q = '', $includeAll = '0')
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $usage = in_array((string)$usage, ['courses', 'sites', 'all'], true) ? (string)$usage : 'all';
        $type = in_array((string)$type, ['video', 'image', 'media', 'all'], true) ? (string)$type : 'all';
        $q = trim((string)$q);
        $includeAllFlag = $includeAll === '1';

        $baseQuery = DriveFile::findAccessibleQuery($user)->with(['owner', 'owner.profile', 'folder']);

        if ($type === 'video') {
            $baseQuery->andWhere(['media_type' => 'video']);
        } elseif ($type === 'image') {
            $baseQuery->andWhere(['media_type' => 'image']);
        } elseif ($type === 'media') {
            $baseQuery->andWhere(['media_type' => ['image', 'video']]);
        }

        if ($q !== '') {
            $baseQuery->andWhere([
                'or',
                ['like', 'name', $q],
                ['like', 'original_name', $q],
                ['like', 'description', $q],
                ['like', 'usage_notes', $q],
            ]);
        }

        $totalUnfiltered = (int)(clone $baseQuery)->count();

        $query = clone $baseQuery;
        if (!$includeAllFlag) {
            if ($usage === 'courses') {
                $query->andWhere(['use_in_courses' => 1]);
            } elseif ($usage === 'sites') {
                $query->andWhere(['use_in_sites' => 1]);
            }
        }

        if ($usage === 'courses') {
            $query->orderBy(['use_in_courses' => SORT_DESC, 'updated_at' => SORT_DESC]);
        } elseif ($usage === 'sites') {
            $query->orderBy(['use_in_sites' => SORT_DESC, 'updated_at' => SORT_DESC]);
        } else {
            $query->orderBy(['updated_at' => SORT_DESC]);
        }

        $items = [];
        foreach ($query->limit(80)->all() as $file) {
            $items[] = $file->toApiArray($user);
        }

        return [
            'ok' => true,
            'usage' => $usage,
            'type' => $type,
            'include_all' => $includeAllFlag,
            'total_tagged' => $includeAllFlag ? null : count($items),
            'total_unfiltered' => $totalUnfiltered,
            'items' => $items,
        ];
    }

    private function applyTypeFilter($query, string $type)
    {
        return match ($type) {
            'image' => $query->andWhere(['media_type' => 'image']),
            'video' => $query->andWhere(['media_type' => 'video']),
            'audio' => $query->andWhere(['media_type' => 'audio']),
            'document' => $query->andWhere(['media_type' => ['pdf', 'document', 'spreadsheet']]),
            'other' => $query->andWhere(['media_type' => ['archive', 'other']]),
            default => $query,
        };
    }

    private function findFolder(int $id): DriveFolder
    {
        $folder = DriveFolder::findOne($id);
        if ($folder === null) {
            throw new NotFoundHttpException('Pasta não encontrada.');
        }
        return $folder;
    }

    private function findFile(int $id): DriveFile
    {
        $file = DriveFile::findOne($id);
        if ($file === null) {
            throw new NotFoundHttpException('Arquivo não encontrado.');
        }
        return $file;
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Método POST obrigatório.');
        }
    }

    private function respondError(string $message, int $statusCode = 400)
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = $statusCode;
            return ['ok' => false, 'error' => $message];
        }
        if ($statusCode === 403) {
            throw new ForbiddenHttpException($message);
        }
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    private function detectMimeType(string $path, string $fallback): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string)@finfo_file($finfo, $path);
                @finfo_close($finfo);
                if ($mime !== '') {
                    return strtolower($mime);
                }
            }
        }
        return strtolower($fallback);
    }

    private function isForbiddenMime(string $mime): bool
    {
        if ($mime === '') {
            return false;
        }
        $forbidden = [
            'text/html',
            'text/php',
            'text/x-php',
            'application/x-httpd-php',
            'application/x-php',
            'application/javascript',
            'text/javascript',
            'image/svg+xml',
            'application/x-executable',
            'application/x-sh',
            'application/x-dosexec',
        ];
        return in_array($mime, $forbidden, true);
    }
}
