<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch;

use Illuminate\Support\HtmlString;

final class OmnisearchFuzzyMatcher
{
    /**
     * Score how well $query matches $text. Returns 0 (no match) to 100 (exact).
     */
    public static function score(string $query, string $text): int
    {
        $query = mb_strtolower(mb_trim($query));
        $text = mb_strtolower($text);

        if ($query === '') {
            return 0;
        }

        // Exact match
        if ($text === $query) {
            return 100;
        }

        // Starts with query
        if (str_starts_with($text, $query)) {
            return 90;
        }

        $length = mb_strlen($query);

        // Contains exact query; a single character only counts at the start of a word below
        if ($length >= 2 && str_contains($text, $query)) {
            return 80;
        }

        // Every query word is a prefix of some word in text
        $queryWords = preg_split('/\s+/u', $query, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $textWords = preg_split('/[\s\-_]+/u', $text, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        if ($queryWords !== [] && self::allWordsHavePrefix($queryWords, $textWords)) {
            return 70;
        }

        // Every query word is contained anywhere in text
        if ($length >= 2 && $queryWords !== [] && self::allWordsContained($queryWords, $text)) {
            return 60;
        }

        // Scattered letters match far too much for short queries
        if ($length < 3) {
            return 0;
        }

        // Full query is a subsequence of text
        if (self::isSubsequence($query, $text)) {
            return 50;
        }

        // Each query word is a subsequence of text
        if ($queryWords !== [] && self::allWordsSubsequence($queryWords, $text)) {
            return 40;
        }

        return 0;
    }

    public static function matches(string $query, string $text): bool
    {
        return self::score($query, $text) > 0;
    }

    /**
     * Escape $text and wrap the parts that match $query in <mark>.
     */
    public static function highlight(string $query, string $text): HtmlString
    {
        $query = mb_strtolower(mb_trim($query));
        $lowerText = mb_strtolower($text);

        if ($query === '' || mb_strlen($lowerText) !== mb_strlen($text)) {
            return new HtmlString(e($text));
        }

        $ranges = [];
        $whole = self::findMatch($query, $lowerText);

        if ($whole !== null) {
            $ranges[] = [$whole, $whole + mb_strlen($query)];
        } else {
            foreach (preg_split('/\s+/u', $query, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                $position = self::findMatch($word, $lowerText);

                if ($position !== null) {
                    $ranges[] = [$position, $position + mb_strlen($word)];
                }
            }
        }

        if ($ranges === []) {
            return new HtmlString(e($text));
        }

        usort($ranges, fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $html = '';
        $cursor = 0;

        foreach ($ranges as [$start, $end]) {
            if ($start < $cursor) {
                continue;
            }

            $html .= e(mb_substr($text, $cursor, $start - $cursor));
            $html .= '<mark>'.e(mb_substr($text, $start, $end - $start)).'</mark>';
            $cursor = $end;
        }

        return new HtmlString($html.e(mb_substr($text, $cursor)));
    }

    /**
     * Position of $needle in $haystack, preferring the start of a word. A single character only matches there.
     */
    private static function findMatch(string $needle, string $haystack): ?int
    {
        $offset = 0;
        $first = null;

        while (($position = mb_strpos($haystack, $needle, $offset)) !== false) {
            if ($position === 0 || preg_match('/[\s\-_]/u', mb_substr($haystack, $position - 1, 1)) === 1) {
                return $position;
            }

            $first ??= $position;
            $offset = $position + 1;
        }

        return mb_strlen($needle) >= 2 ? $first : null;
    }

    /**
     * @param  array<int, string>  $queryWords
     * @param  array<int, string>  $textWords
     */
    private static function allWordsHavePrefix(array $queryWords, array $textWords): bool
    {
        foreach ($queryWords as $qw) {
            $found = false;

            foreach ($textWords as $tw) {
                if (str_starts_with($tw, $qw)) {
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, string> $queryWords */
    private static function allWordsContained(array $queryWords, string $text): bool
    {
        foreach ($queryWords as $qw) {
            if (! str_contains($text, $qw)) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, string> $queryWords */
    private static function allWordsSubsequence(array $queryWords, string $text): bool
    {
        foreach ($queryWords as $qw) {
            if (! self::isSubsequence($qw, $text)) {
                return false;
            }
        }

        return true;
    }

    private static function isSubsequence(string $needle, string $haystack): bool
    {
        $ni = 0;
        $nlen = mb_strlen($needle);
        $hlen = mb_strlen($haystack);

        for ($hi = 0; $hi < $hlen && $ni < $nlen; $hi++) {
            if (mb_substr($haystack, $hi, 1) === mb_substr($needle, $ni, 1)) {
                $ni++;
            }
        }

        return $ni === $nlen;
    }
}
