<?php

namespace App\Domain\RuleEngine\Subjects;

use Illuminate\Database\Eloquent\Model;

interface RuleSubject
{
    public function getModel(): Model;

    public function attributeValue(string $code): mixed;

    public function subjectClass(): string;
}
