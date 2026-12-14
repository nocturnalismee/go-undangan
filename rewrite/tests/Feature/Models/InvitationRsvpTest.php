<?php

namespace Tests\Feature\Models;

use App\Enums\InvitationStatus;
use App\Enums\RsvpAttendance;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitationRsvpTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_rsvp_belongs_to_its_invitation_and_guest_with_expected_casts(): void
    {
        $invitation = Invitation::query()->create([
            'tenant_id' => Tenant::factory()->create()->getKey(),
            'slug' => 'undangan-'.Str::lower(Str::random(10)),
            'status' => InvitationStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        $guest = InvitationGuest::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Budi Santoso',
        ]);

        $rsvp = InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'guest_id' => $guest->getKey(),
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'attendance' => RsvpAttendance::Hadir,
            'guest_count' => 2,
            'message' => 'Selamat menempuh hidup baru.',
            'show_in_wall' => true,
            'is_hidden' => false,
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertTrue($rsvp->invitation->is($invitation));
        $this->assertTrue($rsvp->guest?->is($guest));
        $this->assertSame(RsvpAttendance::Hadir, $rsvp->attendance);
        $this->assertSame(2, $rsvp->guest_count);
        $this->assertTrue($rsvp->show_in_wall);
        $this->assertFalse($rsvp->is_hidden);
        $this->assertSame(1, $invitation->rsvps()->count());
        $this->assertSame($rsvp->getKey(), $guest->rsvp?->getKey());
    }

    public function test_deleting_a_guest_keeps_the_rsvp_but_clears_the_link(): void
    {
        $invitation = Invitation::query()->create([
            'tenant_id' => Tenant::factory()->create()->getKey(),
            'slug' => 'undangan-'.Str::lower(Str::random(10)),
            'status' => InvitationStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        $guest = InvitationGuest::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Budi Santoso',
        ]);
        $rsvp = InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'guest_id' => $guest->getKey(),
            'name' => 'Budi Santoso',
            'attendance' => RsvpAttendance::Hadir,
            'guest_count' => 1,
        ]);

        $guest->delete();
        $rsvp->refresh();

        $this->assertNull($rsvp->guest_id);
        $this->assertDatabaseHas('invitation_rsvps', [
            'id' => $rsvp->getKey(),
            'invitation_id' => $invitation->getKey(),
            'guest_id' => null,
        ]);
    }
}
