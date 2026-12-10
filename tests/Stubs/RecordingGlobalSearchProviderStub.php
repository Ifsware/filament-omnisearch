<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs;

use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;

final class RecordingGlobalSearchProviderStub implements GlobalSearchProvider
{
    /** @var array<int, string> */
    public static array $queries = [];

    public function getResults(string $query): GlobalSearchResults
    {
        self::$queries[] = $query;

        return GlobalSearchResults::make();
    }
}
