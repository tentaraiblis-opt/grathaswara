<?php

namespace App\Modules\System\Services;

use App\Models\User;
use App\Modules\System\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * Record an important change. Metadata must never contain secrets or
     * chapter body text.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function log(string $action, ?Model $target = null, array $metadata = [], ?User $actor = null): void
    {
        $actor ??= Auth::user();

        AuditLog::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
            'metadata' => self::scrub($metadata),
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private static function scrub(array $metadata): array
    {
        $blocked = ['password', 'password_confirmation', 'token', 'content_html', 'secret'];

        return collect($metadata)
            ->reject(fn ($value, $key) => in_array($key, $blocked, true))
            ->map(fn ($value) => is_scalar($value) || $value === null ? $value : null)
            ->all();
    }
}
