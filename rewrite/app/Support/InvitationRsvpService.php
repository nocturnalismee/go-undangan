<?php

namespace App\Support;

use App\Enums\RsvpAttendance;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class InvitationRsvpService
{
    /** @return Collection<int, InvitationRsvp> */
    public function wishes(Invitation $invitation): Collection
    {
        return $invitation->rsvps()
            ->where('show_in_wall', true)
            ->where('is_hidden', false)
            ->whereNotNull('message')
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(message, ' ', ''), CHAR(9), ''), CHAR(10), ''), CHAR(13), '') <> ''")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'name', 'message', 'attendance', 'created_at']);
    }

    public function normalizePhone(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        return $digits === '' ? $raw : $digits;
    }

    public function cleanName(mixed $value): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        $name = strip_tags((string) $value);
        $name = preg_replace('/[\p{C}\s]+/u', ' ', $name) ?? '';

        return trim(mb_substr(trim($name), 0, 100));
    }

    public function cleanMessage(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $message = strip_tags((string) $value);
        $message = preg_replace('/[^\P{C}\n\t]+/u', ' ', $message) ?? '';
        $message = trim($message);

        return $message === '' ? null : mb_substr($message, 0, 500);
    }

    /** @param array<string, mixed> $data */
    public function submit(Invitation $invitation, ?InvitationGuest $guest, array $data, ?string $ip, int $maxPax): InvitationRsvp
    {
        $attendance = RsvpAttendance::from((string) ($data['attendance'] ?? RsvpAttendance::Hadir->value));
        $guestCount = $attendance === RsvpAttendance::TidakHadir
            ? 0
            : max(1, min($maxPax, (int) ($data['guest_count'] ?? 1)));

        $attributes = [
            'name' => $this->cleanName($data['name'] ?? ''),
            'phone' => $data['phone'] ?? null,
            'attendance' => $attendance,
            'guest_count' => $guestCount,
            'message' => $this->cleanMessage($data['message'] ?? null),
            'show_in_wall' => (bool) ($data['show_in_wall'] ?? true),
            'ip_address' => $ip,
        ];

        return DB::transaction(function () use ($invitation, $guest, $attributes): InvitationRsvp {
            $rsvp = null;

            if ($guest !== null) {
                $rsvp = InvitationRsvp::query()
                    ->where('invitation_id', $invitation->getKey())
                    ->where('guest_id', $guest->getKey())
                    ->lockForUpdate()
                    ->first();
            }

            $phone = $attributes['phone'];

            if ($rsvp === null && is_string($phone) && $phone !== '') {
                $rsvp = InvitationRsvp::query()
                    ->where('invitation_id', $invitation->getKey())
                    ->whereNull('guest_id')
                    ->where('phone', $phone)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($rsvp !== null && $guest !== null) {
                    $rsvp->guest_id = $guest->getKey();
                }
            }

            if ($rsvp !== null) {
                $rsvp->fill($attributes);
                $rsvp->save();

                return $rsvp;
            }

            return InvitationRsvp::query()->create([
                'invitation_id' => $invitation->getKey(),
                'guest_id' => $guest?->getKey(),
                ...$attributes,
            ]);
        });
    }
}
