<?php

namespace App\Filament\Forms\Components;

use App\Models\Client;
use Filament\Forms\Components\Field;

class RuleBuilder extends Field
{
    protected string $view = 'filament.forms.components.rule-builder';

    protected string $subjectClass = Client::class;

    public function forSubject(string $class): static
    {
        $this->subjectClass = $class;

        return $this;
    }

    public function getSubjectClass(): string
    {
        return $this->subjectClass;
    }
}
