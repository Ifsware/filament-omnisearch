<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests;

use Filament\Facades\Filament;
use Filament\Panel;
use Ifsware\Omnisearch\Contracts\OmnisearchScope;
use Ifsware\Omnisearch\Livewire\Omnisearch;
use Ifsware\Omnisearch\OmnisearchAction;
use Ifsware\Omnisearch\OmnisearchManager;
use Ifsware\Omnisearch\Scopes\OmnisearchActionScope;
use Ifsware\Omnisearch\Scopes\OmnisearchResourceScope;
use Ifsware\Omnisearch\Tests\Stubs\PreviewScopeStub;
use Ifsware\Omnisearch\Tests\Stubs\RecordingGlobalSearchProviderStub;
use Ifsware\Omnisearch\Tests\Stubs\TestScopeStub;
use Illuminate\Auth\GenericUser;

final class OmnisearchScopeTest extends TestbenchTestCase
{
    public function test_scope_returns_items(): void
    {
        $scope = new class implements OmnisearchScope
        {
            public function isActive(): bool
            {
                return true;
            }

            public function getItems(string $query, array $context): array
            {
                return [
                    [
                        'id' => 'test.item',
                        'type' => 'url',
                        'group' => 'Test',
                        'title' => 'Test Item',
                        'subtitle' => 'Test subtitle',
                        'icon' => 'heroicon-o-bolt',
                        'keywords' => ['test'],
                        'url' => '/test',
                    ],
                ];
            }
        };

        $items = $scope->getItems('', []);

        $this->assertCount(1, $items);
        $this->assertSame('Test Item', $items[0]['title']);
    }

    public function test_component_uses_scopes(): void
    {
        $component = new Omnisearch;
        $component->registerScope(TestScopeStub::class);

        $items = $component->getScopedItems('', []);

        $this->assertNotEmpty($items);
        $this->assertSame('Stub Item', $items[0]['title']);
    }

    public function test_empty_search_returns_actions_only(): void
    {
        app(OmnisearchManager::class)->registerAction(
            OmnisearchAction::make('test-action')
                ->title('Test Action')
                ->subtitle('Run test action')
                ->icon('heroicon-o-bolt')
                ->keywords(['test'])
        );

        config(['omnisearch.scopes' => [
            OmnisearchActionScope::class,
        ]]);

        $component = new Omnisearch;
        $html = $component->render()->render();

        $this->assertStringContainsString('Test Action', $html);
        $this->assertStringContainsString('No recent searches', $html);
        $this->assertStringContainsString('role="listbox"', $html);
        $this->assertStringContainsString('id="omnisearch-item-top-0"', $html);
    }

    public function test_hidden_actions_are_left_out_of_the_action_scope(): void
    {
        app(OmnisearchManager::class)->registerActions([
            OmnisearchAction::make('visible-action')->title('Visible Action'),
            OmnisearchAction::make('hidden-action')->title('Hidden Action')->visible(fn (): bool => false),
        ]);

        $items = (new OmnisearchActionScope)->getItems('', []);

        $this->assertSame(['visible-action'], array_column($items, 'id'));
    }

    public function test_hidden_actions_do_not_execute(): void
    {
        $executed = false;

        app(OmnisearchManager::class)->registerAction(
            OmnisearchAction::make('hidden-action')
                ->visible(false)
                ->action(function () use (&$executed): void {
                    $executed = true;
                })
        );

        (new Omnisearch)->executeAction('hidden-action');

        $this->assertFalse($executed);
    }

    public function test_resource_scope_skips_queries_shorter_than_the_minimum_length(): void
    {
        RecordingGlobalSearchProviderStub::$queries = [];
        $panel = Panel::make()->id('testing')->default()->globalSearch(RecordingGlobalSearchProviderStub::class);
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);
        config(['omnisearch.resource_min_query_length' => 3]);

        (new OmnisearchResourceScope)->getItems('ab', []);
        (new OmnisearchResourceScope)->getItems('abc', []);

        $this->assertSame(['abc'], RecordingGlobalSearchProviderStub::$queries);
    }

    public function test_recent_searches_are_stored_per_panel_and_user(): void
    {
        $panel = Panel::make()->id('admin')->default();
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);
        $this->actingAs(new GenericUser(['id' => 42]));

        $html = (new Omnisearch)->render()->render();

        $this->assertStringContainsString('omnisearch-recent.admin.42', $html);
    }

    public function test_render_includes_preview_in_data_command(): void
    {
        config(['omnisearch.scopes' => [
            PreviewScopeStub::class,
        ]]);

        $component = new Omnisearch;
        $html = $component->render()->render();

        $this->assertStringContainsString('Preview Item', $html);
        $this->assertStringContainsString('"preview"', $html);
        $this->assertStringContainsString('Preview Title', $html);
    }
}
