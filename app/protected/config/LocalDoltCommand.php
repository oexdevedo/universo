<?php

/**
 * Command MySQL adaptado ao Dolt (runtime portátil, não faz parte do core).
 *
 * O Dolt não aceita posicionamento de coluna em `ALTER TABLE` (`AFTER`/`FIRST`).
 * A ordem física das colunas não tem efeito funcional no HumHub, então o SQL é
 * normalizado aqui. O hook precisa ser no Command: o QueryBuilder monta a
 * string e chama `setSql()` depois de `Connection::createCommand()` criar o
 * objeto — por isso sobrescrever `createCommand()` na conexão não pegava.
 */
class LocalDoltCommand extends \yii\db\Command
{
    public function setSql($sql)
    {
        if (is_string($sql) && $sql !== '') {
            $sql = LocalDoltConnection::normalizeDoltSql($sql);
        }

        return parent::setSql($sql);
    }
}
