@php
$shortcutDisplay = collect(explode('+', config('omnisearch.shortcut', 'mod+k')))
    ->map(fn ($p) => match (strtolower(trim($p))) {
        'mod' => '⌘',
        'ctrl' => 'Ctrl',
        'meta' => '⌘',
        'shift' => '⇧',
        'alt' => '⌥',
        default => strtoupper(trim($p)),
    })
    ->implode('');
@endphp

<div
    wire:ignore.self
    x-data="omnisearch({
        shortcutKey: @js(config('omnisearch.shortcut', 'mod+k')),
        recentSearchesEnabled: @js(config('omnisearch.recent_searches.enabled', true)),
        recentSearchesMax: @js(config('omnisearch.recent_searches.max', 5)),
        recentSearchesKey: @js($recentSearchesKey),
    })"
    x-on:keydown.window="handleKeydown($event)"
    x-on:mousemove="handleMouseMove($event)"
    x-on:open-omnisearch.window="openPalette($event.detail?.trigger)"
    x-on:omnisearch-page-actions.window="pageActions = $event.detail.actions ?? []"
    x-on:livewire:navigating.window="closePalette(false, false); pageActions = []; itemShortcuts = []"
    x-effect="updatePreview()"
>
    {{-- Overlay --}}
    <div
        x-cloak
        x-show="open"
        x-transition.opacity.150ms
        class="omnisearch-overlay"
        x-on:click="closePalette()"
    ></div>

    {{-- Modal --}}
    <div
        x-cloak
        x-show="open"
        x-trap.inert.noscroll.noreturn="open"
        x-on:keydown.escape="if (open && isUnmodifiedKey($event)) { $event.preventDefault(); $event.stopPropagation(); closePalette() }"
        x-transition:enter="omnisearch-enter"
        x-transition:enter-start="omnisearch-enter-start"
        x-transition:enter-end="omnisearch-enter-end"
        x-transition:leave="omnisearch-leave"
        x-transition:leave-start="omnisearch-leave-start"
        x-transition:leave-end="omnisearch-leave-end"
        class="omnisearch-modal"
        role="dialog"
        tabindex="-1"
        aria-modal="true"
        aria-label="{{ __('omnisearch::omnisearch.dialog_aria_label') }}"
        :class="{ 'omnisearch-modal--preview': activePreview }"
    >
        <div x-ref="omnisearchContent" class="omnisearch-card">

            {{-- Search Input --}}
            <div class="omnisearch-search-bar">
                <div class="omnisearch-search-wrap">
                    <svg class="omnisearch-search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        x-ref="input"
                        role="combobox"
                        aria-expanded="true"
                        aria-autocomplete="list"
                        aria-controls="omnisearch-listbox"
                        :aria-activedescendant="activeKey ? 'omnisearch-item-' + activeKey : null"
                        aria-label="{{ config('omnisearch.placeholder') ?? __('omnisearch::omnisearch.placeholder') }}"
                        wire:model.live.debounce.150ms="search"
                        x-on:input="searchQuery = $event.target.value"
                        x-on:keydown.arrow-down="if (open && isUnmodifiedKey($event)) { $event.preventDefault(); moveSelection(1) }"
                        x-on:keydown.arrow-up="if (open && isUnmodifiedKey($event)) { $event.preventDefault(); moveSelection(-1) }"
                        x-on:keydown.arrow-left="if (open && isUnmodifiedKey($event) && (!searchQuery || isTopbarActive())) { $event.preventDefault(); moveTopbar(-1) }"
                        x-on:keydown.arrow-right="if (open && isUnmodifiedKey($event) && (!searchQuery || isTopbarActive())) { $event.preventDefault(); moveTopbar(1) }"
                        x-on:keydown.enter="if (open && isUnmodifiedKey($event)) { $event.preventDefault(); executeActiveCommand() }"
                        type="text"
                        placeholder="{{ config('omnisearch.placeholder') ?? __('omnisearch::omnisearch.placeholder') }}"
                        class="omnisearch-search-input"
                    />
                    <button type="button" x-on:click="closePalette()" class="omnisearch-search-close" aria-label="{{ __('omnisearch::omnisearch.close_aria_label') }}">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Body: left (main) + right (preview) --}}
            <div class="omnisearch-card-body">

                {{-- Main column --}}
                <div id="omnisearch-listbox" role="listbox" class="omnisearch-card-main">

                    @php($itemIndex = 0)

                    {{-- Top Bar: Panels + Actions --}}
                    @if ($panels !== [] || $actions !== [])
                        <div class="omnisearch-topbar">
                            @if ($panels !== [])
                                <div class="omnisearch-topbar-group">
                                    <span class="omnisearch-topbar-label">{{ __('omnisearch::omnisearch.go_to') }}</span>
                                    @foreach ($panels as $panel)
                                        <button
                                            type="button"
                                            data-command-key="top-{{ $itemIndex }}"
                                            id="omnisearch-item-top-{{ $itemIndex }}"
                                            role="option"
                                            :aria-selected="activeKey === 'top-{{ $itemIndex }}'"
                                            data-command='@json($panel)'
                                            x-on:mouseenter="setActiveKey('top-{{ $itemIndex }}')"
                                            x-on:click="execute(JSON.parse($el.dataset.command))"
                                            class="omnisearch-chip"
                                            :class="{ 'active': activeKey === 'top-{{ $itemIndex }}' }"
                                        >
                                            <span class="omnisearch-chip-icon">
                                                <x-dynamic-component :component="$panel['icon']" style="width:14px;height:14px" />
                                            </span>
                                            {{ $panel['title'] }}
                                        </button>
                                        @php($itemIndex++)
                                    @endforeach
                                </div>
                            @endif

                            @if ($actions !== [])
                                <div class="omnisearch-topbar-end">
                                    @foreach ($actions as $action)
                                        <button
                                            type="button"
                                            data-command-key="top-{{ $itemIndex }}"
                                            id="omnisearch-item-top-{{ $itemIndex }}"
                                            role="option"
                                            :aria-selected="activeKey === 'top-{{ $itemIndex }}'"
                                            data-command='@json($action)'
                                            x-on:mouseenter="setActiveKey('top-{{ $itemIndex }}')"
                                            x-on:click="execute(JSON.parse($el.dataset.command))"
                                            class="omnisearch-chip"
                                            :class="{ 'active': activeKey === 'top-{{ $itemIndex }}' }"
                                        >
                                            <span class="omnisearch-chip-icon">
                                                <x-dynamic-component :component="$action['icon']" style="width:14px;height:14px" />
                                            </span>
                                            {{ $action['title'] }}
                                        </button>
                                        @php($itemIndex++)
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="omnisearch-divider"></div>
                    @endif

                    {{-- Recent Searches --}}
                    <template x-if="recentSearchesEnabled && !$wire.search && recentSearches.length > 0">
                        <div class="omnisearch-recent">
                            <div class="omnisearch-recent-header">
                                <span class="omnisearch-group-label">{{ config('omnisearch.recent_searches.label') ?? __('omnisearch::omnisearch.recent') }}</span>
                                <button
                                    type="button"
                                    data-command-key="recent-clear"
                                    id="omnisearch-item-recent-clear"
                                    role="option"
                                    :aria-selected="activeKey === 'recent-clear'"
                                    :data-command="JSON.stringify({ type: 'clear' })"
                                    x-on:mouseenter="setActiveKey('recent-clear')"
                                    x-on:click="clearRecentSearches()"
                                    class="omnisearch-recent-clear"
                                    :class="{ 'active': activeKey === 'recent-clear' }"
                                >{{ __('omnisearch::omnisearch.clear') }}</button>
                            </div>
                            <div class="omnisearch-recent-list">
                                <template x-for="(term, idx) in recentSearches" :key="term">
                                    <div class="omnisearch-recent-item" :class="{ 'active': activeKey === 'recent-' + idx }">
                                        <button
                                            type="button"
                                            :data-command-key="'recent-' + idx"
                                            :id="'omnisearch-item-recent-' + idx"
                                            role="option"
                                            :aria-selected="activeKey === 'recent-' + idx"
                                            :data-command="JSON.stringify({ type: 'recent', term: term })"
                                            x-on:mouseenter="setActiveKey('recent-' + idx)"
                                            x-on:click="applyRecentSearch(term)"
                                            class="omnisearch-recent-term"
                                        >
                                            <svg class="omnisearch-recent-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                            <span x-text="term"></span>
                                        </button>
                                        <button type="button" x-on:click="removeRecentSearch(term)" class="omnisearch-recent-remove" aria-label="{{ __('omnisearch::omnisearch.remove_aria_label') }}">
                                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- Results --}}
                    <div x-ref="results" data-rendered-search="{{ $renderedSearch }}" data-global-shortcuts='@json($globalShortcuts)' class="omnisearch-results">
                        {{-- Page Actions (client-side, from current page) --}}
                        <template x-if="pageActions.length > 0">
                            <div class="omnisearch-groups" style="margin-bottom: 1rem">
                                <section class="omnisearch-group">
                                    <div class="omnisearch-group-label">{{ config('omnisearch.groups.page.label') ?? __('omnisearch::omnisearch.page') }}</div>
                                    <div class="omnisearch-group-items">
                                        <template x-for="(action, idx) in pageActions" :key="action.id">
                                            <button
                                                type="button"
                                                :data-command-key="'page-' + idx"
                                                :id="'omnisearch-item-page-' + idx"
                                                role="option"
                                                :aria-selected="activeKey === 'page-' + idx"
                                                :data-command="JSON.stringify(action)"
                                                x-on:mouseenter="setActiveKey('page-' + idx)"
                                                x-on:click="execute(action)"
                                                class="omnisearch-item"
                                                :class="{ 'active': activeKey === 'page-' + idx }"
                                            >
                                                <div class="omnisearch-item-icon-wrap">
                                                    <span class="omnisearch-item-icon" x-html="action.iconHtml || ''"></span>
                                                </div>
                                                <div class="omnisearch-item-body">
                                                    <div class="omnisearch-item-title" x-text="action.title"></div>
                                                    <div class="omnisearch-item-subtitle" x-text="action.subtitle"></div>
                                                </div>
                                                <div class="omnisearch-item-meta">
                                                    <svg class="omnisearch-item-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                                                    </svg>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </section>
                            </div>
                        </template>

                        @php($groupedItems = collect($items)->groupBy('group'))
                        @php($groupedIdx = 0)

                        @if ($groupedItems->isEmpty())
                            <div class="omnisearch-empty">
                                <div class="omnisearch-empty-icon-wrap">
                                    @if (filled($search))
                                        <svg class="omnisearch-empty-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5">
                                            <path d="M15.5 4.8c2 3 1.7 7-1 9.7h0l4.3 4.3-4.3-4.3a7.8 7.8 0 01-9.8 1m-2.2-2.2A7.8 7.8 0 0113.2 2.4M2 18L18 2"/>
                                        </svg>
                                    @else
                                        <svg class="omnisearch-empty-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                    @endif
                                </div>
                                <div class="omnisearch-empty-body">
                                    @if (filled($search))
                                        <p class="omnisearch-empty-title">{{ __('omnisearch::omnisearch.no_results', ['query' => $search]) }}</p>
                                        <p class="omnisearch-empty-hint">
                                            {{ __('omnisearch::omnisearch.try') }}
                                            @foreach (config('omnisearch.empty_state.suggestions', ['home', 'issue', 'metrics', 'projects']) as $suggestion)
                                                <button type="button" wire:click="$set('search', @js($suggestion))" class="omnisearch-suggestion">{{ $suggestion }}</button>{{ $loop->last ? '' : ', ' }}
                                            @endforeach
                                        </p>
                                    @else
                                        <p class="omnisearch-empty-title">{{ config('omnisearch.empty_state.message') ?? __('omnisearch::omnisearch.no_recent_searches') }}</p>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="omnisearch-groups">
                                @foreach ($groupedItems as $group => $groupItems)
                                    <section class="omnisearch-group">
                                        <div class="omnisearch-group-label">{{ $group }}</div>
                                        <div class="omnisearch-group-items">
                                            @foreach ($groupItems as $item)
                                                <button
                                                    type="button"
                                                    data-command-key="item-{{ $groupedIdx }}"
                                                    id="omnisearch-item-item-{{ $groupedIdx }}"
                                                    role="option"
                                                    :aria-selected="activeKey === 'item-{{ $groupedIdx }}'"
                                                    data-command='@json($item)'
                                                    x-on:mouseenter="setActiveKey('item-{{ $groupedIdx }}')"
                                                    x-on:click="execute(JSON.parse($el.dataset.command))"
                                                    class="omnisearch-item"
                                                    :class="{ 'active': activeKey === 'item-{{ $groupedIdx }}' }"
                                                >
                                                    <div class="omnisearch-item-icon-wrap">
                                                        <span class="omnisearch-item-icon">
                                                            <x-dynamic-component :component="$item['icon']" style="width:20px;height:20px" />
                                                        </span>
                                                    </div>
                                                    <div class="omnisearch-item-body">
                                                        <div class="omnisearch-item-title">{{ \Ifsware\Omnisearch\OmnisearchFuzzyMatcher::highlight($search, $item['title']) }}</div>
                                                        <div class="omnisearch-item-subtitle">{{ $item['subtitle'] }}</div>
                                                    </div>
                                                    <div class="omnisearch-item-meta">
                                                        @if (filled($item['shortcut'] ?? null))
                                                            <span class="omnisearch-shortcut">{{ $item['shortcut'] }}</span>
                                                        @endif
                                                        @if (($item['type'] ?? '') === 'clipboard')
                                                            <svg x-show="copiedId !== @js($item['id'])" class="omnisearch-item-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                                                            </svg>
                                                            <svg x-show="copiedId === @js($item['id'])" x-cloak class="omnisearch-item-arrow" style="color:var(--success-600,#16a34a)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                                            </svg>
                                                        @else
                                                            <svg class="omnisearch-item-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                                                            </svg>
                                                        @endif
                                                    </div>
                                                </button>
                                                @php($groupedIdx++)
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach
                            </div>
                        @endif
                    </div>

                </div>{{-- /.omnisearch-card-main --}}

                {{-- Preview Panel --}}
                <div class="omnisearch-preview-panel" x-show="activePreview" x-cloak>
                    <div class="omnisearch-preview-header">
                        <div class="omnisearch-preview-eyebrow">{{ __('omnisearch::omnisearch.preview') }}</div>
                        <div class="omnisearch-preview-title" x-text="activePreview?.title"></div>
                    </div>
                    <template x-if="activePreview?.imageUrl">
                        <img
                            class="omnisearch-preview-image"
                            :src="activePreview.imageUrl"
                            :alt="activePreview.imageAlt ?? activePreview.title"
                            referrerpolicy="no-referrer"
                            decoding="async"
                        >
                    </template>
                    <div class="omnisearch-preview-fields" x-show="activePreview?.fields?.length">
                        <template x-for="field in (activePreview?.fields ?? [])" :key="field.label">
                            <div class="omnisearch-preview-field">
                                <div class="omnisearch-preview-label" x-text="field.label"></div>
                                <div class="omnisearch-preview-value" x-text="field.value"></div>
                            </div>
                        </template>
                    </div>
                </div>

            </div>{{-- /.omnisearch-card-body --}}

            {{-- Footer --}}
            <div class="omnisearch-footer">
                <div class="omnisearch-footer-shortcuts">
                    <span class="omnisearch-footer-shortcut"><kbd class="omnisearch-kbd">{{ ($panels !== [] || $actions !== []) ? '↑↓←→' : '↑↓' }}</kbd> {{ __('omnisearch::omnisearch.footer_navigate') }}</span>
                    <span class="omnisearch-footer-shortcut"><kbd class="omnisearch-kbd">↵</kbd> {{ __('omnisearch::omnisearch.footer_open') }}</span>
                    <span class="omnisearch-footer-shortcut"><kbd class="omnisearch-kbd">Esc</kbd> {{ __('omnisearch::omnisearch.footer_close') }}</span>
                </div>
                @if (filled(config('omnisearch.footer_brand')))
                    <span>{{ config('omnisearch.footer_brand') }}</span>
                @endif
            </div>
        </div>
    </div>
</div>
