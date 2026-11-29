{{--
|--------------------------------------------------------------------------
| ui/command-palette — quick command and search palette (Ctrl/⌘ + K)
|--------------------------------------------------------------------------
| Props:
|   name        : unique name (defaults to "main") used for open/close events
|   items       : [['label' => 'Profile', 'group' => 'Navigation', 'href' => '/profile',
|                   'event' => 'open-settings', 'hint' => 'G P', 'keywords' => 'account user']]
|                 href: navigates to the URL (allows /, #, http(s) only) — event: dispatches command-palette
|   shortcut    : shortcut key paired with Ctrl/⌘ (defaults to "k"; pass null to disable)
|   placeholder, label : translatable labels
| Open/close from anywhere: $dispatch('open-command-palette-main') and $dispatch('close-command-palette-main')
| Selecting an item with an event dispatches on window:
|   window.addEventListener('command-palette', (e) => console.log(e.detail.name, e.detail.item.event));
| Keyboard: ↑ ↓ navigate, Enter activates, Esc closes. Search matches label, group, and keywords.
| Implements the ARIA Combobox + Listbox pattern inside a focus-trapped dialog.
--}}
@props(['name' => 'main', 'items' => [], 'shortcut', 'placeholder' => null, 'label' => null])

@php
    $placeholder ??= __('mavix-ui::messages.command_placeholder');
    $label ??= __('mavix-ui::messages.command_palette');

    $uid = 'cmd-'.\Illuminate\Support\Str::random(6);
    $shortcutKey = array_key_exists('shortcut', get_defined_vars())
        ? ($shortcut ? strtolower((string) $shortcut) : null)
        : 'k';

    $items = collect($items)->map(fn ($item) => [
        'label' => (string) ($item['label'] ?? ''),
        'group' => (string) ($item['group'] ?? ''),
        'href' => isset($item['href']) ? (string) $item['href'] : null,
        'event' => isset($item['event']) ? (string) $item['event'] : null,
        'hint' => isset($item['hint']) ? (string) $item['hint'] : null,
        'keywords' => (string) ($item['keywords'] ?? ''),
    ])->filter(fn ($item) => $item['label'] !== '')->values()->all();
@endphp

<div x-data="{
         show: false,
         query: '',
         active: 0,
         uid: @js($uid),
         name: @js($name),
         shortcut: @js($shortcutKey),
         items: @js($items),
         get results() {
             const tokens = this.query.trim().toLowerCase().split(/\s+/).filter(Boolean);
             return this.items.filter((item) => {
                 const haystack = (item.label + ' ' + item.group + ' ' + item.keywords).toLowerCase();
                 return tokens.every((token) => haystack.includes(token));
             });
         },
         get ordered() {
             const groups = new Map();
             for (const item of this.results) {
                 if (!groups.has(item.group)) groups.set(item.group, []);
                 groups.get(item.group).push(item);
             }
             return [...groups.values()].flat();
         },
         get rows() {
             const rows = [];
             let lastGroup = null;
             this.ordered.forEach((item, index) => {
                 if (item.group !== lastGroup) {
                     if (item.group) rows.push({ type: 'header', id: 'header-' + rows.length, label: item.group });
                     lastGroup = item.group;
                 }
                 rows.push({ type: 'item', id: 'item-' + index, index: index, item: item });
             });
             return rows;
         },
         init() {
             this.$watch('query', () => { this.active = 0; });
         },
         open() {
             this.show = true;
             this.query = '';
             this.active = 0;
             this.$nextTick(() => this.$refs.input.focus());
         },
         close() { this.show = false; },
         onShortcut(event) {
             if (this.shortcut && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === this.shortcut) {
                 event.preventDefault();
                 this.show ? this.close() : this.open();
             }
         },
         move(step) {
             const total = this.ordered.length;
             if (total === 0) return;
             this.active = (this.active + step + total) % total;
             this.$nextTick(() => document.getElementById(this.uid + '-option-' + this.active)?.scrollIntoView({ block: 'nearest' }));
         },
         run(item) {
             if (!item) return;
             this.close();
             if (item.event) {
                 window.dispatchEvent(new CustomEvent('command-palette', { detail: { name: this.name, item: item } }));
             } else if (item.href && /^(\/|#|https?:\/\/)/.test(item.href)) {
                 window.location.assign(item.href);
             }
         },
     }"
     x-show="show" x-cloak
     x-trap.noscroll="show"
     x-on:open-command-palette-{{ $name }}.window="open()"
     x-on:close-command-palette-{{ $name }}.window="close()"
     x-on:keydown.window="onShortcut($event)"
     x-on:keydown.escape.window="if (show) close()"
     class="fixed inset-0 z-50 flex items-start justify-center px-4 pt-[12vh]"
     role="dialog" aria-modal="true" aria-label="{{ $label }}">

    <div x-show="show" aria-hidden="true" x-on:click="close()"
         x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none"
         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100 motion-reduce:transition-none"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

    <div x-show="show"
         x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none"
         x-transition:enter-start="translate-y-2 opacity-0 scale-95" x-transition:enter-end="translate-y-0 opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100 motion-reduce:transition-none"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         {{ $attributes->twClass('relative w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700') }}>
        <div class="flex items-center gap-3 border-b border-slate-200 px-4 dark:border-slate-800">
            <x-mavix-ui::ui.icon name="magnifying-glass" class="text-slate-500 dark:text-slate-400" />

            <input type="text" x-ref="input" x-model="query" role="combobox" autocomplete="off" spellcheck="false"
                   placeholder="{{ $placeholder }}" aria-label="{{ $label }}"
                   aria-autocomplete="list" aria-controls="{{ $uid }}-listbox" aria-expanded="true"
                   x-bind:aria-activedescendant="ordered.length > 0 ? uid + '-option-' + active : null"
                   x-on:keydown.arrow-down.prevent="move(1)"
                   x-on:keydown.arrow-up.prevent="move(-1)"
                   x-on:keydown.enter.prevent="run(ordered[active])"
                   class="h-12 flex-1 border-0 bg-transparent text-sm text-slate-900 placeholder:text-slate-500 focus:outline-hidden dark:text-slate-100 dark:placeholder:text-slate-400">
        </div>

        <ul x-show="ordered.length > 0" role="listbox" id="{{ $uid }}-listbox" class="max-h-80 overflow-y-auto p-2">
            <template x-for="row in rows" x-bind:key="row.id">
                <li x-bind:role="row.type === 'header' ? 'presentation' : 'option'"
                    x-bind:id="row.type === 'item' ? uid + '-option-' + row.index : null"
                    x-bind:aria-selected="row.type === 'item' ? (row.index === active ? 'true' : 'false') : null"
                    x-on:click="row.type === 'item' && run(row.item)"
                    x-on:mouseenter="row.type === 'item' && (active = row.index)"
                    x-bind:class="row.type === 'header'
                        ? 'px-3 pb-1 pt-3 text-xs font-semibold text-slate-600 dark:text-slate-300'
                        : (row.index === active
                            ? 'flex cursor-pointer items-center justify-between gap-3 rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-700 dark:bg-brand-500/10 dark:text-brand-300'
                            : 'flex cursor-pointer items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-slate-200')">
                    <template x-if="row.type === 'header'"><span x-text="row.label"></span></template>
                    <template x-if="row.type === 'item'">
                        <span class="flex w-full items-center justify-between gap-3">
                            <span x-text="row.item.label" class="truncate"></span>
                            <kbd x-show="row.item.hint" x-text="row.item.hint"
                                 class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 font-sans text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300"></kbd>
                        </span>
                    </template>
                </li>
            </template>
        </ul>

        <p x-show="ordered.length === 0" role="status" class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('mavix-ui::messages.no_results') }}</p>

        <p class="border-t border-slate-200 px-4 py-2 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">{{ __('mavix-ui::messages.command_hint') }}</p>
    </div>
</div>
