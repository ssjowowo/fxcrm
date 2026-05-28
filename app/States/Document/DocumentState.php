<?php

namespace App\States\Document;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class DocumentState extends State
{
    abstract public function label(): string;

    abstract public function color(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Uploaded::class)
            ->allowTransition(Uploaded::class, UnderReview::class)
            ->allowTransition(UnderReview::class, Approved::class)
            ->allowTransition(UnderReview::class, Rejected::class)
            ->allowTransition(Uploaded::class, Superseded::class)
            ->allowTransition(UnderReview::class, Superseded::class)
            ->allowTransition(Approved::class, Superseded::class)
            ->allowTransition(Approved::class, Expired::class)
            ->allowTransition(Rejected::class, Superseded::class);
    }
}
