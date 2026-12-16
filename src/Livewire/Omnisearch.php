<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Livewire;

use Filament\Facades\Filament;
use Ifsware\Omnisearch\Concerns\HasOmnisearchScopes;
use Ifsware\Omnisearch\Contracts\OmnisearchScope;
use Ifsware\Omnisearch\OmnisearchManager;
use Ifsware\Omnisearch\Scopes\OmnisearchActionScope;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Config;
use Livewire\Component;

final class Omnisearch extends Component
{
    use HasOmnisearchScopes;

    public string $search = '';

    public function executeAction(string $id): void
    {
        abort_unless(Filament::getCurrentPanel()?->auth()->check() ?? auth()->check(), 403);

        app(OmnisearchManager::class)->findAction($id)?->execute();
    }

    public function render(): View
    {
        $query = mb_trim($this->search);
        $panel = Filament::getCurrentPanel();
        $context = [
            'panelId' => $panel?->getId(),
            'user' => ($panel?->auth() ?? auth())->user(),
        ];

        $this->scopes = [];

        foreach (Config::array('omnisearch.scopes', []) as $scope) {
            if (is_string($scope) && is_a($scope, OmnisearchScope::class, true)) {
                $this->scopes[] = $scope;
            }
        }

        $allItems = $this->getScopedItems($query, $context);
        $globalShortcuts = [];

        if (in_array(OmnisearchActionScope::class, $this->scopes, true)) {
            foreach (app(OmnisearchActionScope::class)->getItems('', $context) as $action) {
                if (filled($action['shortcut'] ?? null)) {
                    $globalShortcuts[] = $action;
                }
            }
        }

        // Separate panels and actions for top bar
        $panels = [];
        $actions = [];
        $items = [];

        foreach ($allItems as $item) {
            if (str_starts_with($item['id'], 'panel.')) {
                $panels[] = $item;
            } elseif ($item['type'] === 'action' && $query === '') {
                $actions[] = $item;
            } else {
                $items[] = $item;
            }
        }

        return view()->make('omnisearch::livewire.omnisearch', [
            'actions' => $actions,
            'items' => $items,
            'panels' => $panels,
            'search' => $query,
            'renderedSearch' => $this->search,
            'globalShortcuts' => $globalShortcuts,
            'hasMore' => false,
            'recentSearchesKey' => $this->recentSearchesKey($context['panelId'], $context['user']),
        ]);
    }

    /**
     * Keep recent searches apart for every panel and user sharing a browser.
     */
    private function recentSearchesKey(?string $panelId, mixed $user): string
    {
        $identifier = $user instanceof Authenticatable ? $user->getAuthIdentifier() : null;
        $userKey = is_scalar($identifier) ? (string) $identifier : 'guest';

        return 'omnisearch-recent.'.($panelId ?? 'default').'.'.$userKey;
    }
}
