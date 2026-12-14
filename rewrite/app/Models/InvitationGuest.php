<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $invitation_id
 * @property string $name
 * @property string|null $token_hash
 * @property int $open_count
 */
#[Fillable(['invitation_id', 'name', 'phone', 'group_name', 'pax', 'token_hash', 'sent_at', 'opened_at', 'open_count', 'notes'])]
class InvitationGuest extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pax' => 'integer',
            'open_count' => 'integer',
            'sent_at' => 'datetime',
            'opened_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return HasOne<InvitationRsvp, $this> */
    public function rsvp(): HasOne
    {
        return $this->hasOne(InvitationRsvp::class, 'guest_id');
    }
}
