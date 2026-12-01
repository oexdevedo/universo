<?php

/**
 * Session handler local compatível com PHP 8.6/9.0.
 *
 * O `yii\web\SessionHandler` do Yii 2.0.55 implementa `SessionHandlerInterface`
 * sem `create_sid()`; no PHP 8.6 isso emite um aviso que o ErrorHandler do Yii
 * converte em exceção (500). Este handler faz o mesmo papel, delegando as
 * operações à sessão do HumHub (DbSession), e implementa `SessionIdInterface`.
 *
 * Não faz parte do core do HumHub.
 */
class LocalSessionHandler implements \SessionHandlerInterface, \SessionIdInterface, \SessionUpdateTimestampHandlerInterface
{
    private \yii\web\Session $session;

    public function __construct(\yii\web\Session $session)
    {
        $this->session = $session;
    }

    public function open($path, $name): bool
    {
        return $this->session->openSession($path, $name);
    }

    public function close(): bool
    {
        return $this->session->closeSession();
    }

    public function read($id): string|false
    {
        return $this->session->readSession($id);
    }

    public function write($id, $data): bool
    {
        return $this->session->writeSession($id, $data);
    }

    public function destroy($id): bool
    {
        return $this->session->destroySession($id);
    }

    public function gc($max_lifetime): int|false
    {
        return $this->session->gcSession($max_lifetime);
    }

    public function create_sid(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function validateId(string $id): bool
    {
        return $this->session->readSession($id) !== '';
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->session->writeSession($id, $data);
    }
}

/**
 * Sessão do HumHub que usa o handler local acima em vez do handler do Yii.
 */
class LocalSession extends \humhub\modules\user\components\Session
{
    protected function registerSessionHandler()
    {
        if ($this->handler === null) {
            $this->handler = new LocalSessionHandler($this);
        }

        parent::registerSessionHandler();
    }
}
