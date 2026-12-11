<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationSlugRedirect;
use App\Support\InvitationViewModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PublicInvitationController extends Controller
{
    public function __construct(private readonly InvitationViewModel $viewModel) {}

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

                return redirect()->to($destination.($query === null ? '' : '?'.$query), 301);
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

        return $this->render($invitation, false);
    }

    public function preview(string $slug): Response
    {
        $invitation = Invitation::query()->with('contents')->where('slug', $slug)->firstOrFail();
        Gate::authorize('view', $invitation->tenant);

        return $this->render($invitation, true);
    }

    private function render(Invitation $invitation, bool $isPreview): Response
    {
        return response()->view('invitations.show', [
            'invitation' => $this->viewModel->make($invitation),
            'canonicalUrl' => $isPreview ? null : route('invitation.show', ['slug' => $invitation->slug]),
            'isPreview' => $isPreview,
        ])->header('X-Robots-Tag', $isPreview ? 'noindex, nofollow' : 'index, follow');
    }
}
