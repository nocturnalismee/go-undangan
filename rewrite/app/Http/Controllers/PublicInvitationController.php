<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Enums\RsvpAttendance;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use App\Models\InvitationSlugRedirect;
use App\Support\InvitationCalendarService;
use App\Support\InvitationGuestLinks;
use App\Support\InvitationRsvpService;
use App\Support\InvitationViewModel;
use App\Support\ThemeAssetUrls;
use App\Support\ThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PublicInvitationController extends Controller
{
    public function __construct(
        private readonly InvitationViewModel $viewModel,
        private readonly ThemeRegistry $themes,
        private readonly ThemeAssetUrls $themeAssetUrls,
        private readonly InvitationGuestLinks $guestLinks,
        private readonly InvitationRsvpService $rsvpService,
        private readonly InvitationCalendarService $calendar,
    ) {}

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        $invitation = Invitation::query()->with('contents')->where('slug', $slug)->first();

        if ($invitation === null) {
            $redirect = InvitationSlugRedirect::query()
                ->with('invitation')
                ->where('old_slug', $slug)
                ->first();

            if ($redirect?->invitation !== null) {
                $destination = route('invitation.show', ['slug' => $redirect->invitation->slug]);
                $query = $request->getQueryString();
                $response = redirect()->to($destination.($query === null ? '' : '?'.$query), 301);

                if ($this->hasPersonalQuery($request)) {
                    $this->privateHeaders($response);
                }

                return $response;
            }

            return $this->privateError($request, 404);
        }

        if ($invitation->expires_at?->lessThanOrEqualTo(now())) {
            return $this->privateError($request, 410);
        }

        if ($invitation->status !== InvitationStatus::Published
            || $invitation->published_at === null
            || ($invitation->starts_at !== null && $invitation->starts_at->isFuture())) {
            return $this->privateError($request, 403);
        }

        $guest = $this->guestLinks->resolve($invitation, $request->query('g'));
        if ($guest !== null) {
            $request->session()->put($this->guestSessionKey($invitation), $guest->getKey());
        }

        if ($guest !== null && ! $request->boolean('ud_frame')) {
            $this->guestLinks->recordOpen($guest);
        }

        $guestName = $guest !== null ? $guest->name : $this->guestName($request->query('to'));
        $isPersonalized = $guest !== null || $this->hasPersonalQuery($request);

        return $this->render(
            $invitation,
            false,
            $guestName,
            $isPersonalized,
            $this->rsvpService->wishes($invitation)->all(),
        );
    }

    public function storeRsvp(Request $request, string $slug): RedirectResponse
    {
        $invitation = Invitation::query()->with('contents')->where('slug', $slug)->first();

        if ($invitation === null) {
            $redirect = InvitationSlugRedirect::query()
                ->with('invitation')
                ->where('old_slug', $slug)
                ->first();

            if ($redirect?->invitation !== null) {
                return redirect()->to(route('invitation.rsvp', ['slug' => $redirect->invitation->slug]), 308);
            }

            abort(404);
        }

        if ($invitation->expires_at?->lessThanOrEqualTo(now())) {
            abort(410);
        }

        if ($invitation->status !== InvitationStatus::Published
            || $invitation->published_at === null
            || ($invitation->starts_at !== null && $invitation->starts_at->isFuture())) {
            abort(403);
        }

        $settings = $this->viewModel->settings($invitation);

        if (! $settings['rsvp_enabled']) {
            abort(403);
        }

        if ($settings['rsvp_deadline'] !== '' && $settings['rsvp_deadline'] < now()->toDateString()) {
            abort(403);
        }

        if ($request->filled('website')) {
            return $this->rsvpSuccess($invitation, true);
        }

        $request->merge([
            'name' => $this->rsvpService->cleanName($request->input('name')),
            'phone' => $this->rsvpService->normalizePhone($request->input('phone')),
            'message' => $this->rsvpService->cleanMessage($request->input('message')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['nullable', 'string', 'digits_between:8,16'],
            'attendance' => ['required', Rule::enum(RsvpAttendance::class)],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:'.$settings['rsvp_max_pax']],
            'message' => ['nullable', 'string', 'max:500'],
            'show_in_wall' => ['nullable', 'boolean'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);

        $rsvp = $this->rsvpService->submit(
            $invitation,
            $this->sessionGuest($request, $invitation),
            [
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'attendance' => $validated['attendance'],
                'guest_count' => $validated['guest_count'] ?? 1,
                'message' => $validated['message'] ?? null,
                'show_in_wall' => $request->boolean('show_in_wall'),
            ],
            $request->ip(),
            $settings['rsvp_max_pax'],
        );

        return $this->rsvpSuccess($invitation, (bool) $rsvp->wasRecentlyCreated);
    }

    public function ics(Request $request, string $slug): Response
    {
        $invitation = Invitation::query()->with('contents')->where('slug', $slug)->first();

        if ($invitation === null || ! $this->isLive($invitation)) {
            return $this->calendarError();
        }

        $event = $request->query('event');
        $event = is_string($event) && in_array($event, ['akad', 'resepsi'], true) ? $event : null;
        $body = $this->calendar->make($invitation, $event);

        if ($body === null) {
            return $this->calendarError();
        }

        $filename = 'undangan-'.preg_replace('/[^a-z0-9-]+/', '', strtolower($invitation->slug));

        if ($event !== null) {
            $filename .= '-'.$event;
        }

        return response($body, 200)
            ->header('Content-Type', 'text/calendar; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'.ics"')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function preview(string $slug): Response
    {
        $invitation = Invitation::query()->with('contents')->where('slug', $slug)->firstOrFail();
        Gate::authorize('view', $invitation->tenant);

        return $this->render($invitation, true, wishes: $this->rsvpService->wishes($invitation)->all());
    }

    /** @param array<int, InvitationRsvp> $wishes */
    private function render(Invitation $invitation, bool $isPreview, string $guestName = '', bool $isPersonalized = false, array $wishes = []): Response
    {
        $page = $this->viewModel->make($invitation, $guestName);
        $theme = $this->themes->find($page['settings']['template'])
            ?? $this->themes->find((string) config('themes.default'));

        if ($theme === null) {
            abort(503);
        }

        $style = $this->themeStyle($theme['tokens'] ?? []);
        $rsvpDeadline = (string) ($page['settings']['rsvp_deadline'] ?? '');
        $rsvpOpen = (bool) ($page['settings']['rsvp_enabled'] ?? true)
            && ($rsvpDeadline === '' || $rsvpDeadline >= now()->toDateString());
        $share = [
            'title' => $page['title'],
            'description' => $page['couple_names'] !== ''
                ? 'Undangan pernikahan '.$page['couple_names'].'.'
                : 'Undangan digital Go Undangan.',
            'url' => $isPreview ? '' : route('invitation.show', ['slug' => $invitation->slug]),
            'image' => $page['settings']['og_image'] !== ''
                ? $page['settings']['og_image']
                : (string) ($page['gallery'][0]['src'] ?? ''),
        ];

        $response = response()->view('invitations.theme', [
            'invitation' => $page,
            'theme' => $theme,
            'themeAssetUrls' => $this->themeAssetUrls,
            'themeStyle' => $style,
            'canonicalUrl' => $isPreview ? null : route('invitation.show', ['slug' => $invitation->slug]),
            'isPreview' => $isPreview,
            'isPersonalized' => $isPersonalized,
            'share' => $share,
            'wishes' => $wishes,
            'rsvpOpen' => $rsvpOpen,
            'rsvpActionUrl' => route('invitation.rsvp', ['slug' => $invitation->slug]),
        ])->header('X-Robots-Tag', $isPreview || $isPersonalized ? 'noindex, nofollow' : 'index, follow')
            ->header('Referrer-Policy', 'no-referrer');

        if ($isPreview || $isPersonalized) {
            $response->header('Cache-Control', 'private, no-store, max-age=0');
        }

        return $response;
    }

    private function guestSessionKey(Invitation $invitation): string
    {
        return 'invitation_guest.'.$invitation->getKey();
    }

    private function sessionGuest(Request $request, Invitation $invitation): ?InvitationGuest
    {
        $guestId = $request->session()->get($this->guestSessionKey($invitation));

        if (! is_numeric($guestId)) {
            return null;
        }

        return $invitation->guests()->whereKey((int) $guestId)->first();
    }

    private function rsvpSuccess(Invitation $invitation, bool $created): RedirectResponse
    {
        return redirect()
            ->to(route('invitation.show', ['slug' => $invitation->slug]).'#rsvp')
            ->with('status', $created ? 'Terima kasih! RSVP Anda telah diterima.' : 'Terima kasih! Konfirmasi Anda telah diperbarui.');
    }

    private function isLive(Invitation $invitation): bool
    {
        return $invitation->status === InvitationStatus::Published
            && $invitation->published_at !== null
            && $invitation->published_at->lessThanOrEqualTo(now())
            && ($invitation->starts_at === null || $invitation->starts_at->lessThanOrEqualTo(now()))
            && ($invitation->expires_at === null || $invitation->expires_at->isFuture());
    }

    private function calendarError(): Response
    {
        return response('Jadwal acara belum tersedia.', 404)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    private function guestName(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $name = preg_replace('/[\p{C}\s]+/u', ' ', trim(strip_tags($value))) ?? '';

        return trim(mb_substr(trim($name), 0, 80));
    }

    private function privateError(Request $request, int $status): Response
    {
        if (! $this->hasPersonalQuery($request)) {
            abort($status);
        }

        $response = response('', $status);
        $this->privateHeaders($response);

        return $response;
    }

    private function hasPersonalQuery(Request $request): bool
    {
        $query = $request->query();

        return array_key_exists('g', $query) || array_key_exists('to', $query);
    }

    private function privateHeaders(Response|RedirectResponse $response): void
    {
        $response->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    private function themeStyle(mixed $tokens): string
    {
        if (! is_array($tokens)) {
            return '';
        }

        $styles = [];
        foreach ($tokens as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $styles[] = '--theme-'.str_replace('.', '-', $key).':'.$value;
            }
        }

        return implode(';', $styles);
    }
}
