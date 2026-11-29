{{--
|--------------------------------------------------------------------------
| ui/sidebar-link — sidebar navigation link (used inside layouts/app)
|--------------------------------------------------------------------------
| Props:
|   href   : destination URL
|   active : highlight as active; detected automatically from the current URL (including nested paths)
|   icon   : icon name from ui/icon
| The link label is the default slot; when collapsed it stays available to screen readers and as a title tooltip.
| Example: <x-ui.sidebar-link href="/users" icon="user">Users</x-ui.sidebar-link>
--}}
@props(['href' => '#', 'active' => null, 'icon' => null])

@php
    $current = rtrim(url()->current(), '/');
    $target = rtrim(url($href), '/');
    $root = rtrim(url('/'), '/');

    $active ??= $href !== '#' && ($current === $target || ($target !== $root && str_starts_with($current.'/', $target.'/')));

    // Outside layouts/app there is no `expanded` variable, so treat the sidebar as expanded.
    $expanded = "(typeof expanded === 'undefined' || expanded)";
@endphp

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
   x-bind:title="{{ $expanded }} ? null : $el.textContent.trim()"
   {{ $attributes->twClass([
       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
       'focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500',
       'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' => $active,
       'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' => ! $active,
   ]) }}>
    @if ($icon)
        <x-mavix-ui::ui.icon :name="$icon" />
    @endif

    <span x-bind:class="{{ $expanded }} ? '' : 'sr-only'" class="truncate">{{ $slot }}</span>
</a>
