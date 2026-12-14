<?php

namespace humhub\modules\mentoria\components;

use humhub\modules\finance\components\TutuApiClient;
use humhub\modules\mentoria\models\MentoriaSchema;
use humhub\modules\mentoria\models\MentoriaStudent;
use humhub\modules\mentoria\Module;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\Password as UserPassword;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use Yii;

/**
 * Sincroniza usuários do sistema Tutu (via API) para:
 * 1) Contas de usuário na plataforma educacional (HumHub User + Profile)
 * 2) Cadastros de alunos no módulo Mentoria EX Devedor (com 16 encontros)
 *
 * Também gerencia a configuração do Supabase Auth (URL + Anon Key) para
 * permitir que os alunos façam login usando a mesma senha do Tutu.
 */
class TutuStudentSyncService
{
    public const DEFAULT_SUPABASE_URL = 'https://ucdcjqvggqvjfkhpumdg.supabase.co';
    public const SETTING_SUPABASE_URL = 'tutu_supabase_url';
    public const SETTING_SUPABASE_ANON_ENC = 'tutu_supabase_anon_key_enc';
    public const SETTING_LAST_SYNC_AT = 'mentoria_tutu_sync_at';
    public const SETTING_LAST_SYNC_STATUS = 'mentoria_tutu_sync_status';

    /**
     * @return array{
     *   api_configured: bool,
     *   api_url: string,
     *   users_endpoint: string,
     *   supabase_url: string,
     *   has_anon_key: bool,
     *   anon_key: string,
     *   last_sync_at: int,
     *   last_sync_status: string
     * }
     */
    public static function loadAuthConfig(): array
    {
        $apiCfg = class_exists(TutuApiClient::class) ? TutuApiClient::loadConfig() : [
            'is_configured' => false,
            'api_url' => '',
            'users_endpoint' => '/users',
            'auth_mode' => 'x-api-key',
            'token' => '',
            'verify_ssl' => true,
        ];

        $settings = Yii::$app->getModule('finance') ? Yii::$app->getModule('finance')->settings : Yii::$app->settings;
        $supabaseUrl = trim((string)$settings->get(self::SETTING_SUPABASE_URL, ''));
        if ($supabaseUrl === '' && !empty($apiCfg['api_url'])) {
            $parsed = parse_url((string)$apiCfg['api_url']);
            if (!empty($parsed['scheme']) && !empty($parsed['host'])) {
                $supabaseUrl = $parsed['scheme'] . '://' . $parsed['host'];
            }
        }
        if ($supabaseUrl === '') {
            $supabaseUrl = self::DEFAULT_SUPABASE_URL;
        }
        $supabaseUrl = rtrim($supabaseUrl, '/');

        $anonEnc = (string)$settings->get(self::SETTING_SUPABASE_ANON_ENC, '');
        $anonKey = ($anonEnc !== '' && class_exists(TutuApiClient::class))
            ? TutuApiClient::decryptToken($anonEnc)
            : '';

        return [
            'api_configured' => !empty($apiCfg['is_configured']),
            'api_url' => (string)($apiCfg['api_url'] ?? ''),
            'users_endpoint' => (string)($apiCfg['users_endpoint'] ?? '/users'),
            'auth_mode' => (string)($apiCfg['auth_mode'] ?? 'x-api-key'),
            'token' => (string)($apiCfg['token'] ?? ''),
            'verify_ssl' => (bool)($apiCfg['verify_ssl'] ?? true),
            'supabase_url' => $supabaseUrl,
            'has_anon_key' => $anonKey !== '',
            'anon_key' => $anonKey,
            'last_sync_at' => (int)$settings->get(self::SETTING_LAST_SYNC_AT, 0),
            'last_sync_status' => (string)$settings->get(self::SETTING_LAST_SYNC_STATUS, ''),
        ];
    }

    public static function saveAuthConfig(string $supabaseUrl, string $plainAnonKey = ''): void
    {
        $supabaseUrl = rtrim(trim($supabaseUrl), '/');
        if ($supabaseUrl !== '' && !preg_match('#^https?://#i', $supabaseUrl)) {
            $supabaseUrl = 'https://' . $supabaseUrl;
        }
        if (class_exists(TutuApiClient::class)) {
            if ($supabaseUrl !== '') {
                TutuApiClient::saveSetting(self::SETTING_SUPABASE_URL, $supabaseUrl);
            }
            if (trim($plainAnonKey) !== '') {
                TutuApiClient::saveSetting(self::SETTING_SUPABASE_ANON_ENC, TutuApiClient::encryptToken(trim($plainAnonKey)));
            }
        }
    }

    /**
     * Consulta a API do Tutu (/users), cria contas de acesso na plataforma educacional
     * (HumHub User) e cadastra/atualiza todos como alunos na Mentoria EX Devedor.
     *
     * @return array{
     *   ok: bool,
     *   message: string,
     *   total_fetched?: int,
     *   users_created?: int,
     *   users_existing?: int,
     *   students_created?: int,
     *   students_updated?: int
     * }
     */
    public static function syncFromTutuApi(int $actorUserId, bool $createPlatformUsers = true, bool $createMentoriaStudents = true): array
    {
        MentoriaSchema::ensureTables();

        if (!class_exists(TutuApiClient::class)) {
            return ['ok' => false, 'message' => 'O cliente da API do Tutu (módulo finance) não está disponível.'];
        }

        $cfg = TutuApiClient::loadConfig();
        $rawUsers = [];

        if (!empty($cfg['is_configured'])) {
            $url = rtrim((string)$cfg['api_url'], '/') . '/' . ltrim((string)($cfg['users_endpoint'] ?: '/users'), '/');
            if (!str_contains($url, 'limit=')) {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'limit=500';
            }

            $resp = self::httpGetJson($url, (string)$cfg['auth_mode'], (string)$cfg['token'], (bool)$cfg['verify_ssl']);
            if ($resp['error'] !== '' || $resp['code'] < 200 || $resp['code'] >= 300) {
                $msg = $resp['error'] !== ''
                    ? ('Erro ao conectar na API do Tutu: ' . $resp['error'])
                    : ('API do Tutu respondeu HTTP ' . $resp['code']);
                return ['ok' => false, 'message' => $msg];
            }

            $decoded = json_decode($resp['body'], true);
            if (!is_array($decoded)) {
                return ['ok' => false, 'message' => 'Resposta inválida (não JSON) da API de usuários do Tutu.'];
            }
            $rawUsers = TutuApiClient::extractUsers($decoded);

            // Atualiza snapshot local compartilhado com /tutu
            @file_put_contents(
                Yii::getAlias('@runtime/tutu_users_snapshot.json'),
                json_encode([
                    'synced_at' => time(),
                    'resumo' => $decoded['resumo'] ?? null,
                    'paginacao' => $decoded['paginacao'] ?? null,
                    'items' => $rawUsers,
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );
        } else {
            // Fallback: tenta usar snapshot já salvo se a API não estiver configurada
            $snap = TutuApiClient::loadUsersSnapshot();
            if (!empty($snap['items']) && is_array($snap['items'])) {
                $rawUsers = $snap['items'];
            } else {
                return ['ok' => false, 'message' => 'Configure a URL e o Token da API do Tutu antes de sincronizar os alunos.'];
            }
        }

        $usersCreated = 0;
        $usersExisting = 0;
        $studentsCreated = 0;
        $studentsUpdated = 0;
        $skipped = 0;

        foreach ($rawUsers as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $email = strtolower(trim((string)($raw['email'] ?? $raw['mail'] ?? '')));
            $name = trim((string)($raw['name'] ?? $raw['full_name'] ?? $raw['nome'] ?? $raw['username'] ?? ''));
            $phone = trim((string)($raw['whatsapp'] ?? $raw['phone'] ?? $raw['telefone'] ?? $raw['celular'] ?? ''));
            $doc = trim((string)($raw['document'] ?? $raw['cpf'] ?? $raw['cnpj'] ?? ''));

            if ($name === '' && $email !== '') {
                $name = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0]));
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            if ($createPlatformUsers) {
                $uRes = self::ensureHumHubUser($email, $name, $phone);
                if ($uRes['created']) {
                    $usersCreated++;
                } elseif ($uRes['user'] !== null) {
                    $usersExisting++;
                }
            }

            if ($createMentoriaStudents) {
                $sRes = self::upsertMentoriaStudent($email, $name, $phone, $doc, $raw, $actorUserId);
                if ($sRes === 'created') {
                    $studentsCreated++;
                } elseif ($sRes === 'updated') {
                    $studentsUpdated++;
                }
            }
        }

        $summary = sprintf(
            'Tutu sincronizado (%d lidos): %d conta(s) criada(s) na plataforma (%d já existiam) • %d aluno(s) novo(s) na Mentoria (%d atualizado(s)).',
            count($rawUsers),
            $usersCreated,
            $usersExisting,
            $studentsCreated,
            $studentsUpdated
        );

        TutuApiClient::saveSetting(self::SETTING_LAST_SYNC_AT, (string)time());
        TutuApiClient::saveSetting(self::SETTING_LAST_SYNC_STATUS, $summary);

        return [
            'ok' => true,
            'message' => $summary,
            'total_fetched' => count($rawUsers),
            'users_created' => $usersCreated,
            'users_existing' => $usersExisting,
            'students_created' => $studentsCreated,
            'students_updated' => $studentsUpdated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Garante que exista um usuário HumHub ativo para o e-mail informado.
     *
     * @return array{user: ?User, created: bool}
     */
    public static function ensureHumHubUser(string $email, string $fullName = '', string $phone = '', ?string $syncPlainPassword = null): array
    {
        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['user' => null, 'created' => false];
        }

        $user = User::find()->where(['email' => $email])->one();
        $created = false;

        if ($user === null) {
            $user = new User();
            $user->email = $email;
            $user->username = self::generateUniqueUsername($email, $fullName);
            $user->status = User::STATUS_ENABLED;
            $user->visibility = User::VISIBILITY_REGISTERED_ONLY;
            $user->language = 'pt-BR';

            if (!$user->save()) {
                // Fallback com username aleatório se houver colisão de regra
                $user->username = 'aluno_' . substr(md5($email . microtime(true)), 0, 10);
                if (!$user->save(false)) {
                    return ['user' => null, 'created' => false];
                }
            }

            // Preenche Profile (nome/sobrenome/telefone)
            $profile = $user->profile;
            if ($profile === null) {
                $profile = new Profile();
                $profile->user_id = $user->id;
            }
            $nameParts = preg_split('/\s+/', trim($fullName !== '' ? $fullName : explode('@', $email)[0])) ?: ['Aluno'];
            $first = array_shift($nameParts);
            $last = implode(' ', $nameParts);
            $profile->firstname = mb_substr((string)$first, 0, 100);
            $profile->lastname = mb_substr($last !== '' ? $last : 'Mentoria', 0, 100);
            if ($phone !== '' && $profile->hasAttribute('phone_private')) {
                $profile->phone_private = mb_substr($phone, 0, 60);
            }
            $profile->save(false);

            // Adiciona ao grupo padrão do HumHub para liberar acesso normal à plataforma
            $defaultGroup = Group::find()->where(['is_default_group' => 1])->one()
                ?: Group::find()->orderBy(['id' => SORT_ASC])->one();
            if ($defaultGroup !== null) {
                try {
                    $defaultGroup->addUser($user);
                } catch (\Throwable $e) {
                }
            }

            $created = true;
        }

        // Se o aluno acabou de autenticar com sucesso no Tutu (Supabase),
        // sincroniza o hash da senha localmente para logins instantâneos.
        if ($syncPlainPassword !== null && $syncPlainPassword !== '') {
            self::syncLocalPassword($user, $syncPlainPassword);
        }

        return ['user' => $user, 'created' => $created];
    }

    public static function syncLocalPassword(User $user, string $plainPassword): void
    {
        try {
            $pw = $user->currentPassword;
            if ($pw === null) {
                $pw = new UserPassword();
                $pw->user_id = $user->id;
            }
            $pw->setPassword($plainPassword);
            $pw->save(false);
        } catch (\Throwable $e) {
            Yii::warning('Falha ao sincronizar senha local do usuário #' . $user->id . ': ' . $e->getMessage(), 'mentoria');
        }
    }

    private static function upsertMentoriaStudent(
        string $email,
        string $name,
        string $phone,
        string $doc,
        array $raw,
        int $actorUserId
    ): string {
        $student = MentoriaStudent::find()->where(['email' => $email])->one();
        if ($student === null && $phone !== '') {
            $student = MentoriaStudent::find()->where(['or', ['whatsapp' => $phone], ['phone' => $phone]])->one();
        }

        $isNew = ($student === null);
        if ($isNew) {
            $student = new MentoriaStudent();
            $student->mentor_id = $actorUserId > 0 ? $actorUserId : 1;
            $student->created_by = $actorUserId > 0 ? $actorUserId : 1;
            $student->status = Module::STATUS_ACTIVE;
            $student->contract_months = 10;
            $createdAtRaw = (string)($raw['created_at'] ?? $raw['criado_em'] ?? '');
            $startTs = $createdAtRaw !== '' ? strtotime($createdAtRaw) : false;
            $student->start_date = $startTs ? date('Y-m-d', $startTs) : date('Y-m-d');
            $student->contract_end_date = date('Y-m-d', strtotime($student->start_date . ' +10 months'));
        }

        $student->name = mb_substr($name, 0, 160);
        $student->email = mb_substr($email, 0, 160);
        if ($phone !== '') {
            $student->whatsapp = mb_substr($phone, 0, 60);
            if (empty($student->phone)) {
                $student->phone = mb_substr($phone, 0, 60);
            }
        }
        if ($doc !== '' && empty($student->cpf_cnpj)) {
            $student->cpf_cnpj = mb_substr($doc, 0, 40);
        }
        $plan = trim((string)($raw['plano'] ?? $raw['plan'] ?? ''));
        if ($isNew && $plan !== '') {
            $student->contract_notes = 'Importado do Tutu • Plano: ' . $plan;
        }
        $student->updated_by = $actorUserId > 0 ? $actorUserId : 1;

        if ($student->save()) {
            if ($isNew) {
                $student->initializeDefaultEncounters();
                return 'created';
            }
            return 'updated';
        }
        return 'failed';
    }

    private static function generateUniqueUsername(string $email, string $fullName): string
    {
        $base = explode('@', $email)[0] ?: $fullName;
        $base = strtolower(preg_replace('/[^a-zA-Z0-9._-]+/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) ?: $base));
        $base = trim($base, '._-');
        if (strlen($base) < 3) {
            $base = 'aluno' . substr(md5($email), 0, 6);
        }
        $base = substr($base, 0, 40);

        $candidate = $base;
        $i = 1;
        while (User::find()->where(['username' => $candidate])->exists()) {
            $candidate = substr($base, 0, 35) . '_' . $i;
            $i++;
        }
        return $candidate;
    }

    /**
     * @return array{code: int, body: string, error: string}
     */
    private static function httpGetJson(string $url, string $authMode, string $token, bool $verifySsl): array
    {
        $headers = ['Accept: application/json'];
        if ($token !== '') {
            if ($authMode === 'x-api-key') {
                $headers[] = 'X-API-Key: ' . $token;
                $headers[] = 'apikey: ' . $token;
            } else {
                $headers[] = 'Authorization: Bearer ' . $token;
            }
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['code' => $code, 'body' => is_string($body) ? $body : '', 'error' => $err];
        }

        return ['code' => 0, 'body' => '', 'error' => 'Extensão cURL não disponível no PHP.'];
    }
}
