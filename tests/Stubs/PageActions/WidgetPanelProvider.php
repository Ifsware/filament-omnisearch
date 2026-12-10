<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs\PageActions;

use Filament\Panel;
use Filament\PanelProvider;

final class WidgetPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('widgets')
            ->path('widgets')
            ->default()
            ->resources([WidgetResource::class]);
    }
}
