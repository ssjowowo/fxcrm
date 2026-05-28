<?php

namespace Tests\Feature\RuleEngine;

use App\Domain\RuleEngine\Operators\BetweenOperator;
use App\Domain\RuleEngine\Operators\ContainsOperator;
use App\Domain\RuleEngine\Operators\EqualsOperator;
use App\Domain\RuleEngine\Operators\GreaterThanOperator;
use App\Domain\RuleEngine\Operators\InOperator;
use App\Domain\RuleEngine\Operators\IsNullOperator;
use App\Domain\RuleEngine\Operators\IsTrueOperator;
use App\Domain\RuleEngine\Operators\NotEqualsOperator;
use App\Domain\RuleEngine\Operators\OlderThanDaysOperator;
use App\Domain\RuleEngine\Operators\OperatorRegistry;
use App\Domain\RuleEngine\Operators\RegexMatchOperator;
use App\Domain\RuleEngine\Operators\WithinLastDaysOperator;
use Tests\TestCase;

class OperatorsTest extends TestCase
{
    public function test_equals_matches_scalars_and_loose_strings(): void
    {
        $op = new EqualsOperator;
        $this->assertTrue($op->apply('GB', 'GB'));
        $this->assertFalse($op->apply('GB', 'US'));
        $this->assertTrue($op->apply(42, '42'));
        $this->assertFalse($op->apply(null, 'GB'));
    }

    public function test_not_equals_inverts_equals(): void
    {
        $this->assertTrue((new NotEqualsOperator)->apply('GB', 'US'));
        $this->assertFalse((new NotEqualsOperator)->apply('GB', 'GB'));
    }

    public function test_in_matches_array_membership(): void
    {
        $this->assertTrue((new InOperator)->apply('GB', ['US', 'GB', 'FR']));
        $this->assertFalse((new InOperator)->apply('JP', ['US', 'GB']));
        $this->assertFalse((new InOperator)->apply('GB', []));
        $this->assertFalse((new InOperator)->apply('GB', null));
    }

    public function test_greater_than_handles_numbers_and_dates(): void
    {
        $op = new GreaterThanOperator;
        $this->assertTrue($op->apply(10, 5));
        $this->assertFalse($op->apply(5, 5));
        $this->assertTrue($op->apply(now()->addDay(), now()));
    }

    public function test_between_is_inclusive(): void
    {
        $op = new BetweenOperator;
        $this->assertTrue($op->apply(5, [1, 10]));
        $this->assertTrue($op->apply(1, [1, 10]));
        $this->assertTrue($op->apply(10, [1, 10]));
        $this->assertFalse($op->apply(11, [1, 10]));
        $this->assertFalse($op->apply(5, [1]));
    }

    public function test_contains_starts_ends_regex(): void
    {
        $this->assertTrue((new ContainsOperator)->apply('hello world', 'world'));
        $this->assertFalse((new ContainsOperator)->apply('hello', 'xyz'));
        $this->assertTrue((new RegexMatchOperator)->apply('test@example.test', '/^.+@.+$/'));
        $this->assertTrue((new RegexMatchOperator)->apply('GB', '^[A-Z]{2}$'));
    }

    public function test_is_null_and_is_true(): void
    {
        $this->assertTrue((new IsNullOperator)->apply(null, null));
        $this->assertFalse((new IsNullOperator)->apply('x', null));
        $this->assertTrue((new IsTrueOperator)->apply(true, null));
        $this->assertTrue((new IsTrueOperator)->apply(1, null));
        $this->assertFalse((new IsTrueOperator)->apply(0, null));
    }

    public function test_within_last_days_and_older_than_days(): void
    {
        $recent = now()->subDays(3);
        $stale = now()->subDays(40);

        $this->assertTrue((new WithinLastDaysOperator)->apply($recent, 7));
        $this->assertFalse((new WithinLastDaysOperator)->apply($stale, 7));
        $this->assertTrue((new OlderThanDaysOperator)->apply($stale, 30));
        $this->assertFalse((new OlderThanDaysOperator)->apply($recent, 30));
    }

    public function test_operator_registry_resolves_by_code(): void
    {
        $registry = app(OperatorRegistry::class);
        $this->assertTrue($registry->has('equals'));
        $this->assertInstanceOf(EqualsOperator::class, $registry->get('equals'));
        $this->assertGreaterThan(15, count($registry->codes()));
    }

    public function test_operator_registry_filters_by_value_type(): void
    {
        $registry = app(OperatorRegistry::class);
        $stringOps = $registry->compatibleWith('string');
        $this->assertContains('equals', $stringOps);
        $this->assertContains('contains', $stringOps);
        $this->assertNotContains('between', $stringOps);
    }
}
