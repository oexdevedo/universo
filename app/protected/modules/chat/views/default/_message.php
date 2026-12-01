<?php

use humhub\helpers\Html;
use humhub\modules\chat\models\Message;
use humhub\modules\user\widgets\Image as UserImage;

/* @var $message Message */

$isOwn = (int)$message->sender_id === (int)Yii::$app->user->id;
$sender = $message->sender;
$senderLabel = $isOwn ? 'Você' : ($sender !== null ? $sender->displayName : 'Membro');
$time = date('Y-m-d', (int)$message->created_at) === date('Y-m-d')
    ? Yii::$app->formatter->asTime((int)$message->created_at, 'short')
    : Yii::$app->formatter->asDate((int)$message->created_at, 'short');
$attachmentUrl = $message->getAttachmentUrl();
$text = trim((string)$message->message);
?>
<div class="chat-message<?= $isOwn ? ' is-own' : ' is-other' ?><?= $message->hasAttachment() ? ' has-attachment' : '' ?>"
     data-message-id="<?= (int)$message->id ?>">
    <?php if (!$isOwn && $sender !== null) : ?>
        <span class="chat-message-avatar">
            <?= UserImage::widget([
                'user' => $sender,
                'width' => 32,
                'height' => 32,
                'link' => false,
                'hideOnlineStatus' => true,
            ]) ?>
        </span>
    <?php endif; ?>
    <div class="chat-message-content">
        <span class="chat-message-time"><?= Html::encode($senderLabel) ?>, <?= Html::encode($time) ?></span>
        <div class="chat-bubble">
            <?php if ($message->isImage() && $attachmentUrl !== null) : ?>
                <a class="chat-attachment-image" href="<?= Html::encode($attachmentUrl) ?>"
                   target="_blank" rel="noopener noreferrer">
                    <img src="<?= Html::encode($attachmentUrl) ?>" alt="<?= Html::encode($message->attachment_name ?: 'Imagem enviada') ?>" loading="lazy">
                </a>
                <?php if ($message->isDriveAttachment() || $message->isExternalAttachment()): ?>
                    <span class="chat-attachment-source-tag">
                        <i class="fa <?= $message->isDriveAttachment() ? 'fa-folder-open-o' : 'fa-external-link' ?>" aria-hidden="true"></i>
                        <?= Html::encode($message->getAttachmentSourceLabel()) ?>
                    </span>
                <?php endif; ?>
            <?php elseif ($message->isVideo() && $attachmentUrl !== null) : ?>
                <div class="chat-attachment-video-wrap">
                    <video class="chat-attachment-video" controls playsinline preload="metadata" src="<?= Html::encode($attachmentUrl) ?>"></video>
                    <span class="chat-attachment-source-tag">
                        <i class="fa <?= $message->isDriveAttachment() ? 'fa-folder-open-o' : 'fa-film' ?>" aria-hidden="true"></i>
                        <?= Html::encode($message->attachment_name ?: 'Vídeo') ?> · <?= Html::encode($message->getAttachmentSourceLabel()) ?>
                    </span>
                </div>
            <?php elseif ($message->isAudio() && $attachmentUrl !== null) : ?>
                <div class="chat-attachment-audio">
                    <audio controls preload="metadata" src="<?= Html::encode($attachmentUrl) ?>"></audio>
                    <?php if ($message->getAudioDurationLabel() !== null) : ?>
                        <span class="chat-audio-duration">
                            <i class="fa fa-microphone" aria-hidden="true"></i>
                            <?= Html::encode($message->getAudioDurationLabel()) ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php elseif ($message->isFile() && $attachmentUrl !== null) : ?>
                <?php
                $isDrive = $message->isDriveAttachment();
                $isExt = $message->isExternalAttachment();
                $sizeLbl = $message->getAttachmentSizeLabel();
                ?>
                <a class="chat-attachment-file" href="<?= Html::encode($attachmentUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <span class="chat-attachment-file-icon<?= $isDrive ? ' is-drive' : ($isExt ? ' is-ext' : '') ?>">
                        <i class="fa <?= $isDrive ? 'fa-folder-open-o' : ($isExt ? 'fa-external-link' : 'fa-file-text-o') ?>" aria-hidden="true"></i>
                    </span>
                    <span class="chat-attachment-file-meta">
                        <strong><?= Html::encode($message->attachment_name ?: 'Abrir anexo') ?></strong>
                        <small>
                            <?= Html::encode($message->getAttachmentSourceLabel()) ?>
                            <?= $sizeLbl !== '' ? ' · ' . Html::encode($sizeLbl) : '' ?>
                        </small>
                    </span>
                    <i class="fa fa-angle-right chat-attachment-file-arrow" aria-hidden="true"></i>
                </a>
            <?php endif; ?>

            <?php if ($text !== '') : ?>
                <div class="chat-bubble-body"><?= nl2br(Html::encode($text)) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
