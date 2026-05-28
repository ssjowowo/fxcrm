<?php

namespace App\Domain\RuleEngine\Subjects;

use App\Domain\RuleEngine\AttributeResolver;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Model;

class LeadRuleSubject implements RuleSubject
{
    public function __construct(
        public readonly Lead $lead,
    ) {
    }

    public function getModel(): Model
    {
        return $this->lead;
    }

    public function attributeValue(string $code): mixed
    {
        return app(AttributeResolver::class)->resolve($code, $this);
    }

    public function subjectClass(): string
    {
        return Lead::class;
    }
}
