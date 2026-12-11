<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\User;
use App\Support\AuditTrail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Mockery;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_records_persist_only_allowlisted_metadata_and_log_safe_context(): void
    {
        $user = User::factory()->create();
        $tenant = $user->tenant;
        $safeLogContext = null;

        Log::shouldReceive('info')
            ->once()
            ->with('audit.event', Mockery::on(function (array $context) use (&$safeLogContext): bool {
                $safeLogContext = $context;

                return true;
            }));

        $event = app(AuditTrail::class)->record(
            action: 'user.profile_updated',
            subject: $user,
            metadata: [
                'role' => 'client',
                'status' => 'updated',
                'email' => 'private@example.test',
                'password' => 'never-log-this',
            ],
            actorId: $user->getKey(),
            tenantId: $tenant->getKey(),
        );

        $this->assertInstanceOf(AuditEvent::class, $event);
        $this->assertSame(['status' => 'updated', 'role' => 'client'], $event->refresh()->metadata);
        $this->assertSame($user->getKey(), $event->actor_id);
        $this->assertSame($tenant->getKey(), $event->tenant_id);
        $this->assertSame(['status' => 'updated', 'role' => 'client'], $safeLogContext['metadata']);
    }

    public function test_audit_actions_must_use_stable_lowercase_identifiers(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AuditTrail::class)->record(action: 'Password Changed');
    }
}
