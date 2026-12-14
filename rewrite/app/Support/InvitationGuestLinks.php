<?php

namespace App\Support;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationGuestLinks
{
    public function issue(InvitationGuest $guest): string
    {
        $token = Str::random(40);

        $guest->forceFill(['token_hash' => hash('sha256', $token)])->save();

        return route('invitation.show', ['slug' => $guest->invitation->slug, 'g' => $token]);
    }

    public function resolve(Invitation $invitation, mixed $token): ?InvitationGuest
    {
        if (! is_string($token) || preg_match('/^[A-Za-z0-9]{40}$/D', $token) !== 1) {
            return null;
        }

        $hash = hash('sha256', $token);
        $guest = InvitationGuest::query()
            ->where('invitation_id', $invitation->id)
            ->where('token_hash', $hash)
            ->first();

        return $guest !== null && hash_equals((string) $guest->token_hash, $hash) ? $guest : null;
    }

    public function recordOpen(InvitationGuest $guest): void
    {
        InvitationGuest::query()
            ->whereKey($guest->getKey())
            ->update([
                'opened_at' => $guest->opened_at ?? now(),
                'open_count' => DB::raw('open_count + 1'),
                'updated_at' => now(),
            ]);
    }
}
