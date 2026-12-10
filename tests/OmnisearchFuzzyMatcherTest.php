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
            'single character at the start of a word' => ['l', 'Users list', 70],
            'single character inside a word' => ['s', 'Users list', 0],
            'two characters inside a word' => ['se', 'Users list', 80],
            'two scattered characters' => ['ul', 'Users list', 0],
        ];
    }

    /** @return array<string, array{string, string, string}> */
    public static function highlights(): array
    {
        return [
            'whole query' => ['list', 'Users list', 'Users <mark>list</mark>'],
            'start of a word first' => ['is', 'This issue', 'This <mark>is</mark>sue'],
            'every word' => ['us li', 'Users list', '<mark>Us</mark>ers <mark>li</mark>st'],
            'single character only at a word start' => ['s', 'Users sync', 'Users <mark>s</mark>ync'],
            'no match' => ['xyz', 'Users', 'Users'],
            'escapes html' => ['b', '<i> & bold', '&lt;i&gt; &amp; <mark>b</mark>old'],
        ];
    }

    #[DataProvider('highlights')]
    public function test_highlight(string $query, string $text, string $expected): void
    {
        $this->assertSame($expected, OmnisearchFuzzyMatcher::highlight($query, $text)->toHtml());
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
