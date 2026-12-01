<?php

namespace humhub\modules\nextcloud\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\drive\models\DriveFile;
use humhub\modules\drive\Module as DriveModule;
use humhub\modules\nextcloud\components\NextcloudClient;
use humhub\modules\nextcloud\models\NextcloudConnection;
use Yii;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $subLayout = '@nextcloud/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex($connectionId = null, $path = '/', $q = '', $layout = 'grid')
    {
        $user = Yii::$app->user->identity;
        $connections = NextcloudConnection::findVisibleForUser($user);
        $activeConn = null;

        if ($connectionId !== null && $connectionId !== '' && (int)$connectionId > 0) {
            foreach ($connections as $c) {
                if ((int)$c->id === (int)$connectionId) {
                    $activeConn = $c;
                    break;
                }
            }
        }
        if ($activeConn === null && !empty($connections)) {
            $activeConn = $connections[0];
        }

        $currentPath = NextcloudConnection::normalizePath((string)$path);
        $q = trim((string)$q);
        $layout = in_array((string)$layout, ['grid', 'list'], true) ? (string)$layout : 'grid';

        $items = [];
        $listError = null;

        if ($activeConn !== null) {
            $client = NextcloudClient::fromConnection($activeConn);
            $res = $client->listDirectory($currentPath);
            if ($res['ok']) {
                $items = $res['items'];
                if ($activeConn->status !== NextcloudConnection::STATUS_ACTIVE || $activeConn->last_error !== null) {
                    $activeConn->status = NextcloudConnection::STATUS_ACTIVE;
                    $activeConn->last_error = null;
                    $activeConn->last_checked_at = time();
                    $activeConn->save(false, ['status', 'last_error', 'last_checked_at', 'updated_at']);
                }
            } else {
                $listError = $res['error'] ?? 'Não foi possível listar arquivos do Nextcloud.';
                $activeConn->status = NextcloudConnection::STATUS_ERROR;
                $activeConn->last_error = mb_substr($listError, 0, 490);
                $activeConn->last_checked_at = time();
                $activeConn->save(false, ['status', 'last_error', 'last_checked_at', 'updated_at']);
            }
        }

        if ($q !== '' && !empty($items)) {
            $needle = mb_strtolower($q, 'UTF-8');
            $items = array_values(array_filter($items, static function (array $it) use ($needle): bool {
                return str_contains(mb_strtolower((string)$it['name'], 'UTF-8'), $needle);
            }));
        }

        // Build breadcrumb segments
        $breadcrumbs = [['label' => 'Início', 'path' => '/']];
        if ($currentPath !== '/') {
            $accPath = '';
            foreach (array_filter(explode('/', $currentPath)) as $seg) {
                $accPath .= '/' . $seg;
                $breadcrumbs[] = ['label' => $seg, 'path' => $accPath];
            }
        }

        $this->view->setPageTitle($activeConn !== null ? ('Nextcloud — ' . $activeConn->label) : 'Nextcloud');

        return $this->render('index', [
            'connections' => $connections,
            'activeConn' => $activeConn,
            'currentPath' => $currentPath,
            'breadcrumbs' => $breadcrumbs,
            'items' => $items,
            'listError' => $listError,
            'q' => $q,
            'layout' => $layout,
            'isAdmin' => $user !== null && $user->isSystemAdmin(),
            'hasDrive' => Yii::$app->hasModule('drive'),
            'flashMsg' => (string)Yii::$app->request->get('msg', ''),
        ]);
    }

    public function actionConnections()
    {
        $user = Yii::$app->user->identity;
        $connections = NextcloudConnection::findVisibleForUser($user);

        $this->view->setPageTitle('Conexões Nextcloud');

        return $this->render('connections', [
            'connections' => $connections,
            'isAdmin' => $user !== null && $user->isSystemAdmin(),
            'flashMsg' => (string)Yii::$app->request->get('msg', ''),
        ]);
    }

    public function actionConnect()
    {
        $user = Yii::$app->user->identity;
        $conn = new NextcloudConnection();
        $conn->user_id = (int)$user->id;
        $conn->scope = $user->isSystemAdmin() ? NextcloudConnection::SCOPE_TEAM : NextcloudConnection::SCOPE_PERSONAL;

        if ($this->request->isPost) {
            $post = $this->request->post('NextcloudConnection', []);
            $conn->load($this->request->post());
            $conn->user_id = (int)$user->id;
            $conn->verify_ssl = !empty($post['verify_ssl']) ? 1 : 0;
            $conn->is_default = !empty($post['is_default']) ? 1 : 0;

            if ($conn->save()) {
                // Quick non-blocking status/quota check on save
                try {
                    $test = NextcloudClient::fromConnection($conn)->testConnection();
                    $conn->last_checked_at = time();
                    if ($test['ok']) {
                        $conn->status = NextcloudConnection::STATUS_ACTIVE;
                        $conn->server_version = $test['version'] ?? null;
                        $conn->quota_used = $test['quota_used'] ?? null;
                        $conn->quota_total = $test['quota_total'] ?? null;
                        $conn->last_error = null;
                    } else {
                        $conn->status = NextcloudConnection::STATUS_ERROR;
                        $conn->last_error = mb_substr((string)$test['message'], 0, 490);
                    }
                    $conn->save(false, ['status', 'server_version', 'quota_used', 'quota_total', 'last_checked_at', 'last_error', 'updated_at']);
                } catch (\Throwable $e) {
                }

                return $this->redirect(['index', 'connectionId' => (int)$conn->id, 'msg' => 'connected']);
            }
        }

        $this->view->setPageTitle('Conectar Servidor Nextcloud');

        return $this->render('connection_form', [
            'conn' => $conn,
            'isCreate' => true,
            'isAdmin' => $user !== null && $user->isSystemAdmin(),
        ]);
    }

    public function actionEdit($id)
    {
        $user = Yii::$app->user->identity;
        $conn = $this->findConnection((int)$id);
        if (!$conn->canManage($user)) {
            throw new ForbiddenHttpException('Você não tem permissão para editar esta conexão Nextcloud.');
        }

        if ($this->request->isPost) {
            $post = $this->request->post('NextcloudConnection', []);
            $conn->load($this->request->post());
            $conn->verify_ssl = !empty($post['verify_ssl']) ? 1 : 0;
            $conn->is_default = !empty($post['is_default']) ? 1 : 0;

            if ($conn->save()) {
                return $this->redirect(['connections', 'msg' => 'updated']);
            }
        }

        $this->view->setPageTitle('Editar Conexão: ' . $conn->label);

        return $this->render('connection_form', [
            'conn' => $conn,
            'isCreate' => false,
            'isAdmin' => $user !== null && $user->isSystemAdmin(),
        ]);
    }

    public function actionDeleteConnection($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige POST.');
        }
        $conn = $this->findConnection((int)$id);
        if (!$conn->canManage()) {
            throw new ForbiddenHttpException('Você não tem permissão para remover esta conexão.');
        }
        $conn->delete();

        return $this->redirect(['connections', 'msg' => 'deleted']);
    }

    /**
     * Live AJAX test of Nextcloud /status.php + WebDAV PROPFIND + OCS Quota.
     */
    public function actionTest()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }

        $existingId = (int)$this->request->post('connectionId', 0);
        $existing = $existingId > 0 ? $this->findViewableConnection($existingId) : null;

        $post = $this->request->post('NextcloudConnection', []);
        $baseUrl = rtrim(trim((string)($post['base_url'] ?? ($existing ? $existing->base_url : ''))), '/');
        if ($baseUrl !== '' && !preg_match('#^https?://#i', $baseUrl)) {
            $baseUrl = 'https://' . $baseUrl;
        }
        $username = trim((string)($post['username'] ?? ($existing ? $existing->username : '')));
        $password = (string)($post['plain_password'] ?? '');
        if ($password === '' && $existing !== null) {
            $password = $existing->getPlainPassword();
        }
        $rootPath = trim((string)($post['root_path'] ?? ($existing ? $existing->root_path : '/')));
        $verifySsl = isset($post['verify_ssl'])
            ? !empty($post['verify_ssl'])
            : ($existing !== null ? (bool)$existing->verify_ssl : true);

        $client = new NextcloudClient($baseUrl, $username, $password, $rootPath ?: '/', $verifySsl);
        $res = $client->testConnection();

        if ($existing !== null && empty($post['base_url'])) {
            $existing->last_checked_at = time();
            if ($res['ok']) {
                $existing->status = NextcloudConnection::STATUS_ACTIVE;
                $existing->server_version = $res['version'] ?? $existing->server_version;
                $existing->quota_used = $res['quota_used'] ?? $existing->quota_used;
                $existing->quota_total = $res['quota_total'] ?? $existing->quota_total;
                $existing->last_error = null;
            } else {
                $existing->status = NextcloudConnection::STATUS_ERROR;
                $existing->last_error = mb_substr((string)$res['message'], 0, 490);
            }
            $existing->save(false, ['status', 'server_version', 'quota_used', 'quota_total', 'last_checked_at', 'last_error', 'updated_at']);
        }

        return $res;
    }

    public function actionMkdir()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }

        $conn = $this->findViewableConnection((int)$this->request->post('connectionId', 0));
        $parentPath = NextcloudConnection::normalizePath((string)$this->request->post('path', '/'));
        $name = trim((string)$this->request->post('name', ''));
        $name = str_replace(['/', '\\'], '-', $name);

        if ($name === '' || $name === '.' || $name === '..') {
            return $this->respondAction(false, 'Informe um nome válido para a nova pasta.', $conn, $parentPath);
        }

        $target = ($parentPath === '/' ? '' : $parentPath) . '/' . $name;
        $res = NextcloudClient::fromConnection($conn)->createFolder($target);

        return $this->respondAction(
            $res['ok'],
            $res['ok'] ? ('Pasta "' . $name . '" criada no Nextcloud!') : ($res['error'] ?? 'Erro ao criar pasta.'),
            $conn,
            $parentPath
        );
    }

    public function actionUpload()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Upload exige POST.');
        }

        $conn = $this->findViewableConnection((int)$this->request->post('connectionId', 0));
        $parentPath = NextcloudConnection::normalizePath((string)$this->request->post('path', '/'));

        $driveFileId = (int)$this->request->post('driveFileId', 0);
        if ($driveFileId > 0 && Yii::$app->hasModule('drive') && class_exists(DriveFile::class)) {
            $df = DriveFile::findOne(['id' => $driveFileId, 'is_trashed' => 0]);
            if ($df === null || !$df->canView(Yii::$app->user->identity) || !is_file($df->getDiskPath())) {
                return $this->respondAction(false, 'Arquivo do Drive não encontrado ou sem permissão.', $conn, $parentPath);
            }
            $fileName = str_replace(['/', '\\'], '-', $df->original_name ?: $df->name);
            $target = ($parentPath === '/' ? '' : $parentPath) . '/' . $fileName;
            $res = NextcloudClient::fromConnection($conn)->uploadFile($target, $df->getDiskPath(), $df->mime_type ?: 'application/octet-stream');

            return $this->respondAction(
                $res['ok'],
                $res['ok'] ? ('Arquivo "' . $fileName . '" enviado do Drive para o Nextcloud!') : ($res['error'] ?? 'Erro ao enviar arquivo.'),
                $conn,
                $parentPath
            );
        }

        $uploaded = UploadedFile::getInstanceByName('file');
        if ($uploaded === null || $uploaded->hasError) {
            return $this->respondAction(false, 'Selecione um arquivo válido para enviar ao Nextcloud.', $conn, $parentPath);
        }

        $fileName = str_replace(['/', '\\'], '-', $uploaded->name);
        $target = ($parentPath === '/' ? '' : $parentPath) . '/' . $fileName;
        $res = NextcloudClient::fromConnection($conn)->uploadFile($target, $uploaded->tempName, $uploaded->type ?: 'application/octet-stream');

        return $this->respondAction(
            $res['ok'],
            $res['ok'] ? ('Arquivo "' . $fileName . '" enviado para o Nextcloud!') : ($res['error'] ?? 'Erro ao enviar arquivo.'),
            $conn,
            $parentPath
        );
    }

    public function actionDownload($connectionId, $path, $inline = '0')
    {
        $conn = $this->findViewableConnection((int)$connectionId);
        $subPath = NextcloudConnection::normalizePath((string)$path);
        $fileName = basename($subPath);

        $dl = NextcloudClient::fromConnection($conn)->downloadToTemp($subPath);
        if (!$dl['ok'] || empty($dl['path'])) {
            throw new NotFoundHttpException($dl['error'] ?? 'Arquivo não encontrado no Nextcloud.');
        }

        $tmpPath = $dl['path'];
        Yii::$app->response->on(Response::EVENT_AFTER_SEND, static function () use ($tmpPath): void {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        });

        return Yii::$app->response->sendFile($tmpPath, $fileName, [
            'mimeType' => $dl['mime'] ?? 'application/octet-stream',
            'inline' => ($inline === '1'),
        ]);
    }

    public function actionDeleteItem()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige POST.');
        }

        $conn = $this->findViewableConnection((int)$this->request->post('connectionId', 0));
        $itemPath = NextcloudConnection::normalizePath((string)$this->request->post('itemPath', ''));
        $returnPath = NextcloudConnection::normalizePath((string)$this->request->post('returnPath', '/'));

        if ($itemPath === '/' || $itemPath === '') {
            return $this->respondAction(false, 'Caminho inválido para exclusão.', $conn, $returnPath);
        }

        $res = NextcloudClient::fromConnection($conn)->deleteItem($itemPath);

        return $this->respondAction(
            $res['ok'],
            $res['ok'] ? 'Item removido do Nextcloud.' : ($res['error'] ?? 'Erro ao excluir item.'),
            $conn,
            $returnPath
        );
    }

    public function actionShare()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }

        $conn = $this->findViewableConnection((int)$this->request->post('connectionId', 0));
        $itemPath = NextcloudConnection::normalizePath((string)$this->request->post('itemPath', ''));
        if ($itemPath === '/' || $itemPath === '') {
            return ['ok' => false, 'error' => 'Selecione um arquivo ou pasta para compartilhar.'];
        }

        return NextcloudClient::fromConnection($conn)->createPublicShare($itemPath);
    }

    /**
     * Pulls a file from Nextcloud straight into the local Drive (/drive) module
     * so it can be used in Cursos (LMS), Sites, Chat, or E-mail.
     */
    public function actionImportToDrive()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        if (!Yii::$app->hasModule('drive') || !class_exists(DriveFile::class)) {
            return ['ok' => false, 'error' => 'O módulo Arquivos (Drive) não está ativo.'];
        }

        $conn = $this->findViewableConnection((int)$this->request->post('connectionId', 0));
        $itemPath = NextcloudConnection::normalizePath((string)$this->request->post('itemPath', ''));
        $origName = basename($itemPath);
        $ext = strtolower((string)pathinfo($origName, PATHINFO_EXTENSION));

        if ($origName === '' || !in_array($ext, DriveModule::getAllowedExtensions(), true)) {
            return ['ok' => false, 'error' => 'Formato ".' . $ext . '" não suportado para importação no Drive.'];
        }

        $dl = NextcloudClient::fromConnection($conn)->downloadToTemp($itemPath);
        if (!$dl['ok'] || empty($dl['path'])) {
            return ['ok' => false, 'error' => $dl['error'] ?? 'Falha ao baixar arquivo do Nextcloud.'];
        }

        $targetDir = DriveModule::getUploadPath();
        FileHelper::createDirectory($targetDir, 0775, true);
        $storedName = 'drv_nc_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $storedName;

        if (!@rename($dl['path'], $targetPath)) {
            if (!@copy($dl['path'], $targetPath)) {
                @unlink($dl['path']);
                return ['ok' => false, 'error' => 'Não foi possível salvar o arquivo no Drive.'];
            }
            @unlink($dl['path']);
        }
        @chmod($targetPath, 0664);

        $uid = (int)Yii::$app->user->id;
        $df = new DriveFile();
        $df->owner_id = $uid;
        $df->name = $origName;
        $df->original_name = $origName;
        $df->stored_name = $storedName;
        $df->extension = $ext;
        $df->mime_type = (string)($dl['mime'] ?? 'application/octet-stream');
        $df->media_type = DriveModule::detectMediaType($ext);
        $df->size_bytes = (int)($dl['size'] ?? filesize($targetPath));
        $df->visibility = DriveFile::VISIBILITY_TEAM;
        $df->usage_notes = 'Importado do Nextcloud (' . $conn->label . ')';
        $df->created_by = $uid;
        $df->updated_by = $uid;

        if (!$df->save()) {
            @unlink($targetPath);
            return ['ok' => false, 'error' => 'Não foi possível registrar o arquivo no Drive.'];
        }

        return [
            'ok' => true,
            'message' => '"' . $origName . '" importado para o Drive com sucesso!',
            'driveUrl' => '/drive',
            'fileId' => (int)$df->id,
        ];
    }

    private function respondAction(bool $ok, string $message, NextcloudConnection $conn, string $path)
    {
        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => $ok, 'message' => $message];
        }
        Yii::$app->session->setFlash($ok ? 'success' : 'error', $message);
        return $this->redirect(['index', 'connectionId' => (int)$conn->id, 'path' => $path]);
    }

    private function findConnection(int $id): NextcloudConnection
    {
        $conn = NextcloudConnection::findOne($id);
        if ($conn === null) {
            throw new NotFoundHttpException('Conexão Nextcloud não encontrada.');
        }
        return $conn;
    }

    private function findViewableConnection(int $id): NextcloudConnection
    {
        $conn = $this->findConnection($id);
        if (!$conn->canView()) {
            throw new ForbiddenHttpException('Você não tem acesso a esta conexão Nextcloud.');
        }
        return $conn;
    }
}
