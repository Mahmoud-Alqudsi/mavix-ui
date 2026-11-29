# Changelog

Notable changes to Mavix UI are documented here.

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
