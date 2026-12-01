<?php

namespace humhub\modules\webmail\components;

/**
 * Pure-PHP RFC 822 / MIME email parser (zero external extension dependencies).
 */
class MimeParser
{
    /**
     * Parses a raw RFC 822 email string into structured fields.
     *
     * @return array<string, mixed>
     */
    public static function parse(string $raw): array
    {
        $raw = str_replace("\r\n", "\n", $raw);
        $raw = str_replace("\r", "\n", $raw);

        $pos = strpos($raw, "\n\n");
        if ($pos === false) {
            $headerBlock = $raw;
            $bodyBlock = '';
        } else {
            $headerBlock = substr($raw, 0, $pos);
            $bodyBlock = substr($raw, $pos + 2);
        }

        $headers = self::parseHeaders($headerBlock);

        $fromRaw = self::decodeHeader($headers['from'] ?? '');
        [$fromName, $fromEmail] = self::parseSingleAddress($fromRaw);

        $subject = self::decodeHeader($headers['subject'] ?? '');
        if ($subject === '') {
            $subject = '(Sem assunto)';
        }

        $toList = self::decodeHeader($headers['to'] ?? '');
        $ccList = self::decodeHeader($headers['cc'] ?? '');
        $messageId = trim((string)($headers['message-id'] ?? ''));
        $inReplyTo = trim((string)($headers['in-reply-to'] ?? ''));

        $dateStr = trim((string)($headers['date'] ?? ''));
        $sentAt = $dateStr !== '' ? strtotime($dateStr) : false;
        if ($sentAt === false || $sentAt <= 0) {
            $sentAt = time();
        }

        $result = [
            'from_name' => mb_substr($fromName, 0, 180),
            'from_email' => mb_substr($fromEmail, 0, 190),
            'to_list' => $toList,
            'cc_list' => $ccList,
            'subject' => mb_substr($subject, 0, 500),
            'message_id_header' => mb_substr($messageId, 0, 255),
            'in_reply_to' => mb_substr($inReplyTo, 0, 255),
            'sent_at' => (int)$sentAt,
            'body_text' => '',
            'body_html' => '',
            'attachments' => [],
        ];

        self::extractParts($headers, $bodyBlock, $result);

        if ($result['body_text'] === '' && $result['body_html'] !== '') {
            $plain = html_entity_decode(strip_tags((string)preg_replace('#<(br|p|div|li|tr)[^>]*>#i', "\n", $result['body_html'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $result['body_text'] = trim((string)preg_replace("/\n{3,}/", "\n\n", $plain));
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    public static function parseHeaders(string $block): array
    {
        // Unfold RFC 822 multi-line folded headers
        $unfolded = (string)preg_replace("/\n[ \t]+/", ' ', $block);
        $lines = explode("\n", $unfolded);
        $headers = [];
        foreach ($lines as $line) {
            $colon = strpos($line, ':');
            if ($colon === false) {
                continue;
            }
            $name = strtolower(trim(substr($line, 0, $colon)));
            $val = trim(substr($line, $colon + 1));
            if ($name === '') {
                continue;
            }
            if (isset($headers[$name]) && in_array($name, ['to', 'cc'], true)) {
                $headers[$name] .= ', ' . $val;
            } elseif (!isset($headers[$name])) {
                $headers[$name] = $val;
            }
        }
        return $headers;
    }

    public static function decodeHeader(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (str_contains($value, '=?')) {
            if (function_exists('iconv_mime_decode')) {
                $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
                if (is_string($decoded) && $decoded !== '') {
                    return trim($decoded);
                }
            }
            if (function_exists('mb_decode_mimeheader')) {
                $decoded = @mb_decode_mimeheader($value);
                if (is_string($decoded) && $decoded !== '') {
                    return trim($decoded);
                }
            }
        }
        return self::ensureUtf8($value, 'UTF-8');
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function parseSingleAddress(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return ['', ''];
        }
        if (preg_match('/^(.*?)<([^<>@\s]+@[^<>@\s]+)>/', $raw, $m)) {
            $name = trim($m[1], " \t\"'");
            $email = strtolower(trim($m[2]));
            return [$name, $email];
        }
        if (preg_match('/([^\s<>@]+@[^\s<>@]+)/', $raw, $m)) {
            return ['', strtolower(trim($m[1]))];
        }
        return [$raw, ''];
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $result
     */
    private static function extractParts(array $headers, string $body, array &$result, int $depth = 0): void
    {
        if ($depth > 8) {
            return;
        }

        $ctHeader = (string)($headers['content-type'] ?? 'text/plain; charset=utf-8');
        $cdHeader = (string)($headers['content-disposition'] ?? '');
        $encoding = strtolower(trim((string)($headers['content-transfer-encoding'] ?? '')));

        $mimeType = strtolower(trim(explode(';', $ctHeader)[0]));
        if ($mimeType === '') {
            $mimeType = 'text/plain';
        }

        if (str_starts_with($mimeType, 'multipart/')) {
            if (preg_match('/boundary\s*=\s*(?:"([^"]+)"|([^\s;]+))/i', $ctHeader, $m)) {
                $boundary = $m[1] !== '' ? $m[1] : $m[2];
                $chunks = explode('--' . $boundary, $body);
                array_shift($chunks); // preamble
                foreach ($chunks as $chunk) {
                    $trimmed = ltrim($chunk, "\r\n");
                    if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                        continue;
                    }
                    $sep = strpos($trimmed, "\n\n");
                    if ($sep === false) {
                        continue;
                    }
                    $partHeaders = self::parseHeaders(substr($trimmed, 0, $sep));
                    $partBody = rtrim(substr($trimmed, $sep + 2), "\r\n");
                    self::extractParts($partHeaders, $partBody, $result, $depth + 1);
                }
            }
            return;
        }

        $filename = self::extractFilename($cdHeader, $ctHeader);
        $isAttachment = str_contains(strtolower($cdHeader), 'attachment')
            || ($filename !== '' && !in_array($mimeType, ['text/plain', 'text/html'], true));

        $decoded = self::decodeTransfer($body, $encoding);

        if ($isAttachment) {
            $result['attachments'][] = [
                'name' => $filename !== '' ? $filename : 'anexo',
                'mime' => $mimeType,
                'size' => strlen($decoded),
            ];
            return;
        }

        $charset = 'UTF-8';
        if (preg_match('/charset\s*=\s*(?:"([^"]+)"|([^\s;]+))/i', $ctHeader, $cm)) {
            $charset = trim($cm[1] !== '' ? $cm[1] : $cm[2]);
        }

        $text = self::ensureUtf8($decoded, $charset);

        if ($mimeType === 'text/html') {
            $result['body_html'] = $result['body_html'] === '' ? $text : ($result['body_html'] . "\n" . $text);
        } elseif ($mimeType === 'text/plain') {
            $result['body_text'] = $result['body_text'] === '' ? $text : ($result['body_text'] . "\n" . $text);
        }
    }

    private static function extractFilename(string $cdHeader, string $ctHeader): string
    {
        foreach ([$cdHeader, $ctHeader] as $hdr) {
            if (preg_match('/(?:file)?name\s*=\s*(?:"([^"]+)"|([^\s;]+))/i', $hdr, $m)) {
                return self::decodeHeader($m[1] !== '' ? $m[1] : $m[2]);
            }
            if (preg_match('/(?:file)?name\*\s*=\s*[^\']*\'[^\']*\'([^\s;]+)/i', $hdr, $m)) {
                return rawurldecode($m[1]);
            }
        }
        return '';
    }

    private static function decodeTransfer(string $data, string $encoding): string
    {
        if ($encoding === 'base64') {
            $dec = base64_decode(preg_replace('/\s+/', '', $data) ?: '', true);
            return $dec !== false ? $dec : $data;
        }
        if ($encoding === 'quoted-printable') {
            return quoted_printable_decode($data);
        }
        return $data;
    }

    private static function ensureUtf8(string $text, string $charset): string
    {
        $charset = strtoupper(trim($charset));
        if ($charset === '' || $charset === 'UTF-8' || $charset === 'UTF8' || $charset === 'US-ASCII') {
            return mb_check_encoding($text, 'UTF-8')
                ? $text
                : (string)@mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        }
        $converted = @mb_convert_encoding($text, 'UTF-8', $charset);
        if (is_string($converted) && $converted !== '') {
            return $converted;
        }
        return (string)@mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
    }
}
