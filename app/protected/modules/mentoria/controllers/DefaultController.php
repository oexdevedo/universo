<?php

namespace humhub\modules\mentoria\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\finance\components\TutuApiClient;
use humhub\modules\mentoria\components\ProtocolCatalog;
use humhub\modules\mentoria\components\TutuStudentSyncService;
use humhub\modules\mentoria\models\MentoriaDocument;
use humhub\modules\mentoria\models\MentoriaEncounter;
use humhub\modules\mentoria\models\MentoriaSchema;
use humhub\modules\mentoria\models\MentoriaStudent;
use humhub\modules\mentoria\Module;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DefaultController extends Controller
{
    public $subLayout = '@mentoria/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function beforeAction($action)
    {
        MentoriaSchema::ensureTables();
        return parent::beforeAction($action);
    }

    public function actionIndex($view = 'board', $q = '', $status = '', $phase = '', $alert = '', $scope = '')
    {
        $isAdmin = Module::isAdmin();
        $isMentor = Module::isMentor();
        $currentUser = Yii::$app->user->identity;

        // Se o usuário logado for aluno (não é admin nem mentor), mostra o Portal do Aluno
        if (!$isMentor) {
            $email = strtolower(trim((string)($currentUser->email ?? '')));
            $myStudent = $email !== '' ? MentoriaStudent::find()->where(['email' => $email])->one() : null;
            $encounters = [];
            $documents = [];
            if ($myStudent !== null) {
                $myStudent->initializeDefaultEncounters();
                $encounters = $myStudent->getEncounters()->all();
                $documents = $myStudent->getDocuments()->all();
            }
            return $this->render('student_portal', [
                'student' => $myStudent,
                'encounters' => $encounters,
                'documents' => $documents,
            ]);
        }

        $view = $view === 'list' ? 'list' : 'board';
        $q = trim((string)$q);
        $status = array_key_exists((string)$status, Module::getStudentStatuses()) ? (string)$status : '';
        $phase = array_key_exists((string)$phase, Module::getPhases()) ? (string)$phase : '';
        $alert = in_array((string)$alert, ['contract', 'evolution'], true) ? (string)$alert : '';
        if ($scope === '') {
            $scope = $isAdmin ? 'all' : 'mine';
        }
        $scope = $scope === 'mine' ? 'mine' : 'all';

        $studentQuery = MentoriaStudent::find()
            ->with(['encounters', 'documents', 'mentor'])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
        if ($scope === 'mine') {
            $studentQuery->andWhere(['mentor_id' => (int)Yii::$app->user->id]);
        }
        $allStudents = $studentQuery->all();

        $totalCount = count($allStudents);
        $activeCount = 0;
        $contractAlerts = [];
        $evolutionAlerts = [];
        $totalSettled = 0.0;
        $totalSavings = 0.0;
        $evolutionSum = 0;

        foreach ($allStudents as $s) {
            if ($s->status === Module::STATUS_ACTIVE) {
                $activeCount++;
            }
            if ($s->isNearContractEnd(30) || $s->isContractExpired()) {
                $contractAlerts[] = $s;
            }
            $evoStatus = $s->getEvolutionStatus();
            if ($s->status === Module::STATUS_ACTIVE && $evoStatus['key'] === 'atencao') {
                $evolutionAlerts[] = $s;
            }
            $totalSettled += (float)$s->settled_debt_total;
            $totalSavings += (float)$s->negotiated_savings_total;
            $evolutionSum += $s->getEvolutionScore();
        }

        $avgEvolution = $totalCount > 0 ? (int)round($evolutionSum / $totalCount) : 0;

        $filtered = array_values(array_filter($allStudents, static function (MentoriaStudent $s) use ($q, $status, $phase, $alert): bool {
            if ($status !== '' && $s->status !== $status) {
                return false;
            }
            if ($phase !== '' && $s->getCurrentPhase() !== $phase) {
                return false;
            }
            if ($alert === 'contract' && !$s->isNearContractEnd(30) && !$s->isContractExpired()) {
                return false;
            }
            if ($alert === 'evolution' && $s->getEvolutionStatus()['key'] !== 'atencao') {
                return false;
            }
            if ($q !== '') {
                $haystack = mb_strtolower(
                    $s->name . ' ' . ($s->email ?? '') . ' ' . ($s->phone ?? '') . ' ' . ($s->city ?? '') . ' ' . ($s->profession ?? '')
                );
                if (mb_strpos($haystack, mb_strtolower($q)) === false) {
                    return false;
                }
            }
            return true;
        }));

        return $this->render('index', [
            'viewMode' => $view,
            'q' => $q,
            'status' => $status,
            'phase' => $phase,
            'alert' => $alert,
            'students' => $filtered,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'contractAlerts' => $contractAlerts,
            'evolutionAlerts' => $evolutionAlerts,
            'totalSettled' => $totalSettled,
            'totalSavings' => $totalSavings,
            'avgEvolution' => $avgEvolution,
            'tutuAuthCfg' => TutuStudentSyncService::loadAuthConfig(),
            'isAdmin' => $isAdmin,
            'scope' => $scope,
        ]);
    }

    public function actionMentors()
    {
        $this->requireAdmin();
        $group = Module::ensureMentorGroup();
        $mentorUserIds = $group !== null
            ? array_map('intval', GroupUser::find()->select('user_id')->where(['group_id' => $group->id])->column())
            : [];

        $allUsers = User::find()->where(['status' => User::STATUS_ENABLED])->orderBy(['username' => SORT_ASC])->all();
        $studentCounts = [];
        $rows = MentoriaStudent::find()
            ->select(['mentor_id', 'COUNT(*) AS cnt'])
            ->groupBy('mentor_id')
            ->asArray()
            ->all();
        foreach ($rows as $r) {
            $studentCounts[(int)$r['mentor_id']] = (int)$r['cnt'];
        }

        return $this->render('mentors', [
            'group' => $group,
            'mentorUserIds' => $mentorUserIds,
            'allUsers' => $allUsers,
            'studentCounts' => $studentCounts,
        ]);
    }

    public function actionCreateMentor()
    {
        $this->requireAdmin();
        if (Yii::$app->request->isPost) {
            $name = trim((string)Yii::$app->request->post('name', ''));
            $email = strtolower(trim((string)Yii::$app->request->post('email', '')));
            $password = (string)Yii::$app->request->post('password', '');
            $phone = trim((string)Yii::$app->request->post('phone', ''));

            if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Yii::$app->getSession()->setFlash('error', 'Informe um nome e um e-mail válido para o mentor.');
                return $this->redirect(['mentors']);
            }
            if (strlen($password) < 6) {
                Yii::$app->getSession()->setFlash('error', 'A senha inicial do mentor deve ter pelo menos 6 caracteres.');
                return $this->redirect(['mentors']);
            }

            $res = TutuStudentSyncService::ensureHumHubUser($email, $name, $phone, $password);
            $user = $res['user'];
            if ($user === null) {
                Yii::$app->getSession()->setFlash('error', 'Não foi possível criar a conta do mentor.');
                return $this->redirect(['mentors']);
            }

            $group = Module::ensureMentorGroup();
            if ($group !== null && !GroupUser::find()->where(['group_id' => $group->id, 'user_id' => $user->id])->exists()) {
                $group->addUser($user);
            }

            Yii::$app->getSession()->setFlash(
                'success',
                sprintf('Mentor "%s" (%s) pronto! Já pode fazer login na plataforma e acessar /mentoria.', $name, $email)
            );
        }
        return $this->redirect(['mentors']);
    }

    public function actionToggleMentor($id)
    {
        $this->requireAdmin();
        if (Yii::$app->request->isPost) {
            $user = User::findOne((int)$id);
            $group = Module::ensureMentorGroup();
            if ($user !== null && $group !== null) {
                $exists = GroupUser::find()->where(['group_id' => $group->id, 'user_id' => $user->id])->exists();
                if ($exists) {
                    $group->removeUser($user);
                    Yii::$app->getSession()->setFlash('success', 'Usuário removido do grupo de Mentores.');
                } else {
                    $group->addUser($user);
                    Yii::$app->getSession()->setFlash('success', 'Usuário promovido a Mentor da Mentoria EX Devedor!');
                }
            }
        }
        return $this->redirect(['mentors']);
    }

    public function actionTutuSync()
    {
        $this->requireAdmin();
        if (Yii::$app->request->isPost) {
            $res = TutuStudentSyncService::syncFromTutuApi((int)Yii::$app->user->id, true, true);
            if (!empty($res['ok'])) {
                Yii::$app->getSession()->setFlash('success', $res['message']);
            } else {
                Yii::$app->getSession()->setFlash('error', $res['message'] ?? 'Falha ao sincronizar com o Tutu.');
            }
        }
        return $this->redirect(['index']);
    }

    public function actionTutuAuthSave()
    {
        $this->requireAdmin();
        if (Yii::$app->request->isPost) {
            $apiUrl = trim((string)Yii::$app->request->post('tutu_api_url', ''));
            $apiToken = trim((string)Yii::$app->request->post('tutu_api_token', ''));
            $supabaseUrl = trim((string)Yii::$app->request->post('tutu_supabase_url', ''));
            $anonKey = trim((string)Yii::$app->request->post('tutu_supabase_anon_key', ''));

            if (class_exists(TutuApiClient::class)) {
                if ($apiUrl !== '') {
                    if (!preg_match('#^https?://#i', $apiUrl)) {
                        $apiUrl = 'https://' . $apiUrl;
                    }
                    TutuApiClient::saveSetting('tutu_api_url', rtrim($apiUrl, '/'));
                    TutuApiClient::saveSetting('tutu_users_endpoint', '/users');
                    TutuApiClient::saveSetting('tutu_auth_mode', 'x-api-key');
                }
                if ($apiToken !== '') {
                    TutuApiClient::saveSetting('tutu_api_token_enc', TutuApiClient::encryptToken($apiToken));
                }
            }

            TutuStudentSyncService::saveAuthConfig($supabaseUrl, $anonKey);
            Yii::$app->getSession()->setFlash('success', 'Configuração de integração Tutu (API + Login com Mesma Senha) salva com sucesso!');
        }
        return $this->redirect(['index']);
    }

    public function actionCreate()
    {
        $this->requireMentor();
        $model = new MentoriaStudent();
        $model->mentor_id = (int)Yii::$app->user->id;
        $model->status = Module::STATUS_ACTIVE;
        $model->contract_months = 10;
        $model->start_date = date('Y-m-d');
        $model->contract_end_date = date('Y-m-d', strtotime('+10 months'));

        if ($model->load(Yii::$app->request->post())) {
            $model->created_by = (int)Yii::$app->user->id;
            $model->updated_by = (int)Yii::$app->user->id;
            if ((float)$model->current_debt_total <= 0 && (float)$model->initial_debt_total > 0) {
                $model->current_debt_total = $model->initial_debt_total;
            }
            if ($model->save()) {
                $model->initializeDefaultEncounters();
                $this->handleInlineContractUpload($model);
                Yii::$app->getSession()->setFlash('success', 'Aluno cadastrado e 16 encontros dos 10 meses gerados automaticamente!');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'mentors' => $this->getMentorsList(),
        ]);
    }

    public function actionUpdate($id)
    {
        $this->requireMentor();
        $model = $this->findStudent((int)$id);

        if ($model->load(Yii::$app->request->post())) {
            $model->updated_by = (int)Yii::$app->user->id;
            if ($model->save()) {
                $this->handleInlineContractUpload($model);
                Yii::$app->getSession()->setFlash('success', 'Cadastro do aluno atualizado.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'mentors' => $this->getMentorsList(),
        ]);
    }

    public function actionView($id, $enc = 0)
    {
        $this->requireMentor();
        $student = $this->findStudent((int)$id);
        $student->initializeDefaultEncounters();
        $encounters = $student->getEncounters()->all();
        $documents = $student->getDocuments()->all();

        $activeEncounter = null;
        $encId = (int)$enc;
        if ($encId > 0) {
            foreach ($encounters as $e) {
                if ((int)$e->id === $encId) {
                    $activeEncounter = $e;
                    break;
                }
            }
        }
        if ($activeEncounter === null && !empty($encounters)) {
            foreach ($encounters as $e) {
                if ($e->status !== 'concluido') {
                    $activeEncounter = $e;
                    break;
                }
            }
            if ($activeEncounter === null) {
                $activeEncounter = $encounters[0];
            }
        }

        $hasContractDoc = false;
        foreach ($documents as $d) {
            if ($d->category === 'contrato') {
                $hasContractDoc = true;
                break;
            }
        }

        return $this->render('view', [
            'student' => $student,
            'encounters' => $encounters,
            'activeEncounter' => $activeEncounter,
            'documents' => $documents,
            'hasContractDoc' => $hasContractDoc,
            'mentorGuide' => ProtocolCatalog::getMentorGuide(),
        ]);
    }

    public function actionSaveNotes($id)
    {
        $this->requireMentor();
        $student = $this->findStudent((int)$id);
        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('MentoriaStudent', []);
            $allowed = [
                'mentor_notes',
                'monthly_income',
                'monthly_expenses',
                'initial_debt_total',
                'current_debt_total',
                'settled_debt_total',
                'negotiated_savings_total',
                'emergency_reserve',
                'monthly_investment',
                'total_invested',
                'score_planning',
                'score_debts',
                'score_negotiation',
                'score_investments',
            ];
            foreach ($allowed as $field) {
                if (array_key_exists($field, $post)) {
                    $student->$field = $post[$field];
                }
            }
            $student->updated_by = (int)Yii::$app->user->id;
            if ($student->save()) {
                Yii::$app->getSession()->setFlash('success', 'Anotações e indicadores de evolução salvos.');
            } else {
                Yii::$app->getSession()->setFlash('error', 'Não foi possível salvar os indicadores.');
            }
        }
        return $this->redirect(['view', 'id' => $student->id]);
    }

    public function actionSaveEncounter($id)
    {
        $this->requireMentor();
        $encounter = MentoriaEncounter::findOne((int)$id);
        if ($encounter === null) {
            throw new NotFoundHttpException('Encontro não encontrado.');
        }
        $student = $this->findStudent((int)$encounter->student_id);

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('MentoriaEncounter', []);
            $encounter->load(['MentoriaEncounter' => $post]);
            if ($encounter->status === 'concluido' && empty($encounter->completed_at)) {
                $encounter->completed_at = date('Y-m-d');
            }
            if ((int)$encounter->action_plan_sent === 1 && empty($encounter->action_plan_sent_at)) {
                $encounter->action_plan_sent_at = time();
            }
            if ($encounter->save()) {
                $student->syncResultsFromRecords();
                Yii::$app->getSession()->setFlash('success', 'Encontro #' . $encounter->encounter_number . ' atualizado com sucesso.');
            } else {
                Yii::$app->getSession()->setFlash('error', 'Erro ao salvar dados do encontro.');
            }
        }

        return $this->redirect(['view', 'id' => $student->id, 'enc' => $encounter->id]);
    }

    public function actionCreateEncounter($id)
    {
        $this->requireMentor();
        $student = $this->findStudent((int)$id);
        if (Yii::$app->request->isPost) {
            $maxNum = (int)MentoriaEncounter::find()->where(['student_id' => $student->id])->max('encounter_number');
            $enc = new MentoriaEncounter();
            $enc->student_id = $student->id;
            $enc->encounter_number = $maxNum + 1;
            $enc->month_number = min(max(1, (int)Yii::$app->request->post('month_number', $student->getCurrentMonthNumber())), 24);
            $enc->phase = $enc->month_number <= 3 ? Module::PHASE_DEBTS : Module::PHASE_INVESTMENTS;
            $enc->protocol_code = 'EXTRA';
            $enc->title = trim((string)Yii::$app->request->post('title', 'Encontro Extra de Acompanhamento'));
            $enc->status = 'agendado';
            $enc->scheduled_at = Yii::$app->request->post('scheduled_at') ?: null;
            $enc->mentor_protocol = "Encontro extra definido pelo mentor para reforço de pontos específicos.";
            $enc->attention_points = "• Focar no principal gargalo atual do aluno.\n• Validar aplicação prática do último plano de ação.";
            $enc->action_plan = "PLANO DE AÇÃO — ENCONTRO EXTRA\n\n[ ] Definir tarefa prática imediata.";
            if ($enc->save()) {
                Yii::$app->getSession()->setFlash('success', 'Encontro extra adicionado.');
                return $this->redirect(['view', 'id' => $student->id, 'enc' => $enc->id]);
            }
        }
        return $this->redirect(['view', 'id' => $student->id]);
    }

    public function actionPrintActionPlan($id)
    {
        $encounter = MentoriaEncounter::findOne((int)$id);
        if ($encounter === null) {
            throw new NotFoundHttpException('Encontro não encontrado.');
        }
        $student = $this->findStudent((int)$encounter->student_id);
        $this->requireMentorOrStudentOwner($student);

        $this->layout = false;
        return $this->renderPartial('print_action_plan', [
            'student' => $student,
            'encounter' => $encounter,
        ]);
    }

    public function actionUploadDocument($id)
    {
        $this->requireMentor();
        $student = $this->findStudent((int)$id);
        if (Yii::$app->request->isPost) {
            $file = UploadedFile::getInstanceByName('document_file');
            if ($file === null) {
                Yii::$app->getSession()->setFlash('error', 'Selecione um arquivo para enviar.');
                return $this->redirect(['view', 'id' => $student->id]);
            }

            $category = (string)Yii::$app->request->post('category', 'outros');
            if (!array_key_exists($category, Module::getDocumentCategories())) {
                $category = 'outros';
            }
            $title = trim((string)Yii::$app->request->post('title', ''));
            if ($title === '') {
                $title = $file->baseName;
            }

            $doc = $this->storeUploadedDocument($student, $file, $category, $title, [
                'encounter_id' => Yii::$app->request->post('encounter_id') ?: null,
                'description' => trim((string)Yii::$app->request->post('description', '')),
                'impact_debt_settled' => (float)str_replace(',', '.', (string)Yii::$app->request->post('impact_debt_settled', 0)),
                'impact_savings' => (float)str_replace(',', '.', (string)Yii::$app->request->post('impact_savings', 0)),
            ]);

            if ($doc !== null) {
                $student->syncResultsFromRecords();
                Yii::$app->getSession()->setFlash('success', 'Documento "' . $doc->title . '" arquivado e vinculado ao Medidor de Evolução.');
            } else {
                Yii::$app->getSession()->setFlash('error', 'Falha ao salvar o arquivo enviado.');
            }
        }
        return $this->redirect(['view', 'id' => $student->id]);
    }

    public function actionDownloadDocument($id)
    {
        $doc = MentoriaDocument::findOne((int)$id);
        if ($doc === null) {
            throw new NotFoundHttpException('Documento não encontrado.');
        }
        $this->requireMentorOrStudentOwner($this->findStudent((int)$doc->student_id));
        $path = $doc->getAbsoluteFilePath();
        if (!is_file($path)) {
            throw new NotFoundHttpException('Arquivo físico não encontrado no servidor.');
        }
        return Yii::$app->response->sendFile($path, $doc->file_name);
    }

    public function actionDeleteDocument($id)
    {
        $this->requireMentor();
        $doc = MentoriaDocument::findOne((int)$id);
        if ($doc === null) {
            throw new NotFoundHttpException('Documento não encontrado.');
        }
        $studentId = (int)$doc->student_id;
        if (Yii::$app->request->isPost) {
            $path = $doc->getAbsoluteFilePath();
            if (is_file($path)) {
                @unlink($path);
            }
            $doc->delete();
            Yii::$app->getSession()->setFlash('success', 'Documento removido.');
        }
        return $this->redirect(['view', 'id' => $studentId]);
    }

    public function actionDelete($id)
    {
        $this->requireMentor();
        $student = $this->findStudent((int)$id);
        if (Yii::$app->request->isPost) {
            foreach ($student->documents as $doc) {
                $path = $doc->getAbsoluteFilePath();
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            MentoriaDocument::deleteAll(['student_id' => $student->id]);
            MentoriaEncounter::deleteAll(['student_id' => $student->id]);
            $student->delete();
            Yii::$app->getSession()->setFlash('success', 'Cadastro do aluno removido.');
        }
        return $this->redirect(['index']);
    }

    private function findStudent(int $id): MentoriaStudent
    {
        $model = MentoriaStudent::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('Aluno não encontrado.');
        }
        return $model;
    }

    private function requireAdmin(): void
    {
        if (!Module::isAdmin()) {
            throw new ForbiddenHttpException('Esta ação é exclusiva para administradores.');
        }
    }

    private function requireMentor(): void
    {
        if (!Module::isMentor()) {
            throw new ForbiddenHttpException('Acesso restrito a mentores e administradores.');
        }
    }

    private function requireMentorOrStudentOwner(MentoriaStudent $student): void
    {
        if (Module::isMentor()) {
            return;
        }
        $userEmail = strtolower(trim((string)(Yii::$app->user->identity->email ?? '')));
        if ($userEmail !== '' && strtolower(trim((string)$student->email)) === $userEmail) {
            return;
        }
        throw new ForbiddenHttpException('Você não tem permissão para acessar este recurso.');
    }

    /**
     * @return array<int, string>
     */
    private function getMentorsList(): array
    {
        $users = Module::getMentorUsers();
        $list = [];
        foreach ($users as $u) {
            $list[(int)$u->id] = $u->displayName . ' (@' . $u->username . ')';
        }
        return $list;
    }

    private function handleInlineContractUpload(MentoriaStudent $student): void
    {
        $file = UploadedFile::getInstanceByName('contract_file');
        if ($file !== null) {
            $this->storeUploadedDocument($student, $file, 'contrato', 'Contrato de Mentoria — ' . $student->name, [
                'description' => 'Contrato anexado no cadastro do aluno.',
            ]);
        }
    }

    private function storeUploadedDocument(MentoriaStudent $student, UploadedFile $file, string $category, string $title, array $extra = []): ?MentoriaDocument
    {
        $subDir = 'aluno_' . $student->id;
        $targetDir = MentoriaDocument::getUploadBaseDir() . '/' . $subDir;
        FileHelper::createDirectory($targetDir, 0775, true);

        $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', (string)$file->extension);
        $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . ($safeExt !== '' ? '.' . $safeExt : '');
        $fullPath = $targetDir . '/' . $storedName;

        if (!$file->saveAs($fullPath)) {
            return null;
        }

        $doc = new MentoriaDocument();
        $doc->student_id = $student->id;
        $doc->encounter_id = !empty($extra['encounter_id']) ? (int)$extra['encounter_id'] : null;
        $doc->category = $category;
        $doc->title = $title;
        $doc->description = $extra['description'] ?? null;
        $doc->file_name = $file->name;
        $doc->file_path = $subDir . '/' . $storedName;
        $doc->file_size = (int)$file->size;
        $doc->mime_type = $file->type ?: null;
        $doc->impact_debt_settled = (float)($extra['impact_debt_settled'] ?? 0);
        $doc->impact_savings = (float)($extra['impact_savings'] ?? 0);
        $doc->uploaded_by = (int)Yii::$app->user->id;
        $doc->created_at = time();

        if ($doc->save()) {
            return $doc;
        }
        @unlink($fullPath);
        return null;
    }
}
