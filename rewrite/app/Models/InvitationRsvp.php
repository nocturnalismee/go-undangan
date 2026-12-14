<?php

namespace App\Models;

use App\Enums\RsvpAttendance;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $invitation_id
 * @property int|null $guest_id
 * @property string $name
 * @property string|null $phone
 * @property RsvpAttendance $attendance
 * @property int $guest_count
 * @property string|null $message
 * @property bool $show_in_wall
 * @property bool $is_hidden
 * @property string|null $ip_address
 * @property-read Invitation $invitation
 * @property-read InvitationGuest|null $guest
 */
#[Fillable([
    'invitation_id',
    'guest_id',
    'name',
    'phone',
    'attendance',
    'guest_count',
    'message',
    'show_in_wall',
    'is_hidden',
    'ip_address',
])]
class InvitationRsvp extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attendance' => RsvpAttendance::class,
            'guest_count' => 'integer',
            'show_in_wall' => 'boolean',
            'is_hidden' => 'boolean',
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<InvitationGuest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(InvitationGuest::class, 'guest_id');
    }
}
