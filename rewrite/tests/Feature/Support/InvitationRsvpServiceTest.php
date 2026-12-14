<?php

namespace Tests\Feature\Support;

use App\Enums\InvitationStatus;
use App\Enums\RsvpAttendance;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use App\Models\Tenant;
use App\Support\InvitationRsvpService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitationRsvpServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_wishes_are_scoped_to_the_invitation_and_exclude_hidden_or_empty_messages(): void
    {
        $invitation = $this->invitation();
        $otherInvitation = $this->invitation();

        $this->rsvp($invitation, ['name' => 'Lama', 'message' => 'Doa lama', 'created_at' => now()->subHour()]);
        $this->rsvp($invitation, ['name' => 'Baru', 'message' => 'Doa baru']);
        $this->rsvp($invitation, ['name' => 'Tersembunyi', 'message' => 'Rahasia', 'is_hidden' => true]);
        $this->rsvp($invitation, ['name' => 'Tidak tampil', 'message' => 'Sembunyi', 'show_in_wall' => false]);
        $this->rsvp($invitation, ['name' => 'Kosong', 'message' => null]);
        $this->rsvp($invitation, ['name' => 'Spasi', 'message' => "  \n\t "]);
        $this->rsvp($otherInvitation, ['name' => 'Orang lain', 'message' => 'Bukan milikku']);

        $wishes = app(InvitationRsvpService::class)->wishes($invitation);

        $this->assertSame(['Baru', 'Lama'], $wishes->pluck('name')->all());
        $this->assertSame('Baru', $wishes->first()?->name);
        $this->assertNotContains('Tersembunyi', $wishes->pluck('name'));
        $this->assertNotContains('Orang lain', $wishes->pluck('name'));
    }

    private function invitation(): Invitation
    {
        return Invitation::query()->create([
            'tenant_id' => Tenant::factory()->create()->getKey(),
            'slug' => 'undangan-'.Str::lower(Str::random(10)),
            'status' => InvitationStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function rsvp(Invitation $invitation, array $attributes = []): InvitationRsvp
    {
        return InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Tamu',
            'attendance' => RsvpAttendance::Hadir,
            'guest_count' => 1,
            'show_in_wall' => true,
            'is_hidden' => false,
            ...$attributes,
        ]);
    }
}
