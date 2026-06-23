<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! auth()->check()) {
            return;
        }

        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return;
        }

        if (! $user->organization_id) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where(
            $model->getTable().'.organization_id',
            $user->organization_id,
        );
    }
}
