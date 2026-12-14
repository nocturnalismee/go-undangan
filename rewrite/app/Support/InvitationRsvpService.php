<?php

namespace App\Support;

use App\Models\Invitation;
use App\Models\InvitationRsvp;
use Illuminate\Database\Eloquent\Collection;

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
}
