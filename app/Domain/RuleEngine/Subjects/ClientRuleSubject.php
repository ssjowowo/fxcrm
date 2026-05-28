<?php

namespace App\Domain\RuleEngine\Subjects;

use App\Domain\RuleEngine\AttributeResolver;
use App\Models\Client;
use Illuminate\Database\Eloquent\Model;

class ClientRuleSubject implements RuleSubject
{
    public function __construct(
        public readonly Client $client,
    ) {
    }

    public function getModel(): Model
    {
        return $this->client;
    }

    public function attributeValue(string $code): mixed
    {
        return app(AttributeResolver::class)->resolve($code, $this);
    }

    public function subjectClass(): string
    {
        return Client::class;
    }
}
