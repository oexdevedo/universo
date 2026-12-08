<?php

namespace humhub\modules\drive\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\drive\components\GoogleDriveClient;
use humhub\modules\drive\models\DriveGoogleConnection;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\Url;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class GoogleController extends Controller
{
    public $subLayout = '@drive/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_ADMIN_ONLY],
        ];
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException('Método não permitido.');
        }
    }

    private function redirectUri(): string
    {
        $url = Url::to(['/drive/google/callback'], true);
        $proto = strtolower((string)Yii::$app->request->headers->get('X-Forwarded-Proto', ''));
        if ($proto === 'https' && stripos($url, 'http://') === 0) {
            $url = 'https://' . substr($url, 7);
        }
        return $url;
    }

    private function findVisibleConnection(int $id): DriveGoogleConnection
    {
        $conn = DriveGoogleConnection::findOne($id);
        if ($conn === null || !$conn->canView(Yii::$app->user->identity)) {
            throw new NotFoundHttpException('Conexão Google Drive não encontrada.');
        }
        return $conn;
    }

    public function actionIndex($conn = null, $folder = '', $q = '', $setup = 0)
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $connections = DriveGoogleConnection::findVisibleForUser($user);

        $activeConn = null;
        if ($conn !== null && (int)$conn > 0) {
            foreach ($connections as $c) {
                if ((int)$c->id === (int)$conn) {
                    $activeConn = $c;
                    break;
                }
            }
        }
        if ($activeConn === null && !empty($connections)) {
            // Prefer first connected one
            foreach ($connections as $c) {
                if ($c->isConnected()) {
                    $activeConn = $c;
                    break;
                }
            }
            $activeConn = $activeConn ?? $connections[0];
        }

        $q = trim((string)$q);
        $showSetup = (int)$setup === 1 || $activeConn === null;
        $currentFolderId = trim((string)$folder);
        if ($currentFolderId === '' && $activeConn !== null) {
            $currentFolderId = $activeConn->root_folder_id ?: 'root';
        }

        $folders = [];
        $files = [];
        $breadcrumbs = [];
        $currentFolderName = 'Meu Google Drive';
        $apiError = null;

        if ($activeConn !== null && $activeConn->isConnected() && !$showSetup) {
            $listing = GoogleDriveClient::listFolder($activeConn, $currentFolderId, $q);
            if ($listing['ok']) {
                $folders = $listing['folders'];
                $files = $listing['files'];
                if ($q === '' && $currentFolderId !== '' && $currentFolderId !== ($activeConn->root_folder_id ?: 'root') && $currentFolderId !== 'root') {
                    $breadcrumbs = GoogleDriveClient::getBreadcrumbs($activeConn, $currentFolderId, $activeConn->root_folder_id ?: 'root');
                    if (!empty($breadcrumbs)) {
                        $currentFolderName = end($breadcrumbs)['name'];
                    }
                }
            } else {
                $apiError = $listing['error'] ?? 'Não foi possível acessar o Google Drive.';
            }
        }

        $envCreds = DriveGoogleConnection::readEnvCredentials();
        $hasEnvCredentials = $envCreds['client_id'] !== '' && $envCreds['client_secret'] !== '';
        $hasCredentials = ($activeConn !== null && $activeConn->hasCredentials()) || $hasEnvCredentials;

        return $this->render('index', [
            'user' => $user,
            'connections' => $connections,
            'activeConn' => $activeConn,
            'showSetup' => $showSetup,
            'hasCredentials' => $hasCredentials,
            'hasEnvCredentials' => $hasEnvCredentials,
            'currentFolderId' => $currentFolderId ?: 'root',
            'currentFolderName' => $currentFolderName,
            'breadcrumbs' => $breadcrumbs,
            'folders' => $folders,
            'files' => $files,
            'q' => $q,
            'apiError' => $apiError,
            'redirectUri' => $this->redirectUri(),
        ]);
    }

    /**
     * Saves OAuth2 credentials and immediately redirects to Google consent screen.
     */
    public function actionConnect()
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $req = Yii::$app->request;

        $connId = (int)$req->post('conn_id', 0);
        $conn = null;
        if ($connId > 0) {
            $conn = $this->findVisibleConnection($connId);
            if (!$conn->canManage($user)) {
                throw new ForbiddenHttpException('Sem permissão para alterar esta conexão.');
            }
        } else {
            $conn = new DriveGoogleConnection();
            $conn->user_id = (int)$user->id;
        }

        $conn->label = trim((string)$req->post('label', 'Google Drive (Admin)')) ?: 'Google Drive (Admin)';
        $conn->scope = DriveGoogleConnection::SCOPE_PERSONAL;
        $conn->root_folder_id = trim((string)$req->post('root_folder_id', 'root')) ?: 'root';

        $postedCid = trim((string)$req->post('client_id', ''));
        $plainSecret = trim((string)$req->post('client_secret', ''));
        if ($postedCid !== '') {
            $conn->client_id = $postedCid;
        } elseif ($conn->client_id === '' || $conn->client_id === null) {
            $conn->client_id = '__ENV__';
        }
        if ($plainSecret !== '') {
            $conn->setClientSecret($plainSecret);
        } elseif ($conn->client_secret_enc === null) {
            $conn->client_secret_enc = '';
        }

        if (!$conn->hasCredentials()) {
            Yii::$app->session->setFlash('error', 'Informe o Client ID e o Client Secret do Google Cloud (ou configure via .env no servidor).');
            return $this->redirect(['index', 'setup' => 1]);
        }

        $conn->status = $conn->isConnected() ? DriveGoogleConnection::STATUS_CONNECTED : DriveGoogleConnection::STATUS_PENDING;
        if (!$conn->save()) {
            $err = implode(' ', $conn->getFirstErrors()) ?: 'Não foi possível salvar a conexão.';
            Yii::$app->session->setFlash('error', $err);
            return $this->redirect(['index', 'setup' => 1]);
        }

        return $this->redirect(['auth', 'id' => (int)$conn->id]);
    }

    /**
     * Starts Google OAuth2 redirect for an existing connection.
     */
    public function actionAuth($id)
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $conn = $this->findVisibleConnection((int)$id);
        if (!$conn->canManage($user)) {
            throw new ForbiddenHttpException('Sem permissão para autorizar esta conexão.');
        }

        $nonce = bin2hex(random_bytes(16));
        $state = $conn->id . '.' . $nonce;
        Yii::$app->session->set('drive_google_oauth_state', $state);

        $authUrl = GoogleDriveClient::buildAuthUrl($conn, $this->redirectUri(), $state);
        return $this->redirect($authUrl);
    }

    /**
     * OAuth2 callback from Google.
     */
    public function actionCallback($code = '', $state = '', $error = '')
    {
        if (trim((string)$error) !== '') {
            Yii::$app->session->setFlash('error', 'Autorização Google cancelada ou negada: ' . $error);
            return $this->redirect(['index', 'setup' => 1]);
        }

        $expectedState = (string)Yii::$app->session->get('drive_google_oauth_state', '');
        Yii::$app->session->remove('drive_google_oauth_state');

        if ($expectedState === '' || !hash_equals($expectedState, (string)$state)) {
            Yii::$app->session->setFlash('error', 'Estado OAuth inválido ou expirado. Tente conectar novamente.');
            return $this->redirect(['index', 'setup' => 1]);
        }

        $parts = explode('.', (string)$state, 2);
        $connId = (int)($parts[0] ?? 0);
        if ($connId <= 0 || trim((string)$code) === '') {
            Yii::$app->session->setFlash('error', 'Código de autorização do Google ausente.');
            return $this->redirect(['index', 'setup' => 1]);
        }

        $conn = $this->findVisibleConnection($connId);
        $res = GoogleDriveClient::exchangeCode($conn, (string)$code, $this->redirectUri());
        if (!$res['ok']) {
            Yii::$app->session->setFlash('error', 'Falha ao conectar Google Drive: ' . ($res['error'] ?? 'Erro desconhecido.'));
            return $this->redirect(['index', 'conn' => $conn->id, 'setup' => 1]);
        }

        Yii::$app->session->setFlash('success', 'Google Drive conectado com sucesso' . ($conn->google_email ? ' (' . $conn->google_email . ')' : '') . '!');
        return $this->redirect(['index', 'conn' => $conn->id]);
    }

    /**
     * Creates a folder or subfolder inside any parent folder on Google Drive.
     */
    public function actionFolderCreate()
    {
        $this->requirePost();
        $req = Yii::$app->request;

        $connId = (int)$req->post('conn_id', 0);
        $parentId = trim((string)$req->post('parent_id', 'root')) ?: 'root';
        $returnFolder = trim((string)$req->post('return_folder', $parentId)) ?: 'root';
        $name = trim((string)$req->post('name', ''));

        $conn = $this->findVisibleConnection($connId);
        $res = GoogleDriveClient::createFolder($conn, $name, $parentId);
        if (!$res['ok']) {
            Yii::$app->session->setFlash('error', $res['error'] ?? 'Não foi possível criar a pasta.');
        } else {
            Yii::$app->session->setFlash('success', 'Pasta "' . $name . '" criada no Google Drive!');
        }

        return $this->redirect(['index', 'conn' => $conn->id, 'folder' => $returnFolder]);
    }

    /**
     * Uploads a file to the current Google Drive folder/subfolder.
     */
    public function actionUpload()
    {
        $this->requirePost();
        $req = Yii::$app->request;

        $connId = (int)$req->post('conn_id', 0);
        $parentId = trim((string)$req->post('parent_id', 'root')) ?: 'root';

        $conn = $this->findVisibleConnection($connId);
        $uploaded = UploadedFile::getInstanceByName('file');
        if ($uploaded === null || empty($uploaded->tempName)) {
            Yii::$app->session->setFlash('error', 'Selecione um arquivo para enviar.');
            return $this->redirect(['index', 'conn' => $conn->id, 'folder' => $parentId]);
        }

        $res = GoogleDriveClient::uploadFile(
            $conn,
            $uploaded->tempName,
            $uploaded->name,
            $uploaded->type ?: 'application/octet-stream',
            $parentId
        );

        if (!$res['ok']) {
            Yii::$app->session->setFlash('error', $res['error'] ?? 'Erro ao enviar arquivo para o Google Drive.');
        } else {
            Yii::$app->session->setFlash('success', 'Arquivo "' . $uploaded->name . '" enviado para o Google Drive!');
        }

        return $this->redirect(['index', 'conn' => $conn->id, 'folder' => $parentId]);
    }

    /**
     * Downloads a file from Google Drive.
     */
    public function actionDownload($conn, $id)
    {
        $connection = $this->findVisibleConnection((int)$conn);
        $res = GoogleDriveClient::downloadFile($connection, (string)$id);
        if (!$res['ok']) {
            Yii::$app->session->setFlash('error', $res['error'] ?? 'Não foi possível baixar o arquivo.');
            return $this->redirect(['index', 'conn' => $connection->id]);
        }

        return Yii::$app->response->sendContentAsFile($res['content'], $res['name'], [
            'mimeType' => $res['mime'],
            'inline' => false,
        ]);
    }

    /**
     * Moves a Google Drive item to trash.
     */
    public function actionDelete()
    {
        $this->requirePost();
        $req = Yii::$app->request;

        $connId = (int)$req->post('conn_id', 0);
        $fileId = trim((string)$req->post('file_id', ''));
        $returnFolder = trim((string)$req->post('return_folder', 'root')) ?: 'root';

        $conn = $this->findVisibleConnection($connId);
        if ($fileId !== '') {
            $res = GoogleDriveClient::trashItem($conn, $fileId);
            if ($res['ok']) {
                Yii::$app->session->setFlash('success', 'Item movido para a lixeira do Google Drive.');
            } else {
                Yii::$app->session->setFlash('error', $res['error'] ?? 'Não foi possível remover o item.');
            }
        }

        return $this->redirect(['index', 'conn' => $conn->id, 'folder' => $returnFolder]);
    }

    /**
     * Removes a saved Google Drive connection.
     */
    public function actionDisconnect()
    {
        $this->requirePost();
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $connId = (int)Yii::$app->request->post('conn_id', 0);
        $conn = $this->findVisibleConnection($connId);

        if (!$conn->canManage($user)) {
            throw new ForbiddenHttpException('Sem permissão para desconectar esta conta.');
        }

        $conn->delete();
        Yii::$app->session->setFlash('success', 'Conexão Google Drive removida.');
        return $this->redirect(['index']);
    }
}
