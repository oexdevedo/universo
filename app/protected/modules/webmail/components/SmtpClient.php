<?php

namespace humhub\modules\webmail\components;

use humhub\modules\webmail\models\EmailAccount;

/**
 * Pure-PHP RFC 5321 SMTP Client supporting SSL (465), STARTTLS (587), AUTH LOGIN/PLAIN & MIME attachments.
 */
class SmtpClient
{
    /** @var resource|null */
    private $socket = null;
    private int $timeout = 12;

    public function __destruct()
    {
        $this->disconnect();
    }

    /**
     * Tests SMTP connectivity, TLS/STARTTLS handshake and authentication.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(string $host, int $port, string $encryption, string $username, string $password): array
    {
        try {
            $this->connectAndAuth($host, $port, $encryption, $username, $password);
            $this->disconnect();
            return [
                'ok' => true,
                'message' => 'SMTP autenticado com sucesso! Pronto para enviar e-mails.',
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
     * Sends a real email through the account's SMTP server.
     *
     * @param array{
     *   to: string[],
     *   cc?: string[],
     *   bcc?: string[],
     *   subject: string,
     *   body_text: string,
     *   body_html?: string,
     *   in_reply_to?: string|null,
     *   attachments?: array<int, array{name: string, path: string, mime: string}>
     * } $payload
     * @return array{ok: bool, message_id?: string, error?: string}
     */
    public function send(EmailAccount $account, array $payload): array
    {
        $password = $account->getPlainPassword();
        if ($password === '') {
            return ['ok' => false, 'error' => 'Senha da conta não configurada.'];
        }

        $to = array_values(array_filter($payload['to'] ?? []));
        $cc = array_values(array_filter($payload['cc'] ?? []));
        $bcc = array_values(array_filter($payload['bcc'] ?? []));
        $allRcpt = array_values(array_unique(array_merge($to, $cc, $bcc)));

        if (empty($allRcpt)) {
            return ['ok' => false, 'error' => 'Informe pelo menos um destinatário válido.'];
        }

        try {
            $this->connectAndAuth(
                $account->smtp_host,
                (int)$account->smtp_port,
                $account->smtp_encryption,
                $account->username ?: $account->email,
                $password
            );

            $this->expect($this->cmd('MAIL FROM:<' . $account->email . '>'), [250]);
            foreach ($allRcpt as $rcpt) {
                $this->expect($this->cmd('RCPT TO:<' . $rcpt . '>'), [250, 251]);
            }
            $this->expect($this->cmd('DATA'), [354]);

            $domain = substr(strrchr($account->email, '@') ?: '@localhost', 1);
            $messageId = '<wm.' . bin2hex(random_bytes(10)) . '@' . $domain . '>';
            $rawMime = $this->buildMimeMessage($account, $payload, $to, $cc, $messageId);

            // RFC 5321 dot-stuffing
            $normalized = str_replace(["\r\n", "\r"], "\n", $rawMime);
            $stuffed = preg_replace('/^\./m', '..', $normalized);
            $wire = str_replace("\n", "\r\n", (string)$stuffed) . "\r\n.\r\n";

            if (@fwrite($this->socket, $wire) === false) {
                throw new \RuntimeException('Falha ao transmitir corpo do e-mail via SMTP.');
            }
            $this->expect($this->readResponse(), [250]);
            $this->disconnect();

            return [
                'ok' => true,
                'message_id' => $messageId,
            ];
        } catch (\Throwable $e) {
            $this->disconnect();
            return [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function connectAndAuth(string $host, int $port, string $encryption, string $username, string $password): void
    {
        $this->disconnect();
        $host = trim($host);
        if ($host === '') {
            throw new \RuntimeException('Servidor SMTP não informado.');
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
                "Não foi possível conectar ao servidor SMTP ({$host}:{$port}): " . ($errstr ?: "erro {$errno}")
            );
        }

        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;

        $this->expect($this->readResponse(), [220]);

        $ehloHost = gethostname() ?: 'localhost';
        $ehlo = $this->cmd('EHLO ' . $ehloHost);
        $this->expect($ehlo, [250]);

        if ($encryption === 'tls') {
            $this->expect($this->cmd('STARTTLS'), [220]);
            $crypto = @stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                throw new \RuntimeException('Falha ao negociar STARTTLS no servidor SMTP.');
            }
            $ehlo = $this->cmd('EHLO ' . $ehloHost);
            $this->expect($ehlo, [250]);
        }

        // Authenticate via AUTH LOGIN (fallback AUTH PLAIN)
        $authLogin = $this->cmd('AUTH LOGIN');
        if ($authLogin['code'] === 334) {
            $this->expect($this->cmd(base64_encode($username)), [334]);
            $authFinal = $this->cmd(base64_encode($password));
            if ($authFinal['code'] !== 235) {
                throw new \RuntimeException('Autenticação SMTP recusada. Verifique usuário e senha (ou Senha de App).');
            }
        } else {
            $plainToken = base64_encode("\0" . $username . "\0" . $password);
            $authPlain = $this->cmd('AUTH PLAIN ' . $plainToken);
            if ($authPlain['code'] !== 235) {
                throw new \RuntimeException('Autenticação SMTP recusada: ' . $authPlain['text']);
            }
        }
    }

    /**
     * @param string[] $to
     * @param string[] $cc
     */
    private function buildMimeMessage(EmailAccount $account, array $payload, array $to, array $cc, string $messageId): string
    {
        $senderName = $account->getSenderDisplayName();
        $fromHeader = $senderName !== ''
            ? $this->encodeHeader($senderName) . ' <' . $account->email . '>'
            : $account->email;

        $subject = trim((string)($payload['subject'] ?? '(Sem assunto)'));
        $bodyText = (string)($payload['body_text'] ?? '');
        $bodyHtml = (string)($payload['body_html'] ?? '');
        if ($bodyHtml === '') {
            $bodyHtml = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;color:#1e293b;">'
                . nl2br(htmlspecialchars($bodyText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
                . '</div>';
        }

        $attachments = is_array($payload['attachments'] ?? null) ? $payload['attachments'] : [];

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $fromHeader,
            'To: ' . implode(', ', $to),
            'Subject: ' . $this->encodeHeader($subject),
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'X-Mailer: HumHub Webmail',
        ];
        if (!empty($cc)) {
            $headers[] = 'Cc: ' . implode(', ', $cc);
        }
        if (!empty($payload['in_reply_to'])) {
            $headers[] = 'In-Reply-To: ' . trim((string)$payload['in_reply_to']);
            $headers[] = 'References: ' . trim((string)$payload['in_reply_to']);
        }

        $altBoundary = '=_alt_' . bin2hex(random_bytes(8));
        $altBody = "--{$altBoundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($bodyText)) . "\r\n"
            . "--{$altBoundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($bodyHtml)) . "\r\n"
            . "--{$altBoundary}--\r\n";

        if (empty($attachments)) {
            $headers[] = 'Content-Type: multipart/alternative; boundary="' . $altBoundary . '"';
            return implode("\r\n", $headers) . "\r\n\r\n" . $altBody;
        }

        $mixedBoundary = '=_mix_' . bin2hex(random_bytes(8));
        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $mixedBoundary . '"';

        $body = "--{$mixedBoundary}\r\n"
            . 'Content-Type: multipart/alternative; boundary="' . $altBoundary . "\"\r\n\r\n"
            . $altBody . "\r\n";

        foreach ($attachments as $att) {
            if (empty($att['path']) || !is_file($att['path'])) {
                continue;
            }
            $rawFile = @file_get_contents($att['path']);
            if ($rawFile === false) {
                continue;
            }
            $fName = preg_replace('/["\r\n]+/', '_', (string)($att['name'] ?? basename($att['path'])));
            $fMime = (string)($att['mime'] ?? 'application/octet-stream');
            $body .= "--{$mixedBoundary}\r\n"
                . "Content-Type: {$fMime}; name=\"{$fName}\"\r\n"
                . "Content-Disposition: attachment; filename=\"{$fName}\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($rawFile)) . "\r\n";
        }
        $body .= "--{$mixedBoundary}--\r\n";

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function encodeHeader(string $value): string
    {
        if (preg_match('/[^\x20-\x7E]/', $value)) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }

    /**
     * @return array{code: int, text: string}
     */
    private function cmd(string $line): array
    {
        if (!is_resource($this->socket)) {
            throw new \RuntimeException('Conexão SMTP não está ativa.');
        }
        if (@fwrite($this->socket, $line . "\r\n") === false) {
            throw new \RuntimeException('Erro ao enviar comando SMTP.');
        }
        return $this->readResponse();
    }

    /**
     * @return array{code: int, text: string}
     */
    private function readResponse(): array
    {
        $text = '';
        $code = 0;
        while (is_resource($this->socket) && !feof($this->socket)) {
            $line = @fgets($this->socket, 4096);
            if ($line === false) {
                break;
            }
            $text .= $line;
            if (preg_match('/^(\d{3})([\s-])/', $line, $m)) {
                $code = (int)$m[1];
                if ($m[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }
        return ['code' => $code, 'text' => trim($text)];
    }

    /**
     * @param array{code: int, text: string} $resp
     * @param int[] $allowed
     */
    private function expect(array $resp, array $allowed): void
    {
        if (!in_array($resp['code'], $allowed, true)) {
            throw new \RuntimeException('Erro SMTP (' . $resp['code'] . '): ' . ($resp['text'] ?: 'resposta inesperada'));
        }
    }

    public function disconnect(): void
    {
        if (is_resource($this->socket)) {
            try {
                @fwrite($this->socket, "QUIT\r\n");
            } catch (\Throwable $e) {
            }
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    /**
     * Parses a comma/semicolon-separated list of email addresses into validated emails.
     *
     * @return string[]
     */
    public static function parseEmailList(string $raw): array
    {
        $parts = preg_split('/[,;\s]+/', trim($raw)) ?: [];
        $valid = [];
        foreach ($parts as $p) {
            $clean = trim($p, "<> \t\r\n");
            if ($clean !== '' && filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                $valid[] = strtolower($clean);
            }
        }
        return array_values(array_unique($valid));
    }
}
