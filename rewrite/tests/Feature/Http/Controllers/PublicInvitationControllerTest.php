<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Enums\RsvpAttendance;
use App\Models\Invitation;
use App\Models\InvitationContent;
use App\Models\InvitationGallery;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use App\Models\InvitationSlugRedirect;
use App\Models\Tenant;
use App\Models\User;
use App\Support\InvitationGuestLinks;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicInvitationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private InvitationGuestLinks $guestLinks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guestLinks = app(InvitationGuestLinks::class);
    }

    public function test_personal_link_greets_the_guest_and_marks_the_response_private(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation, ['name' => 'Budi & Keluarga']);
        [$url, $token] = $this->issueLink($guest);

        $response = $this->get($url);

        $response->assertOk()
            ->assertSee('Kepada Yth. Budi & Keluarga')
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
            ->assertSee('<link rel="canonical" href="'.route('invitation.show', ['slug' => $invitation->slug]).'">', false)
            ->assertDontSee($token, false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_personal_link_stores_only_a_hash_and_rotation_invalidates_the_old_link(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation);
        [$oldUrl, $oldToken] = $this->issueLink($guest);

        $this->assertSame(hash('sha256', $oldToken), $guest->fresh()?->token_hash);
        $this->assertDatabaseMissing('invitation_guests', ['token_hash' => $oldToken]);

        [$newUrl, $newToken] = $this->issueLink($guest->fresh());

        $this->assertNotSame($oldToken, $newToken);
        $this->assertSame(hash('sha256', $newToken), $guest->fresh()?->token_hash);
        $this->get($oldUrl)->assertOk()->assertDontSee('Kepada Yth. Budi Santoso');
        $this->get($newUrl)->assertOk()->assertSee('Kepada Yth. Budi Santoso');
    }

    public function test_invalid_cross_invitation_token_falls_back_to_the_sanitized_to_greeting(): void
    {
        $firstInvitation = $this->invitation();
        $firstGuest = $this->guest($firstInvitation);
        [, $token] = $this->issueLink($firstGuest);
        $secondInvitation = $this->invitation();

        $response = $this->get(route('invitation.show', [
            'slug' => $secondInvitation->slug,
            'g' => $token,
            'to' => '<b>Budi</b>',
        ]));

        $response->assertOk()
            ->assertSee('Kepada Yth. Budi')
            ->assertDontSee('<b>Budi</b>', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->assertSame(0, $firstGuest->fresh()?->open_count);
        $this->assertDatabaseCount('invitation_guests', 1);

        $this->get(route('invitation.show', ['slug' => $secondInvitation->slug, 'g' => Str::random(40)]))
            ->assertOk()
            ->assertDontSee('Kepada Yth.');
    }

    public function test_to_greeting_strips_tags_control_characters_and_caps_at_80_characters(): void
    {
        $invitation = $this->invitation();

        $this->get(route('invitation.show', ['slug' => $invitation->slug, 'to' => "<b>Budi</b>\nKeluarga\tBesar"]))
            ->assertOk()
            ->assertSee('Kepada Yth. Budi Keluarga Besar')
            ->assertDontSee('<b>Budi</b>', false);

        $this->get(route('invitation.show', ['slug' => $invitation->slug, 'to' => str_repeat('a', 100)]))
            ->assertOk()
            ->assertSee(str_repeat('a', 80))
            ->assertDontSee(str_repeat('a', 81));

        $this->get(route('invitation.show', ['slug' => $invitation->slug, 'to' => ['Budi']]))
            ->assertOk()
            ->assertDontSee('Kepada Yth.');

        $this->assertDatabaseCount('invitation_guests', 0);
    }

    public function test_valid_personal_link_records_the_first_open_and_counts_later_opens(): void
    {
        $this->travelTo('2026-01-01 10:00:00');
        $invitation = $this->invitation();
        $guest = $this->guest($invitation);
        [$url] = $this->issueLink($guest);

        $this->get($url)->assertOk();

        $guest->refresh();
        $this->assertSame(1, $guest->open_count);
        $this->assertSame('2026-01-01 10:00:00', $guest->opened_at?->toDateTimeString());

        $this->travel(5)->seconds();
        $this->get($url)->assertOk();

        $guest->refresh();
        $this->assertSame(2, $guest->open_count);
        $this->assertSame('2026-01-01 10:00:00', $guest->opened_at?->toDateTimeString());
    }

    public function test_ud_frame_suppresses_open_tracking(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation);
        [$url] = $this->issueLink($guest);

        $this->get($url)->assertOk();
        $this->travel(5)->seconds();
        $this->get($url.'&ud_frame=1')->assertOk()->assertSee('Kepada Yth. Budi Santoso');

        $guest->refresh();
        $this->assertSame(1, $guest->open_count);
    }

    public function test_public_invitation_without_personal_parameters_remains_indexable(): void
    {
        $invitation = $this->invitation();

        $response = $this->get(route('invitation.show', ['slug' => $invitation->slug]));

        $response->assertOk()
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertDontSee('Kepada Yth.')
            ->assertHeader('X-Robots-Tag', 'index, follow');

        $this->assertStringNotContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_private_errors_keep_privacy_headers_for_personalized_urls(): void
    {
        $token = Str::random(40);

        $this->get('/tidak-ada?g='.$token)
            ->assertNotFound()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->get('/tidak-ada')->assertNotFound();

        $draft = $this->invitation(['status' => InvitationStatus::Draft, 'published_at' => null]);
        $this->get(route('invitation.show', ['slug' => $draft->slug, 'to' => 'Budi']))
            ->assertForbidden()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $expired = $this->invitation(['expires_at' => now()->subMinute()]);
        $this->get(route('invitation.show', ['slug' => $expired->slug, 'g' => $token]))
            ->assertStatus(410)
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_slug_redirect_with_personal_parameters_keeps_privacy_headers(): void
    {
        $invitation = $this->invitation();
        InvitationSlugRedirect::query()->create([
            'old_slug' => 'undangan-lama',
            'invitation_id' => $invitation->getKey(),
        ]);

        $response = $this->get('/undangan-lama?to=Budi');

        $response->assertRedirect(route('invitation.show', ['slug' => $invitation->slug]).'?to=Budi')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_preview_requires_authentication_and_is_never_indexable(): void
    {
        $tenant = Tenant::factory()->create();
        $invitation = $this->invitation([
            'tenant_id' => $tenant->getKey(),
            'status' => InvitationStatus::Draft,
            'published_at' => null,
        ]);
        $owner = User::factory()->create(['tenant_id' => $tenant->getKey()]);

        $this->get(route('invitation.preview', ['slug' => $invitation->slug]))->assertRedirect();

        $response = $this->actingAs($owner)->get(route('invitation.preview', ['slug' => $invitation->slug]));

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_preview_forbids_a_client_from_another_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $invitation = $this->invitation([
            'tenant_id' => $tenant->getKey(),
            'status' => InvitationStatus::Draft,
            'published_at' => null,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('invitation.preview', ['slug' => $invitation->slug]))
            ->assertForbidden();
    }

    public function test_guest_contact_fields_and_token_are_not_projected_into_the_page(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation, [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'notes' => 'Tamu VIP',
        ]);
        [$url, $token] = $this->issueLink($guest);

        $this->get($url)
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('081234567890')
            ->assertDontSee('Tamu VIP')
            ->assertDontSee($token, false)
            ->assertDontSee('guest_token', false);
    }

    public function test_cross_invitation_token_never_attaches_a_guest_to_an_rsvp(): void
    {
        $firstInvitation = $this->invitation();
        $firstGuest = $this->guest($firstInvitation);
        [, $token] = $this->issueLink($firstGuest);
        $secondInvitation = $this->invitation();

        $this->get(route('invitation.show', [
            'slug' => $secondInvitation->slug,
            'g' => $token,
        ]))
            ->assertOk()
            ->assertDontSee('Kepada Yth. Budi Santoso')
            ->assertSessionMissing('invitation_guest.'.$secondInvitation->getKey());

        $this->post(route('invitation.rsvp', ['slug' => $secondInvitation->slug]), [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'attendance' => 'hadir',
        ])->assertRedirect();

        $rsvp = InvitationRsvp::query()->where('invitation_id', $secondInvitation->getKey())->sole();

        $this->assertNull($rsvp->guest_id);
        $this->assertDatabaseMissing('invitation_rsvps', ['guest_id' => $firstGuest->getKey()]);
        $this->assertSame(0, $firstGuest->fresh()?->open_count);
    }

    public function test_personal_link_session_is_scoped_to_its_own_invitation(): void
    {
        $firstInvitation = $this->invitation();
        $firstGuest = $this->guest($firstInvitation);
        [$url] = $this->issueLink($firstGuest);
        $secondInvitation = $this->invitation();

        $this->get($url)->assertOk();

        $this->post(route('invitation.rsvp', ['slug' => $secondInvitation->slug]), [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'attendance' => 'hadir',
        ])->assertRedirect();

        $rsvp = InvitationRsvp::query()->where('invitation_id', $secondInvitation->getKey())->sole();

        $this->assertNull($rsvp->guest_id);
        $this->assertDatabaseMissing('invitation_rsvps', ['guest_id' => $firstGuest->getKey()]);
    }

    public function test_guest_name_is_escaped_in_the_greeting(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation, ['name' => '<script>alert("xss")</script>']);
        [$url] = $this->issueLink($guest);

        $this->get($url)
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_valid_rsvp_submit_stores_the_guest_and_redirects_back_to_the_section(): void
    {
        $invitation = $this->invitation();

        $response = $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi Santoso',
            'phone' => '+62 812-3456-7890',
            'attendance' => 'hadir',
            'guest_count' => '2',
            'message' => 'Selamat ya!',
            'show_in_wall' => '1',
        ]);

        $response->assertRedirect(route('invitation.show', ['slug' => $invitation->slug]).'#rsvp')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('invitation_rsvps', [
            'invitation_id' => $invitation->getKey(),
            'name' => 'Budi Santoso',
            'phone' => '6281234567890',
            'attendance' => 'hadir',
            'guest_count' => 2,
            'message' => 'Selamat ya!',
            'show_in_wall' => true,
            'guest_id' => null,
        ]);
    }

    public function test_rsvp_submit_rejects_invalid_and_blank_input(): void
    {
        $invitation = $this->invitation();
        $url = route('invitation.show', ['slug' => $invitation->slug]);

        $response = $this->from($url)->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => '<b></b>',
            'phone' => '123',
            'attendance' => 'mungkin',
            'guest_count' => '6',
            'message' => str_repeat('a', 501),
        ]);

        $response->assertRedirect($url)
            ->assertSessionHasErrors(['name', 'phone', 'attendance', 'guest_count', 'message']);

        $this->assertDatabaseCount('invitation_rsvps', 0);
    }

    public function test_non_attending_rsvp_stores_zero_guests(): void
    {
        $invitation = $this->invitation();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi Santoso',
            'attendance' => 'tidak_hadir',
            'guest_count' => '4',
        ])->assertRedirect();

        $this->assertDatabaseHas('invitation_rsvps', [
            'invitation_id' => $invitation->getKey(),
            'attendance' => 'tidak_hadir',
            'guest_count' => 0,
        ]);
    }

    public function test_personal_link_session_updates_the_same_guest_rsvp(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation);
        [$url] = $this->issueLink($guest);

        $this->get($url)->assertOk();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi Santoso',
            'attendance' => 'hadir',
            'guest_count' => '2',
            'message' => 'Konfirmasi pertama',
        ])->assertRedirect();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi Santoso',
            'attendance' => 'hadir',
            'guest_count' => '3',
            'message' => 'Konfirmasi diperbarui',
        ])->assertRedirect();

        $this->assertDatabaseCount('invitation_rsvps', 1);
        $this->assertDatabaseHas('invitation_rsvps', [
            'invitation_id' => $invitation->getKey(),
            'guest_id' => $guest->getKey(),
            'guest_count' => 3,
            'message' => 'Konfirmasi diperbarui',
        ]);
    }

    public function test_phone_only_submit_updates_an_unlinked_rsvp(): void
    {
        $invitation = $this->invitation();
        $url = route('invitation.rsvp', ['slug' => $invitation->slug]);

        $this->post($url, [
            'name' => 'Budi',
            'phone' => '0812-3456-7890',
            'attendance' => 'hadir',
        ])->assertRedirect();

        $this->post($url, [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'attendance' => 'tidak_hadir',
            'message' => 'Berubah',
        ])->assertRedirect();

        $this->assertDatabaseCount('invitation_rsvps', 1);
        $this->assertDatabaseHas('invitation_rsvps', [
            'invitation_id' => $invitation->getKey(),
            'guest_id' => null,
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'attendance' => 'tidak_hadir',
            'message' => 'Berubah',
        ]);
    }

    public function test_phone_only_submit_never_overwrites_a_guest_linked_rsvp(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation);

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'guest_id' => $guest->getKey(),
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'attendance' => RsvpAttendance::Hadir,
            'guest_count' => 1,
        ]);

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Orang Lain',
            'phone' => '081234567890',
            'attendance' => 'tidak_hadir',
        ])->assertRedirect();

        $this->assertDatabaseCount('invitation_rsvps', 2);
        $this->assertDatabaseHas('invitation_rsvps', [
            'guest_id' => $guest->getKey(),
            'name' => 'Budi Santoso',
            'attendance' => 'hadir',
        ]);
        $this->assertDatabaseHas('invitation_rsvps', [
            'guest_id' => null,
            'name' => 'Orang Lain',
            'attendance' => 'tidak_hadir',
        ]);
    }

    public function test_rsvp_section_renders_a_form_and_visible_wishes(): void
    {
        $invitation = $this->invitation();

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Siti',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => 'Selamat menempuh hidup baru',
            'show_in_wall' => true,
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('id="rsvp"', false)
            ->assertSee('action="'.route('invitation.rsvp', ['slug' => $invitation->slug]).'"', false)
            ->assertSee('name="attendance"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Selamat menempuh hidup baru')
            ->assertSee('Siti');
    }

    public function test_preview_shows_the_rsvp_section_without_an_active_form(): void
    {
        $tenant = Tenant::factory()->create();
        $invitation = $this->invitation([
            'tenant_id' => $tenant->getKey(),
            'status' => InvitationStatus::Draft,
            'published_at' => null,
        ]);
        $owner = User::factory()->create(['tenant_id' => $tenant->getKey()]);

        $this->actingAs($owner)
            ->get(route('invitation.preview', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('id="rsvp"', false)
            ->assertSee('Form RSVP tidak tersedia dalam mode pratinjau.')
            ->assertDontSee('name="attendance"', false);
    }

    public function test_hidden_or_empty_wishes_are_not_rendered(): void
    {
        $invitation = $this->invitation();

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Tampil',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => 'Doa terlihat',
            'show_in_wall' => true,
        ]);
        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Tersembunyi',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => 'Doa tersembunyi',
            'show_in_wall' => true,
            'is_hidden' => true,
        ]);
        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Tidak tampil',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => 'Doa tidak tampil',
            'show_in_wall' => false,
        ]);
        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Hanya spasi',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => "  \n\t ",
            'show_in_wall' => true,
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('Doa terlihat')
            ->assertSee('Tampil')
            ->assertDontSee('Doa tersembunyi')
            ->assertDontSee('Doa tidak tampil')
            ->assertDontSee('Hanya spasi');
    }

    public function test_wish_messages_are_escaped(): void
    {
        $invitation = $this->invitation();

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Penguji',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => '<script>alert(1)</script>',
            'show_in_wall' => true,
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_personal_link_prefills_the_guest_name_in_the_form(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation);
        [$url] = $this->issueLink($guest);

        $this->get($url)
            ->assertOk()
            ->assertSee('value="Budi Santoso"', false);
    }

    public function test_disabled_rsvp_settings_hide_the_whole_section(): void
    {
        $invitation = $this->invitationWithSettings([
            'rsvp_enabled' => false,
            'wishes_wall_enabled' => false,
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertDontSee('id="rsvp"', false)
            ->assertDontSee('name="attendance"', false)
            ->assertDontSee('gu-wishes', false);
    }

    public function test_rsvp_submit_is_rate_limited_per_invitation_and_ip(): void
    {
        $invitation = $this->invitation();
        $url = route('invitation.rsvp', ['slug' => $invitation->slug]);

        foreach (range(1, 5) as $number) {
            $this->post($url, [
                'name' => 'Tamu '.$number,
                'phone' => '08120000000'.$number,
                'attendance' => 'hadir',
            ])->assertRedirect();
        }

        $this->post($url, [
            'name' => 'Tamu keenam',
            'phone' => '081200000006',
            'attendance' => 'hadir',
        ])->assertStatus(429);

        $this->assertDatabaseCount('invitation_rsvps', 5);
        $this->assertDatabaseMissing('invitation_rsvps', ['name' => 'Tamu keenam']);

        $other = $this->invitation();

        $this->post(route('invitation.rsvp', ['slug' => $other->slug]), [
            'name' => 'Tamu undangan lain',
            'phone' => '081200000007',
            'attendance' => 'hadir',
        ])->assertRedirect();
    }

    public function test_rsvp_submit_is_closed_when_disabled_or_past_the_deadline(): void
    {
        $disabled = $this->invitationWithSettings(['rsvp_enabled' => false]);
        $this->post(route('invitation.rsvp', ['slug' => $disabled->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertForbidden();

        $past = $this->invitationWithSettings(['rsvp_deadline' => now()->subDay()->toDateString()]);
        $this->post(route('invitation.rsvp', ['slug' => $past->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertForbidden();

        $this->assertDatabaseCount('invitation_rsvps', 0);
    }

    public function test_rsvp_submit_remains_open_on_the_deadline_day(): void
    {
        $invitation = $this->invitationWithSettings(['rsvp_deadline' => now()->toDateString()]);

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertRedirect();

        $this->assertDatabaseCount('invitation_rsvps', 1);
    }

    public function test_rsvp_submit_respects_the_invitation_publication_state(): void
    {
        $draft = $this->invitation(['status' => InvitationStatus::Draft, 'published_at' => null]);
        $this->post(route('invitation.rsvp', ['slug' => $draft->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertForbidden();

        $future = $this->invitation(['starts_at' => now()->addDay()]);
        $this->post(route('invitation.rsvp', ['slug' => $future->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertForbidden();

        $expired = $this->invitation(['expires_at' => now()->subMinute()]);
        $this->post(route('invitation.rsvp', ['slug' => $expired->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertStatus(410);

        $this->post('/undangan-tidak-ada/rsvp', [
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertNotFound();

        $this->assertDatabaseCount('invitation_rsvps', 0);
    }

    public function test_honeypot_submission_returns_success_without_storing(): void
    {
        $invitation = $this->invitation();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
            'website' => 'https://spam.example',
        ])->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('invitation_rsvps', 0);
    }

    public function test_rsvp_form_is_replaced_by_a_closed_notice_after_the_deadline(): void
    {
        $past = $this->invitationWithSettings(['rsvp_deadline' => now()->subDay()->toDateString()]);

        $this->get(route('invitation.show', ['slug' => $past->slug]))
            ->assertOk()
            ->assertSee('Pendaftaran RSVP telah ditutup.')
            ->assertDontSee('name="attendance"', false)
            ->assertDontSee('Kirim konfirmasi');

        $today = $this->invitationWithSettings(['rsvp_deadline' => now()->toDateString()]);

        $this->get(route('invitation.show', ['slug' => $today->slug]))
            ->assertOk()
            ->assertSee('name="attendance"', false)
            ->assertDontSee('Pendaftaran RSVP telah ditutup.');
    }

    public function test_personal_link_never_adopts_an_unlinked_rsvp_with_the_same_phone(): void
    {
        $invitation = $this->invitation();
        $guest = $this->guest($invitation, ['name' => 'Tamu B']);

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'guest_id' => null,
            'name' => 'Tamu A',
            'phone' => '081234567890',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => 'Doa A',
            'show_in_wall' => true,
        ]);

        [$url] = $this->issueLink($guest);

        $this->get($url)->assertOk();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Tamu B',
            'phone' => '081234567890',
            'attendance' => 'hadir',
            'message' => 'Doa B',
        ])->assertRedirect();

        $this->assertDatabaseCount('invitation_rsvps', 2);
        $this->assertDatabaseHas('invitation_rsvps', [
            'guest_id' => null,
            'name' => 'Tamu A',
            'message' => 'Doa A',
        ]);
        $this->assertDatabaseHas('invitation_rsvps', [
            'guest_id' => $guest->getKey(),
            'name' => 'Tamu B',
            'message' => 'Doa B',
        ]);
    }

    public function test_unicode_whitespace_only_message_is_stored_as_empty(): void
    {
        $invitation = $this->invitation();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
            'message' => "\u{00A0}\u{3000}",
        ])->assertRedirect();

        $rsvp = InvitationRsvp::query()->sole();

        $this->assertNull($rsvp->message);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertDontSee('gu-wish-message', false);
    }

    public function test_honeypot_on_a_closed_invitation_is_still_forbidden(): void
    {
        $invitation = $this->invitationWithSettings(['rsvp_enabled' => false]);

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
            'website' => 'https://spam.example',
        ])->assertForbidden();

        $this->assertDatabaseCount('invitation_rsvps', 0);
    }

    public function test_wall_opt_in_checkbox_is_hidden_when_the_wall_is_disabled(): void
    {
        $invitation = $this->invitationWithSettings(['wishes_wall_enabled' => false]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('name="attendance"', false)
            ->assertDontSee('Tampilkan ucapan saya di dinding ucapan')
            ->assertDontSee('gu-wishes', false);
    }

    public function test_wish_dates_use_indonesian_month_names(): void
    {
        $this->travelTo('2026-12-14 10:00:00');

        $invitation = $this->invitation();

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Siti',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => 'Selamat menempuh hidup baru',
            'show_in_wall' => true,
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('14 Desember 2026')
            ->assertDontSee('14 December 2026');
    }

    public function test_names_longer_than_100_after_stripping_are_rejected(): void
    {
        $invitation = $this->invitation();
        $url = route('invitation.show', ['slug' => $invitation->slug]);

        $this->from($url)->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => str_repeat('Nama ', 40),
            'attendance' => 'hadir',
        ])->assertRedirect($url)
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('invitation_rsvps', 0);
    }

    public function test_message_length_is_measured_after_stripping_tags(): void
    {
        $invitation = $this->invitation();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => 'Budi',
            'attendance' => 'hadir',
            'message' => '<b>'.str_repeat('a', 500).'</b>',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('invitation_rsvps', [
            'invitation_id' => $invitation->getKey(),
            'message' => str_repeat('a', 500),
        ]);
    }

    public function test_rsvp_submit_strips_tags_before_storing(): void
    {
        $invitation = $this->invitation();

        $this->post(route('invitation.rsvp', ['slug' => $invitation->slug]), [
            'name' => '<b>Budi</b>',
            'attendance' => 'hadir',
            'message' => '<b>Doa</b>',
        ])->assertRedirect();

        $this->assertDatabaseHas('invitation_rsvps', [
            'invitation_id' => $invitation->getKey(),
            'name' => 'Budi',
            'message' => 'Doa',
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertDontSee('<b>Doa</b>', false);
    }

    public function test_preview_shows_existing_wishes(): void
    {
        $tenant = Tenant::factory()->create();
        $invitation = $this->invitation([
            'tenant_id' => $tenant->getKey(),
            'status' => InvitationStatus::Draft,
            'published_at' => null,
        ]);
        $owner = User::factory()->create(['tenant_id' => $tenant->getKey()]);

        InvitationRsvp::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Siti',
            'attendance' => 'hadir',
            'guest_count' => 1,
            'message' => 'Doa pratinjau',
            'show_in_wall' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('invitation.preview', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('Doa pratinjau')
            ->assertDontSee('Belum ada ucapan. Jadilah yang pertama.');
    }

    public function test_media_sections_render_when_data_exists(): void
    {
        $invitation = $this->invitationWithSettings([
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_type' => 'youtube',
            'music_url' => 'https://cdn.example/song.mp3',
            'music_title' => 'Nyanyian',
            'music_artist' => 'Penyanyi',
            'gift_address' => 'Jl. Mawar 1',
            'gift_recipient' => 'Budi',
        ]);

        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'bank_accounts',
            'data' => [['bank' => 'BCA', 'account_name' => 'Budi', 'account_number' => '987-654-3210']],
        ]);
        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'wishlist',
            'data' => [['item' => 'Blender', 'note' => 'Untuk dapur', 'link' => 'https://shop.example/blender']],
        ]);
        InvitationGallery::query()->create([
            'invitation_id' => $invitation->getKey(),
            'filename' => 'foto satu.jpg',
            'caption' => 'Akad',
            'sort_order' => 1,
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('id="galeri"', false)
            ->assertSee('/uploads/gallery/foto%20satu.jpg', false)
            ->assertSee('alt="Akad"', false)
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('https://cdn.example/song.mp3', false)
            ->assertSee('Nyanyian')
            ->assertSee('Penyanyi')
            ->assertSee('Jl. Mawar 1')
            ->assertSee('BCA')
            ->assertSee('9876543210')
            ->assertSee('Blender');
    }

    public function test_media_sections_are_omitted_when_data_is_missing_or_unsafe(): void
    {
        $invitation = $this->invitationWithSettings([
            'video_url' => 'javascript:alert(1)',
            'music_url' => 'data:text/html,evil',
        ]);

        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'bank_accounts',
            'data' => [['bank' => 'Palsu', 'account_name' => 'X', 'account_number' => '1234567890']],
        ]);
        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'wishlist',
            'data' => [['item' => 'Contoh item kado', 'link' => 'javascript:alert(1)']],
        ]);

        foreach (['../secret.jpg', 'bad/child.jpg', "bad\nname.jpg"] as $filename) {
            InvitationGallery::query()->create([
                'invitation_id' => $invitation->getKey(),
                'filename' => $filename,
            ]);
        }

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertDontSee('id="galeri"', false)
            ->assertDontSee('id="video"', false)
            ->assertDontSee('id="musik"', false)
            ->assertDontSee('id="hadiah"', false)
            ->assertDontSee('id="wishlist"', false);
    }

    public function test_media_text_is_escaped_and_gallery_is_scoped_to_the_invitation(): void
    {
        $invitation = $this->invitationWithSettings([
            'gift_address' => '<b>Jl. Mawar</b>',
        ]);
        $other = $this->invitation();

        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'bank_accounts',
            'data' => [['bank' => '<i>BCA</i>', 'account_name' => '<b>Budi</b>', 'account_number' => '123456789']],
        ]);
        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'wishlist',
            'data' => [['item' => '<b>Blender</b>', 'note' => '<script>alert(1)</script>']],
        ]);
        InvitationGallery::query()->create([
            'invitation_id' => $invitation->getKey(),
            'filename' => 'kita.jpg',
            'caption' => '<script>alert(1)</script>',
        ]);
        InvitationGallery::query()->create([
            'invitation_id' => $other->getKey(),
            'filename' => 'orang-lain.jpg',
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;i&gt;BCA&lt;/i&gt;', false)
            ->assertSee('&lt;b&gt;Blender&lt;/b&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('orang-lain.jpg');
    }

    public function test_hero_video_placement_is_not_rendered_as_a_section(): void
    {
        $invitation = $this->invitationWithSettings([
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'video_type' => 'youtube',
            'video_placement' => 'hero',
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertDontSee('id="video"', false)
            ->assertDontSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_public_page_exposes_open_graph_and_twitter_metadata(): void
    {
        $invitation = $this->invitationWithSettings([
            'site_title' => 'Pernikahan Budi & Sari',
            'og_image' => 'https://cdn.example/og.jpg',
        ]);
        $this->content($invitation, 'couple', [
            'groom' => ['name' => 'Budi'],
            'bride' => ['name' => 'Sari'],
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('property="og:type" content="website"', false)
            ->assertSee('property="og:title" content="Pernikahan Budi &amp; Sari"', false)
            ->assertSee('property="og:description" content="Undangan pernikahan Budi &amp; Sari."', false)
            ->assertSee('property="og:url" content="'.route('invitation.show', ['slug' => $invitation->slug]).'"', false)
            ->assertSee('property="og:image" content="https://cdn.example/og.jpg"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('name="twitter:title" content="Pernikahan Budi &amp; Sari"', false)
            ->assertSee('name="twitter:image" content="https://cdn.example/og.jpg"', false);
    }

    public function test_metadata_omits_unsafe_images_and_personalized_guest_names(): void
    {
        $safe = $this->invitationWithSettings(['og_image' => 'javascript:alert(1)']);
        $this->content($safe, 'couple', [
            'groom' => ['name' => 'Budi'],
            'bride' => ['name' => 'Sari'],
        ]);

        $this->get(route('invitation.show', ['slug' => $safe->slug]))
            ->assertOk()
            ->assertDontSee('property="og:image"', false)
            ->assertDontSee('name="twitter:image"', false);

        $personal = $this->invitation();
        $this->content($personal, 'couple', [
            'groom' => ['name' => 'Budi'],
            'bride' => ['name' => 'Sari'],
        ]);
        $guest = $this->guest($personal, ['name' => 'Tamu Rahasia']);
        [$url] = $this->issueLink($guest);

        $this->get($url)
            ->assertOk()
            ->assertSee('content="noindex,nofollow"', false)
            ->assertDontSee('og:description" content="Undangan pernikahan Tamu Rahasia', false)
            ->assertDontSee('og:title" content="Tamu Rahasia', false);
    }

    public function test_ics_downloads_the_selected_event_in_the_invitation_timezone(): void
    {
        $invitation = $this->invitationWithSettings(['timezone' => 'WITA']);
        $this->content($invitation, 'couple', [
            'groom' => ['name' => 'Budi'],
            'bride' => ['name' => 'Sari'],
        ]);
        $this->content($invitation, 'events', [
            'akad' => [
                'date' => '2026-12-20',
                'time_start' => '09:00',
                'time_end' => '11:00',
                'venue' => 'Balai; Kartini',
                'address' => 'Jl. Mawar, No. 1',
                'maps_url' => 'https://maps.example/x',
            ],
            'resepsi' => [
                'date' => '2026-12-20',
                'time_start' => '19:00',
            ],
        ]);

        $response = $this->get(route('invitation.ics', ['slug' => $invitation->slug, 'event' => 'akad']));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="undangan-'.$invitation->slug.'-akad.ics"');

        $body = $response->getContent();

        $this->assertStringContainsString("DTSTART;TZID=Asia/Makassar:20261220T090000\r\n", $body);
        $this->assertStringContainsString('SUMMARY:Akad Nikah', $body);
        $this->assertStringContainsString('LOCATION:Balai\; Kartini\, Jl. Mawar\, No. 1', $body);
        $this->assertStringContainsString('BEGIN:VALARM', $body);
        $this->assertStringNotContainsString('Resepsi', $body);
    }

    public function test_ics_includes_all_events_and_folds_long_lines(): void
    {
        $invitation = $this->invitation();
        $this->content($invitation, 'events', [
            'akad' => [
                'date' => '2026-12-20',
                'time_start' => '09:00',
                'address' => str_repeat('Jalan Panjang ', 10),
            ],
            'resepsi' => [
                'date' => '2026-12-20',
                'time_start' => '19:00',
            ],
        ]);

        $body = $this->get(route('invitation.ics', ['slug' => $invitation->slug]))
            ->assertOk()
            ->getContent();

        $this->assertSame(2, substr_count($body, 'BEGIN:VEVENT'));
        $this->assertStringContainsString('SUMMARY:Akad Nikah', $body);
        $this->assertStringContainsString('SUMMARY:Resepsi', $body);
        $this->assertStringContainsString("\r\n ", $body);

        foreach (explode("\r\n", $body) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
        }
    }

    public function test_ics_is_not_available_for_non_live_invitations_or_missing_events(): void
    {
        $empty = $this->invitation();
        $this->get(route('invitation.ics', ['slug' => $empty->slug]))
            ->assertNotFound()
            ->assertSee('Jadwal acara belum tersedia.');

        $expired = $this->invitation(['expires_at' => now()->subMinute()]);
        $this->content($expired, 'events', ['akad' => ['date' => '2026-12-20']]);
        $this->get(route('invitation.ics', ['slug' => $expired->slug]))->assertNotFound();

        $draft = $this->invitation(['status' => InvitationStatus::Draft, 'published_at' => null]);
        $this->content($draft, 'events', ['akad' => ['date' => '2026-12-20']]);
        $this->get(route('invitation.ics', ['slug' => $draft->slug]))->assertNotFound();
    }

    public function test_public_page_is_keyboard_friendly_and_touch_sized(): void
    {
        $invitation = $this->invitation();

        $response = $this->get(route('invitation.show', ['slug' => $invitation->slug]));

        $response->assertOk()
            ->assertSee('<main id="main-content" tabindex="-1">', false)
            ->assertSee('class="skip-link" href="#main-content"', false);

        $html = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/tabindex="[1-9][0-9]*"/', $html);
        $this->assertStringNotContainsString('autofocus', $html);
    }

    public function test_public_page_defers_below_the_fold_media(): void
    {
        $invitation = $this->invitationWithSettings([
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_type' => 'youtube',
            'music_url' => 'https://cdn.example/song.mp3',
        ]);
        InvitationGallery::query()->create([
            'invitation_id' => $invitation->getKey(),
            'filename' => 'foto.jpg',
            'caption' => 'Momen',
            'sort_order' => 1,
        ]);

        $this->get(route('invitation.show', ['slug' => $invitation->slug]))
            ->assertOk()
            ->assertSee('class="gu-cover-ornament"', false)
            ->assertSee('width="104"', false)
            ->assertSee('height="104"', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('loading="lazy" decoding="async" fetchpriority="low"', false)
            ->assertSee('<audio controls preload="none"', false)
            ->assertSee('title="Video undangan"', false);

        $fileVideo = $this->invitationWithSettings([
            'video_url' => 'https://cdn.example/video.mp4',
            'video_type' => 'file',
        ]);

        $response = $this->get(route('invitation.show', ['slug' => $fileVideo->slug]));

        $response->assertOk()
            ->assertSee('class="gu-video-player" controls preload="none" playsinline', false);

        $this->assertStringNotContainsString('autoplay', (string) $response->getContent());
    }

    /** @param array<string, mixed> $data */
    private function content(Invitation $invitation, string $section, array $data): void
    {
        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => $section,
            'data' => $data,
        ]);
    }

    /** @param array<string, mixed> $settings */
    private function invitationWithSettings(array $settings, array $attributes = []): Invitation
    {
        $invitation = $this->invitation($attributes);

        InvitationContent::query()->create([
            'invitation_id' => $invitation->getKey(),
            'section' => 'settings',
            'data' => $settings,
        ]);

        return $invitation;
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

    /** @param array<string, mixed> $attributes */
    private function guest(Invitation $invitation, array $attributes = []): InvitationGuest
    {
        return InvitationGuest::query()->create([
            'invitation_id' => $invitation->getKey(),
            'name' => 'Budi Santoso',
            ...$attributes,
        ]);
    }

    public function test_public_page_loads_the_public_motion_entry(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $entry = is_array($manifest) ? ($manifest['resources/js/public.ts'] ?? null) : null;
        $this->assertIsArray($entry);
        $file = $entry['file'] ?? null;
        $this->assertIsString($file);

        $this->get(route('invitation.show', ['slug' => $this->invitation()->slug]))
            ->assertOk()
            ->assertSee('/build/'.$file, false);
    }

    /** @return array{0: string, 1: string} */
    private function issueLink(InvitationGuest $guest): array
    {
        $url = $this->guestLinks->issue($guest);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return [$url, (string) $query['g']];
    }
}
