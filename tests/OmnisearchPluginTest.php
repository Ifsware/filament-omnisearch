<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests;

use Filament\Auth\MultiFactor\Pages\SetUpRequiredMultiFactorAuthentication;
use Filament\Auth\Pages\EmailVerification\EmailVerificationPrompt;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Ifsware\Omnisearch\OmnisearchPlugin;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

final class OmnisearchPluginTest extends TestbenchTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $panel = Panel::make()->id('admin')->default();
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);
    }

    public function test_it_renders_on_panel_pages_for_authenticated_users(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        $this->setCurrentRoute(Dashboard::class);

        $this->assertTrue(OmnisearchPlugin::shouldRender());
    }

    public function test_it_does_not_render_for_guests(): void
    {
        $this->setCurrentRoute(Login::class);
        $this->assertFalse(OmnisearchPlugin::shouldRender());

        $this->setCurrentRoute(Dashboard::class);
        $this->assertFalse(OmnisearchPlugin::shouldRender());
    }

    public function test_it_does_not_render_on_simple_pages(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));

        $this->setCurrentRoute(EmailVerificationPrompt::class);
        $this->assertFalse(OmnisearchPlugin::shouldRender());

        $this->setCurrentRoute(SetUpRequiredMultiFactorAuthentication::class);
        $this->assertFalse(OmnisearchPlugin::shouldRender());
    }

    public function test_requests_without_a_route_render_for_authenticated_users(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        $this->app->instance('request', Request::create('/'));

        $this->assertTrue(OmnisearchPlugin::shouldRender());
    }

    private function setCurrentRoute(string $controller): void
    {
        $request = Request::create('/page');
        $route = (new Route(['GET'], '/page', ['uses' => $controller]))->bind($request);
        $request->setRouteResolver(fn (): Route => $route);
        $this->app->instance('request', $request);
    }
}
