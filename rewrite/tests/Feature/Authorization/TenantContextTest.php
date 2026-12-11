<?php

namespace Tests\Feature\Authorization;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/tenants/{tenant}', function (Tenant $tenant, TenantContext $context) {
            return response()->json(['tenant_id' => $context->require()->getKey()]);
        })->middleware(['web', 'auth', 'tenant.context']);

        Route::get('/_test/client-only', fn () => response()->noContent())
            ->middleware(['web', 'auth', 'role:client']);
    }

    public function test_client_can_access_its_own_tenant_and_context_is_resolved(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->getKey()]);

        $response = $this->actingAs($user)->get('/_test/tenants/'.$tenant->getKey());

        $response->assertOk()->assertJson(['tenant_id' => $tenant->getKey()]);
    }

    public function test_client_is_denied_direct_access_to_another_tenant(): void
    {
        $user = User::factory()->create();
        $otherTenant = Tenant::factory()->create();

        $this->actingAs($user)->get('/_test/tenants/'.$otherTenant->getKey())->assertForbidden();
    }

    public function test_superadmin_can_access_a_tenant_without_client_membership(): void
    {
        $tenant = Tenant::factory()->create();
        $superadmin = User::factory()->role(UserRole::Superadmin)->create();

        $response = $this->actingAs($superadmin)->get('/_test/tenants/'.$tenant->getKey());

        $response->assertOk()->assertJson(['tenant_id' => $tenant->getKey()]);
    }

    public function test_role_middleware_denies_users_outside_the_allowed_role(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)->get('/_test/client-only')->assertForbidden();
    }
}
