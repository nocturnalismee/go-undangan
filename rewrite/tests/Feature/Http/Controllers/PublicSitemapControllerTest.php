<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicSitemapControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_sitemap_lists_only_live_published_invitations(): void
    {
        $live = $this->invitation();
        $draft = $this->invitation(['status' => InvitationStatus::Draft, 'published_at' => null]);
        $future = $this->invitation(['starts_at' => now()->addDay()]);
        $expired = $this->invitation(['expires_at' => now()->subMinute()]);

        $response = $this->get(route('sitemap'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $body = $response->getContent();

        $this->assertStringContainsString('<urlset', $body);
        $this->assertStringContainsString(route('invitation.show', ['slug' => $live->slug]), $body);
        $this->assertStringNotContainsString($draft->slug, $body);
        $this->assertStringNotContainsString($future->slug, $body);
        $this->assertStringNotContainsString($expired->slug, $body);
    }

    /** @param array<string, mixed> $attributes */
    private function invitation(array $attributes = []): Invitation
    {
        return Invitation::query()->create([
            'tenant_id' => Tenant::factory()->create()->getKey(),
            'slug' => 'undangan-'.Str::lower(Str::random(10)),
            'status' => InvitationStatus::Published,
            'published_at' => now()->subMinute(),
            ...$attributes,
        ]);
    }
}
