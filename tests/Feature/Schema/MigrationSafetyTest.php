<?php

namespace Tests\Feature\Schema;

use Tests\TestCase;

class MigrationSafetyTest extends TestCase
{
    public const RISKY_OPERATIONS_PATTERN = '/->\s*(dropColumn|renameColumn|change\s*\()/i';

    public const ANNOTATION_PATTERN = '/@migration-safety:\s*(gh-ost|confirmed-during-maintenance-window)/i';

    public function test_all_real_migrations_pass_safety_lint(): void
    {
        $migrations = glob(database_path('migrations/*.php'));

        $violations = [];
        foreach ($migrations as $path) {
            $contents = (string) file_get_contents($path);

            $upBody = $this->extractUpBody($contents);

            if (! preg_match(self::RISKY_OPERATIONS_PATTERN, $upBody)) {
                continue;
            }

            if (! preg_match(self::ANNOTATION_PATTERN, $contents)) {
                $violations[] = basename($path);
            }
        }

        $this->assertSame(
            [],
            $violations,
            'These migrations contain risky operations in up() without @migration-safety: '.implode(', ', $violations),
        );
    }

    public function test_linter_catches_intentionally_bad_fixture(): void
    {
        $fixturePath = base_path('tests/Fixtures/migrations/2099_01_01_000000_bad_drop_column.php');

        $this->assertFileExists($fixturePath);

        $contents = (string) file_get_contents($fixturePath);
        $upBody = $this->extractUpBody($contents);

        $this->assertMatchesRegularExpression(
            self::RISKY_OPERATIONS_PATTERN,
            $upBody,
            'Fixture should contain a risky operation in up()',
        );

        $this->assertDoesNotMatchRegularExpression(
            self::ANNOTATION_PATTERN,
            $contents,
            'Fixture must NOT carry an @migration-safety annotation — that is the point of the test.',
        );
    }

    private function extractUpBody(string $contents): string
    {
        if (! preg_match('/public function up\(\).*?\{(.*?)public function (down|getConnection)\(/s', $contents, $matches)) {
            return $contents;
        }

        return $matches[1];
    }
}
