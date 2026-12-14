<?php

namespace humhub\modules\mentoria\components;

use humhub\modules\user\authclient\BaseFormClient;
use humhub\modules\user\models\User;
use Yii;

/**
 * AuthClient integrado ao formulário padrão de login do HumHub.
 *
 * Permite que qualquer aluno cadastrado no sistema Tutu faça login na plataforma
 * educacional usando o mesmo e-mail e a mesma senha do Tutu (validado via
 * Supabase Auth `/auth/v1/token?grant_type=password`).
 */
class TutuSupabaseAuthClient extends BaseFormClient
{
    public const ID = 'tutu_supabase';

    public function getId()
    {
        return self::ID;
    }

    protected function defaultName()
    {
        return 'tutu_supabase';
    }

    protected function defaultTitle()
    {
        return 'Tutu (Mesma Senha)';
    }

    protected function findUserByLogin(string $login): ?User
    {
        $login = trim($login);
        if ($login === '') {
            return null;
        }
        return User::find()
            ->where(['email' => strtolower($login)])
            ->orWhere(['username' => $login])
            ->one();
    }

    public function authenticate(string $username, string $password): bool
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return false;
        }

        $cfg = TutuStudentSyncService::loadAuthConfig();
        if (!$cfg['has_anon_key'] || empty($cfg['supabase_url'])) {
            return false;
        }

        // Resolve e-mail a partir do login informado
        $email = '';
        if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
            $email = strtolower($username);
        } else {
            $existing = User::findOne(['username' => $username]);
            if ($existing !== null && !empty($existing->email)) {
                $email = strtolower((string)$existing->email);
            }
        }

        if ($email === '') {
            return false;
        }

        $authResult = self::verifyWithSupabase(
            $cfg['supabase_url'],
            $cfg['anon_key'],
            $email,
            $password,
            (bool)$cfg['verify_ssl']
        );

        if (!$authResult['ok']) {
            return false;
        }

        $meta = is_array($authResult['user']['user_metadata'] ?? null)
            ? $authResult['user']['user_metadata']
            : [];
        $fullName = trim((string)($meta['full_name'] ?? $meta['name'] ?? $meta['nome'] ?? ''));
        $phone = trim((string)($meta['phone'] ?? $meta['whatsapp'] ?? $meta['telefone'] ?? ($authResult['user']['phone'] ?? '')));

        $res = TutuStudentSyncService::ensureHumHubUser($email, $fullName, $phone, $password);
        $user = $res['user'];
        if ($user === null || (int)$user->status !== User::STATUS_ENABLED) {
            return false;
        }

        $this->setUserAttributes(['id' => $user->id]);
        return true;
    }

    /**
     * Valida e-mail e senha diretamente no Supabase Auth do Tutu.
     *
     * @return array{ok: bool, user?: array, error?: string}
     */
    public static function verifyWithSupabase(
        string $supabaseUrl,
        string $anonKey,
        string $email,
        string $password,
        bool $verifySsl = true
    ): array {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'cURL indisponível'];
        }

        $endpoint = rtrim($supabaseUrl, '/') . '/auth/v1/token?grant_type=password';
        $payload = json_encode([
            'email' => $email,
            'password' => $password,
        ]);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'apikey: ' . $anonKey,
                'Authorization: Bearer ' . $anonKey,
            ],
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err !== '' || $code < 200 || $code >= 300 || !is_string($body)) {
            return ['ok' => false, 'error' => $err !== '' ? $err : ('HTTP ' . $code)];
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded) || empty($decoded['access_token'])) {
            return ['ok' => false, 'error' => 'Resposta inválida do Supabase Auth'];
        }

        return [
            'ok' => true,
            'user' => is_array($decoded['user'] ?? null) ? $decoded['user'] : [],
        ];
    }
}
