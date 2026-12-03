<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Ifsware\Omnisearch\Scopes\OmnisearchNavigationScope;
use Illuminate\Support\HtmlString;

final class OmnisearchNavigationScopeTest extends TestbenchTestCase
{
    public function test_htmlable_labels_are_converted_to_plain_text(): void
    {
        $panel = Panel::make()
            ->id('testing')
            ->default()
            ->navigationItems([
                NavigationItem::make(new HtmlString('<strong>Sales Reports</strong>'))->url('/reports'),
            ]);
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);

        $items = (new OmnisearchNavigationScope)->getItems('sales', []);

        $this->assertCount(1, $items);
        $this->assertSame('nav.sales-reports', $items[0]['id']);
        $this->assertSame('Sales Reports', $items[0]['title']);
    }
}
