<?php

/**
 * Schema MySQL adaptado ao Dolt (runtime portátil, não faz parte do core).
 *
 * O Yii detecta tabela inexistente apenas quando a mensagem do PDO contém
 * "SQLSTATE[42S02". O Dolt devolve "SQLSTATE[HY000] ... 1146 table not found",
 * então `getTableSchema()` lança exceção em vez de retornar null.
 */
class LocalDoltSchema extends \yii\db\mysql\Schema
{
    protected function findColumns($table)
    {
        try {
            return parent::findColumns($table);
        } catch (\Exception $e) {
            $previous = $e->getPrevious();
            if ($previous instanceof \PDOException
                && (strpos($previous->getMessage(), '1146') !== false
                    || stripos($previous->getMessage(), 'table not found') !== false)) {
                return false;
            }
            throw $e;
        }
    }
}
