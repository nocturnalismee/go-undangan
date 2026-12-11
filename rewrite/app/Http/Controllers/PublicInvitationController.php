<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationSlugRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

class PublicInvitationController extends Controller
{
    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        $invitation = Invitation::query()->where('slug', $slug)->first();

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

        if ($invitation->expires_at?->isPast()) {
            abort(410);
        }

        if ($invitation->status !== InvitationStatus::Published
            || ($invitation->starts_at !== null && $invitation->starts_at->isFuture())) {
            abort(403);
        }

        return response()->view('invitations.show', [
            'invitation' => $invitation,
            'canonicalUrl' => route('invitation.show', ['slug' => $invitation->slug]),
        ])->header('X-Robots-Tag', 'index, follow');
    }
}
