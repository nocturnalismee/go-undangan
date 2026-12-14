<?php

namespace App\Support;

use App\Models\Invitation;
use Carbon\CarbonImmutable;

class InvitationCalendarService
{
    public function __construct(private readonly InvitationViewModel $viewModel) {}

    public function make(Invitation $invitation, ?string $only = null): ?string
    {
        $page = $this->viewModel->make($invitation);
        $events = array_values(array_filter(
            $page['events'],
            fn (array $event): bool => $only === null || $event['key'] === $only,
        ));

        if ($events === []) {
            return null;
        }

        $timezone = $this->timezone($page['settings']['timezone']);
        $url = route('invitation.show', ['slug' => $invitation->slug]);
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $stamp = CarbonImmutable::now('UTC')->format('Ymd\THis\Z');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Go Undangan//Wedding Invitation//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
        ];

        foreach ($events as $event) {
            $start = $this->dateTime($event['date'], $event['time_start'], $timezone);

            if ($start === null) {
                continue;
            }

            $end = $this->dateTime($event['date'], $event['time_end'], $timezone)
                ?? $start->addHours(2);

            if ($end->lessThanOrEqualTo($start)) {
                $end = $start->addHours(2);
            }

            $location = trim(implode(', ', array_filter([
                $event['venue'],
                $event['address'],
            ])));
            $description = implode("\n", array_filter([
                $event['title'],
                $page['couple_names'],
                'Undangan: '.$url,
                $event['maps_url'] !== '' ? 'Maps: '.$event['maps_url'] : '',
            ]));

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$invitation->slug.'-'.$event['key'].'@'.$host;
            $lines[] = 'DTSTAMP:'.$stamp;
            $lines[] = 'DTSTART;TZID='.$timezone.':'.$start->format('Ymd\THis');
            $lines[] = 'DTEND;TZID='.$timezone.':'.$end->format('Ymd\THis');
            $lines[] = 'SUMMARY:'.$this->escape($event['title']);

            if ($location !== '') {
                $lines[] = 'LOCATION:'.$this->escape($location);
            }

            $lines[] = 'DESCRIPTION:'.$this->escape($description);
            $lines[] = 'URL:'.$url;
            $lines[] = 'BEGIN:VALARM';
            $lines[] = 'TRIGGER:-P1D';
            $lines[] = 'ACTION:DISPLAY';
            $lines[] = 'DESCRIPTION:'.$this->escape('Besok: '.$event['title']);
            $lines[] = 'END:VALARM';
            $lines[] = 'END:VEVENT';
        }

        if (count($lines) === 5) {
            return null;
        }

        $lines[] = 'END:VCALENDAR';

        return implode('', array_map(fn (string $line): string => $this->fold($line)."\r\n", $lines));
    }

    private function timezone(string $setting): string
    {
        return match ($setting) {
            'WITA' => 'Asia/Makassar',
            'WIT' => 'Asia/Jayapura',
            default => 'Asia/Jakarta',
        };
    }

    private function dateTime(string $date, string $time, string $timezone): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1) {
            return null;
        }

        $time = substr(trim($time), 0, 5);
        $time = preg_match('/^\d{2}:\d{2}$/D', $time) === 1 ? $time : '09:00';
        $value = CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time, $timezone);

        return $value instanceof CarbonImmutable ? $value : null;
    }

    private function escape(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n"], "\n", $value);

        return str_replace(
            ['\\', ';', ',', "\n"],
            ['\\\\', '\\;', '\\,', '\\n'],
            $value,
        );
    }

    private function fold(string $line): string
    {
        $characters = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false) {
            return $line;
        }

        $lines = [];
        $current = '';

        foreach ($characters as $character) {
            $limit = $lines === [] ? 75 : 74;

            if (strlen($current) + strlen($character) > $limit) {
                $lines[] = $current;
                $current = $character;
            } else {
                $current .= $character;
            }
        }

        $lines[] = $current;

        return implode("\r\n ", $lines);
    }
}
