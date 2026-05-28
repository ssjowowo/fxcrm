<?php

namespace App\States\FormSubmission;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class SubmissionState extends State
{
    abstract public function label(): string;

    abstract public function color(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Draft::class)
            ->allowTransition(Draft::class, Submitted::class)
            ->allowTransition(Submitted::class, UnderReview::class)
            ->allowTransition(UnderReview::class, Approved::class)
            ->allowTransition(UnderReview::class, Rejected::class)
            ->allowTransition(UnderReview::class, NeedsRevision::class)
            ->allowTransition(NeedsRevision::class, Submitted::class);
    }
}
