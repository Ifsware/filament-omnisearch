<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs\PageActions;

use Filament\Resources\Pages\ListRecords;
use Ifsware\Omnisearch\Concerns\HasOmnisearchPageActions;

final class ListWidgets extends ListRecords
{
    use HasOmnisearchPageActions;

    protected static string $resource = WidgetResource::class;
}
