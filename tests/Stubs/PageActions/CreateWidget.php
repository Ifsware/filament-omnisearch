<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs\PageActions;

use Filament\Resources\Pages\CreateRecord;

final class CreateWidget extends CreateRecord
{
    protected static string $resource = WidgetResource::class;
}
