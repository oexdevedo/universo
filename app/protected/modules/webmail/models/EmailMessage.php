<?php

namespace humhub\modules\webmail\models;

use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Synced or sent email message stored locally for instant search, reading & triage.
 *
 * @property int $id
 * @property int $account_id
 * @property int $user_id
 * @property string $folder
 * @property string $remote_folder
 * @property string $remote_uid
 * @property string|null $message_id_header
 * @property string|null $in_reply_to
 * @property string|null $from_name
 * @property string $from_email
 * @property string|null $to_list
 * @property string|null $cc_list
 * @property string $subject
 * @property string|null $snippet
 * @property string|null $body_text
 * @property string|null $body_html
 * @property string|null $attachments_json
 * @property int $is_read
 * @property int $is_starred
 * @property int $has_attachments
 * @property int $sent_at
 * @property int $created_at
 *
 * @property EmailAccount|null $account
 */
class EmailMessage extends ActiveRecord
{
    public const FOLDER_INBOX = 'INBOX';
    public const FOLDER_SENT = 'SENT';
    public const FOLDER_TRASH = 'TRASH';

    public static function tableName(): string
    {
        return 'webmail_message';
    }

    public static function tableExists(): bool
    {
        return Yii::$app->db->schema->getTableSchema(static::tableName(), false) !== null;
    }

    public function rules(): array
    {
        return [
            [['account_id', 'user_id', 'remote_uid', 'sent_at'], 'required'],
            [['account_id', 'user_id', 'is_read', 'is_starred', 'has_attachments', 'sent_at', 'created_at'], 'integer'],
            [['folder'], 'string', 'max' => 24],
            [['remote_folder', 'remote_uid'], 'string', 'max' => 120],
            [['message_id_header', 'in_reply_to'], 'string', 'max' => 255],
            [['from_name'], 'string', 'max' => 180],
            [['from_email'], 'string', 'max' => 190],
            [['subject'], 'string', 'max' => 500],
            [['snippet'], 'string', 'max' => 320],
            [['to_list', 'cc_list', 'body_text', 'body_html', 'attachments_json'], 'string'],
        ];
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if ($insert) {
            $this->created_at = $this->created_at ?: time();
        }
        if (trim((string)$this->subject) === '') {
            $this->subject = '(Sem assunto)';
        }
        if ($this->snippet === null || $this->snippet === '') {
            $plain = trim((string)$this->body_text);
            if ($plain === '' && !empty($this->body_html)) {
                $plain = trim(html_entity_decode(strip_tags((string)$this->body_html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            $plain = (string)preg_replace('/\s+/', ' ', $plain);
            $this->snippet = mb_strimwidth($plain, 0, 220, '…');
        }
        return true;
    }

    public function getAccount(): ActiveQuery
    {
        return $this->hasOne(EmailAccount::class, ['id' => 'account_id']);
    }

    public function getSenderDisplay(): string
    {
        $n = trim((string)$this->from_name);
        if ($n !== '') {
            return $n;
        }
        return $this->from_email !== '' ? $this->from_email : 'Remetente desconhecido';
    }

    public function getSenderInitials(): string
    {
        $src = $this->getSenderDisplay();
        $parts = preg_split('/[\s@._-]+/', trim($src)) ?: [];
        $parts = array_values(array_filter($parts, static fn($p) => $p !== ''));
        if (empty($parts)) {
            return 'E';
        }
        $first = mb_substr($parts[0], 0, 1);
        $second = count($parts) > 1 ? mb_substr($parts[1], 0, 1) : '';
        return mb_strtoupper($first . $second);
    }

    public function getFormattedShortDate(): string
    {
        $ts = (int)$this->sent_at;
        if (date('Y-m-d', $ts) === date('Y-m-d')) {
            return date('H:i', $ts);
        }
        if (date('Y', $ts) === date('Y')) {
            return date('d/m', $ts);
        }
        return date('d/m/y', $ts);
    }

    public function getFormattedFullDate(): string
    {
        return date('d/m/Y \à\s H:i', (int)$this->sent_at);
    }

    /**
     * @return array<int, array{name: string, size?: int, mime?: string, url?: string}>
     */
    public function getAttachments(): array
    {
        if (empty($this->attachments_json)) {
            return [];
        }
        $decoded = json_decode((string)$this->attachments_json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Sanitizes HTML email body safely to prevent XSS while preserving readable layout.
     */
    public function getSafeHtml(): string
    {
        $html = trim((string)$this->body_html);
        if ($html === '') {
            $text = htmlspecialchars((string)$this->body_text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $linked = preg_replace(
                '#(https?://[^\s<]+)#i',
                '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
                $text
            );
            return '<div class="wm-plain-body">' . nl2br((string)$linked) . '</div>';
        }

        // Remove scripts, styles, iframes, objects, forms, meta/base tags
        $html = (string)preg_replace('#<(script|style|iframe|object|embed|applet|form|meta|link|base)\b[^>]*>.*?</\1>#is', '', $html);
        $html = (string)preg_replace('#<(script|style|iframe|object|embed|applet|meta|link|base)\b[^>]*/?>#is', '', $html);
        // Strip inline JS event handlers (onclick, onerror, onload, etc.)
        $html = (string)preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        // Neutralize javascript:/vbscript:/data:text/html links
        $html = (string)preg_replace('/(href|src)\s*=\s*(["\']?)\s*(?:javascript|vbscript|data:text\/html):/i', '$1=$2#blocked:', $html);
        // Force external links to open in new tab cleanly
        $html = (string)preg_replace('/<a\b(?![^>]*target=)/i', '<a target="_blank" rel="noopener noreferrer" ', $html);

        return '<div class="wm-html-body">' . $html . '</div>';
    }

    public static function getUnreadTotalForUser(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        try {
            if (!self::tableExists()) {
                return 0;
            }
            return (int)static::find()
                ->where(['user_id' => $userId, 'folder' => self::FOLDER_INBOX, 'is_read' => 0])
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
