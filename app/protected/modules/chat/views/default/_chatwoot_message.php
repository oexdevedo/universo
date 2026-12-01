<?php

use humhub\helpers\Html;

/* @var $msg array<string, mixed> */

$id = (int)($msg['id'] ?? 0);
$content = trim((string)($msg['content'] ?? ''));
$isOutgoing = !empty($msg['is_outgoing']);
$isActivity = !empty($msg['is_activity']);
$isPrivate = !empty($msg['private']);
$senderName = trim((string)($msg['sender_name'] ?? ''));
$createdAt = (int)($msg['created_at'] ?? time());
$attachments = is_array($msg['attachments'] ?? null) ? $msg['attachments'] : [];

$time = date('Y-m-d', $createdAt) === date('Y-m-d')
    ? Yii::$app->formatter->asTime($createdAt, 'short')
    : Yii::$app->formatter->asDate($createdAt, 'short');
?>
<?php if ($isActivity): ?>
    <div class="chat-cw-activity" data-message-id="<?= $id ?>">
        <span><?= Html::encode($content) ?> · <?= Html::encode($time) ?></span>
    </div>
<?php else: ?>
    <div class="chat-message<?= $isOutgoing ? ' is-own' : ' is-other' ?><?= $isPrivate ? ' is-private-note' : '' ?><?= !empty($attachments) ? ' has-attachment' : '' ?>"
         data-message-id="<?= $id ?>">
        <?php if (!$isOutgoing): ?>
            <span class="chat-message-avatar chat-cw-avatar-sm">
                <?= Html::encode(mb_strtoupper(mb_substr($senderName ?: 'W', 0, 1))) ?>
            </span>
        <?php endif; ?>
        <div class="chat-message-content">
            <span class="chat-message-time">
                <?php if ($isPrivate): ?>
                    <i class="fa fa-lock" aria-hidden="true"></i> Nota interna ·
                <?php elseif ($senderName !== ''): ?>
                    <?= Html::encode($senderName) ?> ·
                <?php endif; ?>
                <?= Html::encode($time) ?>
            </span>
            <div class="chat-bubble">
                <?php foreach ($attachments as $att): ?>
                    <?php
                    $fType = (string)($att['file_type'] ?? 'file');
                    $dataUrl = (string)($att['data_url'] ?? '');
                    ?>
                    <?php if ($fType === 'image' && $dataUrl !== ''): ?>
                        <a class="chat-attachment-image" href="<?= Html::encode($dataUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <img src="<?= Html::encode($att['thumb_url'] ?: $dataUrl) ?>" alt="Imagem WhatsApp" loading="lazy">
                        </a>
                    <?php elseif ($fType === 'audio' && $dataUrl !== ''): ?>
                        <div class="chat-attachment-audio">
                            <audio controls preload="metadata" src="<?= Html::encode($dataUrl) ?>"></audio>
                        </div>
                    <?php elseif ($fType === 'video' && $dataUrl !== ''): ?>
                        <video class="chat-cw-video" controls preload="metadata" src="<?= Html::encode($dataUrl) ?>"></video>
                    <?php elseif ($dataUrl !== ''): ?>
                        <a class="chat-cw-file" href="<?= Html::encode($dataUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <i class="fa fa-paperclip"></i> Abrir anexo
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($content !== ''): ?>
                    <div class="chat-bubble-body"><?= nl2br(Html::encode($content)) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
