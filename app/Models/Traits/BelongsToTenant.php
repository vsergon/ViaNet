<?php

namespace App\Models\Traits;

use App\Models\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::saving(function ($model): void {
            if (! auth()->check()) {
                return;
            }

            $user = auth()->user();

            if ($user->isSuperAdmin()) {
                return;
            }

            if (! $user->organization_id) {
                throw new AuthorizationException('Tenant user is not assigned to an organization.');
            }

            if (! $model->exists) {
                $model->organization_id = $user->organization_id;

                return;
            }

            if ($model->organization_id !== $user->organization_id) {
                throw new AuthorizationException('Tenant record does not belong to your organization.');
            }

            if ($model->isDirty('organization_id')) {
                throw new AuthorizationException('Tenant records cannot be moved between organizations.');
            }
        });

        static::addGlobalScope(new TenantScope);
    }
}
