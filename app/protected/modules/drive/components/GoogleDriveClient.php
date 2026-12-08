<?php

namespace humhub\modules\drive\components;

use humhub\modules\drive\models\DriveGoogleConnection;

/**
 * Lightweight Google Drive API v3 & OAuth2 client using native PHP cURL.
 */
class GoogleDriveClient
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    public const API_BASE = 'https://www.googleapis.com/drive/v3';
    public const UPLOAD_BASE = 'https://www.googleapis.com/upload/drive/v3';
    public const FOLDER_MIME = 'application/vnd.google-apps.folder';

    public const SCOPES = [
        'https://www.googleapis.com/auth/drive',
    ];

    /**
     * Builds the Google OAuth2 consent screen URL.
     */
    public static function buildAuthUrl(DriveGoogleConnection $conn, string $redirectUri, string $state): string
    {
        $params = [
            'client_id' => $conn->getEffectiveClientId(),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ];
        return self::AUTH_URL . '?' . http_build_query($params);
    }

    /**
     * Exchanges an authorization code for access + refresh tokens and persists them.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function exchangeCode(DriveGoogleConnection $conn, string $code, string $redirectUri): array
    {
        $res = self::httpRequest('POST', self::TOKEN_URL, [
            'Content-Type: application/x-www-form-urlencoded',
        ], http_build_query([
            'code' => $code,
            'client_id' => $conn->getEffectiveClientId(),
            'client_secret' => $conn->getEffectiveClientSecret(),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]));

        if (!$res['ok']) {
            $err = self::extractApiError($res['body'], $res['error'] ?: 'Falha ao trocar código OAuth.');
            $conn->status = DriveGoogleConnection::STATUS_ERROR;
            $conn->last_error = mb_substr($err, 0, 480);
            $conn->save(false);
            return ['ok' => false, 'error' => $err];
        }

        $data = json_decode($res['body'], true);
        if (!is_array($data) || empty($data['access_token'])) {
            $err = 'Resposta inválida do Google OAuth (access_token ausente).';
            $conn->status = DriveGoogleConnection::STATUS_ERROR;
            $conn->last_error = $err;
            $conn->save(false);
            return ['ok' => false, 'error' => $err];
        }

        $conn->setAccessToken((string)$data['access_token']);
        if (!empty($data['refresh_token'])) {
            $conn->setRefreshToken((string)$data['refresh_token']);
        }
        $expiresIn = max(60, (int)($data['expires_in'] ?? 3600));
        $conn->token_expires_at = time() + $expiresIn;
        $conn->status = DriveGoogleConnection::STATUS_CONNECTED;
        $conn->last_error = null;

        // Fetch Google account email
        $about = self::fetchAbout($conn);
        if (!empty($about['email'])) {
            $conn->google_email = $about['email'];
        }
        $conn->save(false);

        return ['ok' => true];
    }

    /**
     * Ensures a valid non-expired access token, refreshing automatically when needed.
     *
     * @return array{ok:bool, token?:string, error?:string}
     */
    public static function ensureValidToken(DriveGoogleConnection $conn): array
    {
        $token = $conn->getAccessToken();
        if ($token !== '' && !$conn->isTokenExpired()) {
            return ['ok' => true, 'token' => $token];
        }

        $refresh = $conn->getRefreshToken();
        if ($refresh === '') {
            return ['ok' => false, 'error' => 'Sessão do Google Drive expirada. Reconecte sua conta Google.'];
        }

        $res = self::httpRequest('POST', self::TOKEN_URL, [
            'Content-Type: application/x-www-form-urlencoded',
        ], http_build_query([
            'client_id' => $conn->getEffectiveClientId(),
            'client_secret' => $conn->getEffectiveClientSecret(),
            'refresh_token' => $refresh,
            'grant_type' => 'refresh_token',
        ]));

        if (!$res['ok']) {
            $err = self::extractApiError($res['body'], 'Não foi possível renovar o token do Google Drive.');
            $conn->status = DriveGoogleConnection::STATUS_ERROR;
            $conn->last_error = mb_substr($err, 0, 480);
            $conn->save(false);
            return ['ok' => false, 'error' => $err];
        }

        $data = json_decode($res['body'], true);
        if (!is_array($data) || empty($data['access_token'])) {
            return ['ok' => false, 'error' => 'Falha ao renovar access_token do Google.'];
        }

        $newToken = (string)$data['access_token'];
        $conn->setAccessToken($newToken);
        $conn->token_expires_at = time() + max(60, (int)($data['expires_in'] ?? 3600));
        $conn->status = DriveGoogleConnection::STATUS_CONNECTED;
        $conn->last_error = null;
        $conn->save(false);

        return ['ok' => true, 'token' => $newToken];
    }

    /**
     * Fetches connected Google account metadata.
     */
    public static function fetchAbout(DriveGoogleConnection $conn): array
    {
        $tk = self::ensureValidToken($conn);
        if (!$tk['ok']) {
            return [];
        }
        $url = self::API_BASE . '/about?fields=user(displayName,emailAddress),storageQuota(limit,usage)';
        $res = self::httpRequest('GET', $url, [
            'Authorization: Bearer ' . $tk['token'],
            'Accept: application/json',
        ]);
        if (!$res['ok']) {
            return [];
        }
        $json = json_decode($res['body'], true);
        return [
            'email' => (string)($json['user']['emailAddress'] ?? ''),
            'name' => (string)($json['user']['displayName'] ?? ''),
            'usage' => (int)($json['storageQuota']['usage'] ?? 0),
            'limit' => (int)($json['storageQuota']['limit'] ?? 0),
        ];
    }

    /**
     * Lists folders and files inside a Google Drive folder (or global search when $q is set).
     *
     * @return array{ok:bool, folders:array, files:array, error?:string}
     */
    public static function listFolder(DriveGoogleConnection $conn, string $folderId = 'root', string $q = ''): array
    {
        $tk = self::ensureValidToken($conn);
        if (!$tk['ok']) {
            return ['ok' => false, 'folders' => [], 'files' => [], 'error' => $tk['error']];
        }

        $folderId = trim($folderId) !== '' ? trim($folderId) : 'root';
        $safeFolder = str_replace("'", "\\'", $folderId);
        $queryParts = ['trashed = false'];

        if (trim($q) !== '') {
            $safeQ = str_replace(["\\", "'"], ["\\\\", "\\'"], trim($q));
            $queryParts[] = "name contains '{$safeQ}'";
        } else {
            $queryParts[] = "'{$safeFolder}' in parents";
        }

        $params = [
            'q' => implode(' and ', $queryParts),
            'pageSize' => 100,
            'orderBy' => 'folder,name_natural',
            'fields' => 'files(id,name,mimeType,size,modifiedTime,webViewLink,iconLink,parents)',
            'supportsAllDrives' => 'true',
            'includeItemsFromAllDrives' => 'true',
        ];

        $url = self::API_BASE . '/files?' . http_build_query($params);
        $res = self::httpRequest('GET', $url, [
            'Authorization: Bearer ' . $tk['token'],
            'Accept: application/json',
        ]);

        if (!$res['ok']) {
            $err = self::extractApiError($res['body'], $res['error'] ?: 'Erro ao listar arquivos do Google Drive.');
            return ['ok' => false, 'folders' => [], 'files' => [], 'error' => $err];
        }

        $json = json_decode($res['body'], true);
        $items = is_array($json['files'] ?? null) ? $json['files'] : [];

        $folders = [];
        $files = [];
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }
            if (($item['mimeType'] ?? '') === self::FOLDER_MIME) {
                $folders[] = $item;
            } else {
                $files[] = $item;
            }
        }

        return ['ok' => true, 'folders' => $folders, 'files' => $files];
    }

    /**
     * Fetches single file/folder metadata.
     */
    public static function getItemMeta(DriveGoogleConnection $conn, string $fileId): ?array
    {
        $tk = self::ensureValidToken($conn);
        if (!$tk['ok']) {
            return null;
        }
        $url = self::API_BASE . '/files/' . rawurlencode($fileId)
            . '?fields=id,name,mimeType,size,modifiedTime,webViewLink,parents&supportsAllDrives=true';
        $res = self::httpRequest('GET', $url, [
            'Authorization: Bearer ' . $tk['token'],
            'Accept: application/json',
        ]);
        if (!$res['ok']) {
            return null;
        }
        $json = json_decode($res['body'], true);
        return is_array($json) && !empty($json['id']) ? $json : null;
    }

    /**
     * Builds breadcrumb trail from root down to $folderId (up to 10 levels).
     *
     * @return array<int, array{id:string, name:string}>
     */
    public static function getBreadcrumbs(DriveGoogleConnection $conn, string $folderId, string $rootId = 'root'): array
    {
        $folderId = trim($folderId) ?: 'root';
        $rootId = trim($rootId) ?: 'root';
        if ($folderId === $rootId || $folderId === 'root') {
            return [];
        }

        $chain = [];
        $seen = [];
        $cursor = $folderId;
        $depth = 0;

        while ($cursor !== '' && $cursor !== $rootId && $cursor !== 'root' && !isset($seen[$cursor]) && $depth < 10) {
            $seen[$cursor] = true;
            $meta = self::getItemMeta($conn, $cursor);
            if ($meta === null) {
                break;
            }
            $chain[] = [
                'id' => (string)$meta['id'],
                'name' => (string)($meta['name'] ?? 'Pasta'),
            ];
            $parents = is_array($meta['parents'] ?? null) ? $meta['parents'] : [];
            $cursor = !empty($parents[0]) ? (string)$parents[0] : '';
            $depth++;
        }

        return array_reverse($chain);
    }

    /**
     * Creates a folder or subfolder inside $parentId on Google Drive.
     *
     * @return array{ok:bool, folder?:array, error?:string}
     */
    public static function createFolder(DriveGoogleConnection $conn, string $name, string $parentId = 'root'): array
    {
        $tk = self::ensureValidToken($conn);
        if (!$tk['ok']) {
            return ['ok' => false, 'error' => $tk['error']];
        }

        $name = trim($name);
        if ($name === '') {
            return ['ok' => false, 'error' => 'Informe o nome da pasta.'];
        }
        $parentId = trim($parentId) !== '' ? trim($parentId) : 'root';

        $payload = json_encode([
            'name' => $name,
            'mimeType' => self::FOLDER_MIME,
            'parents' => [$parentId],
        ], JSON_UNESCAPED_UNICODE);

        $url = self::API_BASE . '/files?fields=id,name,mimeType,parents,webViewLink&supportsAllDrives=true';
        $res = self::httpRequest('POST', $url, [
            'Authorization: Bearer ' . $tk['token'],
            'Content-Type: application/json; charset=UTF-8',
            'Accept: application/json',
        ], (string)$payload);

        if (!$res['ok']) {
            return ['ok' => false, 'error' => self::extractApiError($res['body'], 'Não foi possível criar a pasta no Google Drive.')];
        }

        $json = json_decode($res['body'], true);
        return ['ok' => true, 'folder' => is_array($json) ? $json : []];
    }

    /**
     * Uploads a local file into $parentId on Google Drive using multipart upload.
     *
     * @return array{ok:bool, file?:array, error?:string}
     */
    public static function uploadFile(
        DriveGoogleConnection $conn,
        string $filePath,
        string $fileName,
        string $mimeType = 'application/octet-stream',
        string $parentId = 'root'
    ): array {
        $tk = self::ensureValidToken($conn);
        if (!$tk['ok']) {
            return ['ok' => false, 'error' => $tk['error']];
        }

        if (!is_file($filePath) || !is_readable($filePath)) {
            return ['ok' => false, 'error' => 'Arquivo temporário não encontrado para envio.'];
        }

        $parentId = trim($parentId) !== '' ? trim($parentId) : 'root';
        $metadata = json_encode([
            'name' => $fileName,
            'parents' => [$parentId],
        ], JSON_UNESCAPED_UNICODE);

        $boundary = 'humhub_gdrive_' . bin2hex(random_bytes(8));
        $fileContent = file_get_contents($filePath);
        if ($fileContent === false) {
            return ['ok' => false, 'error' => 'Não foi possível ler o arquivo enviado.'];
        }

        $body = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . $metadata . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: " . ($mimeType ?: 'application/octet-stream') . "\r\n\r\n"
            . $fileContent . "\r\n"
            . "--{$boundary}--";

        $url = self::UPLOAD_BASE . '/files?uploadType=multipart&fields=id,name,mimeType,size,webViewLink&supportsAllDrives=true';
        $res = self::httpRequest('POST', $url, [
            'Authorization: Bearer ' . $tk['token'],
            'Content-Type: multipart/related; boundary=' . $boundary,
            'Accept: application/json',
        ], $body, 120);

        if (!$res['ok']) {
            return ['ok' => false, 'error' => self::extractApiError($res['body'], 'Falha ao enviar arquivo para o Google Drive.')];
        }

        $json = json_decode($res['body'], true);
        return ['ok' => true, 'file' => is_array($json) ? $json : []];
    }

    /**
     * Downloads a file from Google Drive (exports Google Workspace Docs/Sheets/Slides to PDF).
     *
     * @return array{ok:bool, content?:string, name?:string, mime?:string, error?:string}
     */
    public static function downloadFile(DriveGoogleConnection $conn, string $fileId): array
    {
        $tk = self::ensureValidToken($conn);
        if (!$tk['ok']) {
            return ['ok' => false, 'error' => $tk['error']];
        }

        $meta = self::getItemMeta($conn, $fileId);
        if ($meta === null) {
            return ['ok' => false, 'error' => 'Arquivo não encontrado no Google Drive.'];
        }

        $mime = (string)($meta['mimeType'] ?? 'application/octet-stream');
        $name = (string)($meta['name'] ?? 'arquivo');

        if (strpos($mime, 'application/vnd.google-apps.') === 0) {
            $url = self::API_BASE . '/files/' . rawurlencode($fileId) . '/export?mimeType=application/pdf';
            $mime = 'application/pdf';
            if (!preg_match('/\.pdf$/i', $name)) {
                $name .= '.pdf';
            }
        } else {
            $url = self::API_BASE . '/files/' . rawurlencode($fileId) . '?alt=media&supportsAllDrives=true';
        }

        $res = self::httpRequest('GET', $url, [
            'Authorization: Bearer ' . $tk['token'],
        ], null, 120);

        if (!$res['ok']) {
            return ['ok' => false, 'error' => self::extractApiError($res['body'], 'Falha ao baixar arquivo do Google Drive.')];
        }

        return [
            'ok' => true,
            'content' => $res['body'],
            'name' => $name,
            'mime' => $mime,
        ];
    }

    /**
     * Moves a file or folder to Google Drive trash.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function trashItem(DriveGoogleConnection $conn, string $fileId): array
    {
        $tk = self::ensureValidToken($conn);
        if (!$tk['ok']) {
            return ['ok' => false, 'error' => $tk['error']];
        }

        $url = self::API_BASE . '/files/' . rawurlencode($fileId) . '?supportsAllDrives=true';
        $res = self::httpRequest('PATCH', $url, [
            'Authorization: Bearer ' . $tk['token'],
            'Content-Type: application/json; charset=UTF-8',
            'Accept: application/json',
        ], json_encode(['trashed' => true]));

        if (!$res['ok']) {
            return ['ok' => false, 'error' => self::extractApiError($res['body'], 'Não foi possível mover o item para a lixeira.')];
        }
        return ['ok' => true];
    }

    /**
     * Formats byte size for human display.
     */
    public static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return ($i === 0 ? (string)$bytes : number_format($val, 1, ',', '.')) . ' ' . $units[$i];
    }

    /**
     * @return array{ok:bool, status:int, body:string, error:string}
     */
    private static function httpRequest(
        string $method,
        string $url,
        array $headers = [],
        ?string $body = null,
        int $timeout = 30
    ): array {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 12);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false) {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => $err ?: 'Erro de rede cURL'];
        }

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => (string)$resp,
            'error' => $status >= 400 ? "HTTP {$status}" : '',
        ];
    }

    private static function extractApiError(string $body, string $fallback): string
    {
        $json = json_decode($body, true);
        if (is_array($json)) {
            if (!empty($json['error_description'])) {
                return (string)$json['error_description'];
            }
            if (!empty($json['error']['message'])) {
                return (string)$json['error']['message'];
            }
            if (is_string($json['error'] ?? null)) {
                return $json['error'];
            }
        }
        return $fallback;
    }
}
