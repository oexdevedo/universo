<?php

namespace humhub\modules\calendar\models;

use Yii;

/**
 * Minimal RFC 5545 (iCalendar) reader for VEVENT blocks.
 *
 * It is intentionally read-only and only handles the properties needed by the
 * calendar module. Recurring events are expected to be expanded by the source
 * (Google exports every occurrence as its own VEVENT).
 */
class IcsParser
{
    /**
     * @return array<int, array{uid: string, title: string, description: ?string, location: ?string, start: int, end: int, allDay: bool, url: ?string, conference: ?string}>
     */
    public static function parse(string $ics): array
    {
        $ics = str_replace(["\r\n", "\r"], "\n", $ics);
        // Unfold continuation lines (RFC 5545 §3.1).
        $ics = preg_replace("/\n[ \t]/", '', $ics) ?? $ics;

        $events = [];
        $current = null;

        foreach (explode("\n", $ics) as $line) {
            $line = rtrim($line, "\n");

            if ($line === 'BEGIN:VEVENT') {
                $current = [];
                continue;
            }

            if ($line === 'END:VEVENT') {
                if (is_array($current)) {
                    $event = self::buildEvent($current);

                    if ($event !== null) {
                        $events[] = $event;
                    }
                }

                $current = null;
                continue;
            }

            if ($current === null) {
                continue;
            }

            if (!preg_match('/^([A-Za-z0-9-]+)((?:;[^:]*)?):(.*)$/s', $line, $matches)) {
                continue;
            }

            $name = strtoupper($matches[1]);

            // Keep the first occurrence; VEVENTs only need one value per key here.
            if (!isset($current[$name])) {
                $current[$name] = [
                    'params' => $matches[2],
                    'value' => $matches[3],
                ];
            }
        }

        return $events;
    }

    /**
     * @param array<string, array{params: string, value: string}> $properties
     * @return array{uid: string, title: string, description: ?string, location: ?string, start: int, end: int, allDay: bool, url: ?string, conference: ?string}|null
     */
    private static function buildEvent(array $properties): ?array
    {
        if (!isset($properties['DTSTART'])) {
            return null;
        }

        if (isset($properties['STATUS']) && strtoupper(trim($properties['STATUS']['value'])) === 'CANCELLED') {
            return null;
        }

        [$start, $allDay] = self::parseDate($properties['DTSTART']);

        if ($start === null) {
            return null;
        }

        $end = null;

        if (isset($properties['DTEND'])) {
            [$end] = self::parseDate($properties['DTEND']);
        }

        if ($end === null) {
            $end = $start + ($allDay ? 86400 : 3600);
        }

        if ($allDay) {
            // DTEND for all-day events is exclusive; make it inclusive so the
            // last day is displayed correctly.
            if ($end > $start) {
                $end -= 1;
            } else {
                $end = $start + 86399;
            }
        } elseif ($end <= $start) {
            $end = $start + 3600;
        }

        $title = self::text($properties['SUMMARY']['value'] ?? '');
        $description = self::text($properties['DESCRIPTION']['value'] ?? '');
        $location = self::text($properties['LOCATION']['value'] ?? '');
        $url = trim($properties['URL']['value'] ?? '');
        $conference = trim($properties['X-GOOGLE-CONFERENCE']['value'] ?? '');

        if ($conference === '') {
            $conference = null;
        }

        if ($url === '') {
            $url = null;
        }

        return [
            'uid' => trim($properties['UID']['value'] ?? '') ?: sha1($start . '|' . $title),
            'title' => $title !== '' ? $title : 'Evento importado',
            'description' => $description !== '' ? $description : null,
            'location' => $location !== '' ? $location : null,
            'start' => $start,
            'end' => $end,
            'allDay' => $allDay,
            'url' => $url,
            'conference' => $conference,
        ];
    }

    /**
     * @param array{params: string, value: string} $property
     * @return array{0: int|null, 1: bool} timestamp and all-day flag
     */
    private static function parseDate(array $property): array
    {
        $value = trim($property['value']);
        $params = $property['params'];

        $isDate = stripos($params, 'VALUE=DATE') !== false || preg_match('/^\d{8}$/', $value) === 1;

        if ($isDate) {
            $date = \DateTimeImmutable::createFromFormat(
                '!Ymd',
                substr($value, 0, 8),
                new \DateTimeZone(Yii::$app->timeZone),
            );

            return $date !== false ? [$date->getTimestamp(), true] : [null, true];
        }

        if (!preg_match('/^(\d{8})T(\d{6})(Z)?$/', $value, $matches)) {
            return [null, false];
        }

        $isUtc = !empty($matches[3]);
        $timeZone = new \DateTimeZone('UTC');

        if (!$isUtc && preg_match('/TZID=([^;:]+)/i', $params, $tzMatch)) {
            $tzName = trim($tzMatch[1], " \t\"");

            try {
                $timeZone = new \DateTimeZone($tzName);
            } catch (\Exception $e) {
                $timeZone = new \DateTimeZone(Yii::$app->timeZone);
            }
        } elseif (!$isUtc) {
            $timeZone = new \DateTimeZone(Yii::$app->timeZone);
        }

        $date = \DateTimeImmutable::createFromFormat(
            '!Ymd\THis',
            $matches[1] . 'T' . $matches[2],
            $timeZone,
        );

        return $date !== false ? [$date->getTimestamp(), false] : [null, false];
    }

    /**
     * Decodes an iCalendar TEXT value into plain text.
     */
    private static function text(string $value): string
    {
        $value = str_replace(['\\n', '\\N'], "\n", $value);
        $value = str_replace(['\\,', '\\;'], [',', ';'], $value);
        $value = str_replace('\\\\', '\\', $value);

        // Some sources embed HTML in the description.
        if (stripos($value, '<') !== false) {
            $value = preg_replace('/<br\s*\/?>/i', "\n", $value) ?? $value;
            $value = preg_replace('/<\/p>/i', "\n\n", $value) ?? $value;
            $value = strip_tags($value);
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return trim($value);
    }
}
