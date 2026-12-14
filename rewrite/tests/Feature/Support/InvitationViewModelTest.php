<?php

namespace Tests\Feature\Support;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationContent;
use App\Models\InvitationGallery;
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

    public function test_media_sections_are_normalized_for_public_rendering(): void
    {
        $invitation = $this->invitation([
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_type' => 'youtube',
            'video_placement' => 'section',
            'music_url' => 'https://example.com/song.mp3',
            'music_autoplay' => '0',
            'music_title' => '  Nyanyian  ',
            'music_artist' => '  Penyanyi  ',
            'gift_address' => '  Jl. Mawar 1  ',
            'gift_recipient' => '  Budi  ',
        ]);

        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'bank_accounts',
            'data' => [
                ['bank' => 'BCA', 'account_name' => 'Budi', 'account_number' => '987-654-3210'],
                ['bank' => 'Palsu', 'account_name' => 'X', 'account_number' => '1234567890'],
            ],
        ]);
        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'wishlist',
            'data' => [
                ['item' => 'Blender', 'note' => 'Untuk dapur', 'link' => 'https://shop.example/blender'],
                ['item' => 'Contoh item', 'note' => '', 'link' => 'https://shop.example/x'],
            ],
        ]);
        InvitationGallery::query()->create([
            'invitation_id' => $invitation->getKey(),
            'filename' => 'foto satu.jpg',
            'caption' => '  Akad  ',
            'sort_order' => 2,
        ]);
        InvitationGallery::query()->create([
            'invitation_id' => $invitation->getKey(),
            'filename' => 'foto-dua.jpg',
            'sort_order' => 1,
        ]);

        $page = app(InvitationViewModel::class)->make($invitation);

        $this->assertSame([
            ['src' => '/uploads/gallery/foto-dua.jpg', 'alt' => 'Foto undangan'],
            ['src' => '/uploads/gallery/foto%20satu.jpg', 'alt' => 'Akad'],
        ], $page['gallery']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $page['video']['embed_url']);
        $this->assertSame('', $page['video']['file_url']);
        $this->assertSame('section', $page['video']['placement']);
        $this->assertFalse($page['video']['autoplay']);
        $this->assertSame('https://example.com/song.mp3', $page['music']['url']);
        $this->assertSame('Nyanyian', $page['music']['title']);
        $this->assertSame('Penyanyi', $page['music']['artist']);
        $this->assertFalse($page['music']['autoplay']);
        $this->assertSame('Jl. Mawar 1', $page['gift']['address']);
        $this->assertSame('Budi', $page['gift']['recipient']);
        $this->assertSame([
            ['bank' => 'BCA', 'account_name' => 'Budi', 'account_number' => '9876543210'],
        ], $page['gift']['accounts']);
        $this->assertSame([
            ['item' => 'Blender', 'note' => 'Untuk dapur', 'link' => 'https://shop.example/blender'],
        ], $page['wishlist']);
    }

    public function test_unsafe_media_urls_and_placeholders_are_dropped(): void
    {
        $invitation = $this->invitation([
            'video_url' => 'javascript:alert(1)',
            'music_url' => 'data:text/html,evil',
        ]);

        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'bank_accounts',
            'data' => [
                ['bank' => '', 'account_name' => '', 'account_number' => ''],
                ['bank' => 'Palsu', 'account_name' => 'X', 'account_number' => '1234567890'],
            ],
        ]);
        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'wishlist',
            'data' => [
                ['item' => '', 'note' => '', 'link' => ''],
                ['item' => 'Contoh item kado', 'note' => '', 'link' => 'javascript:alert(1)'],
            ],
        ]);

        foreach (['../secret.jpg', 'bad/child.jpg', "bad\nname.jpg"] as $filename) {
            InvitationGallery::query()->create([
                'invitation_id' => $invitation->getKey(),
                'filename' => $filename,
            ]);
        }

        $page = app(InvitationViewModel::class)->make($invitation);

        $this->assertSame([], $page['gallery']);
        $this->assertSame('', $page['video']['embed_url']);
        $this->assertSame('', $page['video']['file_url']);
        $this->assertSame('', $page['music']['url']);
        $this->assertSame([], $page['gift']['accounts']);
        $this->assertSame([], $page['wishlist']);
    }

    public function test_og_image_is_projected_through_safe_url(): void
    {
        $safe = $this->invitation(['og_image' => 'https://cdn.example/og.jpg']);
        $this->assertSame(
            'https://cdn.example/og.jpg',
            app(InvitationViewModel::class)->make($safe)['settings']['og_image'],
        );

        $unsafe = $this->invitation(['og_image' => 'javascript:alert(1)']);
        $this->assertSame('', app(InvitationViewModel::class)->make($unsafe)['settings']['og_image']);
    }

    public function test_file_video_uses_a_direct_source(): void
    {
        $invitation = $this->invitation([
            'video_url' => 'https://cdn.example/video.mp4',
            'video_type' => 'file',
            'video_autoplay' => '1',
        ]);

        $video = app(InvitationViewModel::class)->make($invitation)['video'];

        $this->assertSame('', $video['embed_url']);
        $this->assertSame('https://cdn.example/video.mp4', $video['file_url']);
        $this->assertTrue($video['autoplay']);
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
