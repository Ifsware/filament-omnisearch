<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch;

use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Pages\SimplePage;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;

final class OmnisearchPlugin implements Plugin
{
    protected bool $disableDefaultGlobalSearch = true;

    /** @var array<int, OmnisearchAction> */
    protected array $actions = [];

    public static function make(): static
    {
        return app(self::class);
    }

    public function getId(): string
    {
        return 'omnisearch';
    }

    /** @param array<int, OmnisearchAction> $actions */
    public function actions(array $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    public function disableDefaultGlobalSearch(bool $disable = true): static
    {
        $this->disableDefaultGlobalSearch = $disable;

        return $this;
    }

    public function register(Panel $panel): void
    {
        if (! config('omnisearch.enabled', true)) {
            return;
        }

        if ($this->disableDefaultGlobalSearch) {
            $panel->globalSearch(false);
        }

        $panel->renderHook(
            PanelsRenderHook::BODY_START,
            fn (): string|View => self::shouldRender() ? view()->make('omnisearch::components.mount') : '',
        );

        $panel->renderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            function (): string|View {
                if (! Filament::hasTopbar() || ! self::shouldRender()) {
                    return '';
                }

                return view()->make('omnisearch::components.trigger');
            },
        );

        $panel->renderHook(
            PanelsRenderHook::SIDEBAR_NAV_START,
            function (): string|View {
                if (Filament::hasTopbar() || ! self::shouldRender()) {
                    return '';
                }

                return view()->make('omnisearch::components.trigger-sidebar');
            },
        );
    }

    /**
     * Simple pages (login, email verification, required 2FA setup) share the panel layout and,
     * once authenticated, the user menu, but there is nothing to search there.
     */
    public static function shouldRender(): bool
    {
        if (! Filament::auth()->check()) {
            return false;
        }

        $controller = request()->route()?->getControllerClass();

        return ! is_string($controller) || ! is_subclass_of($controller, SimplePage::class);
    }

    public function boot(Panel $panel): void
    {
        if ($this->actions !== []) {
            app(OmnisearchManager::class)->registerActions($this->actions);
        }
    }
}
