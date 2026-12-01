<?php

namespace humhub\modules\calendar\models;

use humhub\modules\calendar\Module;
use Yii;

/**
 * Imports events from an external .ics agenda (Google Agenda, iCall, Candary
 * or Call.com) into the local calendar. The import is read-only: the remote
 * calendar always wins and events removed there are removed locally.
 */
class IcsSync
{
    private const MAX_BYTES = 8 * 1024 * 1024;
    private const TIMEOUT = 20;

    /**
     * Fetches and stores the remote events.
     *
     * @return array{ok: bool, message: string, count: int, created: int, updated: int, deleted: int}
     */
    public static function sync(Connection $connection): array
    {
        $url = $connection->normalizeIcsUrl((string)$connection->ics_url);

        if ($url === '') {
            return self::fail($connection, 'Informe o endereço .ics da agenda antes de sincronizar.');
        }

        [$body, $code, $error] = self::fetch($url);

        if ($error !== null) {
            return self::fail($connection, 'Não foi possível acessar a agenda: ' . $error);
        }

        if ($code < 200 || $code >= 300) {
            return self::fail($connection, 'A agenda respondeu com o código HTTP ' . $code . '.');
        }

        if (stripos($body, 'BEGIN:VCALENDAR') === false) {
            return self::fail($connection, 'O endereço não devolveu um arquivo .ics válido.');
        }

        $items = IcsParser::parse($body);
        $source = $connection->provider;
        $seen = [];
        $created = 0;
        $updated = 0;

        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($items as $item) {
                $uid = mb_substr((string)$item['uid'], 0, 191);
                $seen[$uid] = true;

                $event = Event::findOne(['source' => $source, 'external_uid' => $uid]);
                $isNew = $event === null;

                if ($isNew) {
                    $event = new Event();
                    $event->source = $source;
                    $event->external_uid = $uid;
                    $event->visibility = Event::VISIBILITY_PUBLIC;
                }

                $event->title = mb_substr((string)$item['title'], 0, 255);
                $event->description = $item['description'];
                $event->location = $item['location'] !== null ? mb_substr((string)$item['location'], 0, 255) : null;
                $event->start_at = (int)$item['start'];
                $event->end_at = (int)$item['end'];
                $event->all_day = $item['allDay'] ? 1 : 0;
                $event->external_url = $item['url'];
                $event->conference_url = $item['conference'];
                $event->conference_provider = $item['conference'] !== null ? Module::PROVIDER_GOOGLE_MEET : null;

                if (!$event->save(false)) {
                    throw new \RuntimeException('Não foi possível salvar um dos eventos importados.');
                }

                if ($isNew) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            $deleted = self::deleteStale($source, array_keys($seen));

            $connection->last_synced_at = time();
            $connection->last_event_count = count($items);
            $connection->last_status = sprintf(
                '%d evento(s): %d novo(s), %d atualizado(s), %d removido(s).',
                count($items),
                $created,
                $updated,
                $deleted,
            );
            $connection->save(false);

            $transaction->commit();

            return [
                'ok' => true,
                'message' => 'Agenda sincronizada. ' . $connection->last_status,
                'count' => count($items),
                'created' => $created,
                'updated' => $updated,
                'deleted' => $deleted,
            ];
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error($e, 'calendar');

            return self::fail($connection, 'Falha ao importar os eventos: ' . $e->getMessage());
        }
    }

    /**
     * Reads the remote calendar without changing local data.
     *
     * @return array{ok: bool, message: string, count: int}
     */
    public static function test(Connection $connection): array
    {
        $url = $connection->normalizeIcsUrl((string)$connection->ics_url);

        if ($url === '') {
            return ['ok' => false, 'message' => 'Informe o endereço .ics para testar.', 'count' => 0];
        }

        [$body, $code, $error] = self::fetch($url);

        if ($error !== null) {
            return ['ok' => false, 'message' => 'Falha na conexão: ' . $error, 'count' => 0];
        }

        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'message' => 'A agenda respondeu com HTTP ' . $code . '.', 'count' => 0];
        }

        if (stripos($body, 'BEGIN:VCALENDAR') === false) {
            return ['ok' => false, 'message' => 'O endereço não devolveu um arquivo .ics válido.', 'count' => 0];
        }

        $count = count(IcsParser::parse($body));

        return [
            'ok' => true,
            'message' => 'Conexão bem-sucedida: ' . $count . ' evento(s) encontrados.',
            'count' => $count,
        ];
    }

    /**
     * Removes imported events that no longer exist in the remote calendar.
     *
     * @param string[] $seenUids
     */
    private static function deleteStale(string $source, array $seenUids): int
    {
        $query = Event::find()->where(['source' => $source]);

        if (!empty($seenUids)) {
            $query->andWhere(['not in', 'external_uid', $seenUids]);
        }

        $ids = $query->select('id')->column();

        if (empty($ids)) {
            return 0;
        }

        Event::deleteAll(['id' => $ids]);

        return count($ids);
    }

    /**
     * @return array{0: string, 1: int, 2: string|null} body, HTTP status, error
     */
    private static function fetch(string $url): array
    {
        if (!preg_match('~^https?://~i', $url)) {
            return ['', 0, 'endereço inválido'];
        }

        if (!function_exists('curl_init')) {
            return self::fetchWithStreams($url);
        }

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_USERAGENT => 'HumHub-Calendar/1.0',
            CURLOPT_HTTPHEADER => ['Accept: text/calendar, text/plain, */*'],
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body = curl_exec($curl);
        $error = curl_error($curl);
        $code = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        curl_close($curl);

        if ($body === false) {
            return ['', $code, $error !== '' ? $error : 'erro desconhecido'];
        }

        if (strlen($body) > self::MAX_BYTES) {
            return ['', $code, 'o arquivo é maior que 8 MB'];
        }

        return [$body, $code, null];
    }

    /**
     * @return array{0: string, 1: int, 2: string|null}
     */
    private static function fetchWithStreams(string $url): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => self::TIMEOUT,
                'follow_location' => 1,
                'max_redirects' => 3,
                'user_agent' => 'HumHub-Calendar/1.0',
                'header' => "Accept: text/calendar, text/plain, */*\r\n",
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);

        if ($body === false) {
            return ['', 0, 'não foi possível abrir a URL'];
        }

        $code = 0;

        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~', $header, $matches)) {
                $code = (int)$matches[1];
            }
        }

        if (strlen($body) > self::MAX_BYTES) {
            return ['', $code, 'o arquivo é maior que 8 MB'];
        }

        return [$body, $code, null];
    }

    /**
     * @return array{ok: bool, message: string, count: int, created: int, updated: int, deleted: int}
     */
    private static function fail(Connection $connection, string $message): array
    {
        $connection->last_synced_at = time();
        $connection->last_status = mb_substr($message, 0, 500);
        $connection->save(false);

        return [
            'ok' => false,
            'message' => $message,
            'count' => 0,
            'created' => 0,
            'updated' => 0,
            'deleted' => 0,
        ];
    }
}
