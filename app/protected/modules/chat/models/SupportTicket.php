<?php

namespace humhub\modules\chat\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Tracks a conversation (WhatsApp/Chatwoot or Internal Chat) where a user
 * requested human support ("suporte humano").
 *
 * @property int $id
 * @property string $channel whatsapp|internal
 * @property int $external_id Chatwoot conversation_id or HumHub user_id
 * @property string $contact_name
 * @property string|null $contact_meta
 * @property string|null $contact_avatar
 * @property string $trigger_message
 * @property int $trigger_at
 * @property string $status open|resolved
 * @property int|null $resolved_by
 * @property int|null $resolved_at
 * @property int $created_at
 * @property int $updated_at
 */
class SupportTicket extends ActiveRecord
{
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_INTERNAL = 'internal';

    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED = 'resolved';

    public static function tableName()
    {
        return 'chat_support_ticket';
    }

    public function rules()
    {
        return [
            [['channel', 'external_id', 'contact_name', 'trigger_message', 'trigger_at'], 'required'],
            [['channel'], 'in', 'range' => [self::CHANNEL_WHATSAPP, self::CHANNEL_INTERNAL]],
            [['status'], 'in', 'range' => [self::STATUS_OPEN, self::STATUS_RESOLVED]],
            [['external_id', 'trigger_at', 'resolved_by', 'resolved_at', 'created_at', 'updated_at'], 'integer'],
            [['contact_name', 'contact_meta'], 'string', 'max' => 180],
            [['contact_avatar', 'trigger_message'], 'string', 'max' => 500],
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            if (empty($this->status)) {
                $this->status = self::STATUS_OPEN;
            }
        }
        $this->updated_at = $now;
        return true;
    }

    public static function tableExists(): bool
    {
        try {
            return static::getDb()->getTableSchema(static::tableName(), false) !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Checks whether a message body or label array represents a human support request.
     *
     * @param string[] $labels
     */
    public static function matchesHumanSupport(string $text, array $labels = []): bool
    {
        foreach ($labels as $label) {
            $normLabel = self::normalize((string)$label);
            if ($normLabel === '') {
                continue;
            }
            if (
                str_contains($normLabel, 'suporte')
                || str_contains($normLabel, 'humano')
                || str_contains($normLabel, 'atendente')
                || str_contains($normLabel, 'handoff')
            ) {
                return true;
            }
        }

        $norm = self::normalize($text);
        if ($norm === '') {
            return false;
        }

        $patterns = [
            '/\bsuporte\s+humano\b/u',
            '/\batendimento\s+humano\b/u',
            '/\batendente\s+humano\b/u',
            '/\bfalar\s+com\s+(?:um\s+|uma\s+|o\s+|a\s+)?(?:humano|atendente|pessoa|suporte|especialista|alguem)\b/u',
            '/\b(?:quero|preciso|desejo|solicito|chamar|pedir)\s+(?:de\s+|um\s+|uma\s+)?(?:suporte\s+humano|atendente|humano|suporte)\b/u',
            '/\b(?:transferir|transferindo|encaminhar|encaminhando)\s+para\s+(?:um\s+|uma\s+|o\s+|a\s+)?(?:humano|atendente|suporte|equipe)\b/u',
            '/\bhuman\s+support\b/u',
        ];

        foreach ($patterns as $regex) {
            if (preg_match($regex, $norm)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Records or reopens a human support ticket when triggered by a newer message.
     */
    public static function registerRequest(
        string $channel,
        int $externalId,
        string $contactName,
        string $triggerMessage,
        int $triggerAt,
        ?string $contactMeta = null,
        ?string $contactAvatar = null
    ): ?self {
        if ($externalId <= 0 || !self::tableExists()) {
            return null;
        }

        $ticket = static::find()
            ->where(['channel' => $channel, 'external_id' => $externalId])
            ->one();

        $cleanMsg = mb_substr(trim((string)preg_replace('/\s+/', ' ', $triggerMessage)), 0, 480, 'UTF-8');
        if ($cleanMsg === '') {
            $cleanMsg = 'Solicitação de suporte humano';
        }

        if ($ticket !== null) {
            // If already resolved AFTER this trigger message, do not reopen it
            if (
                $ticket->status === self::STATUS_RESOLVED
                && $ticket->resolved_at !== null
                && $triggerAt <= (int)$ticket->resolved_at
            ) {
                return $ticket;
            }

            $ticket->contact_name = mb_substr(trim($contactName) ?: $ticket->contact_name, 0, 180, 'UTF-8');
            if ($contactMeta !== null && trim($contactMeta) !== '') {
                $ticket->contact_meta = mb_substr(trim($contactMeta), 0, 180, 'UTF-8');
            }
            if ($contactAvatar !== null && trim($contactAvatar) !== '') {
                $ticket->contact_avatar = mb_substr(trim($contactAvatar), 0, 500, 'UTF-8');
            }
            if ($triggerAt >= (int)$ticket->trigger_at) {
                $ticket->trigger_message = $cleanMsg;
                $ticket->trigger_at = $triggerAt;
            }
            $ticket->status = self::STATUS_OPEN;
            $ticket->resolved_by = null;
            $ticket->resolved_at = null;
            $ticket->save(false);
            return $ticket;
        }

        $ticket = new static();
        $ticket->channel = $channel;
        $ticket->external_id = $externalId;
        $ticket->contact_name = mb_substr(trim($contactName) ?: ('Usuário #' . $externalId), 0, 180, 'UTF-8');
        $ticket->contact_meta = $contactMeta !== null ? mb_substr(trim($contactMeta), 0, 180, 'UTF-8') : null;
        $ticket->contact_avatar = $contactAvatar !== null ? mb_substr(trim($contactAvatar), 0, 500, 'UTF-8') : null;
        $ticket->trigger_message = $cleanMsg;
        $ticket->trigger_at = $triggerAt ?: time();
        $ticket->status = self::STATUS_OPEN;
        $ticket->save(false);

        return $ticket;
    }

    public function markResolved(int $userId): bool
    {
        $this->status = self::STATUS_RESOLVED;
        $this->resolved_by = $userId;
        $this->resolved_at = time();
        return (bool)$this->save(false, ['status', 'resolved_by', 'resolved_at', 'updated_at']);
    }

    /**
     * @return self[]
     */
    public static function findOpen(): array
    {
        if (!self::tableExists()) {
            return [];
        }

        return static::find()
            ->where(['status' => self::STATUS_OPEN])
            ->orderBy(['trigger_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
    }

    public static function getOpenCount(): int
    {
        if (!self::tableExists()) {
            return 0;
        }

        return (int)static::find()
            ->where(['status' => self::STATUS_OPEN])
            ->count();
    }

    private static function normalize(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        return strtr($lower, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);
    }
}
