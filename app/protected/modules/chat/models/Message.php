<?php

namespace humhub\modules\chat\models;

use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * A single private chat message.
 *
 * @property int $id
 * @property int $sender_id
 * @property int $recipient_id
 * @property string $message
 * @property int $created_at
 * @property int|null $read_at
 * @property string|null $attachment_path
 * @property string|null $attachment_type
 * @property string|null $attachment_name
 * @property string|null $attachment_mime
 * @property int|null $attachment_size
 * @property string|null $attachment_meta
 *
 * @property-read User $sender
 * @property-read User $recipient
 */
class Message extends ActiveRecord
{
    public const MAX_LENGTH = 4000;

    public const TYPE_IMAGE = 'image';
    public const TYPE_AUDIO = 'audio';
    public const TYPE_VIDEO = 'video';
    public const TYPE_FILE = 'file';

    public const MAX_IMAGE_BYTES = 8 * 1024 * 1024;
    public const MAX_AUDIO_BYTES = 25 * 1024 * 1024;
    public const MAX_FILE_BYTES = 50 * 1024 * 1024;
    public const MAX_AUDIO_SECONDS = 120;

    /**
     * @var bool set by the controller while a file upload is being validated,
     * so a message with only an attachment is accepted before the file has
     * been stored and the columns are filled.
     */
    public $hasPendingAttachment = false;

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'chat_message';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['recipient_id'], 'required'],
            ['recipient_id', 'integer'],
            ['recipient_id', 'validateRecipient'],
            ['message', 'filter', 'filter' => 'trim'],
            ['message', 'string', 'max' => self::MAX_LENGTH],
            ['message', 'validateBody', 'skipOnEmpty' => false],
            ['attachment_path', 'string', 'max' => 500],
            ['attachment_type', 'in', 'range' => [self::TYPE_IMAGE, self::TYPE_AUDIO, self::TYPE_VIDEO, self::TYPE_FILE]],
            ['attachment_name', 'string', 'max' => 255],
            ['attachment_mime', 'string', 'max' => 100],
            ['attachment_size', 'integer'],
            ['attachment_meta', 'string', 'max' => 255],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'recipient_id' => 'Pessoa',
            'message' => 'Mensagem',
        ];
    }

    /**
     * A message needs text or an attachment, but not both.
     */
    public function validateBody($attribute)
    {
        if (trim((string)$this->message) !== '' || $this->hasAttachment()) {
            return;
        }

        if ($this->hasPendingAttachment) {
            return;
        }

        $this->addError($attribute, 'Escreva uma mensagem ou anexe um arquivo, mídia ou link.');
    }

    /**
     * A message may only target another active member of the network.
     */
    public function validateRecipient($attribute)
    {
        if ($this->recipient_id === null || $this->recipient_id === '') {
            return;
        }

        if ((int)$this->recipient_id === (int)Yii::$app->user->id) {
            $this->addError($attribute, 'Você não pode enviar uma mensagem para si mesmo.');
            return;
        }

        if ($this->getRecipient()->andWhere(['status' => User::STATUS_ENABLED])->one() === null) {
            $this->addError($attribute, 'Selecione uma pessoa válida.');
        }
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($insert) {
            $this->sender_id = (int)Yii::$app->user->id;
            $this->created_at = time();
        }

        return true;
    }

    public function getSender(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'sender_id']);
    }

    public function getRecipient(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'recipient_id']);
    }

    public function hasAttachment(): bool
    {
        return $this->attachment_path !== null && $this->attachment_path !== '';
    }

    public function isImage(): bool
    {
        return $this->hasAttachment() && $this->attachment_type === self::TYPE_IMAGE;
    }

    public function isAudio(): bool
    {
        return $this->hasAttachment() && $this->attachment_type === self::TYPE_AUDIO;
    }

    public function isVideo(): bool
    {
        return $this->hasAttachment() && $this->attachment_type === self::TYPE_VIDEO;
    }

    public function isFile(): bool
    {
        return $this->hasAttachment() && $this->attachment_type === self::TYPE_FILE;
    }

    public function isExternalAttachment(): bool
    {
        $path = (string)$this->attachment_path;
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }

    public function isDriveAttachment(): bool
    {
        return str_starts_with((string)$this->attachment_path, '/uploads/drive/');
    }

    public function getAttachmentSourceLabel(): string
    {
        if ($this->isDriveAttachment()) {
            return 'Drive';
        }
        if ($this->isExternalAttachment()) {
            return 'Anexo externo';
        }
        return 'Arquivo';
    }

    public function getAttachmentSizeLabel(): string
    {
        $bytes = (int)$this->attachment_size;
        if ($bytes <= 0) {
            return '';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }

    /**
     * Public or authenticated URL for this attachment.
     */
    public function getAttachmentUrl(): ?string
    {
        if (!$this->hasAttachment()) {
            return null;
        }

        if ($this->isExternalAttachment() || $this->isDriveAttachment()) {
            return (string)$this->attachment_path;
        }

        return Url::to(['/chat/default/attachment', 'id' => (int)$this->id]);
    }

    /**
     * Absolute path of the stored file, or null when it does not exist.
     */
    public function getAttachmentAbsolutePath(): ?string
    {
        if (!$this->hasAttachment()) {
            return null;
        }

        return Yii::getAlias('@webroot') . '/' . ltrim((string)$this->attachment_path, '/');
    }

    /**
     * Duration of a voice message in seconds, when known.
     */
    public function getAudioDuration(): ?int
    {
        if (!$this->isAudio()) {
            return null;
        }

        $seconds = (int)$this->attachment_meta;

        return $seconds > 0 ? $seconds : null;
    }

    public function getAudioDurationLabel(): ?string
    {
        $seconds = $this->getAudioDuration();

        if ($seconds === null) {
            return null;
        }

        return sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    /**
     * Short label used in the conversation list when the message has no text.
     */
    public function getAttachmentPreview(): string
    {
        if ($this->isImage()) {
            return $this->isDriveAttachment() ? 'Imagem (Drive)' : 'Imagem';
        }

        if ($this->isVideo()) {
            return $this->isDriveAttachment() ? 'Vídeo (Drive)' : 'Vídeo';
        }

        if ($this->isAudio()) {
            $duration = $this->getAudioDurationLabel();

            return $duration !== null ? 'Mensagem de voz · ' . $duration : 'Mensagem de voz';
        }

        if ($this->isFile()) {
            $name = trim((string)$this->attachment_name);
            $prefix = $this->isDriveAttachment() ? 'Drive: ' : ($this->isExternalAttachment() ? 'Anexo externo: ' : 'Arquivo: ');
            return $prefix . ($name !== '' ? $name : 'documento');
        }

        return '';
    }

    /**
     * Messages exchanged between two people, oldest first.
     */
    public static function findConversation(int $firstUserId, int $secondUserId): ActiveQuery
    {
        return static::find()
            ->where([
                'or',
                ['sender_id' => $firstUserId, 'recipient_id' => $secondUserId],
                ['sender_id' => $secondUserId, 'recipient_id' => $firstUserId],
            ])
            ->orderBy(['id' => SORT_ASC]);
    }

    /**
     * Number of unread messages of the given person.
     */
    public static function getUnreadCount(int $userId): int
    {
        return (int)static::find()
            ->where(['recipient_id' => $userId, 'read_at' => null])
            ->count();
    }

    /**
     * Marks every message of the conversation as read for the recipient.
     */
    public static function markConversationRead(int $userId, int $partnerId): int
    {
        return (int)static::updateAll(
            ['read_at' => time()],
            ['recipient_id' => $userId, 'sender_id' => $partnerId, 'read_at' => null],
        );
    }
}
