<?php

namespace Tests\Feature\Support;

use App\Models\InvitationRsvp;
use App\Support\ThemeFixture;
use Tests\TestCase;

class ThemeFixtureTest extends TestCase
{
    public function test_it_builds_a_complete_public_invitation_payload(): void
    {
        $invitation = ThemeFixture::invitation();

        $this->assertSame([
            'title', 'couple_names', 'guest_name', 'groom', 'bride', 'family',
            'settings', 'events', 'gallery', 'video', 'music', 'gift', 'wishlist',
        ], array_keys($invitation));
        $this->assertSame('Raka & Nara', $invitation['couple_names']);
        $this->assertSame('', $invitation['guest_name']);
        $this->assertCount(2, $invitation['events']);
        $this->assertSame(
            ['key', 'title', 'date', 'time_start', 'time_end', 'venue', 'address', 'maps_url', 'note'],
            array_keys($invitation['events'][0]),
        );
        $this->assertSame('WITA', $invitation['settings']['timezone']);
        $this->assertSame(5, $invitation['settings']['rsvp_max_pax']);
        $this->assertCount(3, $invitation['gallery']);
        $this->assertStringStartsWith('data:image/svg+xml', $invitation['gallery'][0]['src']);
        $this->assertCount(2, $invitation['gift']['accounts']);
        $this->assertCount(2, $invitation['wishlist']);
        $this->assertNotSame('', $invitation['video']['embed_url']);
        $this->assertNotSame('', $invitation['music']['url']);
    }

    public function test_it_builds_deterministic_wishes(): void
    {
        $wishes = ThemeFixture::wishes();

        $this->assertCount(2, $wishes);
        $this->assertContainsOnlyInstancesOf(InvitationRsvp::class, $wishes);
        $this->assertSame('2026-11-02', $wishes[0]->created_at?->toDateString());
        $this->assertNotSame('', (string) $wishes[0]->message);
    }
}
