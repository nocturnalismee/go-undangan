<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use App\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $routeTenant = $request->route('tenant');

        if ($routeTenant !== null && ! $routeTenant instanceof Tenant) {
            abort(404);
        }

        if ($routeTenant instanceof Tenant) {
            Gate::forUser($user)->authorize('view', $routeTenant);
            $this->tenantContext->set($routeTenant);
        } elseif ($user->role === UserRole::Client) {
            $tenant = $user->tenant;

            if ($tenant === null) {
                abort(403);
            }

            Gate::forUser($user)->authorize('view', $tenant);
            $this->tenantContext->set($tenant);
        }

        return $next($request);
    }
}
