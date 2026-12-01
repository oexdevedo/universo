<?php

namespace humhub\modules\nextcloud\components;

use humhub\modules\nextcloud\models\NextcloudConnection;

/**
 * Pure-PHP Nextcloud WebDAV + OCS API v2 client over cURL.
 * Supports folder browsing (PROPFIND), uploads (PUT), downloads (GET),
 * folder creation (MKCOL), deletion (DELETE), public links (OCS Share API) & quota checks.
 */
class NextcloudClient
{
    private string $baseUrl;
    private string $username;
    private string $password;
    private string $rootPath;
    private bool $verifySsl;
    private int $timeout = 20;

    public function __construct(
        string $baseUrl,
        string $username,
        string $password,
        string $rootPath = '/',
        bool $verifySsl = true
    ) {
        $this->baseUrl = rtrim(trim($baseUrl), '/');
        $this->username = trim($username);
        $this->password = $password;
        $this->rootPath = NextcloudConnection::normalizePath($rootPath);
        $this->verifySsl = $verifySsl;
    }

    public static function fromConnection(NextcloudConnection $conn): self
    {
        return new self(
            $conn->base_url,
            $conn->username,
            $conn->getPlainPassword(),
            $conn->root_path ?: '/',
            (bool)$conn->verify_ssl
        );
    }

    /**
     * Tests Nextcloud reachability (/status.php), WebDAV credentials (PROPFIND), and user quota (OCS).
     *
     * @return array{ok: bool, message: string, version?: string|null, quota_used?: int|null, quota_total?: int|null, items_count?: int}
     */
    public function testConnection(): array
    {
        if ($this->baseUrl === '' || $this->username === '' || $this->password === '') {
            return ['ok' => false, 'message' => 'Informe a URL do Nextcloud, o usuário e a Senha de App.'];
        }

        // 1. Verify WebDAV auth + root path via PROPFIND Depth: 1 first
        $list = $this->listDirectory('/');
        if (!$list['ok']) {
            return [
                'ok' => false,
                'message' => $list['error'] ?? 'Falha ao autenticar no WebDAV do Nextcloud.',
                'version' => null,
            ];
        }

        // 2. Check /status.php (optional version discovery after auth succeeds)
        $version = null;
        $stResp = $this->request('GET', $this->baseUrl . '/status.php', [], null, false);
        if ($stResp['code'] === 200 && $stResp['body'] !== '') {
            $stJson = json_decode($stResp['body'], true);
            if (is_array($stJson) && !empty($stJson['versionstring'])) {
                $version = (string)$stJson['versionstring'];
            }
        }

        // 3. Optional OCS user quota check
        $quotaUsed = null;
        $quotaTotal = null;
        $ocsUrl = $this->baseUrl . '/ocs/v2.php/cloud/users/' . rawurlencode($this->username) . '?format=json';
        $ocsResp = $this->request('GET', $ocsUrl, ['OCS-APIRequest: true', 'Accept: application/json']);
        if ($ocsResp['code'] === 200 && $ocsResp['body'] !== '') {
            $ocsJson = json_decode($ocsResp['body'], true);
            $q = $ocsJson['ocs']['data']['quota'] ?? null;
            if (is_array($q)) {
                $quotaUsed = isset($q['used']) ? (int)$q['used'] : null;
                $quotaTotal = (isset($q['total']) && (int)$q['total'] > 0)
                    ? (int)$q['total']
                    : ((isset($q['quota']) && (int)$q['quota'] > 0) ? (int)$q['quota'] : null);
            }
        }

        $count = count($list['items']);
        $verLabel = $version ? ('Nextcloud ' . $version) : 'Nextcloud';

        return [
            'ok' => true,
            'message' => "Conectado ao {$verLabel} com sucesso! ({$count} item(ns) encontrados na pasta raiz).",
            'version' => $version,
            'quota_used' => $quotaUsed,
            'quota_total' => $quotaTotal,
            'items_count' => $count,
        ];
    }

    /**
     * Lists files and folders at a path relative to the connection's rootPath.
     *
     * @return array{ok: bool, items: array<int, array<string, mixed>>, error?: string}
     */
    public function listDirectory(string $subPath = '/'): array
    {
        $fullPath = $this->resolveFullPath($subPath);
        $url = $this->buildWebDavUrl($fullPath);

        $propfindBody = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<d:propfind xmlns:d="DAV:" xmlns:oc="http://owncloud.org/ns" xmlns:nc="http://nextcloud.org/ns">'
            . '<d:prop>'
            . '<d:resourcetype/>'
            . '<d:getcontentlength/>'
            . '<d:getcontenttype/>'
            . '<d:getlastmodified/>'
            . '<d:getetag/>'
            . '<oc:size/>'
            . '</d:prop>'
            . '</d:propfind>';

        $resp = $this->request('PROPFIND', $url, [
            'Depth: 1',
            'Content-Type: application/xml; charset=utf-8',
        ], $propfindBody);

        if ($resp['error'] !== '') {
            return ['ok' => false, 'items' => [], 'error' => 'Erro de conexão com o Nextcloud: ' . $resp['error']];
        }
        if ($resp['code'] === 401 || $resp['code'] === 403) {
            return ['ok' => false, 'items' => [], 'error' => 'Acesso negado (HTTP ' . $resp['code'] . '). Verifique o usuário e a Senha de Aplicativo do Nextcloud.'];
        }
        if ($resp['code'] === 429) {
            return ['ok' => false, 'items' => [], 'error' => 'Proteção anti-força-bruta ou limite de requisições do Nextcloud ativado (HTTP 429). Aguarde 1 a 2 minutos e teste novamente conferindo o usuário e a Senha de Aplicativo.'];
        }
        if ($resp['code'] === 404) {
            return ['ok' => false, 'items' => [], 'error' => 'Pasta ou usuário não encontrado no WebDAV do Nextcloud (' . $fullPath . '). Confira o nome de usuário exato nas configurações WebDAV do Nextcloud.'];
        }
        if ($resp['code'] !== 207 && $resp['code'] !== 200) {
            return ['ok' => false, 'items' => [], 'error' => 'Resposta inesperada do servidor Nextcloud (HTTP ' . $resp['code'] . ').'];
        }

        $items = self::parsePropfindXml($resp['body'], $this->username, $this->rootPath, $fullPath);
        return ['ok' => true, 'items' => $items];
    }

    /**
     * Parses a WebDAV PROPFIND 207 Multi-Status XML response cleanly.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function parsePropfindXml(string $xml, string $username, string $rootPath, string $currentFullPath): array
    {
        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $xml !== '' && @$dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded) {
            return [];
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('d', 'DAV:');
        $xpath->registerNamespace('oc', 'http://owncloud.org/ns');

        $davPrefix = '/remote.php/dav/files/' . $username;
        $currentNorm = rtrim(NextcloudConnection::normalizePath($currentFullPath), '/');
        $rootNorm = rtrim(NextcloudConnection::normalizePath($rootPath), '/');

        $items = [];
        $responses = $xpath->query('//d:response');
        if ($responses === false) {
            return [];
        }

        foreach ($responses as $node) {
            $href = trim((string)$xpath->evaluate('string(d:href)', $node));
            if ($href === '') {
                continue;
            }

            $decodedHref = rawurldecode((string)(parse_url($href, PHP_URL_PATH) ?: $href));
            $pos = stripos($decodedHref, $davPrefix);
            $itemFullPath = $pos !== false
                ? substr($decodedHref, $pos + strlen($davPrefix))
                : $decodedHref;
            $itemFullNorm = rtrim(NextcloudConnection::normalizePath($itemFullPath), '/');

            // Skip the directory itself
            if ($itemFullNorm === $currentNorm) {
                continue;
            }

            // Compute path relative to connection's rootPath
            if ($rootNorm !== '' && $rootNorm !== '/' && str_starts_with($itemFullNorm, $rootNorm)) {
                $relPath = substr($itemFullNorm, strlen($rootNorm));
            } else {
                $relPath = $itemFullNorm;
            }
            $relPath = NextcloudConnection::normalizePath($relPath);
            $name = basename($relPath);
            if ($name === '' || $name === '/') {
                continue;
            }

            $isDir = $xpath->query('.//d:resourcetype/d:collection', $node)->length > 0;
            $sizeStr = trim((string)$xpath->evaluate('string(.//d:getcontentlength)', $node));
            if ($sizeStr === '' && $isDir) {
                $sizeStr = trim((string)$xpath->evaluate('string(.//oc:size)', $node));
            }
            $size = is_numeric($sizeStr) ? (int)$sizeStr : 0;
            $mime = trim((string)$xpath->evaluate('string(.//d:getcontenttype)', $node));
            $lastModRaw = trim((string)$xpath->evaluate('string(.//d:getlastmodified)', $node));
            $modifiedAt = $lastModRaw !== '' ? (int)(strtotime($lastModRaw) ?: 0) : 0;
            $etag = trim((string)$xpath->evaluate('string(.//d:getetag)', $node), '"');

            $ext = $isDir ? '' : strtolower((string)pathinfo($name, PATHINFO_EXTENSION));
            $mediaType = $isDir ? 'folder' : self::detectMediaType($ext, $mime);

            $items[] = [
                'name' => $name,
                'path' => $relPath,
                'full_path' => $itemFullNorm ?: '/',
                'is_dir' => $isDir,
                'size' => $size,
                'size_label' => NextcloudConnection::formatBytes($size),
                'mime' => $mime !== '' ? $mime : ($isDir ? 'inode/directory' : 'application/octet-stream'),
                'ext' => $ext,
                'media_type' => $mediaType,
                'icon' => self::iconForType($mediaType),
                'modified_at' => $modifiedAt,
                'modified_label' => $modifiedAt > 0 ? date('d/m/Y H:i', $modifiedAt) : '—',
                'etag' => $etag,
            ];
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['is_dir'] !== $b['is_dir']) {
                return $a['is_dir'] ? -1 : 1;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        return $items;
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function createFolder(string $subPath): array
    {
        $url = $this->buildWebDavUrl($this->resolveFullPath($subPath));
        $resp = $this->request('MKCOL', $url);
        if ($resp['code'] === 201) {
            return ['ok' => true];
        }
        if ($resp['code'] === 405) {
            return ['ok' => false, 'error' => 'Já existe uma pasta ou arquivo com este nome.'];
        }
        return ['ok' => false, 'error' => $resp['error'] ?: ('Não foi possível criar a pasta (HTTP ' . $resp['code'] . ').')];
    }

    /**
     * Streams a local file to Nextcloud via WebDAV PUT.
     *
     * @return array{ok: bool, error?: string}
     */
    public function uploadFile(string $subPath, string $localFilePath, string $mime = 'application/octet-stream'): array
    {
        if (!is_file($localFilePath)) {
            return ['ok' => false, 'error' => 'Arquivo local não encontrado para envio.'];
        }
        $fp = @fopen($localFilePath, 'rb');
        if (!$fp) {
            return ['ok' => false, 'error' => 'Não foi possível ler o arquivo local.'];
        }
        $size = (int)filesize($localFilePath);
        $url = $this->buildWebDavUrl($this->resolveFullPath($subPath));

        $ch = $this->initCurl($url);
        curl_setopt($ch, CURLOPT_PUT, true);
        curl_setopt($ch, CURLOPT_INFILE, $fp);
        curl_setopt($ch, CURLOPT_INFILESIZE, $size);
        curl_setopt($ch, CURLOPT_TIMEOUT, 180);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: ' . $mime,
            'Expect:',
        ]);

        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = (string)curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($err !== '') {
            return ['ok' => false, 'error' => 'Erro ao enviar arquivo ao Nextcloud: ' . $err];
        }
        if (in_array($code, [200, 201, 204], true)) {
            return ['ok' => true];
        }
        return ['ok' => false, 'error' => 'Nextcloud recusou o upload (HTTP ' . $code . ').'];
    }

    /**
     * Downloads a remote Nextcloud file into a local temporary file path.
     *
     * @return array{ok: bool, path?: string, mime?: string, size?: int, error?: string}
     */
    public function downloadToTemp(string $subPath): array
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'ncdl_');
        if ($tmpPath === false) {
            return ['ok' => false, 'error' => 'Não foi possível criar arquivo temporário.'];
        }

        $fp = @fopen($tmpPath, 'wb');
        if (!$fp) {
            @unlink($tmpPath);
            return ['ok' => false, 'error' => 'Não foi possível abrir arquivo temporário para gravação.'];
        }

        $url = $this->buildWebDavUrl($this->resolveFullPath($subPath));
        $ch = $this->initCurl($url);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_TIMEOUT, 180);

        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $mime = (string)(curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'application/octet-stream');
        $err = (string)curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($err !== '' || $code !== 200) {
            @unlink($tmpPath);
            return ['ok' => false, 'error' => $err ?: ('Não foi possível baixar o arquivo (HTTP ' . $code . ').')];
        }

        return [
            'ok' => true,
            'path' => $tmpPath,
            'mime' => trim(explode(';', $mime)[0]) ?: 'application/octet-stream',
            'size' => (int)filesize($tmpPath),
        ];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function deleteItem(string $subPath): array
    {
        $url = $this->buildWebDavUrl($this->resolveFullPath($subPath));
        $resp = $this->request('DELETE', $url);
        if (in_array($resp['code'], [200, 204], true)) {
            return ['ok' => true];
        }
        return ['ok' => false, 'error' => $resp['error'] ?: ('Não foi possível excluir no Nextcloud (HTTP ' . $resp['code'] . ').')];
    }

    /**
     * Creates a public read-only share link via Nextcloud OCS Share API v2.
     *
     * @return array{ok: bool, url?: string, error?: string}
     */
    public function createPublicShare(string $subPath): array
    {
        $fullPath = $this->resolveFullPath($subPath);
        $ocsUrl = $this->baseUrl . '/ocs/v2.php/apps/files_sharing/api/v1/shares?format=json';

        $body = http_build_query([
            'path' => $fullPath,
            'shareType' => 3, // Public link
            'permissions' => 1, // Read-only
        ]);

        $resp = $this->request('POST', $ocsUrl, [
            'OCS-APIRequest: true',
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
        ], $body);

        if ($resp['error'] !== '') {
            return ['ok' => false, 'error' => $resp['error']];
        }

        $json = json_decode($resp['body'], true);
        $shareUrl = (string)($json['ocs']['data']['url'] ?? '');
        if ($shareUrl !== '') {
            return ['ok' => true, 'url' => $shareUrl];
        }

        $ocsMsg = (string)($json['ocs']['meta']['message'] ?? '');
        return [
            'ok' => false,
            'error' => $ocsMsg !== '' ? ('Nextcloud OCS: ' . $ocsMsg) : ('Não foi possível gerar link público (HTTP ' . $resp['code'] . ').'),
        ];
    }

    /**
     * Lists Nextcloud Talk (spreed) conversations/rooms via OCS API v4.
     *
     * @return array{ok: bool, rooms: array<int, array<string, mixed>>, error?: string}
     */
    public function listTalkRooms(): array
    {
        $url = $this->baseUrl . '/ocs/v2.php/apps/spreed/api/v4/room?format=json';
        $resp = $this->request('GET', $url, [
            'OCS-APIRequest: true',
            'Accept: application/json',
        ]);

        if ($resp['error'] !== '') {
            return ['ok' => false, 'rooms' => [], 'error' => 'Erro de conexão com o Nextcloud Talk: ' . $resp['error']];
        }
        if ($resp['code'] === 401 || $resp['code'] === 403) {
            return ['ok' => false, 'rooms' => [], 'error' => 'Acesso negado ao Nextcloud Talk (HTTP ' . $resp['code'] . '). Verifique as credenciais da conexão Nextcloud.'];
        }
        if ($resp['code'] === 404) {
            return ['ok' => false, 'rooms' => [], 'error' => 'O aplicativo Nextcloud Talk (spreed) não está instalado ou habilitado neste servidor Nextcloud.'];
        }
        if ($resp['code'] === 429) {
            return ['ok' => false, 'rooms' => [], 'error' => 'Limite de requisições do Nextcloud (HTTP 429). Aguarde 1 a 2 minutos e tente novamente.'];
        }

        $json = json_decode($resp['body'], true);
        $data = $json['ocs']['data'] ?? null;
        if ($resp['code'] !== 200 || !is_array($data)) {
            return ['ok' => false, 'rooms' => [], 'error' => 'Não foi possível carregar salas do Nextcloud Talk (HTTP ' . $resp['code'] . ').'];
        }

        $typeLabels = [
            1 => '1:1',
            2 => 'Grupo',
            3 => 'Pública (Link)',
            4 => 'Sistema',
        ];

        $rooms = [];
        foreach ($data as $r) {
            if (!is_array($r) || empty($r['token'])) {
                continue;
            }
            $token = (string)$r['token'];
            $type = (int)($r['type'] ?? 2);
            $lastAct = (int)($r['lastActivity'] ?? 0);
            $rooms[] = [
                'token' => $token,
                'name' => (string)($r['displayName'] ?? $r['name'] ?? ('Sala ' . $token)),
                'type' => $type,
                'type_label' => $typeLabels[$type] ?? 'Sala',
                'has_call' => !empty($r['hasCall']),
                'unread' => (int)($r['unreadMessages'] ?? 0),
                'last_activity' => $lastAct,
                'last_activity_label' => $lastAct > 0 ? date('d/m H:i', $lastAct) : 'Agora',
                'url' => $this->baseUrl . '/call/' . rawurlencode($token),
            ];
        }

        usort($rooms, static function (array $a, array $b): int {
            if ($a['has_call'] !== $b['has_call']) {
                return $a['has_call'] ? -1 : 1;
            }
            return $b['last_activity'] <=> $a['last_activity'];
        });

        return ['ok' => true, 'rooms' => $rooms];
    }

    /**
     * Creates a new Nextcloud Talk video call room via OCS API v4.
     * roomType: 3 = Public (shareable link), 2 = Group.
     *
     * @return array{ok: bool, token?: string, name?: string, url?: string, error?: string}
     */
    public function createTalkRoom(string $roomName, int $roomType = 3): array
    {
        $roomName = trim($roomName);
        if ($roomName === '') {
            $roomName = 'Reunião ' . date('d/m H:i');
        }
        $roomType = in_array($roomType, [2, 3], true) ? $roomType : 3;

        $url = $this->baseUrl . '/ocs/v2.php/apps/spreed/api/v4/room?format=json';
        $payload = http_build_query([
            'roomType' => $roomType,
            'roomName' => $roomName,
        ]);

        $resp = $this->request('POST', $url, [
            'OCS-APIRequest: true',
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
        ], $payload);

        if ($resp['error'] !== '') {
            return ['ok' => false, 'error' => 'Erro ao criar sala no Nextcloud Talk: ' . $resp['error']];
        }
        if ($resp['code'] === 404) {
            return ['ok' => false, 'error' => 'O aplicativo Nextcloud Talk não está instalado neste servidor.'];
        }
        if ($resp['code'] === 429) {
            return ['ok' => false, 'error' => 'Proteção anti-força-bruta do Nextcloud (HTTP 429). Aguarde 1 a 2 minutos.'];
        }

        $json = json_decode($resp['body'], true);
        $token = (string)($json['ocs']['data']['token'] ?? '');
        if (($resp['code'] === 200 || $resp['code'] === 201) && $token !== '') {
            $displayName = (string)($json['ocs']['data']['displayName'] ?? $roomName);
            return [
                'ok' => true,
                'token' => $token,
                'name' => $displayName,
                'url' => $this->baseUrl . '/call/' . rawurlencode($token),
            ];
        }

        $ocsMsg = (string)($json['ocs']['meta']['message'] ?? '');
        return [
            'ok' => false,
            'error' => $ocsMsg !== '' ? ('Nextcloud Talk: ' . $ocsMsg) : ('Não foi possível criar sala no Nextcloud Talk (HTTP ' . $resp['code'] . ').'),
        ];
    }

    public function resolveFullPath(string $subPath): string
    {
        $sub = NextcloudConnection::normalizePath($subPath);
        if ($this->rootPath === '/' || $this->rootPath === '') {
            return $sub;
        }
        if ($sub === '/') {
            return $this->rootPath;
        }
        return rtrim($this->rootPath, '/') . $sub;
    }

    private function buildWebDavUrl(string $fullPath): string
    {
        $segments = array_values(array_filter(explode('/', $fullPath), static fn($s) => $s !== ''));
        $encoded = implode('/', array_map('rawurlencode', $segments));
        $base = $this->baseUrl . '/remote.php/dav/files/' . rawurlencode($this->username);
        return $encoded !== '' ? ($base . '/' . $encoded) : ($base . '/');
    }

    /**
     * @param string[] $headers
     * @return array{code: int, body: string, error: string}
     */
    private function request(string $method, string $url, array $headers = [], ?string $body = null, bool $withAuth = true): array
    {
        $ch = $this->initCurl($url, $withAuth);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $respBody = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = (string)curl_error($ch);
        curl_close($ch);

        return [
            'code' => $code,
            'body' => is_string($respBody) ? $respBody : '',
            'error' => $err,
        ];
    }

    private function initCurl(string $url, bool $withAuth = true)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySsl ? 2 : 0);
        curl_setopt($ch, CURLOPT_USERAGENT, 'HumHub-Nextcloud-Bridge/1.0');
        if ($withAuth) {
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_USERPWD, $this->username . ':' . $this->password);
        }
        return $ch;
    }

    private static function detectMediaType(string $ext, string $mime): string
    {
        if (str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif'], true)) {
            return 'image';
        }
        if (str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'webm', 'mov', 'mkv', 'm4v', 'avi'], true)) {
            return 'video';
        }
        if (str_starts_with($mime, 'audio/') || in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'flac'], true)) {
            return 'audio';
        }
        if ($ext === 'pdf' || $mime === 'application/pdf') {
            return 'pdf';
        }
        if (in_array($ext, ['xls', 'xlsx', 'ods', 'csv'], true)) {
            return 'sheet';
        }
        if (in_array($ext, ['doc', 'docx', 'odt', 'rtf', 'txt', 'md', 'ppt', 'pptx'], true)) {
            return 'doc';
        }
        if (in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'], true)) {
            return 'archive';
        }
        return 'file';
    }

    private static function iconForType(string $type): string
    {
        return match ($type) {
            'folder' => 'fa-folder',
            'image' => 'fa-file-image-o',
            'video' => 'fa-file-video-o',
            'audio' => 'fa-file-audio-o',
            'pdf' => 'fa-file-pdf-o',
            'sheet' => 'fa-file-excel-o',
            'doc' => 'fa-file-text-o',
            'archive' => 'fa-file-archive-o',
            default => 'fa-file-o',
        };
    }
}
