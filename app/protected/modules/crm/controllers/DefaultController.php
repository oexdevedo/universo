<?php

namespace humhub\modules\crm\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\crm\models\CrmShare;
use humhub\modules\crm\models\Customer;
use humhub\modules\crm\models\Interaction;
use humhub\modules\crm\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class DefaultController extends Controller
{
    public $subLayout = '@crm/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
        ];
    }

    public function actionIndex($view = 'board', $q = '', $stage = '', $accountType = '', $source = '')
    {
        $view = $view === 'list' ? 'list' : 'board';
        $q = trim((string)$q);
        $stage = array_key_exists((string)$stage, Module::getStages()) ? (string)$stage : '';
        $accountType = array_key_exists((string)$accountType, Module::getAccountTypes()) ? (string)$accountType : '';
        $source = array_key_exists((string)$source, Module::getSources()) ? (string)$source : '';

        $vis = CrmShare::resolveVisibilityForUser(Yii::$app->user->identity);
        $baseQuery = Customer::find()->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$vis['allVisible']) {
            $cond = ['or', ['in', 'owner_id', $vis['ownerIds']], ['in', 'created_by', $vis['ownerIds']]];
            if (!empty($vis['customerIds'])) {
                $cond[] = ['in', 'id', $vis['customerIds']];
            }
            $baseQuery->andWhere($cond);
        }

        $allCustomers = (clone $baseQuery)->all();
        $totalCount = count($allCustomers);
        $openCount = 0;
        $pipelineValue = 0.0;
        $wonCount = 0;
        $wonValue = 0.0;
        $dueFollowups = 0;

        foreach ($allCustomers as $c) {
            if ($c->stage === Module::STAGE_WON) {
                $wonCount++;
                $wonValue += (float)$c->deal_value;
            } elseif ($c->stage !== Module::STAGE_LOST) {
                $openCount++;
                $pipelineValue += (float)$c->deal_value;
            }
            if ($c->isFollowupOverdue()) {
                $dueFollowups++;
            }
        }

        $query = (clone $baseQuery)->with('owner');
        if ($q !== '') {
            $query->andWhere([
                'or',
                ['like', 'name', $q],
                ['like', 'company', $q],
                ['like', 'email', $q],
                ['like', 'phone', $q],
                ['like', 'whatsapp', $q],
                ['like', 'tags', $q],
                ['like', 'document', $q],
            ]);
        }
        if ($stage !== '') {
            $query->andWhere(['stage' => $stage]);
        }
        if ($accountType !== '') {
            $query->andWhere(['account_type' => $accountType]);
        }
        if ($source !== '') {
            $query->andWhere(['source' => $source]);
        }

        $customers = $query->all();

        $byStage = [];
        foreach (array_keys(Module::getStages()) as $sKey) {
            $byStage[$sKey] = [];
        }
        foreach ($customers as $c) {
            $byStage[$c->stage][] = $c;
        }

        $this->view->setPageTitle('CRM — Clientes');

        return $this->render('index', [
            'view' => $view,
            'q' => $q,
            'stage' => $stage,
            'accountType' => $accountType,
            'source' => $source,
            'customers' => $customers,
            'byStage' => $byStage,
            'totalCount' => $totalCount,
            'openCount' => $openCount,
            'pipelineValue' => $pipelineValue,
            'wonCount' => $wonCount,
            'wonValue' => $wonValue,
            'dueFollowups' => $dueFollowups,
            'created' => Yii::$app->request->get('created') === '1',
            'updated' => Yii::$app->request->get('updated') === '1',
            'deleted' => Yii::$app->request->get('deleted') === '1',
        ]);
    }

    public function actionView($id)
    {
        $customer = $this->findModel((int)$id);
        $interactions = $customer->getInteractions()->with('author')->all();

        $this->view->setPageTitle($customer->name . ' — CRM');

        return $this->render('view', [
            'customer' => $customer,
            'interactions' => $interactions,
            'saved' => Yii::$app->request->get('saved') === '1',
        ]);
    }

    public function actionCreate($stage = null)
    {
        $customer = new Customer();
        $customer->owner_id = (int)Yii::$app->user->id;
        if (is_string($stage) && array_key_exists($stage, Module::getStages())) {
            $customer->stage = $stage;
        }

        if ($this->request->isPost && $customer->load($this->request->post())) {
            $customer->created_by = (int)Yii::$app->user->id;
            $customer->updated_by = (int)Yii::$app->user->id;
            if (!$customer->owner_id) {
                $customer->owner_id = (int)Yii::$app->user->id;
            }
            if ($customer->save()) {
                $this->logInteraction($customer->id, 'note', 'Cliente cadastrado no CRM.');
                return $this->redirect(['view', 'id' => $customer->id, 'saved' => '1']);
            }
        }

        $this->view->setPageTitle('Novo Cliente — CRM');

        return $this->render('create', [
            'customer' => $customer,
            'owners' => $this->getActiveUsers(),
        ]);
    }

    public function actionUpdate($id)
    {
        $customer = $this->findModel((int)$id);
        $oldStage = $customer->stage;

        if ($this->request->isPost && $customer->load($this->request->post())) {
            $customer->updated_by = (int)Yii::$app->user->id;
            if ($customer->save()) {
                if ($oldStage !== $customer->stage) {
                    $stages = Module::getStages();
                    $fromLbl = $stages[$oldStage]['label'] ?? $oldStage;
                    $toLbl = $stages[$customer->stage]['label'] ?? $customer->stage;
                    $this->logInteraction($customer->id, 'stage', "Etapa alterada de {$fromLbl} para {$toLbl}.");
                }
                return $this->redirect(['view', 'id' => $customer->id, 'saved' => '1']);
            }
        }

        $this->view->setPageTitle('Editar: ' . $customer->name);

        return $this->render('update', [
            'customer' => $customer,
            'owners' => $this->getActiveUsers(),
        ]);
    }

    public function actionStage($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $customer = $this->findModel((int)$id);
        $newStage = (string)$this->request->post('stage', '');
        $stages = Module::getStages();

        if (!array_key_exists($newStage, $stages)) {
            throw new HttpException(400, 'Etapa inválida.');
        }

        if ($customer->stage !== $newStage) {
            $fromLbl = $stages[$customer->stage]['label'] ?? $customer->stage;
            $toLbl = $stages[$newStage]['label'] ?? $newStage;
            $customer->stage = $newStage;
            $customer->updated_by = (int)Yii::$app->user->id;
            $customer->save(false, ['stage', 'updated_by', 'updated_at']);
            $this->logInteraction($customer->id, 'stage', "Etapa movida de {$fromLbl} para {$toLbl}.");
        }

        $returnTo = (string)$this->request->post('returnTo', 'index');
        if ($returnTo === 'view') {
            return $this->redirect(['view', 'id' => $customer->id, 'saved' => '1']);
        }
        return $this->redirect(['index', 'updated' => '1']);
    }

    public function actionAddInteraction($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $customer = $this->findModel((int)$id);
        $type = (string)$this->request->post('type', 'note');
        $body = trim((string)$this->request->post('body', ''));

        if ($body !== '') {
            $this->logInteraction($customer->id, $type, $body);
            $customer->updated_at = time();
            $customer->save(false, ['updated_at']);
        }

        return $this->redirect(['view', 'id' => $customer->id, 'saved' => '1']);
    }

    public function actionDeleteInteraction($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $interaction = Interaction::findOne(['id' => (int)$id]);
        if ($interaction === null) {
            throw new NotFoundHttpException('Registro não encontrado.');
        }

        $customerId = (int)$interaction->customer_id;
        $interaction->delete();

        return $this->redirect(['view', 'id' => $customerId]);
    }

    public function actionDelete($id)
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Método não permitido.');
        }

        $customer = $this->findModel((int)$id);
        Interaction::deleteAll(['customer_id' => $customer->id]);
        $customer->delete();

        return $this->redirect(['index', 'deleted' => '1']);
    }

    /**
     * Exports filtered customers to UTF-8 CSV (Excel-friendly with BOM).
     */
    public function actionExport($stage = '', $accountType = '')
    {
        $query = Customer::find()->orderBy(['name' => SORT_ASC]);
        if (array_key_exists((string)$stage, Module::getStages())) {
            $query->andWhere(['stage' => (string)$stage]);
        }
        if (array_key_exists((string)$accountType, Module::getAccountTypes())) {
            $query->andWhere(['account_type' => (string)$accountType]);
        }

        $rows = $query->all();
        $stages = Module::getStages();
        $types = Module::getAccountTypes();
        $sources = Module::getSources();

        $fp = fopen('php://temp', 'w+');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, ['ID', 'Nome', 'Empresa', 'Tipo', 'CPF/CNPJ', 'E-mail', 'Telefone', 'WhatsApp', 'Cidade', 'UF', 'Etapa', 'Origem', 'Valor (R$)', 'Follow-up', 'Tags'], ';');

        foreach ($rows as $c) {
            fputcsv($fp, [
                $c->id,
                $c->name,
                $c->company,
                $types[$c->account_type] ?? $c->account_type,
                $c->document,
                $c->email,
                $c->phone,
                $c->whatsapp,
                $c->city,
                $c->state,
                $stages[$c->stage]['label'] ?? $c->stage,
                $sources[$c->source]['label'] ?? $c->source,
                number_format((float)$c->deal_value, 2, ',', '.'),
                $c->next_followup,
                $c->tags,
            ], ';');
        }

        rewind($fp);
        $csv = (string)stream_get_contents($fp);
        fclose($fp);

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="clientes-crm-' . date('Y-m-d') . '.csv"');
        $response->content = $csv;

        return $response;
    }

    private function logInteraction(int $customerId, string $type, string $body): void
    {
        $allowed = array_keys(Module::getInteractionTypes());
        if (!in_array($type, $allowed, true)) {
            $type = 'note';
        }
        $item = new Interaction();
        $item->customer_id = $customerId;
        $item->type = $type;
        $item->body = $body;
        $item->created_by = (int)Yii::$app->user->id;
        $item->created_at = time();
        $item->save();
    }

    /**
     * @return User[]
     */
    private function getActiveUsers(): array
    {
        return User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->joinWith('profile')
            ->orderBy(['profile.firstname' => SORT_ASC, 'user.id' => SORT_ASC])
            ->limit(100)
            ->all();
    }

    private function findModel(int $id): Customer
    {
        $customer = Customer::findOne(['id' => $id]);
        if ($customer === null) {
            throw new NotFoundHttpException('Cliente não encontrado.');
        }
        return $customer;
    }

    public function actionShareList($customerId = '')
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!CrmShare::tableExists()) {
            return ['ok' => true, 'shares' => []];
        }
        $user = Yii::$app->user->identity;
        $q = CrmShare::find()->with(['owner', 'recipient', 'customer'])->orderBy(['created_at' => SORT_DESC]);
        if ($customerId !== '' && (int)$customerId > 0) {
            $q->andWhere(['customer_id' => (int)$customerId]);
        } else {
            $q->andWhere(['customer_id' => null]);
        }
        if (!$user->isSystemAdmin()) {
            $q->andWhere(['or', ['owner_id' => (int)$user->id], ['shared_with_user_id' => (int)$user->id], ['shared_with_user_id' => 0]]);
        }

        $items = [];
        foreach ($q->all() as $s) {
            $items[] = $s->toArrayPayload();
        }
        return ['ok' => true, 'shares' => $items];
    }

    public function actionShareAdd()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!Yii::$app->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        if (!CrmShare::tableExists()) {
            return ['ok' => false, 'error' => 'Tabela crm_share ainda não foi migrada.'];
        }
        $me = (int)Yii::$app->user->id;
        $sharedWith = (int)Yii::$app->request->post('sharedWithUserId', -1);
        $rawCid = trim((string)Yii::$app->request->post('customerId', ''));
        $customerId = ($rawCid !== '' && (int)$rawCid > 0) ? (int)$rawCid : null;
        $perm = (string)Yii::$app->request->post('permission', CrmShare::PERM_VIEW) === CrmShare::PERM_EDIT
            ? CrmShare::PERM_EDIT
            : CrmShare::PERM_VIEW;

        if ($sharedWith < 0 || $sharedWith === $me) {
            return ['ok' => false, 'error' => 'Selecione um colega ou Toda a equipe.'];
        }

        $existing = CrmShare::findOne([
            'owner_id' => $me,
            'shared_with_user_id' => $sharedWith,
            'customer_id' => $customerId,
        ]);
        if ($existing !== null) {
            $existing->permission = $perm;
            $existing->save(false);
            return ['ok' => true, 'message' => 'Permissão atualizada!', 'share' => $existing->toArrayPayload()];
        }

        $s = new CrmShare();
        $s->owner_id = $me;
        $s->shared_with_user_id = $sharedWith;
        $s->customer_id = $customerId;
        $s->permission = $perm;
        if (!$s->save()) {
            return ['ok' => false, 'error' => 'Não foi possível salvar o compartilhamento.'];
        }
        return ['ok' => true, 'message' => 'Base de clientes compartilhada com sucesso!', 'share' => $s->toArrayPayload()];
    }

    public function actionShareRemove()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!Yii::$app->request->isPost) {
            return ['ok' => false, 'error' => 'Método inválido.'];
        }
        $id = (int)Yii::$app->request->post('id', 0);
        $s = CrmShare::findOne($id);
        if ($s === null || !$s->canManage()) {
            return ['ok' => false, 'error' => 'Compartilhamento não encontrado ou sem permissão.'];
        }
        $s->delete();
        return ['ok' => true];
    }
}
