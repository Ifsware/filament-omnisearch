<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests;

use Ifsware\Omnisearch\OmnisearchFuzzyMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OmnisearchFuzzyMatcherTest extends TestCase
{
    /** @return array<string, array{string, string, int}> */
    public static function scores(): array
    {
        return [
            'exact match' => ['users', 'Users', 100],
            'starts with the query' => ['use', 'Users list', 90],
            'contains the query' => ['list', 'Users list', 80],
            'every word is a word prefix' => ['us li', 'Users list', 70],
            'every word is contained' => ['ser ist', 'Users list', 60],
            'query is a subsequence' => ['usrl', 'Users list', 50],
            'every word is a subsequence' => ['ul sr', 'Users list', 40],
            'no match' => ['xyz', 'Users list', 0],
            'empty query' => ['  ', 'Users list', 0],
            'multibyte text' => ['café', 'Café menu', 90],
        ];
    }

    #[DataProvider('scores')]
    public function test_score(string $query, string $text, int $expected): void
    {
        $this->assertSame($expected, OmnisearchFuzzyMatcher::score($query, $text));
    }

    public function test_matches_only_when_the_score_is_positive(): void
    {
        $this->assertTrue(OmnisearchFuzzyMatcher::matches('usr', 'Users'));
        $this->assertFalse(OmnisearchFuzzyMatcher::matches('xyz', 'Users'));
    }
}
