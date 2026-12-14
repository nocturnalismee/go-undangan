<?php

namespace Tests\Feature\Support;

use App\Models\InvitationRsvp;
use App\Support\ThemeFixture;
use App\Support\ThemeFixtureRenderer;
use App\Support\ThemeRegistry;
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

    public function test_every_catalog_theme_renders_every_manifest_section(): void
    {
        $markers = [
            'cover' => 'id="invitation-title"',
            'couple' => 'Kedua mempelai',
            'family' => 'Keluarga mempelai pria',
            'events' => 'Rangkaian acara',
            'gallery' => 'id="galeri"',
            'video' => 'id="video"',
            'music' => 'id="musik"',
            'gift' => 'id="hadiah"',
            'wishlist' => 'id="wishlist"',
            'rsvp' => 'id="rsvp"',
            'closing' => 'gu-invitation-closing',
            'footer' => 'gu-invitation-footer',
        ];

        $renderer = app(ThemeFixtureRenderer::class);

        foreach (app(ThemeRegistry::class)->all() as $key => $theme) {
            $html = $renderer->render($theme);

            $this->assertStringContainsString('data-theme="'.$key.'"', $html);

            foreach ($theme['sections'] as $section) {
                $this->assertArrayHasKey($section, $markers, "Section [{$section}] needs a fixture marker.");
                $this->assertStringContainsString($markers[$section], $html, "Section [{$section}] did not render for [{$key}].");
            }
        }
    }

    public function test_gallery_placeholders_are_valid_svg_documents(): void
    {
        foreach (ThemeFixture::invitation()['gallery'] as $photo) {
            $svg = rawurldecode((string) substr($photo['src'], (int) strpos($photo['src'], ',') + 1));
            $document = new \DOMDocument;

            $this->assertTrue(@$document->loadXML($svg), 'Gallery placeholder is not valid SVG XML.');
        }
    }

    public function test_fixture_page_is_public_and_not_personalized(): void
    {
        $key = array_key_first(app(ThemeRegistry::class)->all());
        $html = app(ThemeFixtureRenderer::class)->renderKey((string) $key);

        $this->assertStringContainsString('name="robots" content="index,follow"', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('Keluarga Fixture', $html);
        $this->assertStringContainsString('Bapak Sutrisno Fixture', $html);
        $this->assertStringContainsString('Ibu Rahayu Fixture', $html);
        $this->assertStringNotContainsString('Bapak Bapak', $html);
        $this->assertStringNotContainsString('Ibu Ibu', $html);
        $this->assertStringNotContainsString('Kepada Yth.', $html);
        $this->assertStringNotContainsString('?to=', $html);
        $this->assertStringNotContainsString('?g=', $html);
    }

    public function test_unknown_theme_key_fails_loudly(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(ThemeFixtureRenderer::class)->renderKey('rw-missing-theme');
    }

    public function test_renderer_emits_an_allowlisted_motion_preset(): void
    {
        $theme = app(ThemeRegistry::class)->find('rw-purnama-pesisir');
        $this->assertIsArray($theme);
        $theme['motion'] = ['preset' => 'fade-rise'];

        $html = app(ThemeFixtureRenderer::class)->render($theme);

        $this->assertStringContainsString('data-motion-preset="fade-rise"', $html);
    }

    public function test_catalog_fixture_emits_its_declared_preset(): void
    {
        $html = app(ThemeFixtureRenderer::class)->renderKey('rw-purnama-pesisir');
        $this->assertStringContainsString('data-motion-preset="purnama-cover"', $html);

        $theme = app(ThemeRegistry::class)->find('rw-purnama-pesisir');
        $this->assertIsArray($theme);
        unset($theme['motion']);
        $this->assertStringNotContainsString('data-motion-preset', app(ThemeFixtureRenderer::class)->render($theme));

        $theme['motion'] = ['preset' => 'unknown'];
        $this->assertStringNotContainsString('data-motion-preset', app(ThemeFixtureRenderer::class)->render($theme));
    }
}
