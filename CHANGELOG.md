# Changelog

Notable changes to Mavix UI are documented here.

## 1.2.0

- **Server-side toast notifications:** Added `MavixUi\Support\Toast` (`flash`, `success`, `info`, `warning`, `danger`, `normalize`) and the `RedirectResponse::toast()` macro so controllers can flash one or more notifications into `<x-ui.toast />` across redirects (supporting `duration: 0` for sticky toasts and plain `->with('toast', ...)`).
- **Layouts & navigation:**
  - Added `layouts/base` as the shared document shell (locale/RTL direction, zero-flash dark mode initialization, fonts, Vite entries, and `<x-ui.toast />`) and refactored `layouts/guest` on top of it.
  - Added `layouts/app` for dashboard applications with a collapsible desktop sidebar (persisted in `localStorage` under `mavix-ui.sidebar`), a focus-trapped mobile drawer, a skip-to-content link, and `brand`, `sidebar`, `sidebar-footer`, `header`, and `topbar` slots.
  - Added `ui/sidebar-link` with automatic active-route detection (including nested paths) and collapsed screen-reader/tooltip support.
- **Interactive data table (`ui/data-table`):** Added an Alpine-powered data table with column sorting (`text`, `number`, `date`, `boolean`, `badge` with variant maps), search, configurable pagination, persistent multi-page row selection (`name[]` hidden inputs and `data-table-selection` event), `actions`/`bulk` slots, and declared-column allowlisting.
- **Overlay and display components:**
  - Added `ui/popover` (disclosure floating panel with logical edges, focus management, and Esc/outside/focus-out dismissal).
  - Added `ui/command-palette` (`Ctrl`/`⌘` + `K` modal combobox + listbox command/search palette with grouped results, keyword filtering, safe URL filtering, custom events, and optional `:shortcut="null"`).
  - Added `ui/timeline` and `ui/timeline-item` (vertical timeline with semantic `<time datetime>`, icons or dots, and color variants).
  - Added `ui/avatar-group` (logically overlapped avatars with a `+N` overflow counter).
- **Form controls:**
  - Added `forms/radio-group` (shared `radiogroup` label, single validation error, option hints, and `inline` mode).
  - Added `forms/otp-input` (1–12 box verification code input with auto-advance, paste distribution, `autocomplete="one-time-code"`, `autosubmit`, and `otp-complete` event).
  - Added `forms/tag-input` (chip input with Enter/comma/paste entry, case-insensitive deduplication, `max` limit, `name[]` hidden inputs, and screen-reader announcements).
  - Added `forms/rating` (interactive radio-based star rating and `readonly` `role="img"` display mode).
  - Added `forms/range` (native range slider with live `<output>`, `unit` suffix, `show-value`, and theme-aware accent colors).
  - Added `:show-error="false"` support to `forms/radio` and `forms/checkbox` (preserving option hints and clean `aria-describedby` references when errors are managed by a parent group).
- **Icons, translations, and starter stubs:**
  - Added 7 Heroicons to `ui/icon` (`bars-3`, `chevron-double-left`, `chevron-double-right`, `chevron-up-down`, `star`, `home`, `clock`), bringing the total to 30 icons.
  - Added 31 translation keys to both `lang/ar/messages.php` and `lang/en/messages.php`.
  - Added publishable auth stubs (`mavix-ui-auth`: `login`, `register`, `forgot-password`, `reset-password`), a dashboard starter stub (`mavix-ui-dashboard`), expanded `stubs/routes.php.example`, and updated `/components-demo` with all new components.
- **Testing & accessibility:**
  - Expanded Pest coverage to 187 tests (777 assertions), including convention checks for leading documentation comments and publishable stub integrity.
  - Expanded the Playwright + axe-core browser suite to 231 tests across 16 spec files and added WCAG contrast checks in `bin/contrast-audit.mjs` for all new component color pairs.

## 1.1.0

- **Localization (i18n):** Moved all default UI strings to translation files (`ar` and `en`) under `mavix-ui::messages`, following the application locale with fallback to `fallback_locale`.
- Added the `mavix-ui-lang` publish tag for customizing translations or adding new locales.
- **Configurable component prefix:** Setting `MAVIX_UI_PREFIX=mui` (or `'prefix' => 'mui'` in `config/mavix-ui.php`) registers components as `<x-mui::button>` and `<x-mui::ui.button>` using explicit aliases, leaving unprefixed names (`<x-ui.button>`, `<x-button>`) available to the host application.
- **Isolated internal references:** Package components reference one another through a fixed private namespace (`<x-mavix-ui::ui.icon>`), preventing host application components or prefix settings from shadowing internal dependencies.
- **Optional Tailwind CSS v4 class merging:** When `stamat/tailwind-merge-php` is installed, conflicting utility classes passed via `class` are resolved in favor of the caller, and conflicting default component classes produce deterministic output. Controlled via `merge_classes` (`'auto'`, `true`, `false`) and a swappable `MavixUi\Support\ClassMerger` contract.
- Added the `$attributes->twClass([...])` macro across all components in place of `->class([...])` (behaves identically to `->class([...])` when the merge package is not installed).
- Updated the live component demo page (`/components-demo`) to rewrite component tags to the configured prefix automatically at render time.
- **Accessibility improvements:**
  - Updated the `success` button variant and upward `stat-card` trend color to `emerald-700` (raising contrast from 3.7:1 to 5.4:1).
  - Updated `progress` bar colors to meet at least 3:1 contrast against the track, and ensured progress bars always have an accessible name via the new `progress` translation key.
  - Added a `label` prop to `modal` and `drawer` so titleless dialogs always receive an `aria-label` (falling back to `name`).
  - Marked unnamed `avatar` instances as decorative (`aria-hidden="true"`) instead of exposing `role="img"` without an accessible name.
  - Changed disabled pagination controls from `<span aria-label>` to `<a role="link" aria-disabled="true">`.
  - Moved the `combobox` empty-results message outside the `listbox` element (`role="status"`).
  - Raised contrast for input placeholders, interactive icons, and empty date-picker trigger text to at least 4.5:1.
- **Browser and contrast test suites:** Added a Playwright + axe-core browser test suite (119 tests across LTR/RTL and light/dark modes), a Blade fixture generator (`composer fixtures`), a WCAG color contrast audit script (`npm run audit:contrast`), and a browser CI workflow.
- Added Pest tests covering localization synchronization, class merging (with and without `stamat/tailwind-merge-php`), component prefixes, internal namespace isolation, accessibility semantics, and package conventions.

## 1.0.0

- Initial release with 26 UI components, 11 form components, and the `layouts/guest` layout.
- Added RTL, dark mode, accessibility, and Livewire support.
- Added the `mavix-ui:install` command, publishable package files, and a component demo page.
