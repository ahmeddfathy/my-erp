<?php

namespace App\Modules\Foundation\StoresIntegrations\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class StoreScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        // Skip scope if no authenticated user
        if (!$user) {
            return;
        }

        // Skip scope if user is admin (has full access)
        if ($user->hasRole('admin')) {
            return;
        }

        // Apply store filtering if user has assigned store
        if ($user->assigned_store_id) {
            $builder->where($model->getTable() . '.store_id', $user->assigned_store_id);
        }
    }
}
