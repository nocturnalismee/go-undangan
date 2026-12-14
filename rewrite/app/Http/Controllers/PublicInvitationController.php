<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationSlugRedirect;
use App\Support\InvitationGuestLinks;
use App\Support\InvitationViewModel;
use App\Support\ThemeAssetUrls;
use App\Support\ThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PublicInvitationController extends Controller
{
    public function __construct(
        private readonly InvitationViewModel $viewModel,
        private readonly ThemeRegistry $themes,
        private readonly ThemeAssetUrls $themeAssetUrls,
        private readonly InvitationGuestLinks $guestLinks,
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
        if ($guest !== null && ! $request->boolean('ud_frame')) {
            $this->guestLinks->recordOpen($guest);
        }

        $guestName = $guest !== null ? $guest->name : $this->guestName($request->query('to'));
        $isPersonalized = $guest !== null || $this->hasPersonalQuery($request);

        return $this->render($invitation, false, $guestName, $isPersonalized);
    }

    public function preview(string $slug): Response
    {
        $invitation = Invitation::query()->with('contents')->where('slug', $slug)->firstOrFail();
        Gate::authorize('view', $invitation->tenant);

        return $this->render($invitation, true);
    }

    private function render(Invitation $invitation, bool $isPreview, string $guestName = '', bool $isPersonalized = false): Response
    {
        $page = $this->viewModel->make($invitation, $guestName);
        $theme = $this->themes->find($page['settings']['template'])
            ?? $this->themes->find((string) config('themes.default'));

        if ($theme === null) {
            abort(503);
        }

        $style = $this->themeStyle($theme['tokens'] ?? []);

        $response = response()->view('invitations.theme', [
            'invitation' => $page,
            'theme' => $theme,
            'themeAssetUrls' => $this->themeAssetUrls,
            'themeStyle' => $style,
            'canonicalUrl' => $isPreview ? null : route('invitation.show', ['slug' => $invitation->slug]),
            'isPreview' => $isPreview,
            'isPersonalized' => $isPersonalized,
        ])->header('X-Robots-Tag', $isPreview || $isPersonalized ? 'noindex, nofollow' : 'index, follow')
            ->header('Referrer-Policy', 'no-referrer');

        if ($isPreview || $isPersonalized) {
            $response->header('Cache-Control', 'private, no-store, max-age=0');
        }

        return $response;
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
