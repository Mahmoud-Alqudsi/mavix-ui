{{--
|--------------------------------------------------------------------------
| ui/data-table — interactive data table (sorting, search, pagination, row selection)
|--------------------------------------------------------------------------
| Runs client-side in Alpine on the passed rows, suited for hundreds to a few thousand rows.
| For very large datasets, use ui/table with ui/pagination and server-side sorting/searching.
|
| Props:
|   columns     : [['key' => 'name', 'label' => 'Name', 'sortable' => true, 'searchable' => true,
|                   'type' => 'text|number|date|boolean|badge', 'align' => 'start|center|end',
|                   'variants' => ['active' => 'success']]]      (variants maps badge value -> variant)
|   rows        : array or Collection of arrays/models; only declared columns + rowKey are sent to the browser.
|   rowKey      : unique row key (defaults to "id")
|   name        : name for hidden selection inputs (name[]) and the data-table-selection event
|   selectable  : show a selection checkbox column (selection persists across pages and search)
|   searchable  : show a search input (searches columns marked searchable)
|   perPage / pageSizes : page size and selectable page size options
|   sortBy / sortDirection : initial sort column and direction
|   caption     : accessible table caption
| Slots:
|   actions : row action cell content; uses the Alpine variable `row`, e.g.
|             <a x-bind:href="'/users/' + row.id">View</a>
|   bulk    : bulk actions shown when rows are selected (`selected` variable is available)
| Example:
|   <x-ui.data-table name="users" selectable caption="Users" :columns="$columns" :rows="$users" />
--}}
@props([
    'columns' => [],
    'rows' => [],
    'rowKey' => 'id',
    'name' => null,
    'selectable' => false,
    'searchable' => true,
    'perPage' => 10,
    'pageSizes' => [10, 25, 50],
    'sortBy' => null,
    'sortDirection' => 'asc',
    'caption' => null,
    'locale' => null,
    'searchPlaceholder' => null,
])

@php
    $searchPlaceholder ??= __('mavix-ui::messages.search_table');
    $locale = str_replace('_', '-', $locale ?: app()->getLocale());

    $columns = collect($columns)->map(fn ($column) => array_merge([
        'key' => null, 'label' => '', 'sortable' => false, 'searchable' => true,
        'type' => 'text', 'align' => 'start', 'variants' => [],
    ], $column))->values()->all();

    // Send only the declared columns (+ rowKey) to the browser, never the entire model.
    $allowed = array_values(array_unique(array_filter([...array_column($columns, 'key'), $rowKey])));

    $rows = collect($rows)
        ->map(fn ($row) => \Illuminate\Support\Arr::only(
            is_array($row) ? $row : (method_exists($row, 'toArray') ? $row->toArray() : (array) $row),
            $allowed
        ))
        ->values()
        ->all();

    $perPage = max(1, (int) $perPage);
    $pageSizes = collect($pageSizes)->push($perPage)->map(fn ($size) => (int) $size)
        ->filter(fn ($size) => $size > 0)->unique()->sort()->values()->all();

    $hasActions = isset($actions) && $actions->isNotEmpty();
    $hasBulk = isset($bulk) && $bulk->isNotEmpty();
    $extraColumns = ($selectable ? 1 : 0) + ($hasActions ? 1 : 0);

    $labels = [
        'search_table' => __('mavix-ui::messages.search_table'),
        'rows_per_page' => __('mavix-ui::messages.rows_per_page'),
        'page_of' => __('mavix-ui::messages.page_of'),
        'sort_by' => __('mavix-ui::messages.sort_by'),
        'results_count' => __('mavix-ui::messages.results_count'),
        'select_row' => __('mavix-ui::messages.select_row'),
        'selected_count' => __('mavix-ui::messages.selected_count'),
        'clear_selection' => __('mavix-ui::messages.clear_selection'),
        'showing' => __('mavix-ui::messages.showing'),
        'no_results' => __('mavix-ui::messages.no_results'),
        'yes' => __('mavix-ui::messages.yes'),
        'no' => __('mavix-ui::messages.no'),
    ];

    $badgeClasses = [
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-400/20',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-600/20 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/30',
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/30',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/30',
        'danger' => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/30',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/30',
    ];

    $checkbox = 'size-4 shrink-0 rounded border border-slate-300 bg-white text-brand-600 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 dark:border-slate-600 dark:bg-slate-900 dark:focus-visible:ring-offset-slate-900';
@endphp

<div x-data="{
         rows: @js($rows),
         columns: @js($columns),
         rowKey: @js($rowKey),
         name: @js($name),
         locale: @js($locale),
         perPage: @js($perPage),
         pageSizes: @js($pageSizes),
         page: 1,
         query: '',
         sortKey: @js($sortBy),
         sortDir: @js($sortDirection === 'desc' ? 'desc' : 'asc'),
         selected: [],
         t: @js($labels),
         badges: @js($badgeClasses),
         collator: null,
         init() {
             this.collator = new Intl.Collator(this.locale, { numeric: true, sensitivity: 'base' });
             this.$watch('query', () => { this.page = 1; });
             this.$watch('perPage', () => { this.page = 1; });
             this.$watch('selected', (value) => this.$dispatch('data-table-selection', { name: this.name, selected: [...value] }));
         },
         fmt(text, vars) {
             return text.replace(/:(\w+)/g, (match, key) => (key in vars ? String(vars[key]) : match));
         },
         keyOf(row) { return String(row[this.rowKey]); },
         rowLabel(row) { return this.columns.length ? (row[this.columns[0].key] ?? '') : ''; },
         get searchableKeys() { return this.columns.filter((column) => column.searchable).map((column) => column.key); },
         get filtered() {
             const query = this.query.trim().toLowerCase();
             if (query === '') return this.rows;
             return this.rows.filter((row) => this.searchableKeys.some((key) => String(row[key] ?? '').toLowerCase().includes(query)));
         },
         get sorted() {
             if (!this.sortKey) return this.filtered;
             const column = this.columns.find((item) => item.key === this.sortKey);
             const direction = this.sortDir === 'desc' ? -1 : 1;
             return [...this.filtered].sort((a, b) => direction * this.compare(a[this.sortKey], b[this.sortKey], column ? column.type : 'text'));
         },
         get pages() { return Math.max(1, Math.ceil(this.sorted.length / this.perPage)); },
         get currentPage() { return Math.min(Math.max(1, this.page), this.pages); },
         get visible() {
             const start = (this.currentPage - 1) * this.perPage;
             return this.sorted.slice(start, start + this.perPage);
         },
         get summary() {
             if (this.sorted.length === 0) return '';
             const from = (this.currentPage - 1) * this.perPage + 1;
             const to = Math.min(this.currentPage * this.perPage, this.sorted.length);
             return this.fmt(this.t.showing, { from: from, to: to, total: this.sorted.length });
         },
         compare(a, b, type) {
             const blank = (value) => value === null || value === undefined || value === '';
             if (blank(a) && blank(b)) return 0;
             if (blank(a)) return 1;
             if (blank(b)) return -1;
             if (type === 'number') return Number(a) - Number(b);
             if (type === 'date') return new Date(a) - new Date(b);
             if (type === 'boolean') return Number(Boolean(a)) - Number(Boolean(b));
             return this.collator.compare(String(a), String(b));
         },
         toggleSort(key) {
             if (this.sortKey !== key) { this.sortKey = key; this.sortDir = 'asc'; }
             else if (this.sortDir === 'asc') { this.sortDir = 'desc'; }
             else { this.sortKey = null; this.sortDir = 'asc'; }
             this.page = 1;
         },
         ariaSort(key) {
             if (this.sortKey !== key) return 'none';
             return this.sortDir === 'desc' ? 'descending' : 'ascending';
         },
         goTo(page) { this.page = Math.min(Math.max(1, page), this.pages); },
         isSelected(row) { return this.selected.includes(this.keyOf(row)); },
         toggleRow(row) {
             const key = this.keyOf(row);
             this.selected = this.selected.includes(key) ? this.selected.filter((item) => item !== key) : [...this.selected, key];
         },
         get pageAllSelected() { return this.visible.length > 0 && this.visible.every((row) => this.isSelected(row)); },
         get pageSomeSelected() { return this.visible.some((row) => this.isSelected(row)); },
         togglePage() {
             const keys = this.visible.map((row) => this.keyOf(row));
             this.selected = this.pageAllSelected
                 ? this.selected.filter((key) => !keys.includes(key))
                 : [...new Set([...this.selected, ...keys])];
         },
         clearSelection() { this.selected = []; },
         format(value, column) {
             if (value === null || value === undefined || value === '') return '';
             if (column.type === 'number') return new Intl.NumberFormat(this.locale).format(Number(value));
             if (column.type === 'date') return new Intl.DateTimeFormat(this.locale, { dateStyle: 'medium' }).format(new Date(value));
             if (column.type === 'boolean') return value ? this.t.yes : this.t.no;
             return String(value);
         },
         alignClass(column) { return { center: 'text-center', end: 'text-end' }[column.align] ?? 'text-start'; },
         badgeClass(column, value) {
             const variants = column.variants || {};
             return this.badges[variants[value] ?? 'neutral'] ?? this.badges.neutral;
         },
     }"
     {{ $attributes->twClass('w-full space-y-3') }}>

    @if ($searchable || $selectable)
        <div class="flex flex-wrap items-center justify-between gap-3">
            @if ($searchable)
                <div role="search" class="relative w-full sm:max-w-xs">
                    <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-slate-500 dark:text-slate-400">
                        <x-mavix-ui::ui.icon name="magnifying-glass" size="size-4" />
                    </span>
                    <input type="search" x-model="query" placeholder="{{ $searchPlaceholder }}" aria-label="{{ $searchPlaceholder }}"
                           class="block w-full rounded-lg border border-slate-300 bg-white py-2 ps-9 pe-3 text-sm text-slate-900 shadow-xs placeholder:text-slate-500 focus-visible:border-brand-500 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-400">
                </div>
            @endif

            @if ($selectable)
                <div x-show="selected.length > 0" x-cloak class="flex flex-wrap items-center gap-3">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200" x-text="fmt(t.selected_count, { count: selected.length })"></span>
                    <button type="button" x-on:click="clearSelection()" x-text="t.clear_selection"
                            class="rounded-md text-sm font-medium text-brand-600 hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-brand-400"></button>
                    @if ($hasBulk)
                        {{ $bulk }}
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="w-full text-start text-sm text-slate-700 dark:text-slate-200">
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif

            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                <tr>
                    @if ($selectable)
                        <th scope="col" class="w-10 px-4 py-3">
                            <input type="checkbox" class="{{ $checkbox }}"
                                   aria-label="{{ __('mavix-ui::messages.select_all_rows') }}"
                                   x-bind:checked="pageAllSelected"
                                   x-effect="$el.indeterminate = pageSomeSelected && !pageAllSelected"
                                   x-on:change="togglePage()">
                        </th>
                    @endif

                    <template x-for="column in columns" x-bind:key="column.key">
                        <th scope="col" class="px-4 py-3" x-bind:class="alignClass(column)"
                            x-bind:aria-sort="column.sortable ? ariaSort(column.key) : null">
                            <template x-if="column.sortable">
                                <button type="button" x-on:click="toggleSort(column.key)"
                                        x-bind:aria-label="fmt(t.sort_by, { column: column.label })"
                                        class="inline-flex items-center gap-1 rounded-md font-semibold hover:text-slate-900 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 dark:hover:text-white">
                                    <span x-text="column.label"></span>
                                    <x-mavix-ui::ui.icon name="chevron-up-down" size="size-4" class="text-slate-400" x-show="sortKey !== column.key" />
                                    <x-mavix-ui::ui.icon name="arrow-up" size="size-4" x-show="sortKey === column.key && sortDir === 'asc'" />
                                    <x-mavix-ui::ui.icon name="arrow-down" size="size-4" x-show="sortKey === column.key && sortDir === 'desc'" />
                                </button>
                            </template>
                            <template x-if="!column.sortable">
                                <span x-text="column.label"></span>
                            </template>
                        </th>
                    </template>

                    @if ($hasActions)
                        <th scope="col" class="px-4 py-3"><span class="sr-only">{{ __('mavix-ui::messages.actions') }}</span></th>
                    @endif
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <template x-for="row in visible" x-bind:key="keyOf(row)">
                    <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50"
                        x-bind:class="isSelected(row) ? 'bg-brand-50 dark:bg-brand-500/10' : ''">
                        @if ($selectable)
                            <td class="w-10 px-4 py-3.5">
                                <input type="checkbox" class="{{ $checkbox }}"
                                       x-bind:checked="isSelected(row)"
                                       x-bind:aria-label="fmt(t.select_row, { label: rowLabel(row) })"
                                       x-on:change="toggleRow(row)">
                            </td>
                        @endif

                        <template x-for="column in columns" x-bind:key="column.key">
                            <td class="px-4 py-3.5" x-bind:class="alignClass(column)">
                                <template x-if="column.type === 'badge'">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                                          x-bind:class="badgeClass(column, row[column.key])" x-text="row[column.key]"></span>
                                </template>
                                <template x-if="column.type !== 'badge'">
                                    <span x-text="format(row[column.key], column)"></span>
                                </template>
                            </td>
                        </template>

                        @if ($hasActions)
                            <td class="px-4 py-3.5 text-end"><div class="inline-flex items-center gap-2">{{ $actions }}</div></td>
                        @endif
                    </tr>
                </template>

                <tr x-show="sorted.length === 0">
                    <td colspan="{{ count($columns) + $extraColumns }}" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400" x-text="t.no_results"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-300">
        <p x-text="summary"></p>

        <div class="flex flex-wrap items-center gap-3">
            <label x-show="pageSizes.length > 1" class="flex items-center gap-2">
                <span>{{ __('mavix-ui::messages.rows_per_page') }}</span>
                <select x-model.number="perPage"
                        class="rounded-lg border border-slate-300 bg-white py-1.5 ps-2 pe-8 text-sm text-slate-900 focus-visible:border-brand-500 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    <template x-for="size in pageSizes" x-bind:key="size">
                        <option x-bind:value="size" x-text="size"></option>
                    </template>
                </select>
            </label>

            <p x-text="fmt(t.page_of, { page: currentPage, pages: pages })"></p>

            <div class="flex items-center gap-1">
                <button type="button" x-on:click="goTo(currentPage - 1)" x-bind:disabled="currentPage <= 1"
                        aria-label="{{ __('mavix-ui::messages.previous') }}"
                        class="inline-flex size-9 items-center justify-center rounded-lg text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-50 dark:text-slate-200 dark:hover:bg-slate-800">
                    <x-mavix-ui::ui.icon name="chevron-left" size="size-4" class="rtl:rotate-180" />
                </button>
                <button type="button" x-on:click="goTo(currentPage + 1)" x-bind:disabled="currentPage >= pages"
                        aria-label="{{ __('mavix-ui::messages.next') }}"
                        class="inline-flex size-9 items-center justify-center rounded-lg text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-50 dark:text-slate-200 dark:hover:bg-slate-800">
                    <x-mavix-ui::ui.icon name="chevron-right" size="size-4" class="rtl:rotate-180" />
                </button>
            </div>
        </div>
    </div>

    <p role="status" class="sr-only" x-text="fmt(t.results_count, { count: sorted.length })"></p>

    @if ($name && $selectable)
        <template x-for="key in selected" x-bind:key="key">
            <input type="hidden" name="{{ $name }}[]" x-bind:value="key">
        </template>
    @endif
</div>
