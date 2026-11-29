# Contributing to Mavix UI

Thank you for your interest in contributing! Contributions are welcome, including bug fixes, accessibility improvements, new components, and documentation updates.

## Local setup

```bash
git clone https://github.com/Mahmoud-Alqudsi/mavix-ui.git
cd mavix-ui
composer install
composer test
```

## Component authoring guidelines

- Keep each component in a single self-contained file under `resources/components/{ui,forms,layouts}`, starting with an English Blade comment documenting its **props**, **slots**, and **usage examples**.
- Place `@props` first, followed by an `@php` block for logic, and then the HTML markup.
- **RTL support:** Use logical Tailwind utilities only (`ps-*`, `pe-*`, `ms-*`, `me-*`, `start-*`, `end-*`, `text-start`) and avoid physical utilities (`pl-*`, `pr-*`, `ml-*`, `mr-*`, `left-*`, `right-*`). Use `rtl:` modifiers when directional transforms or icons need mirroring.
- **Dark mode:** Every color or surface utility should include an appropriate `dark:` counterpart.
- **Accessibility:** Include proper ARIA roles and attributes, `focus-visible:ring-*` keyboard focus indicators, and `motion-reduce:` variants for animations. Use `focus-visible:outline-hidden` instead of `outline-none`.
- **Static Tailwind class names:** Never construct Tailwind class names dynamically (e.g. `bg-{$color}-500`); write full class strings inside a `match()` expression so Tailwind can scan them.
- **Class merging:** Merge classes using `$attributes->twClass([...])` rather than `->class([...])`. It behaves like `class` by default and resolves caller class conflicts when `stamat/tailwind-merge-php` is installed (enforced by `ConventionsTest`).
- **Internal component references:** Reference sibling package components via the private internal namespace (`<x-mavix-ui::ui.icon>`, `<x-mavix-ui::forms.label>`) rather than public tags (`<x-ui.icon>`). Keep usage examples inside `{{-- --}}` comments in the default public syntax.
- **Unique file names:** Component file names must be unique across `ui/`, `forms/`, and `layouts/` so flat prefixed tags (`<x-mui::button>`) never collide.
- Rely on JavaScript (Alpine.js) only where interactive behavior requires it.
- **No hard-coded UI strings:** Every user-facing or screen-reader default string must come from `lang/*/messages.php` via `__('mavix-ui::messages.key')`. Default the prop to `null` in `@props` and resolve it with `$prop ??= __('mavix-ui::messages.key')` in the `@php` block. Add new keys to both `lang/ar/messages.php` and `lang/en/messages.php` (verified by `LocalizationTest`).

## Tests

Every new component or behavior should have Pest test coverage under `tests/Feature/Components` covering default classes, variants, ARIA attributes, and edge cases. Run `composer test` before opening a pull request.

## Browser tests

Any interactive component (using Alpine.js) requires:
1. A fixture page in `tests/Feature/Browser/FixturesTest.php`
2. A Playwright spec (`*.spec.js`) in `tests/Browser` covering keyboard interaction, ARIA state, and RTL behavior
3. An accessibility scenario in `tests/Browser/a11y.spec.js`

Run the browser suite with `npm run browser`. Whenever you change component colors, verify contrast with `npm run audit:contrast`.

## Pull requests

1. Create a branch from `main` with a clear name (such as `feat/rating` or `fix/modal-focus`).
2. Keep pull requests focused and explain **why** the change is needed, not just what changed.
3. Update `CHANGELOG.md` and the component's header documentation (and `README.md` if adding a new component).
4. Ensure all CI checks pass.

## Releases (for maintainers)

We follow [Semantic Versioning](https://semver.org/):

```bash
# Update CHANGELOG.md, then:
git tag v1.2.0
git push origin main --tags
```

Packagist picks up new tags automatically via the repository webhook.
