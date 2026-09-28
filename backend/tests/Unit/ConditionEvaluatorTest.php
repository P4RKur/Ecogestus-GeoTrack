<?php

namespace Tests\Unit;

use App\Services\Forms\ConditionEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Os mesmos casos correm no mobile (Dart) — ver docs/fixtures/conditions.json. */
class ConditionEvaluatorTest extends TestCase
{
    public static function cases(): array
    {
        $cases = json_decode(file_get_contents(__DIR__.'/../../../docs/fixtures/conditions.json'), true);

        return collect($cases)->mapWithKeys(fn ($c) => [$c['name'] => [$c['condition'], $c['data'], $c['expected']]])->all();
    }

    #[DataProvider('cases')]
    public function test_fixture(?array $condition, array $data, bool $expected): void
    {
        $this->assertSame($expected, (new ConditionEvaluator)->passes($condition, $data));
    }
}
