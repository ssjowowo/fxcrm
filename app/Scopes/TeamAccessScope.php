<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TeamAccessScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'brand_admin'])) {
            return;
        }

        if (! method_exists($model, 'teams')) {
            return;
        }

        $teamIds = method_exists($user, 'teams') ? $user->teams()->pluck('teams.id')->all() : [];

        $builder->whereHas('teams', function (Builder $query) use ($teamIds): void {
            $query->whereIn('teams.id', $teamIds);
        });
    }
}
