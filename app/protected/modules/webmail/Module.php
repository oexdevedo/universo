<?php

namespace humhub\modules\webmail;

use Yii;
use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public $icon = 'envelope-o';

    public function getName()
    {
        return 'E-mail';
    }

    public function getDescription()
    {
        return 'Conecte contas Hostinger, Gmail, Outlook, Apple iCloud e servidores IMAP/SMTP para ler e enviar e-mails.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/webmail/default/accounts']);
    }

    /**
     * Built-in provider presets for one-click IMAP + SMTP setup.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getProviders(): array
    {
        return [
            'hostinger' => [
                'label' => 'Hostinger',
                'subtitle' => 'E-mail profissional / Titan',
                'icon' => 'fa-server',
                'color' => '#673de6',
                'imap_host' => 'imap.hostinger.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'smtp.hostinger.com',
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'domains' => ['hostinger.com'],
                'hint' => 'Use o e-mail completo e a senha da sua conta de e-mail criada no hPanel da Hostinger (IMAP 993 SSL / SMTP 465 SSL).',
                'app_password_url' => '',
            ],
            'gmail' => [
                'label' => 'Gmail / Google',
                'subtitle' => 'Gmail e Google Workspace',
                'icon' => 'fa-google',
                'color' => '#ea4335',
                'imap_host' => 'imap.gmail.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'domains' => ['gmail.com', 'googlemail.com'],
                'hint' => 'Ative a Verificação em 2 etapas na sua Conta Google e gere uma "Senha de app" de 16 dígitos para conectar com segurança.',
                'app_password_url' => 'https://myaccount.google.com/apppasswords',
            ],
            'outlook' => [
                'label' => 'Outlook / Microsoft',
                'subtitle' => 'Outlook, Hotmail, Live e 365',
                'icon' => 'fa-windows',
                'color' => '#0078d4',
                'imap_host' => 'outlook.office365.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'smtp-mail.outlook.com',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'domains' => ['outlook.com', 'outlook.com.br', 'hotmail.com', 'hotmail.com.br', 'live.com', 'msn.com'],
                'hint' => 'Para contas Microsoft com 2FA ativo, gere uma Senha de Aplicativo nas configurações de segurança da conta Microsoft.',
                'app_password_url' => 'https://account.live.com/proofs/manage/additional',
            ],
            'apple' => [
                'label' => 'Apple iCloud',
                'subtitle' => '@icloud.com, @me.com e @mac.com',
                'icon' => 'fa-apple',
                'color' => '#111827',
                'imap_host' => 'imap.mail.me.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'smtp.mail.me.com',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'domains' => ['icloud.com', 'me.com', 'mac.com'],
                'hint' => 'Acesse appleid.apple.com → Início de Sessão e Segurança → "Senhas específicas de app" e cole a senha gerada abaixo.',
                'app_password_url' => 'https://appleid.apple.com/account/manage',
            ],
            'yahoo' => [
                'label' => 'Yahoo Mail',
                'subtitle' => '@yahoo.com e @yahoo.com.br',
                'icon' => 'fa-yahoo',
                'color' => '#6001d2',
                'imap_host' => 'imap.mail.yahoo.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'smtp.mail.yahoo.com',
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'domains' => ['yahoo.com', 'yahoo.com.br', 'ymail.com'],
                'hint' => 'No painel de segurança da conta Yahoo, gere uma "Senha de aplicativo" dedicada para aplicativos de e-mail.',
                'app_password_url' => 'https://login.yahoo.com/myaccount/security/',
            ],
            'zoho' => [
                'label' => 'Zoho Mail',
                'subtitle' => 'E-mail corporativo Zoho',
                'icon' => 'fa-envelope-open-o',
                'color' => '#d97706',
                'imap_host' => 'imap.zoho.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'smtp.zoho.com',
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'domains' => ['zoho.com', 'zohomail.com'],
                'hint' => 'Habilite o acesso IMAP nas configurações do Zoho Mail (e use Senha específica de app caso utilize 2FA).',
                'app_password_url' => 'https://accounts.zoho.com/home#security/security_pwd',
            ],
            'locaweb' => [
                'label' => 'Locaweb',
                'subtitle' => 'E-mail corporativo Locaweb',
                'icon' => 'fa-cloud',
                'color' => '#dc2626',
                'imap_host' => 'email-ssl.com.br',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'email-ssl.com.br',
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'domains' => ['locaweb.com.br'],
                'hint' => 'Use o e-mail completo como usuário e a senha do Webmail Locaweb (servidor email-ssl.com.br, portas 993 e 465 SSL).',
                'app_password_url' => '',
            ],
            'uol' => [
                'label' => 'UOL / BOL',
                'subtitle' => 'UOL Mail e UOL Host',
                'icon' => 'fa-at',
                'color' => '#ea580c',
                'imap_host' => 'imap.uol.com.br',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => 'smtps.uol.com.br',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'domains' => ['uol.com.br', 'bol.com.br'],
                'hint' => 'Use seu e-mail UOL completo e a senha da conta (IMAP 993 SSL / SMTP 587 STARTTLS).',
                'app_password_url' => '',
            ],
            'custom' => [
                'label' => 'Outro (IMAP / SMTP)',
                'subtitle' => 'cPanel, Titan, Roundcube, próprio',
                'icon' => 'fa-sliders',
                'color' => '#3d5aff',
                'imap_host' => '',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => '',
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'domains' => [],
                'hint' => 'Informe os servidores IMAP e SMTP fornecidos pela sua hospedagem (cPanel, KingHost, Umbler, AWS WorkMail, etc.).',
                'app_password_url' => '',
            ],
        ];
    }

    public static function getEncryptionSecret(): string
    {
        $key = (string)(Yii::$app->request->cookieValidationKey ?? '');
        if ($key === '') {
            $key = (string)(Yii::$app->params['secret'] ?? 'humhub-webmail-secret-key');
        }
        return hash('sha256', 'webmail-v1|' . $key, true);
    }
}
