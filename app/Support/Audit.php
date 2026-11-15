<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

class Audit
{
    /**
     * Record an important action. `before`/`after` are stored for diffing.
     */
    public static function log(string $action, ?Model $subject = null, array $properties = [], ?string $reason = null): void
    {
        $request = request();

        $logger = activity('audit')->causedBy(auth()->user());
        if ($subject) {
            $logger->performedOn($subject);
        }

        $logger->withProperties(array_filter([
            ...$properties,
            'reason' => $reason,
            'ip' => $request?->ip(),
            'agent' => $request ? substr((string) $request->userAgent(), 0, 200) : null,
        ], fn ($v) => $v !== null))
            ->event($action)
            ->log($action);
    }
}
