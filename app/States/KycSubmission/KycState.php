<?php

namespace App\States\KycSubmission;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class KycState extends State
{
    abstract public function label(): string;

    abstract public function color(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Pending::class)
            ->allowTransition(Pending::class, Processing::class)
            ->allowTransition(Processing::class, Approved::class)
            ->allowTransition(Processing::class, Rejected::class)
            ->allowTransition(Pending::class, Approved::class)
            ->allowTransition(Pending::class, Rejected::class)
            ->allowTransition(Rejected::class, Processing::class);
    }
}
