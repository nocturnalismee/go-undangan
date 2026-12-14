<?php

namespace Tests\Feature\Support;

use App\Support\InvitationPageMetadata;
use Tests\TestCase;

class InvitationPageMetadataTest extends TestCase
{
    public function test_rsvp_open_requires_enabled_rsvp_and_an_unreached_deadline(): void
    {
        $this->assertTrue(InvitationPageMetadata::rsvpOpen(['rsvp_enabled' => true, 'rsvp_deadline' => '']));
        $this->assertTrue(InvitationPageMetadata::rsvpOpen(['rsvp_enabled' => true, 'rsvp_deadline' => now()->toDateString()]));
        $this->assertFalse(InvitationPageMetadata::rsvpOpen(['rsvp_enabled' => false, 'rsvp_deadline' => '']));
        $this->assertFalse(InvitationPageMetadata::rsvpOpen(['rsvp_enabled' => true, 'rsvp_deadline' => now()->subDay()->toDateString()]));
    }

    public function test_share_uses_couple_names_and_falls_back_to_the_first_gallery_image(): void
    {
        $page = [
            'title' => 'Raka & Nara',
            'couple_names' => 'Raka & Nara',
            'settings' => ['og_image' => ''],
            'gallery' => [['src' => '/uploads/gallery/first.jpg', 'alt' => 'Foto']],
        ];

        $share = InvitationPageMetadata::share($page, 'https://example.test/contoh-undangan');

        $this->assertSame([
            'title' => 'Raka & Nara',
            'description' => 'Undangan pernikahan Raka & Nara.',
            'url' => 'https://example.test/contoh-undangan',
            'image' => '/uploads/gallery/first.jpg',
        ], $share);
    }

    public function test_share_prefers_the_og_image_and_uses_the_public_fallback(): void
    {
        $page = [
            'title' => 'Undangan',
            'couple_names' => '',
            'settings' => ['og_image' => 'https://cdn.test/og.jpg'],
            'gallery' => [],
        ];

        $share = InvitationPageMetadata::share($page, '');

        $this->assertSame('Undangan digital Go Undangan.', $share['description']);
        $this->assertSame('https://cdn.test/og.jpg', $share['image']);
        $this->assertSame('', $share['url']);
    }
}
