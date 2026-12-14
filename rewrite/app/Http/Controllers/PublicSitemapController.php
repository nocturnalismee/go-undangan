<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use Illuminate\Http\Response;

class PublicSitemapController extends Controller
{
    public function index(): Response
    {
        $invitations = Invitation::query()
            ->where('status', InvitationStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('updated_at')
            ->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', ['invitations' => $invitations])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
