<?php

/**
 * FileCache compatível com PHP 8.6.
 *
 * O Yii 2.0.55 usa `isset($values[$key])` em Cache::multiGet(), mas FileCache
 * devolve `false` para chaves ausentes — e `unserialize(false)` gera warning no
 * PHP 8.6, que o ErrorHandler do Yii converte em exceção durante as migrações.
 * Filtrar os `false` restaura o comportamento esperado.
 *
 * Arquivo de configuração local (não faz parte do core do HumHub).
 */
class LocalSafeFileCache extends \yii\caching\FileCache
{
    protected function getValues($keys)
    {
        $results = parent::getValues($keys);

        return array_filter($results, static fn ($value) => $value !== false);
    }
}
