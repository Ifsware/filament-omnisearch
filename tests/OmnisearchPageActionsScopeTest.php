<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests;

use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Ifsware\Omnisearch\Scopes\OmnisearchPageActionsScope;
use Ifsware\Omnisearch\Tests\Stubs\PageActions\ListWidgets;
use Ifsware\Omnisearch\Tests\Stubs\PageActions\Widget;
use Ifsware\Omnisearch\Tests\Stubs\PageActions\WidgetPanelProvider;
use Ifsware\Omnisearch\Tests\Stubs\PageActions\WidgetPolicy;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

final class OmnisearchPageActionsScopeTest extends TestbenchTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            WidgetPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    }

    protected function setUp(): void
    {
        parent::setUp();

        WidgetPolicy::$canViewAny = true;
        WidgetPolicy::$canCreate = true;
        Gate::policy(Widget::class, WidgetPolicy::class);
        Filament::setCurrentPanel(Filament::getPanel('widgets'));
    }

    public function test_page_actions_are_listed_when_the_user_is_allowed(): void
    {
        $items = (new OmnisearchPageActionsScope)->getItems('widget', []);
        $ids = array_column($items, 'id');

        $this->assertContains('page.index.widgets', $ids);
        $this->assertContains('page.create.widgets', $ids);
        $this->assertStringContainsString('<svg', $items[0]['iconHtml'] ?? '');
    }

    public function test_indexed_page_actions_do_not_register_shortcuts_on_other_pages(): void
    {
        $items = (new OmnisearchPageActionsScope)->getItems('manage widgets', []);

        $this->assertContains('Manage widgets', array_column($items, 'title'));
        $this->assertSame([], array_column($items, 'shortcut'));
    }

    public function test_page_actions_the_user_is_not_allowed_to_open_are_left_out(): void
    {
        WidgetPolicy::$canViewAny = false;
        WidgetPolicy::$canCreate = false;

        $ids = array_column((new OmnisearchPageActionsScope)->getItems('widget', []), 'id');

        $this->assertNotContains('page.index.widgets', $ids);
        $this->assertNotContains('page.create.widgets', $ids);
    }

    public function test_page_chips_leave_out_the_create_action_when_the_user_may_not_create(): void
    {
        Schema::create('widgets', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });
        WidgetPolicy::$canCreate = false;

        Livewire::test(ListWidgets::class)->assertDispatched(
            'omnisearch-page-actions',
            fn (string $event, array $params): bool => array_column($params['actions'], 'id') === ['page.index', 'manage']
                && array_column($params['actions'], 'shortcut') === ['mod+shift+w'],
        );
    }
}
