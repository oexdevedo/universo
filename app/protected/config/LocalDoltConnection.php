<?php

/**
 * Ajustes locais de conexão para o Dolt (servidor MySQL-compatível usado no
 * runtime portátil). Não faz parte do core do HumHub.
 *
 * Motivo: o Dolt faz commit implícito de DDL (como o MySQL), mas não atualiza o
 * flag de transação do protocolo. O PDO então acredita que a transação continua
 * aberta e a migração seguinte falha com "There is no active transaction".
 *
 * Com HUMHUB_NO_TX=1 no ambiente (apenas durante migrações), as transações do
 * Yii viram no-op e cada comando roda em autocommit — sem dessincronizar o PDO.
 * No uso normal do site a variável não existe e as transações continuam reais.
 */
class LocalDoltConnection extends \yii\db\Connection
{
    /**
     * O Dolt não aceita posicionamento de coluna (AFTER/FIRST) em ALTER TABLE.
     * A ordem física das colunas não tem efeito funcional, então removemos.
     */
    public static function normalizeDoltSql(string $sql): string
    {
        if (preg_match('/^\s*ALTER\s+TABLE\b/i', $sql)) {
            $sql = preg_replace('/\s+AFTER\s+`?[A-Za-z0-9_]+`?/i', '', $sql);
            $sql = preg_replace('/\s+FIRST\b/i', '', $sql);
        }

        return $sql;
    }

    public function createCommand($sql = null, $params = [])
    {
        if (is_string($sql) && $sql !== '') {
            $sql = self::normalizeDoltSql($sql);
        }

        return parent::createCommand($sql, $params);
    }

    public function beginTransaction($isolationLevel = null)
    {
        if (getenv('HUMHUB_NO_TX') === '1') {
            return new LocalNoopTransaction(['db' => $this]);
        }

        return parent::beginTransaction($isolationLevel);
    }
}

class LocalNoopTransaction extends \yii\db\Transaction
{
    public function begin($isolationLevel = null)
    {
    }

    public function commit($e = null)
    {
    }

    public function rollBack($e = null)
    {
    }

    public function getIsActive()
    {
        return false;
    }
}
