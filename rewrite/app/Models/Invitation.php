<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property InvitationStatus $status
 * @property CarbonInterface|null $published_at
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $expires_at
 */
#[Fillable(['tenant_id', 'slug', 'status', 'published_at', 'starts_at', 'expires_at'])]
class Invitation extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'published_at' => 'datetime',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<InvitationSlugRedirect, $this> */
    public function slugRedirects(): HasMany
    {
        return $this->hasMany(InvitationSlugRedirect::class);
    }

    /** @return HasMany<InvitationContent, $this> */
    public function contents(): HasMany
    {
        return $this->hasMany(InvitationContent::class);
    }

    /** @return HasMany<InvitationGuest, $this> */
    public function guests(): HasMany
    {
        return $this->hasMany(InvitationGuest::class);
    }

    /** @return HasMany<InvitationRsvp, $this> */
    public function rsvps(): HasMany
    {
        return $this->hasMany(InvitationRsvp::class);
    }

    /** @return HasMany<InvitationGallery, $this> */
    public function galleries(): HasMany
    {
        return $this->hasMany(InvitationGallery::class);
    }
}
