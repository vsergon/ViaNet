<?php

namespace App\Models\Traits;

use App\Models\AuditLog;

trait RecordsAuditLog
{
    protected static function bootRecordsAuditLog(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($model) use ($event): void {
                if (! auth()->check()) {
                    return;
                }

                AuditLog::withoutGlobalScopes()->create([
                    'organization_id' => $model->organization_id ?? auth()->user()->organization_id,
                    'user_id' => auth()->id(),
                    'action' => $event,
                    'entity_type' => class_basename($model),
                    'entity_id' => $model->getKey(),
                    'ip_address' => request()?->ip(),
                ]);
            });
        }
    }
}
