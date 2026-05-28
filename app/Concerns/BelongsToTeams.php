<?php

namespace App\Concerns;

use App\Models\Team;
use App\Scopes\TeamAccessScope;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait BelongsToTeams
{
    public static function bootBelongsToTeams(): void
    {
        static::addGlobalScope(new TeamAccessScope);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class)->withTimestamps();
    }
}
