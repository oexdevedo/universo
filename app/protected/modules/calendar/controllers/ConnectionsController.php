<?php

namespace humhub\modules\calendar\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\calendar\models\Connection;
use humhub\modules\calendar\models\Event;
use humhub\modules\calendar\models\IcsSync;
use humhub\modules\calendar\Module;
use Yii;
use yii\helpers\Inflector;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;

/**
 * Admin page used to connect external agendas and video room providers.
 */
class ConnectionsController extends Controller
{
    public $subLayout = '@calendar/views/_layout';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_ADMIN_ONLY],
        ];
    }

    public function actionIndex()
    {
        $this->view->setPageTitle('Conexões da agenda');

        return $this->render('index', $this->buildViewParams());
    }

    /**
     * Adds any external .ics calendar, with a user-defined name.
     */
    public function actionAdd()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Adicionar exige uma requisição POST.');
        }

        $provider = $this->generateProvider($this->labelFromRequest());
        $connection = new Connection();
        $connection->provider = $provider;
        $connection->enabled = 1;
        $connection->load($this->request->post());
        // The internal provider id is generated here and must stay immutable.
        $connection->provider = $provider;

        if ($connection->validate() && $connection->save(false)) {
            return $this->redirect(['index', 'saved' => $connection->provider]);
        }

        return $this->render('index', $this->buildViewParams($connection));
    }

    public function actionSave()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Salvar exige uma requisição POST.');
        }

        $provider = trim((string)$this->request->post('provider', ''));
        $id = (int)$this->request->post('id', 0);
        $isPreset = isset(Module::getConnections()[$provider]);

        if ($isPreset) {
            $connection = $id > 0
                ? Connection::findOne(['id' => $id, 'provider' => $provider])
                : Connection::forProvider($provider);
        } else {
            $connection = $id > 0
                ? Connection::findOne(['id' => $id, 'provider' => $provider])
                : null;
        }

        if ($connection === null) {
            throw new NotFoundHttpException('Conexão não encontrada.');
        }

        $connection->load($this->request->post());
        // The internal provider id is the key used by imported events and must stay immutable.
        $connection->provider = $provider;

        if ($connection->validate() && $connection->save(false)) {
            return $this->redirect(['index', 'saved' => $connection->provider]);
        }

        return $this->render('index', $this->buildViewParams($connection));
    }

    /**
     * Removes a custom agenda together with the events imported from it.
     */
    public function actionDelete()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Excluir exige uma requisição POST.');
        }

        $connection = $this->findConnection((int)$this->request->post('id', 0));

        if (!$connection->isCustom()) {
            return $this->redirect(['index', 'deleteError' => '1']);
        }

        Event::deleteAll(['source' => $connection->provider]);
        $connection->delete();

        return $this->redirect(['index', 'deleted' => '1']);
    }

    public function actionSync()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Sincronizar exige uma requisição POST.');
        }

        $connection = $this->findConnection((int)$this->request->post('id', 0));
        $result = IcsSync::sync($connection);

        if ($result['ok']) {
            return $this->redirect([
                'index',
                'sync' => $connection->provider,
                'count' => $result['count'],
                'created' => $result['created'],
                'updated' => $result['updated'],
                'removed' => $result['deleted'],
            ]);
        }

        return $this->redirect(['index', 'syncError' => $connection->provider, 'message' => $result['message']]);
    }

    public function actionTest()
    {
        if (!$this->request->isPost) {
            throw new HttpException(405, 'Testar exige uma requisição POST.');
        }

        $connection = $this->findConnection((int)$this->request->post('id', 0));
        $result = IcsSync::test($connection);

        return $this->redirect([
            'index',
            'tested' => $connection->provider,
            'ok' => $result['ok'] ? '1' : '0',
            'message' => $result['message'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildViewParams(?Connection $keepErrors = null): array
    {
        $notice = null;

        if ($this->request->get('saved') !== null) {
            $notice = ['type' => 'success', 'message' => 'Conexão salva com sucesso.'];
        } elseif ($this->request->get('deleted') !== null) {
            $notice = [
                'type' => 'success',
                'message' => 'Agenda removida. Os eventos importados dela também foram excluídos.',
            ];
        } elseif ($this->request->get('deleteError') !== null) {
            $notice = [
                'type' => 'error',
                'message' => 'As conexões padrão não podem ser excluídas. Desative-as ou limpe os campos.',
            ];
        } elseif ($this->request->get('sync') !== null) {
            $notice = [
                'type' => 'success',
                'message' => sprintf(
                    'Agenda sincronizada: %d evento(s), %d novo(s), %d atualizado(s), %d removido(s).',
                    (int)$this->request->get('count', 0),
                    (int)$this->request->get('created', 0),
                    (int)$this->request->get('updated', 0),
                    (int)$this->request->get('removed', 0),
                ),
            ];
        } elseif ($this->request->get('syncError') !== null) {
            $notice = ['type' => 'error', 'message' => (string)$this->request->get('message', 'Não foi possível sincronizar a agenda.')];
        } elseif ($this->request->get('tested') !== null) {
            $notice = [
                'type' => $this->request->get('ok') === '1' ? 'success' : 'error',
                'message' => (string)$this->request->get('message', 'Teste concluído.'),
            ];
        }

        $presets = [];

        foreach (array_keys(Module::getConnections()) as $provider) {
            $presets[$provider] = $keepErrors !== null && $keepErrors->provider === $provider
                ? $keepErrors
                : Connection::forProvider($provider);
        }

        $custom = Connection::findCustom();

        if ($keepErrors !== null && !$keepErrors->isNewRecord) {
            foreach ($custom as $index => $connection) {
                if ((int)$connection->id === (int)$keepErrors->id) {
                    $custom[$index] = $keepErrors;
                }
            }
        }

        $newConnection = $keepErrors !== null && $keepErrors->isNewRecord ? $keepErrors : new Connection();
        $newConnection->enabled = 1;

        return [
            'presets' => $presets,
            'custom' => $custom,
            'newConnection' => $newConnection,
            'notice' => $notice,
        ];
    }

    private function labelFromRequest(): string
    {
        $post = $this->request->post('Connection', []);

        return is_array($post) && isset($post['label']) ? trim((string)$post['label']) : '';
    }

    /**
     * Builds a unique internal provider id for a custom agenda.
     */
    private function generateProvider(string $label): string
    {
        $slug = strtolower(Inflector::slug($label, '-'));
        $slug = trim(substr($slug, 0, 20), '-');

        if ($slug === '') {
            $slug = 'agenda';
        }

        $base = 'custom-' . $slug;
        $candidate = $base;
        $suffix = 2;

        while (Connection::find()->where(['provider' => $candidate])->exists()) {
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function findConnection(int $id): Connection
    {
        $connection = $id > 0 ? Connection::findOne(['id' => $id]) : null;

        if ($connection === null) {
            throw new NotFoundHttpException('Conexão não encontrada.');
        }

        return $connection;
    }
}
