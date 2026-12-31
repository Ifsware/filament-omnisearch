# Filament Omnisearch

[![CI](https://github.com/Ifsware/filament-omnisearch/actions/workflows/ci.yml/badge.svg)](https://github.com/Ifsware/filament-omnisearch/actions/workflows/ci.yml)

A keyboard-first command palette for [Filament v5](https://filamentphp.com). Press `⌘K` / `Ctrl+K` from anywhere in your panel to instantly search navigation items, database records, resource actions, and custom commands — without leaving your current page.

Think of it as Spotlight or VS Code's command palette, built specifically for Filament. It replaces (or complements) Filament's native global search with a unified interface that covers everything: navigation, records, panel switching, page-specific actions, and any custom scope you register.

## Preview

![preview](https://raw.githubusercontent.com/Ifsware/filament-omnisearch/main/resources/img/preview.png)

## Features

- **Keyboard-driven** — Open with `⌘K` / `Ctrl+K`, navigate with arrow keys, execute with Enter, trigger actions with custom shortcuts
- **Built-in Scopes** — Navigation, Resources, Panels, Actions, and Page Actions out of the box
- **Extensible** — Add custom scopes by implementing `OmnisearchScope`
- **Record Preview** — Side panel showing resource field details when a result is active
- **Recent Searches** — Persisted per-browser with configurable toggle
- **Page Actions** — Auto-detect Create/List actions; discoverable from any page via search
- **Dark Mode** — Follows Filament's theme automatically
- **Fuzzy Search** — Smart matching with keyword support; the matched part of each result title is highlighted. A one letter query only matches the start of a word, and scattered letters match from three letters on
- **Multilingual** — Built-in translations for English, Indonesian, and Dutch

## Requirements

| Package | Supported | Tested in CI |
|---------|-----------|--------------|
| PHP | 8.3+ for fresh installs | 8.3, 8.4, 8.5 |
| Laravel | 11.28+, 12, 13 | 12, 13 |
| Filament | 5.x | 5.12 |
| Livewire | 4.x | 4.4 |

> Every Laravel 11 release and Filament releases before 5.12.1 are affected by security advisories, so Composer blocks them by default. Use Laravel 12 or 13 with an up-to-date Filament 5.

> The patched OpenSpout releases allowed by Filament make PHP 8.3 the current minimum for fresh installs under Composer's default security policy. [OpenSpout advisory](https://github.com/openspout/openspout/security/advisories/GHSA-84qc-g7hh-cwgg)

## Installation

```bash
composer require ifsware/filament-omnisearch
php artisan filament:assets
```

`filament:assets` publishes the plugin's stylesheet and script. Run it again after every update, or let the `@php artisan filament:upgrade` script that Filament adds to `composer.json` do it for you.

Register the plugin in your Filament panel provider:

```php
use Ifsware\Omnisearch\OmnisearchPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            OmnisearchPlugin::make(),
        ]);
}
```

Publish the config file:

```bash
php artisan vendor:publish --tag="omnisearch-config"
```

---

## What Works Out of the Box

After installation and registration, opening the omnisearch palette (`⌘K` / `Ctrl+K`) gives you five built-in scopes automatically.

The palette, its trigger button and the shortcut are only available to authenticated users on regular panel pages. They are not rendered for guests, or on Filament's simple pages such as login, registration, password reset, email verification and required multi-factor authentication setup.

### 1. Navigation Scope

Searches all visible navigation items registered in the current panel. No configuration needed — every item in your sidebar is immediately searchable.

### 2. Resource Scope

Searches **records** across all resources that have Filament's global search enabled. A resource is searchable only when it declares at least one of:

- `$recordTitleAttribute` — the column used as the result title
- `getGlobalSearchResultDetails()` — method override returning fields shown in the subtitle and preview panel
- A custom `getGlobalSearchResults()` implementation

Records are only searched once the query has at least `resource_min_query_length` characters (default `1`). Raise it to `2` to stop a one letter query from hitting the database.

**Minimal example** — make a resource record searchable:

```php
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    // Required: tells Filament which column is the record "name"
    protected static ?string $recordTitleAttribute = 'name';
}
```

**With detail fields shown in the preview panel:**

```php
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $recordTitleAttribute = 'name';

    // These fields appear in the side preview when a result is highlighted
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Email' => $record->email,
        ];
    }
}
```

> If `$recordTitleAttribute` is not set and `getGlobalSearchResultDetails()` is not implemented, the resource will not appear in omnisearch results.

### Scoping Resource Search Results

`OmnisearchResourceScope` uses Filament's built-in global search under the hood. For each searchable resource it calls `getGlobalSearchEloquentQuery()`, which by default delegates to `getEloquentQuery()`.

**This means your existing `getEloquentQuery()` scope is inherited by omnisearch — but only if it is always applied.** If the scope is conditional (e.g. based on user role), omnisearch may bypass it when the condition is not met.

The safest approach is to override `getGlobalSearchEloquentQuery()` explicitly in your resource:

```php
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    // Scopes the list table (and is also called by global search by default)
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->user()?->isCustomer()) {
            $query->where('user_id', auth()->id());
        }

        return $query;
    }

    // Explicitly scope omnisearch results — do not rely on getEloquentQuery() alone
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        $query = parent::getGlobalSearchEloquentQuery();

        if (auth()->user()?->isCustomer()) {
            $query->where('user_id', auth()->id());
        }

        return $query;
    }
}
```

With this setup:
- **Customers** — omnisearch only returns their own orders
- **Admins** — omnisearch returns all orders (no scope applied)

> **Multi-panel apps** — if the same model is exposed in multiple panels (e.g. an admin panel and a customer portal), each panel's `Resource` class is independent. Apply scoping only in the portal resource; leave the admin resource untouched.

### 3. Panel Scope

Lists other Filament panels the authenticated user has access to. Useful in multi-panel applications (e.g. admin + customer portal). Results appear even without a search query, so users can switch panels from the palette.

> **Panel visibility requires `FilamentUser`.**
> The panel scope checks access by calling `canAccessPanel()` on the authenticated user. This method is only available when your `User` model implements `Filament\Models\Contracts\FilamentUser`. Without it, the scope falls back to `app()->environment('local')` — meaning all panels are visible to all users in local development regardless of their role.
>
> To correctly restrict panel visibility, implement `FilamentUser` and define `canAccessPanel()`:
>
> ```php
> use Filament\Models\Contracts\FilamentUser;
> use Filament\Panel;
>
> class User extends Authenticatable implements FilamentUser
> {
>     public function canAccessPanel(Panel $panel): bool
>     {
>         return match ($panel->getId()) {
>             'admin'  => $this->isAdmin(),
>             'portal' => $this->isAdmin() || $this->isCustomer(),
>             default  => false,
>         };
>     }
> }
> ```

### 4. Action Scope

Shows global actions registered on the plugin (see [Global Actions](#global-actions) below). Actions appear without a search query so they are always discoverable.

### 5. Page Actions Scope

Automatically discovers **Create** and **List** actions for every resource whose pages use the `HasOmnisearchPageActions` trait. Unlike the per-page chip, these results appear in **search results from any page** — not only when the user is currently on that resource's page.

---

## Global Actions

Register application-level actions on the plugin using `OmnisearchAction`. Actions appear in the **Actions** group and can run any PHP callable.

If you published an older configuration, include `OmnisearchActionScope::class` in `omnisearch.scopes` to enable global actions and their shortcuts.

```php
use Ifsware\Omnisearch\OmnisearchPlugin;
use Ifsware\Omnisearch\OmnisearchAction;

OmnisearchPlugin::make()
    ->actions([
        OmnisearchAction::make('clear-cache')
            ->title('Clear Application Cache')
            ->subtitle('Run artisan cache:clear')
            ->icon('heroicon-o-trash')
            ->keywords(['cache', 'clear', 'flush'])
            ->shortcut('mod+shift+c')
            ->visible(fn () => auth()->user()?->isAdmin() ?? false)
            ->action(fn () => \Artisan::call('cache:clear')),

        OmnisearchAction::make('go-profile')
            ->title('My Profile')
            ->subtitle('Open your profile settings')
            ->icon('heroicon-o-user')
            ->keywords(['profile', 'account', 'settings'])
            ->shortcut('mod+shift+u')
            ->action(fn () => redirect()->to(Filament::getProfileUrl() ?? '/admin')),
    ]);
```

`OmnisearchAction` fluent API:

| Method | Description |
|--------|-------------|
| `title(string)` | Display title in the palette |
| `subtitle(string)` | Secondary text below the title |
| `icon(string)` | Heroicon name, e.g. `heroicon-o-bolt` |
| `keywords(array)` | Extra words used for fuzzy matching |
| `shortcut(string)` | Keyboard shortcut — shown as a badge in the result **and** registered as an active hotkey (see [Keyboard Shortcuts](#keyboard-shortcuts)) |
| `action(callable)` | PHP callable invoked when the action is executed |
| `visible(bool\|Closure)` | Show the action only when the condition is true. Hidden actions are left out of the palette and refuse to execute |

---

## Page Actions

Add `HasOmnisearchPageActions` to a resource page to expose **Create** and **List** actions in two places:

1. **Topbar chip** — shown while the user is on that page, for quick one-click access
2. **Search results** — available from any page via `OmnisearchPageActionsScope` (see [built-in scopes](#5-page-actions-scope))

```php
use Ifsware\Omnisearch\Concerns\HasOmnisearchPageActions;

class ListUsers extends ListRecords
{
    use HasOmnisearchPageActions;

    protected static string $resource = UserResource::class;
}
```

You only need to add the trait to **one page** per resource (typically the list page). The `OmnisearchPageActionsScope` scans all resource pages automatically, so Create/List actions will appear in search results regardless of which page the user is currently on.

When the page is active, omnisearch will show in the topbar:

- **Create User** — links to the resource create page (if it exists)
- **Users** — links back to the resource index (if it exists)

### Adding Custom Page Actions

Override `getOmnisearchActions()` to inject page-specific actions alongside the auto-detected ones. A `shortcut` key registers an active keyboard hotkey — but only **while the user is on that page**:

```php
class EditUser extends EditRecord
{
    use HasOmnisearchPageActions;

    protected static string $resource = UserResource::class;

    protected function getOmnisearchActions(): array
    {
        return [
            [
                'id'       => 'page.send-welcome',
                'type'     => 'action',
                'group'    => 'Page',
                'title'    => 'Send Welcome Email',
                'subtitle' => 'Dispatch a welcome email to this user',
                'icon'     => 'heroicon-o-envelope',
                'keywords' => ['email', 'welcome', 'send'],
                'shortcut' => 'mod+shift+e',    // active only on this page
            ],
        ];
    }
}
```

> For a shortcut that works from **every page**, register the action via `OmnisearchPlugin::make()->actions([...])` instead — global actions are always mounted.

---

## Custom Scopes

Implement `OmnisearchScope` to add any results you want. Each item must have a `type` of `url`, `action`, `modal`, or `clipboard`.

### URL item — navigates to a page

```php
use Ifsware\Omnisearch\Contracts\OmnisearchScope;

final class SettingsScope implements OmnisearchScope
{
    public function isActive(): bool
    {
        return true; // return false to disable this scope conditionally
    }

    public function getItems(string $query, array $context): array
    {
        return [
            [
                'id'       => 'settings.general',
                'type'     => 'url',
                'group'    => 'Settings',
                'title'    => 'General Settings',
                'subtitle' => 'Open the general settings page',
                'icon'     => 'heroicon-o-cog-6-tooth',
                'keywords' => ['settings', 'general', 'config'],
                'url'      => '/admin/settings',
            ],
        ];
    }
}
```

### Action item — runs a PHP callable server-side

```php
[
    'id'       => 'actions.export',
    'type'     => 'action',
    'group'    => 'Actions',
    'title'    => 'Export Users',
    'subtitle' => 'Download all users as CSV',
    'icon'     => 'heroicon-o-arrow-down-tray',
    'keywords' => ['export', 'csv', 'download'],
    'action'   => fn () => \Artisan::call('export:users'),
]
```

### Modal item — opens a Livewire modal

```php
[
    'id'       => 'modal.invite',
    'type'     => 'modal',
    'group'    => 'Actions',
    'title'    => 'Invite User',
    'subtitle' => 'Open the invite user dialog',
    'icon'     => 'heroicon-o-user-plus',
    'keywords' => ['invite', 'user', 'add'],
    'modalId'  => 'invite-user-modal',
]
```

### Clipboard item — copies text to the clipboard

```php
[
    'id'       => 'clipboard.api-key',
    'type'     => 'clipboard',
    'group'    => 'Copy',
    'title'    => 'Copy API Key',
    'subtitle' => 'sk-••••••••••••••••',
    'icon'     => 'heroicon-o-clipboard',
    'keywords' => ['api', 'key', 'copy', 'token'],
    'text'     => $apiKey, // the actual value written to the clipboard
]
```

When selected, the value in `text` is written to the clipboard via the browser's Clipboard API. The item icon briefly changes to a checkmark, then the palette closes automatically.

`OmnisearchAction` also supports clipboard via the fluent API:

```php
OmnisearchAction::make('copy-api-key')
    ->title('Copy API Key')
    ->subtitle('sk-••••••••••••••••')
    ->icon('heroicon-o-clipboard')
    ->keywords(['api', 'key', 'copy'])
    ->clipboard($user->api_key),
```

### Image previews

Add a `preview` block to a result to show an image in the side panel when the result is highlighted.

```php
'preview' => [
    'title' => 'Product photo',
    'imageUrl' => '/storage/products/photo.jpg',
    'imageAlt' => 'Black backpack viewed from the front',
    'fields' => [
        ['label' => 'Folder', 'value' => 'Products'],
    ],
],
```

`imageUrl` accepts relative URLs and HTTP or HTTPS URLs. `imageAlt` defaults to the title, and `fields` is optional. Return only images the current user is allowed to view.

### Register the scope

Add it to `config/omnisearch.php`:

```php
'scopes' => [
    \Ifsware\Omnisearch\Scopes\OmnisearchNavigationScope::class,
    \Ifsware\Omnisearch\Scopes\OmnisearchResourceScope::class,
    \Ifsware\Omnisearch\Scopes\OmnisearchPanelScope::class,
    \Ifsware\Omnisearch\Scopes\OmnisearchActionScope::class,
    \Ifsware\Omnisearch\Scopes\OmnisearchPageActionsScope::class,
    \App\Omnisearch\SettingsScope::class, // your custom scope
],
```

---

## Configuration

```php
// config/omnisearch.php

return [
    // Set to false or OMNISEARCH_ENABLED=false in .env to disable entirely
    'enabled' => env('OMNISEARCH_ENABLED', true),

    // Active scopes — order determines result order in the palette
    'scopes' => [
        \Ifsware\Omnisearch\Scopes\OmnisearchNavigationScope::class,
        \Ifsware\Omnisearch\Scopes\OmnisearchResourceScope::class,
        \Ifsware\Omnisearch\Scopes\OmnisearchPanelScope::class,
        \Ifsware\Omnisearch\Scopes\OmnisearchActionScope::class,
        \Ifsware\Omnisearch\Scopes\OmnisearchPageActionsScope::class,
    ],

    // Maximum number of results returned across all scopes
    'max_results' => 50,

    // Minimum query length before resource records are searched in the database
    'resource_min_query_length' => 1,

    // Keyboard shortcut to open the palette (mod = Cmd on Mac, Ctrl on Windows/Linux)
    'shortcut' => 'mod+k',

    // Set a string to override the placeholder for all locales,
    // or leave null to use the translation file (default).
    'placeholder' => null,

    // Group labels shown as section headers in the palette.
    // Leave null to use the translation file (default).
    'groups' => [
        'navigate' => ['label' => null, 'subtitle' => null],
        'actions'  => ['label' => null],
        'page'     => ['label' => null],
    ],

    'recent_searches' => [
        'enabled' => true,
        'label'   => null,      // leave null to use translation file (default)
        'max'     => 5,         // maximum number of recent searches to show
    ],

    'empty_state' => [
        'message'     => null,  // leave null to use translation file (default)
        'suggestions' => ['dashboard', 'users', 'settings'],
    ],

    // Text on the right side of the footer; set to null to hide it
    'footer_brand' => 'Filament Omnisearch',
];
```

### Plugin options

```php
OmnisearchPlugin::make()
    // Pass false to keep Filament's native global search bar visible
    ->disableDefaultGlobalSearch(false)
    ->actions([/* OmnisearchAction instances */]);
```

---

## Multilingual Support

Filament Omnisearch ships with built-in translations for **English** (default), **Indonesian**, and **Dutch**. All UI strings — including placeholders, group labels, empty state messages, and footer shortcuts — are translatable.

### Publish translations

```bash
php artisan vendor:publish --tag="omnisearch-translations"
```

This copies the language files to `resources/lang/vendor/omnisearch/{en,id,nl}/`. Edit them to customize wording or add new locales.

### Override via config

You can still override specific strings globally via `config/omnisearch.php`. When a config value is set to a non-empty string, it takes precedence over the translation file.

```php
'placeholder' => 'Type to search...',   // overrides translation file
'groups' => [
    'navigate' => ['label' => 'Go to', 'subtitle' => null], // mixed usage
],
```

### Adding a new language

1. Copy `resources/lang/en/omnisearch.php`
2. Place it under `resources/lang/vendor/omnisearch/{locale}/omnisearch.php`
3. Translate the values

No code changes are required — Laravel's localization system will pick up the new locale automatically.

---

## Keyboard Shortcuts

### Built-in

| Key | Action |
|-----|--------|
| `⌘K` / `Ctrl+K` | Open omnisearch |
| `Escape` | Close omnisearch |
| `↑` / `↓` | Navigate results |
| `↵` | Execute selected result |

### Custom action shortcuts

Shortcuts defined via `->shortcut()` or the `shortcut` key in an item array are **active hotkeys** — pressing them executes the action directly without opening the palette first.

**Scope of custom shortcuts:**

| Where defined | Active |
|---|---|
| `OmnisearchPlugin::make()->actions([...])` | All pages, always |
| `getOmnisearchActions()` on a page | Only while on that page |

**Shortcut format** — use `+`-separated modifiers followed by a key:

```
mod+k          // ⌘K on Mac, Ctrl+K on Windows/Linux
mod+shift+u    // ⌘⇧U / Ctrl+Shift+U
alt+p          // ⌥P / Alt+P
```

`mod` resolves to `Cmd` on Mac and `Ctrl` on Windows/Linux. Other modifiers: `ctrl`, `meta`, `shift`, `alt`.

> **Avoid browser-reserved shortcuts.** Common conflicts: `mod+shift+n` (new incognito, Chrome), `mod+shift+p` (private window, Firefox), `mod+shift+j` (DevTools console), `mod+shift+i` (DevTools). Browser UI shortcuts are captured before the page sees them and cannot be overridden with `preventDefault()`.

---

## Development

```bash
composer test         # PHPUnit
composer lint         # Pint (check only)
composer format       # Pint (fix)
composer analyse      # PHPStan
composer rector-dry   # Rector (check only)
composer rector       # Rector (apply)
composer test-js      # Node tests for resources/dist/omnisearch.js
```

GitHub Actions runs Pint, PHPStan, Rector, and the Node tests for every pull request and push to `main`. PHPUnit runs with Laravel 12 on PHP 8.3 and with Laravel 13 on PHP 8.3–8.5. Pushing a `v*` tag creates a GitHub release with generated notes.

## Security

See the [security policy](SECURITY.md) for private vulnerability reporting.

## License

[MIT](LICENSE)
