<?php

namespace Tests\Feature\Support;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationContent;
use App\Models\Tenant;
use App\Support\InvitationViewModel;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitationViewModelTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_rsvp_settings_default_when_the_invitation_has_no_settings(): void
    {
        $invitation = $this->invitation();

        $settings = app(InvitationViewModel::class)->settings($invitation);

        $this->assertTrue($settings['rsvp_enabled']);
        $this->assertSame('', $settings['rsvp_deadline']);
        $this->assertSame(5, $settings['rsvp_max_pax']);
        $this->assertTrue($settings['wishes_wall_enabled']);
        $this->assertSame('Ucapan & Doa', $settings['wishes_wall_title']);
    }

    public function test_rsvp_settings_are_coerced_through_the_allowlist(): void
    {
        $invitation = $this->invitation([
            'rsvp_enabled' => '0',
            'rsvp_deadline' => '2026-12-31',
            'rsvp_max_pax' => '50',
            'wishes_wall_enabled' => false,
            'wishes_wall_title' => '  Doa untuk mempelai  ',
            'phone' => 'must-not-leak',
        ]);

        $settings = app(InvitationViewModel::class)->settings($invitation);

        $this->assertFalse($settings['rsvp_enabled']);
        $this->assertSame('2026-12-31', $settings['rsvp_deadline']);
        $this->assertSame(20, $settings['rsvp_max_pax']);
        $this->assertFalse($settings['wishes_wall_enabled']);
        $this->assertSame('Doa untuk mempelai', $settings['wishes_wall_title']);
        $this->assertArrayNotHasKey('phone', $settings);
    }

    public function test_invalid_rsvp_settings_fall_back_to_safe_values(): void
    {
        $invitation = $this->invitation([
            'rsvp_deadline' => '31-12-2026',
            'rsvp_max_pax' => 'not-a-number',
        ]);

        $settings = app(InvitationViewModel::class)->settings($invitation);

        $this->assertSame('', $settings['rsvp_deadline']);
        $this->assertSame(5, $settings['rsvp_max_pax']);
    }

    /** @param array<string, mixed> $settings */
    private function invitation(array $settings = []): Invitation
    {
        $invitation = Invitation::query()->create([
            'tenant_id' => Tenant::factory()->create()->getKey(),
            'slug' => 'undangan-'.Str::lower(Str::random(10)),
            'status' => InvitationStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'settings',
            'data' => $settings,
        ]);

        return $invitation;
    }
}
