<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['old_slug', 'invitation_id'])]
class InvitationSlugRedirect extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'old_slug';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}
