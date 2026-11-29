{{--
|--------------------------------------------------------------------------
| layouts/app — dashboard shell: collapsible sidebar + top bar
|--------------------------------------------------------------------------
| Props: title
| Slots:
|   brand         : logo or app name at the top of the sidebar (defaults to config('app.name'))
|   sidebar       : navigation links (use ui/sidebar-link)
|   sidebarFooter : bottom of the sidebar (user, settings, etc.) — tag name: sidebar-footer
|   header        : page title or breadcrumb in the top bar
|   topbar        : top bar actions (search, notifications, user menu)
|   default       : main page content
|
| Behavior:
|   - Desktop: fixed sidebar that collapses to icons, with state saved in localStorage.
|   - Mobile: slide-over drawer with focus trapping, closed with Esc or clicking outside.
|   - Full logical RTL/LTR layout and a keyboard "Skip to content" link.
|
| Example:
|   <x-layouts.app title="Dashboard">
|       <x-slot:sidebar>
|           <x-ui.sidebar-link href="/dashboard" icon="home">Home</x-ui.sidebar-link>
|       </x-slot:sidebar>
|       <x-slot:header><h1 class="text-lg font-semibold">Home</h1></x-slot:header>
|       …
|   </x-layouts.app>
--}}
@props(['title' => null])

@php
    $hasSidebarFooter = isset($sidebarFooter) && $sidebarFooter->isNotEmpty();
@endphp

<x-mavix-ui::layouts.base :title="$title">
    <div x-data="{
             collapsed: false,
             mobileOpen: false,
             desktop: true,
             init() {
                 try { this.collapsed = localStorage.getItem('mavix-ui.sidebar') === 'collapsed'; } catch (error) {}

                 const query = window.matchMedia('(min-width: 1024px)');
                 this.desktop = query.matches;
                 query.addEventListener('change', (event) => {
                     this.desktop = event.matches;
                     if (event.matches) this.mobileOpen = false;
                 });

                 this.$watch('collapsed', (value) => {
                     try { localStorage.setItem('mavix-ui.sidebar', value ? 'collapsed' : 'expanded'); } catch (error) {}
                 });
             },
             get expanded() { return !this.collapsed || this.mobileOpen; },
         }"
         x-on:keydown.escape.window="mobileOpen = false">

        <a href="#main"
           class="sr-only z-[70] rounded-lg bg-white px-4 py-2 text-sm font-medium text-brand-700 shadow-lg focus:not-sr-only focus:fixed focus:start-4 focus:top-4 dark:bg-slate-900 dark:text-brand-300">{{ __('mavix-ui::messages.skip_to_content') }}</a>

        <div x-show="mobileOpen" x-cloak x-transition.opacity aria-hidden="true"
             x-on:click="mobileOpen = false"
             class="fixed inset-0 z-40 bg-slate-900/60 lg:hidden"></div>

        <aside id="app-sidebar"
               x-trap.noscroll="mobileOpen"
               x-bind:inert="!desktop && !mobileOpen"
               x-bind:class="{
                   'max-lg:ltr:-translate-x-full max-lg:rtl:translate-x-full': !mobileOpen,
                   'lg:w-16': collapsed,
                   'lg:w-64': !collapsed,
               }"
               class="fixed inset-y-0 start-0 z-50 flex w-64 flex-col border-e border-slate-200 bg-white transition-all duration-200 motion-reduce:transition-none dark:border-slate-800 dark:bg-slate-900">
            <div class="flex h-16 shrink-0 items-center gap-2 border-b border-slate-200 px-4 dark:border-slate-800"
                 x-bind:class="expanded ? '' : 'justify-center'">
                <div x-show="expanded" class="min-w-0 flex-1 truncate font-semibold text-slate-900 dark:text-slate-100">{{ $brand ?? config('app.name') }}</div>

                <button type="button" x-on:click="collapsed = !collapsed"
                        aria-controls="app-sidebar"
                        x-bind:aria-expanded="collapsed ? 'false' : 'true'"
                        x-bind:aria-label="collapsed ? @js(__('mavix-ui::messages.expand_sidebar')) : @js(__('mavix-ui::messages.collapse_sidebar'))"
                        class="hidden size-9 shrink-0 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 lg:inline-flex dark:text-slate-300 dark:hover:bg-slate-800">
                    <x-mavix-ui::ui.icon name="chevron-double-left" class="rtl:rotate-180" x-show="!collapsed" />
                    <x-mavix-ui::ui.icon name="chevron-double-right" class="rtl:rotate-180" x-show="collapsed" x-cloak />
                </button>

                <button type="button" x-on:click="mobileOpen = false" aria-label="{{ __('mavix-ui::messages.close_menu') }}"
                        class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800">
                    <x-mavix-ui::ui.icon name="x-mark" />
                </button>
            </div>

            <nav aria-label="{{ __('mavix-ui::messages.main_navigation') }}" class="flex-1 space-y-1 overflow-y-auto p-3">
                {{ $sidebar ?? '' }}
            </nav>

            @if ($hasSidebarFooter)
                <div class="shrink-0 border-t border-slate-200 p-3 dark:border-slate-800">{{ $sidebarFooter }}</div>
            @endif
        </aside>

        <div class="flex min-h-screen flex-col transition-[padding] duration-200 motion-reduce:transition-none"
             x-bind:class="collapsed ? 'lg:ps-16' : 'lg:ps-64'">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:px-8 dark:border-slate-800 dark:bg-slate-900/90">
                <button type="button" x-on:click="mobileOpen = true"
                        aria-controls="app-sidebar" x-bind:aria-expanded="mobileOpen ? 'true' : 'false'"
                        aria-label="{{ __('mavix-ui::messages.open_menu') }}"
                        class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800">
                    <x-mavix-ui::ui.icon name="bars-3" />
                </button>

                <div class="min-w-0 flex-1">{{ $header ?? '' }}</div>

                <div class="flex shrink-0 items-center gap-2">
                    {{ $topbar ?? '' }}
                    <x-mavix-ui::ui.theme-toggle />
                </div>
            </header>

            <main id="main" tabindex="-1" class="flex-1 p-4 focus-visible:outline-hidden lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-mavix-ui::layouts.base>
