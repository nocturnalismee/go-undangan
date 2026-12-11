<?php

namespace App\Support;

use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AuditTrail
{
    /** @var list<string> */
    private const SAFE_METADATA_KEYS = [
        'reason_code',
        'status',
        'role',
        'entity_id',
        'count',
        'provider',
        'currency',
        'amount',
        'source',
    ];

    /**
     * @param  array<string, scalar|null>  $metadata
     */
    public function record(
        string $action,
        ?Model $subject = null,
        array $metadata = [],
        ?int $actorId = null,
        ?int $tenantId = null,
    ): AuditEvent {
        if (! preg_match('/^[a-z][a-z0-9_.-]{1,99}$/', $action)) {
            throw new InvalidArgumentException('Audit actions must use a stable, lowercase identifier.');
        }

        $safeMetadata = $this->sanitizeMetadata($metadata);
        $actorId ??= Auth::id();
        $tenantId ??= app(TenantContext::class)->current()?->getKey();
        $requestId = app()->bound('request')
            ? request()->attributes->get('request_id')
            : null;

        $event = AuditEvent::create([
            'actor_id' => $actorId,
            'tenant_id' => $tenantId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'request_id' => is_string($requestId) ? Str::limit($requestId, 64, '') : null,
            'metadata' => $safeMetadata === [] ? null : $safeMetadata,
        ]);

        DB::afterCommit(static function () use ($event, $action, $actorId, $tenantId, $safeMetadata): void {
            Log::info('audit.event', [
                'audit_event_id' => $event->getKey(),
                'action' => $action,
                'actor_id' => $actorId,
                'tenant_id' => $tenantId,
                'subject_type' => $event->subject_type,
                'subject_id' => $event->subject_id,
                'metadata' => $safeMetadata,
            ]);
        });

        return $event;
    }

    /** @param array<string, scalar|null> $metadata
     * @return array<string, bool|int|float|string|null>
     */
    private function sanitizeMetadata(array $metadata): array
    {
        $safe = [];

        foreach (self::SAFE_METADATA_KEYS as $key) {
            $value = $metadata[$key] ?? null;

            if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
                if ($value !== null) {
                    $safe[$key] = $value;
                }

                continue;
            }

            if (is_string($value)) {
                $safe[$key] = Str::limit(strip_tags($value), 120, '');
            }
        }

        return $safe;
    }
}
