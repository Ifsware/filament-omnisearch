<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs\PageActions;

use Filament\Resources\Pages\ListRecords;
use Ifsware\Omnisearch\Concerns\HasOmnisearchPageActions;

final class ListWidgets extends ListRecords
{
    use HasOmnisearchPageActions;

    protected static string $resource = WidgetResource::class;

    /** @return array<int, array<string, mixed>> */
    protected function getOmnisearchActions(): array
    {
        return [[
            'id' => 'manage',
            'type' => 'url',
            'title' => 'Manage widgets',
            'subtitle' => '',
            'icon' => 'heroicon-o-cog',
            'keywords' => [],
            'url' => '/widgets/manage',
            'shortcut' => 'mod+shift+w',
        ]];
    }
}
