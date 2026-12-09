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
        if ($connection->isCalComApi()) {
            [$items, $err] = self::fetchCalComItems($connection);
            if ($err !== null) {
                return self::fail($connection, $err);
            }
        } else {
            $url = $connection->normalizeIcsUrl((string)$connection->ics_url);

            if ($url === '') {
                return self::fail($connection, 'Informe o endereço .ics da agenda (ou a Chave de API do Cal.com) antes de sincronizar.');
            }

            [$body, $code, $error] = self::fetch($url);

            if ($error !== null) {
                return self::fail($connection, 'Não foi possível acessar a agenda: ' . $error);
            }

            if ($code < 200 || $code >= 300) {
                return self::fail($connection, 'A agenda respondeu com o código HTTP ' . $code . '.');
            }

            if (stripos($body, 'BEGIN:VCALENDAR') === false) {
                if (stripos($url, 'cal.com') !== false) {
                    return self::fail($connection, 'O link do Cal.com não é um arquivo .ics. Cole sua Chave de API do Cal.com (cal_live_...) no campo "Chave de API / token" e clique em Salvar + Sincronizar.');
                }
                return self::fail($connection, 'O endereço não devolveu um arquivo .ics válido. Use o link iCal (.ics) da agenda ou informe a Chave de API do Cal.com.');
            }

            $items = IcsParser::parse($body);
        }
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
        if ($connection->isCalComApi()) {
            [$items, $err] = self::fetchCalComItems($connection);
            if ($err !== null) {
                return ['ok' => false, 'message' => $err, 'count' => 0];
            }
            return [
                'ok' => true,
                'message' => 'Conexão Cal.com API bem-sucedida: ' . count($items) . ' agendamento(s) encontrado(s).',
                'count' => count($items),
            ];
        }

        $url = $connection->normalizeIcsUrl((string)$connection->ics_url);

        if ($url === '') {
            return ['ok' => false, 'message' => 'Informe o endereço .ics (ou a Chave de API do Cal.com) para testar.', 'count' => 0];
        }

        [$body, $code, $error] = self::fetch($url);

        if ($error !== null) {
            return ['ok' => false, 'message' => 'Falha na conexão: ' . $error, 'count' => 0];
        }

        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'message' => 'A agenda respondeu com HTTP ' . $code . '.', 'count' => 0];
        }

        if (stripos($body, 'BEGIN:VCALENDAR') === false) {
            if (stripos($url, 'cal.com') !== false) {
                return ['ok' => false, 'message' => 'O link do Cal.com não é .ics. Informe sua Chave de API do Cal.com (cal_live_...) no campo "Chave de API / token".', 'count' => 0];
            }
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
     * Fetches bookings directly from Cal.com API v2 (with v1 fallback).
     *
     * @return array{0: array<int, array<string, mixed>>, 1: string|null}
     */
    private static function fetchCalComItems(Connection $connection): array
    {
        $apiKey = trim((string)$connection->api_key);
        if ($apiKey === '') {
            return [[], 'Informe a Chave de API do Cal.com (cal_live_...).'];
        }

        // Query Cal.com API v2 for upcoming, unconfirmed and recent past bookings
        $headersV2 = [
            'Authorization: Bearer ' . $apiKey,
            'cal-api-version: 2024-08-13',
            'Accept: application/json',
        ];

        $rawBookings = [];
        $v2Worked = false;
        $lastCode = 0;
        $lastErr = null;
        $lastBody = '';

        foreach ([
            'https://api.cal.com/v2/bookings?status=upcoming&take=100',
            'https://api.cal.com/v2/bookings?status=unconfirmed&take=50',
            'https://api.cal.com/v2/bookings?status=past&take=50&sortStart=desc',
        ] as $ep) {
            [$body, $code, $err] = self::fetchWithHeaders($ep, $headersV2);
            $lastCode = $code;
            $lastErr = $err;
            $lastBody = $body;
            if ($err === null && $code >= 200 && $code < 300) {
                $json = json_decode($body, true);
                $batch = null;
                if (is_array($json) && isset($json['data']) && is_array($json['data'])) {
                    $batch = $json['data'];
                } elseif (is_array($json) && isset($json['bookings']) && is_array($json['bookings'])) {
                    $batch = $json['bookings'];
                }
                if ($batch !== null) {
                    $v2Worked = true;
                    foreach ($batch as $row) {
                        $rawBookings[] = $row;
                    }
                }
            }
        }

        // Fallback to Cal.com API v1 if v2 did not succeed
        if (!$v2Worked) {
            [$body1, $code1, $err1] = self::fetchWithHeaders(
                'https://api.cal.com/v1/bookings?apiKey=' . rawurlencode($apiKey),
                ['Accept: application/json']
            );
            if ($err1 === null && $code1 >= 200 && $code1 < 300) {
                $json1 = json_decode($body1, true);
                if (is_array($json1) && isset($json1['bookings']) && is_array($json1['bookings'])) {
                    $rawBookings = $json1['bookings'];
                }
            } else {
                $apiMsg = '';
                $jErr = json_decode($lastBody, true);
                if (is_array($jErr)) {
                    $apiMsg = (string)($jErr['error']['message'] ?? $jErr['message'] ?? '');
                }
                $detail = $lastErr ?: ($lastCode > 0 ? "HTTP {$lastCode}" : ($err1 ?: "HTTP {$code1}"));
                if ($apiMsg !== '') {
                    $detail .= ' — ' . mb_substr($apiMsg, 0, 140);
                }
                return [[], 'Não foi possível autenticar na API do Cal.com (' . $detail . '). Verifique se a Chave de API (cal_live_...) está ativa.'];
            }
        }

        $items = [];
        $seenUids = [];
        foreach ($rawBookings as $b) {
            if (!is_array($b)) {
                continue;
            }
            $status = strtolower((string)($b['status'] ?? 'accepted'));
            if (in_array($status, ['cancelled', 'canceled', 'rejected'], true)) {
                continue;
            }

            $startStr = (string)($b['start'] ?? $b['startTime'] ?? '');
            $endStr = (string)($b['end'] ?? $b['endTime'] ?? '');
            $startTs = $startStr !== '' ? strtotime($startStr) : false;
            $endTs = $endStr !== '' ? strtotime($endStr) : false;
            if ($startTs === false) {
                continue;
            }
            if ($endTs === false || $endTs <= $startTs) {
                $endTs = $startTs + 1800;
            }

            $uid = (string)($b['uid'] ?? $b['id'] ?? ('cal_' . md5($startStr . ($b['title'] ?? ''))));
            if (isset($seenUids[$uid])) {
                continue;
            }
            $seenUids[$uid] = true;
            $title = trim((string)($b['title'] ?? 'Agendamento Cal.com'));

            $attendeeParts = [];
            if (!empty($b['attendees']) && is_array($b['attendees'])) {
                foreach ($b['attendees'] as $att) {
                    if (!is_array($att)) {
                        continue;
                    }
                    $aName = trim((string)($att['name'] ?? ''));
                    $aEmail = trim((string)($att['email'] ?? ''));
                    if ($aName !== '' || $aEmail !== '') {
                        $attendeeParts[] = trim($aName . ($aEmail !== '' ? " <{$aEmail}>" : ''));
                    }
                }
            }

            $descLines = [];
            if (!empty($b['description'])) {
                $descLines[] = trim((string)$b['description']);
            }
            if (!empty($attendeeParts)) {
                $descLines[] = 'Participantes: ' . implode(', ', $attendeeParts);
            }
            $description = !empty($descLines) ? implode("\n", $descLines) : null;

            $location = trim((string)($b['location'] ?? ''));
            $meetingUrl = trim((string)($b['meetingUrl'] ?? $b['metadata']['videoCallUrl'] ?? ''));
            if ($meetingUrl === '' && preg_match('~^https?://~i', $location)) {
                $meetingUrl = $location;
            }

            $items[] = [
                'uid' => $uid,
                'title' => $title,
                'description' => $description,
                'location' => $location !== '' ? $location : null,
                'start' => (int)$startTs,
                'end' => (int)$endTs,
                'allDay' => false,
                'url' => 'https://app.cal.com/booking/' . rawurlencode($uid),
                'conference' => $meetingUrl !== '' ? $meetingUrl : null,
            ];
        }

        return [$items, null];
    }

    /**
     * @return array{0: string, 1: int, 2: string|null}
     */
    private static function fetchWithHeaders(string $url, array $headers): array
    {
        if (!function_exists('curl_init')) {
            return ['', 0, 'extensão cURL não disponível no PHP'];
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_USERAGENT => 'HumHub-Calendar/1.0',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($curl);
        $error = curl_error($curl);
        $code = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($body === false) {
            return ['', $code, $error !== '' ? $error : 'erro de conexão'];
        }
        return [(string)$body, $code, null];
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
