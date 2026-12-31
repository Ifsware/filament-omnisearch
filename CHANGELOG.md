# Changelog

All notable changes to this plugin are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the plugin uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.4.4] - 2026-12-31

### Changed

- CI tests Laravel 12 with Testbench 10 on PHP 8.3 and Laravel 13 with Testbench 11 on PHP 8.3–8.5.
- The installation requirements document PHP 8.3 as the current minimum for fresh installs with patched OpenSpout releases.

## [1.4.3] - 2026-12-23

### Security

- Composer excludes affected versions of League CommonMark when resolving dependencies. [CommonMark advisory](https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p).

## [1.4.2] - 2026-12-23

### Changed

- The MIT license names Ifsware as the copyright holder.
- GitHub releases are immutable, so a published release tag can no longer be moved.

## [1.4.1] - 2026-12-19

### Added

- The package ships an MIT license file.

### Security

- Composer excludes affected versions of Guzzle and Nette PHP Generator when resolving dependencies. [Guzzle advisory](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw), [Nette advisory](https://github.com/nette/php-generator/security/advisories/GHSA-mp5c-9gfw-hcpj).

## [1.4.0] - 2026-12-17

### Added

- Custom scopes can show an image in the preview panel with `preview.imageUrl` and an optional `preview.imageAlt`, alongside the text fields.
- The `OmnisearchScope` contract declares the preview payload for static analysis.

### Fixed

- Moving through the results with the arrow keys keeps the selected result when a stationary mouse pointer triggers a hover event. Moving the mouse restores pointer selection.

Run `php artisan filament:assets` after updating.

## [1.3.1] - 2026-12-16

### Fixed

- The search button shows a centered icon when the desktop sidebar is collapsed. Its label and shortcut reappear when the sidebar expands.
- The palette keeps keyboard focus while open and returns focus to the opener when it closes.
- Enter waits for results that match the current query.
- Escape and the arrow keys leave the page controls alone while the palette is closed.
- Global action shortcuts work from the first page load and stay available while filtering. Page shortcuts stay on their own page, and extra modifier keys no longer match a shortcut.
- Search and actions keep working when the browser blocks recent-search storage.
- Registered actions require authentication on the panel's guard.
- Search results block executable URL schemes.

Run `php artisan filament:assets` after updating. Applications with an older published configuration should add `OmnisearchActionScope::class` to `omnisearch.scopes` to enable global actions and their shortcuts.

## [1.3.0] - 2026-12-10

### Added

- `OmnisearchAction::visible(bool|Closure)` hides an action from the palette and refuses to execute it.
- `resource_min_query_length` config option (default `1`) to skip the resource search for short queries.
- The matched part of each result title is highlighted. Style it with `--omnisearch-highlight-bg`.
- Screen reader support: the palette is a dialog, the search input a combobox and the results a listbox.
- Node tests for the palette script, run with `composer test-js` and in CI.

### Changed

- On small screens the preview panel sits below the results instead of squeezing them, and the palette sits at the top of the screen.
- On touch screens the keyboard hints in the footer are hidden.
- ← and → also move between the top bar chips while searching, once a chip is selected.
- Navigation results show their navigation group as the subtitle, so items with the same label can be told apart.
- Resource results use the resource's navigation icon.
- A one letter query only matches the start of a word, and scattered letters only match from three letters on.
- Recent searches are stored per panel and user. Recent searches stored under the old shared key are removed once.
- The palette script moved from the Blade view to `resources/dist/omnisearch.js`, registered as a Filament asset. Run `php artisan filament:assets` after updating.

### Fixed

- Create and list page actions only appear when the user may create or view the resource.
- Page action icons are rendered only for matching results, once per icon.

### Removed

- The unused `resources/css/omnisearch.css` copy. The stylesheet lives in `resources/dist/omnisearch.css`.

## [1.2.1] - 2026-12-05

### Changed

- The first result is highlighted when search results arrive.

## [1.2.0] - 2026-12-03

### Changed

- Omnisearch is not rendered for guests or on Filament's simple pages, such as login and password reset.

## [1.1.0] - 2026-08-05

### Added

- Configurable footer brand text.
- ← and → move between the top bar chips.

## [1.0] - 2026-07-09

- First release.

[1.4.4]: https://github.com/Ifsware/filament-omnisearch/compare/v1.4.3...v1.4.4
[1.4.3]: https://github.com/Ifsware/filament-omnisearch/compare/v1.4.2...v1.4.3
[1.4.2]: https://github.com/Ifsware/filament-omnisearch/compare/v1.4.1...v1.4.2
[1.4.1]: https://github.com/Ifsware/filament-omnisearch/compare/v1.4.0...v1.4.1
[1.4.0]: https://github.com/Ifsware/filament-omnisearch/compare/v1.3.1...v1.4.0
[1.3.1]: https://github.com/Ifsware/filament-omnisearch/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/Ifsware/filament-omnisearch/compare/v1.2.1...v1.3.0
[1.2.1]: https://github.com/Ifsware/filament-omnisearch/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Ifsware/filament-omnisearch/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ifsware/filament-omnisearch/compare/v1.0...v1.1.0
[1.0]: https://github.com/Ifsware/filament-omnisearch/releases/tag/v1.0
