<?php

namespace humhub\modules\webmail\components;

use humhub\modules\webmail\models\EmailAccount;
use humhub\modules\webmail\models\EmailMessage;

/**
 * Pure-PHP IMAP4rev1 Client using PHP TLS/SSL sockets (no php-imap extension required).
 * Compatible with Hostinger, Gmail, Outlook/Office365, Apple iCloud, Yahoo, Zoho, Locaweb, UOL and custom IMAP.
 */
class ImapClient
{
    /** @var resource|null */
    private $socket = null;
    private int $tagSeq = 0;
    private int $timeout = 12;

    public function __destruct()
    {
        $this->disconnect();
    }

    public function connect(string $host, int $port, string $encryption = 'ssl'): void
    {
        $this->disconnect();
        $host = trim($host);
        if ($host === '') {
            throw new \RuntimeException('Servidor IMAP não informado.');
        }

        $scheme = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $scheme . $host . ':' . $port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$socket) {
            throw new \RuntimeException(
                "Não foi possível conectar ao servidor IMAP ({$host}:{$port}): " . ($errstr ?: "erro {$errno}")
            );
        }

        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;

        // Read server greeting
        $greeting = $this->readLine();
        if (!preg_match('/^\*\s+(OK|PREAUTH)/i', $greeting)) {
            $this->disconnect();
            throw new \RuntimeException('Resposta inesperada do servidor IMAP: ' . trim($greeting));
        }

        // Upgrade plain TCP connection via STARTTLS when encryption === 'tls'
        if ($encryption === 'tls') {
            $res = $this->command('STARTTLS');
            if (!$res['ok']) {
                $this->disconnect();
                throw new \RuntimeException('Servidor IMAP recusou STARTTLS: ' . $res['status']);
            }
            $crypto = @stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                $this->disconnect();
                throw new \RuntimeException('Falha ao negociar criptografia TLS no IMAP.');
            }
        }
    }

    public function login(string $username, string $password): void
    {
        $cmd = 'LOGIN ' . $this->quote($username) . ' ' . $this->quote($password);
        $res = $this->command($cmd);
        if (!$res['ok']) {
            throw new \RuntimeException(
                'Autenticação IMAP recusada. Verifique o e-mail/usuário e a senha (ou Senha de App para Gmail, Outlook e Apple iCloud).'
            );
        }
    }

    public function disconnect(): void
    {
        if (is_resource($this->socket)) {
            try {
                @fwrite($this->socket, "A9999 LOGOUT\r\n");
            } catch (\Throwable $e) {
            }
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    /**
     * Tests IMAP connectivity, login, and INBOX access.
     *
     * @return array{ok: bool, message: string, inbox_count?: int}
     */
    public function testConnection(string $host, int $port, string $encryption, string $username, string $password): array
    {
        try {
            $this->connect($host, $port, $encryption);
            $this->login($username, $password);
            $sel = $this->selectMailbox('INBOX');
            $this->disconnect();

            return [
                'ok' => true,
                'message' => 'IMAP conectado com sucesso! (' . (int)$sel['exists'] . ' mensagem(ns) na Caixa de Entrada)',
                'inbox_count' => (int)$sel['exists'],
            ];
        } catch (\Throwable $e) {
            $this->disconnect();
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array{ok: bool, exists: int}
     */
    public function selectMailbox(string $mailbox): array
    {
        $res = $this->command('EXAMINE ' . $this->quote($mailbox));
        if (!$res['ok']) {
            return ['ok' => false, 'exists' => 0];
        }
        $exists = 0;
        foreach ($res['lines'] as $line) {
            if (preg_match('/^\*\s+(\d+)\s+EXISTS/i', $line, $m)) {
                $exists = (int)$m[1];
            }
        }
        return ['ok' => true, 'exists' => $exists];
    }

    /**
     * Lists available remote mailboxes to auto-detect the Sent folder across providers.
     *
     * @return string[]
     */
    public function listMailboxes(): array
    {
        $res = $this->command('LIST "" "*"');
        if (!$res['ok']) {
            return [];
        }
        $boxes = [];
        foreach ($res['lines'] as $line) {
            if (preg_match('/^\*\s+LIST\s+\(([^)]*)\)\s+(?:"[^"]*"|NIL)\s+(?:"([^"]+)"|([^\r\n]+))/i', $line, $m)) {
                $name = trim($m[2] !== '' ? $m[2] : $m[3]);
                if ($name !== '') {
                    $boxes[] = $name;
                }
            }
        }
        return $boxes;
    }

    /**
     * Syncs INBOX (and Sent folder if found) incrementally into webmail_message.
     *
     * @return array{ok: bool, synced: int, message: string}
     */
    public function syncAccount(EmailAccount $account, int $inboxLimit = 30, int $sentLimit = 15): array
    {
        $password = $account->getPlainPassword();
        if ($password === '') {
            return ['ok' => false, 'synced' => 0, 'message' => 'Senha da conta não configurada.'];
        }

        try {
            $this->connect($account->imap_host, (int)$account->imap_port, $account->imap_encryption);
            $this->login($account->username ?: $account->email, $password);

            $synced = 0;
            $synced += $this->syncMailbox($account, 'INBOX', EmailMessage::FOLDER_INBOX, $inboxLimit);

            $sentRemote = $this->detectSentMailbox();
            if ($sentRemote !== null) {
                $synced += $this->syncMailbox($account, $sentRemote, EmailMessage::FOLDER_SENT, $sentLimit);
            }

            $this->disconnect();

            $account->status = EmailAccount::STATUS_ACTIVE;
            $account->last_sync_at = time();
            $account->last_error = null;
            $account->save(false, ['status', 'last_sync_at', 'last_error', 'updated_at']);

            return [
                'ok' => true,
                'synced' => $synced,
                'message' => $synced > 0
                    ? ($synced . ' novo(s) e-mail(s) sincronizado(s) de ' . $account->email . '.')
                    : ('Conta ' . $account->email . ' já está atualizada.'),
            ];
        } catch (\Throwable $e) {
            $this->disconnect();
            $account->status = EmailAccount::STATUS_ERROR;
            $account->last_error = mb_substr($e->getMessage(), 0, 490);
            $account->save(false, ['status', 'last_error', 'updated_at']);

            return [
                'ok' => false,
                'synced' => 0,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function detectSentMailbox(): ?string
    {
        $boxes = $this->listMailboxes();
        $candidates = [
            '[Gmail]/Sent Mail',
            '[Gmail]/Enviados',
            '[Gmail]/E-mails enviados',
            'Sent',
            'INBOX.Sent',
            'Sent Items',
            'Sent Messages',
            'Enviados',
        ];
        foreach ($candidates as $cand) {
            foreach ($boxes as $b) {
                if (strcasecmp($b, $cand) === 0) {
                    return $b;
                }
            }
        }
        return null;
    }

    private function syncMailbox(EmailAccount $account, string $remoteFolder, string $localFolder, int $limit): int
    {
        $sel = $this->selectMailbox($remoteFolder);
        if (!$sel['ok'] || $sel['exists'] <= 0) {
            return 0;
        }

        $searchRes = $this->command('UID SEARCH ALL');
        if (!$searchRes['ok']) {
            return 0;
        }

        $uids = [];
        foreach ($searchRes['lines'] as $line) {
            if (preg_match('/^\*\s+SEARCH\s+(.+)$/i', trim($line), $m)) {
                $parts = preg_split('/\s+/', trim($m[1])) ?: [];
                foreach ($parts as $p) {
                    if (ctype_digit($p)) {
                        $uids[] = $p;
                    }
                }
            }
        }

        if (empty($uids)) {
            return 0;
        }

        // Only examine the newest $limit UIDs
        $recentUids = array_slice($uids, -$limit);

        // Skip UIDs already synced into DB
        $existing = EmailMessage::find()
            ->select('remote_uid')
            ->where([
                'account_id' => (int)$account->id,
                'remote_folder' => $remoteFolder,
                'remote_uid' => $recentUids,
            ])
            ->column();
        $existingMap = array_flip($existing);

        $synced = 0;
        foreach (array_reverse($recentUids) as $uid) {
            if (isset($existingMap[$uid])) {
                continue;
            }

            $fetched = $this->fetchSingleByUid($uid);
            if ($fetched === null) {
                continue;
            }

            $parsed = MimeParser::parse($fetched['raw']);
            $msg = new EmailMessage();
            $msg->account_id = (int)$account->id;
            $msg->user_id = (int)$account->user_id;
            $msg->folder = $localFolder;
            $msg->remote_folder = $remoteFolder;
            $msg->remote_uid = (string)$uid;
            $msg->message_id_header = $parsed['message_id_header'] ?: null;
            $msg->in_reply_to = $parsed['in_reply_to'] ?: null;
            $msg->from_name = $parsed['from_name'] ?: null;
            $msg->from_email = $parsed['from_email'] ?: '';
            $msg->to_list = $parsed['to_list'] ?: null;
            $msg->cc_list = $parsed['cc_list'] ?: null;
            $msg->subject = $parsed['subject'] ?: '(Sem assunto)';
            $msg->body_text = $parsed['body_text'];
            $msg->body_html = $parsed['body_html'];
            $msg->is_read = ($localFolder === EmailMessage::FOLDER_SENT || $fetched['seen']) ? 1 : 0;
            $msg->is_starred = $fetched['flagged'] ? 1 : 0;
            $msg->sent_at = (int)$parsed['sent_at'];

            if (!empty($parsed['attachments'])) {
                $msg->has_attachments = 1;
                $msg->attachments_json = json_encode($parsed['attachments'], JSON_UNESCAPED_UNICODE);
            }

            if ($msg->save()) {
                $synced++;
            }
        }

        return $synced;
    }

    /**
     * Fetches FLAGS + full RFC 822 message via BODY.PEEK[] (does not alter \Seen flag on server).
     *
     * @return array{raw: string, seen: bool, flagged: bool}|null
     */
    private function fetchSingleByUid(string $uid): ?array
    {
        $res = $this->command('UID FETCH ' . $uid . ' (FLAGS BODY.PEEK[])');
        if (!$res['ok'] || empty($res['literals'])) {
            return null;
        }

        $meta = implode(' ', $res['lines']);
        $seen = stripos($meta, '\\Seen') !== false;
        $flagged = stripos($meta, '\\Flagged') !== false;

        return [
            'raw' => $res['literals'][0],
            'seen' => $seen,
            'flagged' => $flagged,
        ];
    }

    /**
     * Executes an IMAP tagged command and collects untagged lines + literal payloads cleanly.
     *
     * @return array{ok: bool, status: string, lines: string[], literals: string[]}
     */
    private function command(string $command): array
    {
        if (!is_resource($this->socket)) {
            throw new \RuntimeException('Conexão IMAP não está ativa.');
        }

        $tag = 'A' . str_pad((string)(++$this->tagSeq), 4, '0', STR_PAD_LEFT);
        $written = @fwrite($this->socket, $tag . ' ' . $command . "\r\n");
        if ($written === false) {
            throw new \RuntimeException('Falha ao enviar comando ao servidor IMAP.');
        }

        $lines = [];
        $literals = [];
        $maxLines = 8000;

        for ($i = 0; $i < $maxLines; $i++) {
            $line = $this->readLine();
            if ($line === '') {
                break;
            }

            // Handle IMAP string literal {N}\r\n
            while (preg_match('/\{(\d+)\}\r?\n?$/', $line, $lm)) {
                $len = (int)$lm[1];
                $literalData = $this->readExact($len);
                $literals[] = $literalData;
                $rest = $this->readLine();
                $line = trim($line) . ' ' . $rest;
            }

            if (str_starts_with($line, $tag . ' ')) {
                $afterTag = trim(substr($line, strlen($tag) + 1));
                $ok = (bool)preg_match('/^OK\b/i', $afterTag);
                return [
                    'ok' => $ok,
                    'status' => $afterTag,
                    'lines' => $lines,
                    'literals' => $literals,
                ];
            }

            $lines[] = $line;
        }

        return [
            'ok' => false,
            'status' => 'Tempo limite aguardando resposta IMAP.',
            'lines' => $lines,
            'literals' => $literals,
        ];
    }

    private function readLine(): string
    {
        if (!is_resource($this->socket)) {
            return '';
        }
        $line = @fgets($this->socket, 16384);
        return $line === false ? '' : $line;
    }

    private function readExact(int $length): string
    {
        if ($length <= 0 || !is_resource($this->socket)) {
            return '';
        }
        $buffer = '';
        $remaining = $length;
        while ($remaining > 0 && !feof($this->socket)) {
            $chunk = @fread($this->socket, min(65536, $remaining));
            if ($chunk === false || $chunk === '') {
                break;
            }
            $buffer .= $chunk;
            $remaining = $length - strlen($buffer);
        }
        return $buffer;
    }

    private function quote(string $value): string
    {
        $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
        return '"' . $escaped . '"';
    }
}
