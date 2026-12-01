<?php

namespace humhub\modules\webmail\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\drive\models\DriveFile;
use humhub\modules\webmail\components\ImapClient;
use humhub\modules\webmail\components\SmtpClient;
use humhub\modules\webmail\models\EmailAccount;
use humhub\modules\webmail\models\EmailMessage;
use humhub\modules\webmail\Module;
use Yii;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $subLayout = '@webmail/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex($folder = 'INBOX', $accountId = null, $id = null, $q = '', $filter = 'all')
    {
        $me = (int)Yii::$app->user->id;
        $allowedFolders = ['INBOX', 'STARRED', 'SENT', 'TRASH'];
        $folder = strtoupper(trim((string)$folder));
        if (!in_array($folder, $allowedFolders, true)) {
            $folder = 'INBOX';
        }
        $q = trim((string)$q);
        $filter = in_array((string)$filter, ['all', 'unread'], true) ? (string)$filter : 'all';

        $accounts = EmailAccount::tableExists()
            ? EmailAccount::find()
                ->where(['user_id' => $me])
                ->orderBy(['is_default' => SORT_DESC, 'id' => SORT_ASC])
                ->all()
            : [];

        $activeAccount = null;
        if ($accountId !== null && $accountId !== '' && (int)$accountId > 0) {
            foreach ($accounts as $acc) {
                if ((int)$acc->id === (int)$accountId) {
                    $activeAccount = $acc;
                    break;
                }
            }
        }

        $counts = [
            'inbox' => 0,
            'unread' => 0,
            'starred' => 0,
            'sent' => 0,
            'trash' => 0,
        ];
        $accountUnread = [];
        $messages = [];
        $activeMessage = null;

        if (EmailMessage::tableExists() && !empty($accounts)) {
            foreach ($accounts as $acc) {
                $accountUnread[(int)$acc->id] = $acc->getUnreadCount();
            }

            $baseCond = ['user_id' => $me];
            if ($activeAccount !== null) {
                $baseCond['account_id'] = (int)$activeAccount->id;
            }

            $counts['inbox'] = (int)EmailMessage::find()->where($baseCond)->andWhere(['folder' => EmailMessage::FOLDER_INBOX])->count();
            $counts['unread'] = (int)EmailMessage::find()->where($baseCond)->andWhere(['folder' => EmailMessage::FOLDER_INBOX, 'is_read' => 0])->count();
            $counts['starred'] = (int)EmailMessage::find()->where($baseCond)->andWhere(['is_starred' => 1])->andWhere(['<>', 'folder', EmailMessage::FOLDER_TRASH])->count();
            $counts['sent'] = (int)EmailMessage::find()->where($baseCond)->andWhere(['folder' => EmailMessage::FOLDER_SENT])->count();
            $counts['trash'] = (int)EmailMessage::find()->where($baseCond)->andWhere(['folder' => EmailMessage::FOLDER_TRASH])->count();

            $msgQuery = EmailMessage::find()
                ->with('account')
                ->where($baseCond)
                ->orderBy(['sent_at' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(120);

            if ($folder === 'STARRED') {
                $msgQuery->andWhere(['is_starred' => 1])->andWhere(['<>', 'folder', EmailMessage::FOLDER_TRASH]);
            } else {
                $msgQuery->andWhere(['folder' => $folder]);
            }

            if ($filter === 'unread') {
                $msgQuery->andWhere(['is_read' => 0]);
            }

            if ($q !== '') {
                $msgQuery->andWhere([
                    'or',
                    ['like', 'subject', $q],
                    ['like', 'from_name', $q],
                    ['like', 'from_email', $q],
                    ['like', 'to_list', $q],
                    ['like', 'snippet', $q],
                ]);
            }

            $messages = $msgQuery->all();

            if ($id !== null && $id !== '' && (int)$id > 0) {
                $activeMessage = EmailMessage::find()
                    ->with('account')
                    ->where(['id' => (int)$id, 'user_id' => $me])
                    ->one();
            } elseif (!empty($messages)) {
                $activeMessage = $messages[0];
            }

            if ($activeMessage !== null && (int)$activeMessage->is_read === 0) {
                $activeMessage->is_read = 1;
                $activeMessage->save(false, ['is_read']);
                if ($counts['unread'] > 0 && $activeMessage->folder === EmailMessage::FOLDER_INBOX) {
                    $counts['unread']--;
                }
                $accId = (int)$activeMessage->account_id;
                if (isset($accountUnread[$accId]) && $accountUnread[$accId] > 0 && $activeMessage->folder === EmailMessage::FOLDER_INBOX) {
                    $accountUnread[$accId]--;
                }
            }
        }

        $this->view->setPageTitle('E-mail');

        return $this->render('index', [
            'accounts' => $accounts,
            'activeAccount' => $activeAccount,
            'accountUnread' => $accountUnread,
            'folder' => $folder,
            'filter' => $filter,
            'q' => $q,
            'counts' => $counts,
            'messages' => $messages,
            'activeMessage' => $activeMessage,
            'providers' => Module::getProviders(),
            'flashMsg' => (string)Yii::$app->request->get('msg', ''),
        ]);
    }

    public function actionAccounts()
    {
        $me = (int)Yii::$app->user->id;
        $accounts = EmailAccount::tableExists()
            ? EmailAccount::find()
                ->where(['user_id' => $me])
                ->orderBy(['is_default' => SORT_DESC, 'id' => SORT_ASC])
                ->all()
            : [];

        $this->view->setPageTitle('Contas de E-mail');

        return $this->render('accounts', [
            'accounts' => $accounts,
            'providers' => Module::getProviders(),
            'flashMsg' => (string)Yii::$app->request->get('msg', ''),
        ]);
    }

    public function actionAccountCreate($provider = 'hostinger')
    {
        $providers = Module::getProviders();
        $providerKey = isset($providers[(string)$provider]) ? (string)$provider : 'hostinger';

        $account = new EmailAccount();
        $account->user_id = (int)Yii::$app->user->id;
        $account->sender_name = Yii::$app->user->identity->displayName ?? '';
        $account->applyProviderDefaults($providerKey);

        if ($this->request->isPost) {
            $account->load($this->request->post());
            $account->user_id = (int)Yii::$app->user->id;
            $account->is_default = !empty($this->request->post('EmailAccount')['is_default']) ? 1 : 0;

            if ($account->save()) {
                // Attempt quick initial IMAP sync if requested (never blocks saving)
                if ($this->request->post('sync_now', '1') === '1') {
                    try {
                        (new ImapClient())->syncAccount($account, 20, 10);
                    } catch (\Throwable $e) {
                    }
                }
                return $this->redirect(['index', 'accountId' => (int)$account->id, 'msg' => 'account_created']);
            }
        }

        $this->view->setPageTitle('Conectar Conta de E-mail');

        return $this->render('account_form', [
            'account' => $account,
            'isCreate' => true,
            'providers' => $providers,
        ]);
    }

    public function actionAccountEdit($id)
    {
        $account = $this->findMyAccount((int)$id);

        if ($this->request->isPost) {
            $postData = $this->request->post('EmailAccount', []);
            $account->load($this->request->post());
            $account->user_id = (int)Yii::$app->user->id;
            $account->is_default = !empty($postData['is_default']) ? 1 : 0;

            if ($account->save()) {
                return $this->redirect(['accounts', 'msg' => 'account_updated']);
            }
        }

        $this->view->setPageTitle('Editar Conta: ' . $account->email);

        return $this->render('account_form', [
            'account' => $account,
            'isCreate' => false,
            'providers' => Module::getProviders(),
        ]);
    }

    public function actionAccountDelete($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige POST.');
        }

        $account = $this->findMyAccount((int)$id);
        EmailMessage::deleteAll(['account_id' => (int)$account->id, 'user_id' => (int)$account->user_id]);
        $account->delete();

        return $this->redirect(['accounts', 'msg' => 'account_deleted']);
    }

    /**
     * AJAX live connection test for IMAP + SMTP (works before saving or on an existing account).
     */
    public function actionAccountTest()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->request->isPost) {
            return ['ok' => false, 'message' => 'Método inválido.'];
        }

        $existingId = (int)$this->request->post('accountId', 0);
        $existing = $existingId > 0 ? $this->findMyAccount($existingId) : null;

        $postAcc = $this->request->post('EmailAccount', []);
        $email = trim((string)($postAcc['email'] ?? ($existing ? $existing->email : '')));
        $username = trim((string)($postAcc['username'] ?? ($existing ? $existing->username : ''))) ?: $email;
        $password = (string)($postAcc['plain_password'] ?? '');
        if ($password === '' && $existing !== null) {
            $password = $existing->getPlainPassword();
        }

        $imapHost = trim((string)($postAcc['imap_host'] ?? ($existing ? $existing->imap_host : '')));
        $imapPort = (int)($postAcc['imap_port'] ?? ($existing ? $existing->imap_port : 993));
        $imapEnc = (string)($postAcc['imap_encryption'] ?? ($existing ? $existing->imap_encryption : 'ssl'));

        $smtpHost = trim((string)($postAcc['smtp_host'] ?? ($existing ? $existing->smtp_host : '')));
        $smtpPort = (int)($postAcc['smtp_port'] ?? ($existing ? $existing->smtp_port : 465));
        $smtpEnc = (string)($postAcc['smtp_encryption'] ?? ($existing ? $existing->smtp_encryption : 'ssl'));

        if ($username === '' || $password === '') {
            return [
                'ok' => false,
                'message' => 'Informe o e-mail/usuário e a senha (ou Senha de App) para testar a conexão.',
            ];
        }

        $imapRes = (new ImapClient())->testConnection($imapHost, $imapPort, $imapEnc, $username, $password);
        $smtpRes = (new SmtpClient())->testConnection($smtpHost, $smtpPort, $smtpEnc, $username, $password);

        return [
            'ok' => !empty($imapRes['ok']) && !empty($smtpRes['ok']),
            'imap' => $imapRes,
            'smtp' => $smtpRes,
            'message' => (!empty($imapRes['ok']) && !empty($smtpRes['ok']))
                ? 'Conexão IMAP e SMTP validada com sucesso!'
                : 'Verifique os detalhes abaixo para concluir a configuração.',
        ];
    }

    /**
     * Triggers live IMAP synchronization for one or all of the user's connected accounts.
     */
    public function actionSync()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Sincronizar exige POST.');
        }

        $me = (int)Yii::$app->user->id;
        $accountId = (int)$this->request->post('accountId', 0);

        $targets = $accountId > 0
            ? [$this->findMyAccount($accountId)]
            : EmailAccount::find()->where(['user_id' => $me])->all();

        $totalSynced = 0;
        $errors = [];
        $details = [];

        foreach ($targets as $acc) {
            $res = (new ImapClient())->syncAccount($acc, 30, 15);
            $totalSynced += (int)$res['synced'];
            $details[] = [
                'accountId' => (int)$acc->id,
                'email' => $acc->email,
                'ok' => (bool)$res['ok'],
                'synced' => (int)$res['synced'],
                'message' => (string)$res['message'],
            ];
            if (!$res['ok']) {
                $errors[] = $acc->email . ': ' . $res['message'];
            }
        }

        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'ok' => empty($errors),
                'synced' => $totalSynced,
                'errors' => $errors,
                'details' => $details,
                'message' => empty($errors)
                    ? ($totalSynced > 0 ? ($totalSynced . ' novo(s) e-mail(s) sincronizado(s)!') : 'Caixa de entrada já está atualizada.')
                    : implode(' | ', $errors),
            ];
        }

        return $this->redirect(['index', 'accountId' => $accountId ?: null, 'msg' => empty($errors) ? 'synced' : 'sync_error']);
    }

    /**
     * Sends a real email via the selected account's SMTP server and saves a copy in SENT.
     */
    public function actionSend()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Enviar exige POST.');
        }

        $accountId = (int)$this->request->post('accountId', 0);
        $account = $this->findMyAccount($accountId);

        $toRaw = (string)$this->request->post('to', '');
        $ccRaw = (string)$this->request->post('cc', '');
        $bccRaw = (string)$this->request->post('bcc', '');
        $subject = trim((string)$this->request->post('subject', ''));
        $bodyText = (string)$this->request->post('body', '');
        $inReplyTo = trim((string)$this->request->post('inReplyTo', ''));

        $to = SmtpClient::parseEmailList($toRaw);
        $cc = SmtpClient::parseEmailList($ccRaw);
        $bcc = SmtpClient::parseEmailList($bccRaw);

        if (empty($to)) {
            return $this->respondJsonOrRedirect(false, 'Informe pelo menos um destinatário válido em "Para".');
        }
        if ($subject === '') {
            $subject = '(Sem assunto)';
        }

        // Collect optional local file upload and/or Drive file attachment
        $attachments = [];
        $attMeta = [];

        $uploaded = UploadedFile::getInstanceByName('attachment');
        if ($uploaded !== null && !$uploaded->hasError && $uploaded->size > 0) {
            if ($uploaded->size > 20 * 1024 * 1024) {
                return $this->respondJsonOrRedirect(false, 'O anexo excede o limite de 20 MB.');
            }
            $attachments[] = [
                'name' => $uploaded->name,
                'path' => $uploaded->tempName,
                'mime' => $uploaded->type ?: 'application/octet-stream',
            ];
            $attMeta[] = [
                'name' => $uploaded->name,
                'size' => (int)$uploaded->size,
                'mime' => $uploaded->type ?: 'application/octet-stream',
            ];
        }

        $driveFileId = (int)$this->request->post('driveFileId', 0);
        if ($driveFileId > 0 && Yii::$app->hasModule('drive') && class_exists(DriveFile::class)) {
            $df = DriveFile::findOne(['id' => $driveFileId, 'is_trashed' => 0]);
            if ($df !== null && $df->canView(Yii::$app->user->identity) && is_file($df->getDiskPath())) {
                if ((int)$df->size_bytes > 20 * 1024 * 1024) {
                    return $this->respondJsonOrRedirect(false, 'Arquivo do Drive excede 20 MB para anexo de e-mail.');
                }
                $attachments[] = [
                    'name' => $df->original_name ?: $df->name,
                    'path' => $df->getDiskPath(),
                    'mime' => $df->mime_type ?: 'application/octet-stream',
                ];
                $attMeta[] = [
                    'name' => $df->original_name ?: $df->name,
                    'size' => (int)$df->size_bytes,
                    'mime' => $df->mime_type ?: 'application/octet-stream',
                    'url' => $df->getPublicUrl(),
                ];
            }
        }

        // Append signature if configured and not already in body
        $sig = trim((string)$account->signature);
        if ($sig !== '' && !str_contains($bodyText, $sig)) {
            $bodyText = rtrim($bodyText) . "\n\n--\n" . $sig;
        }

        $res = (new SmtpClient())->send($account, [
            'to' => $to,
            'cc' => $cc,
            'bcc' => $bcc,
            'subject' => $subject,
            'body_text' => $bodyText,
            'in_reply_to' => $inReplyTo !== '' ? $inReplyTo : null,
            'attachments' => $attachments,
        ]);

        if (empty($res['ok'])) {
            return $this->respondJsonOrRedirect(false, (string)($res['error'] ?? 'Falha ao enviar e-mail via SMTP.'));
        }

        // Persist sent copy locally so user immediately sees it in Enviados
        $sentMsg = new EmailMessage();
        $sentMsg->account_id = (int)$account->id;
        $sentMsg->user_id = (int)$account->user_id;
        $sentMsg->folder = EmailMessage::FOLDER_SENT;
        $sentMsg->remote_folder = 'SENT_LOCAL';
        $sentMsg->remote_uid = 'sent-' . time() . '-' . bin2hex(random_bytes(4));
        $sentMsg->message_id_header = $res['message_id'] ?? null;
        $sentMsg->in_reply_to = $inReplyTo !== '' ? $inReplyTo : null;
        $sentMsg->from_name = $account->getSenderDisplayName();
        $sentMsg->from_email = $account->email;
        $sentMsg->to_list = implode(', ', $to);
        $sentMsg->cc_list = !empty($cc) ? implode(', ', $cc) : null;
        $sentMsg->subject = $subject;
        $sentMsg->body_text = $bodyText;
        $sentMsg->body_html = '';
        $sentMsg->is_read = 1;
        $sentMsg->is_starred = 0;
        $sentMsg->has_attachments = empty($attMeta) ? 0 : 1;
        $sentMsg->attachments_json = empty($attMeta) ? null : json_encode($attMeta, JSON_UNESCAPED_UNICODE);
        $sentMsg->sent_at = time();
        $sentMsg->save(false);

        return $this->respondJsonOrRedirect(true, 'E-mail enviado com sucesso!', ['messageId' => (int)$sentMsg->id]);
    }

    public function actionToggleStar($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }
        $msg = $this->findMyMessage((int)$id);
        $msg->is_starred = $msg->is_starred ? 0 : 1;
        $msg->save(false, ['is_starred']);

        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'starred' => (bool)$msg->is_starred];
        }
        return $this->redirect(['index', 'folder' => $msg->folder, 'id' => $msg->id]);
    }

    public function actionToggleRead($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }
        $msg = $this->findMyMessage((int)$id);
        $msg->is_read = $msg->is_read ? 0 : 1;
        $msg->save(false, ['is_read']);

        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true, 'read' => (bool)$msg->is_read];
        }
        return $this->redirect(['index', 'folder' => $msg->folder]);
    }

    public function actionTrash($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }
        $msg = $this->findMyMessage((int)$id);
        $prevFolder = $msg->folder;
        $msg->folder = EmailMessage::FOLDER_TRASH;
        $msg->save(false, ['folder']);

        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }
        return $this->redirect(['index', 'folder' => $prevFolder, 'msg' => 'trashed']);
    }

    public function actionRestore($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Operação exige POST.');
        }
        $msg = $this->findMyMessage((int)$id);
        $msg->folder = EmailMessage::FOLDER_INBOX;
        $msg->save(false, ['folder']);

        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }
        return $this->redirect(['index', 'folder' => 'INBOX', 'id' => $msg->id, 'msg' => 'restored']);
    }

    public function actionDelete($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige POST.');
        }
        $msg = $this->findMyMessage((int)$id);
        $msg->delete();

        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => true];
        }
        return $this->redirect(['index', 'folder' => 'TRASH', 'msg' => 'deleted']);
    }

    public function actionUnread()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return [
            'unread' => EmailMessage::getUnreadTotalForUser((int)Yii::$app->user->id),
        ];
    }

    private function respondJsonOrRedirect(bool $ok, string $message, array $extra = [])
    {
        if ($this->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return array_merge(['ok' => $ok, 'message' => $message], $extra);
        }
        Yii::$app->session->setFlash($ok ? 'success' : 'error', $message);
        return $this->redirect(['index', 'folder' => $ok ? 'SENT' : 'INBOX', 'msg' => $ok ? 'sent' : 'send_error']);
    }

    private function findMyAccount(int $id): EmailAccount
    {
        $acc = EmailAccount::findOne(['id' => $id, 'user_id' => (int)Yii::$app->user->id]);
        if ($acc === null) {
            throw new NotFoundHttpException('Conta de e-mail não encontrada.');
        }
        return $acc;
    }

    private function findMyMessage(int $id): EmailMessage
    {
        $msg = EmailMessage::findOne(['id' => $id, 'user_id' => (int)Yii::$app->user->id]);
        if ($msg === null) {
            throw new NotFoundHttpException('Mensagem não encontrada.');
        }
        return $msg;
    }
}
