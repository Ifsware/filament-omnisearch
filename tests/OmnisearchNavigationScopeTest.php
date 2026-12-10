<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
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

    public function test_items_with_the_same_label_are_told_apart_by_their_navigation_group(): void
    {
        $panel = Panel::make()
            ->id('testing')
            ->default()
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $builder->groups([
                NavigationGroup::make('Team Alpha')->items([
                    NavigationItem::make('Issues')->url('/alpha/issues'),
                ]),
                NavigationGroup::make('Team Beta')->items([
                    NavigationItem::make('Issues')->url('/beta/issues'),
                ]),
            ]));
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);

        $items = (new OmnisearchNavigationScope)->getItems('issues', []);

        $this->assertSame(['nav.team-alpha-issues', 'nav.team-beta-issues'], array_column($items, 'id'));
        $this->assertSame(['Team Alpha', 'Team Beta'], array_column($items, 'subtitle'));
    }
}
