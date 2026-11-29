<?php

$columns = "[['key' => 'name', 'label' => 'Name', 'sortable' => true], ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'variants' => ['active' => 'success']]]";
$rows = "[['id' => 1, 'name' => 'Alice', 'status' => 'active', 'secret' => 'hunter2'], ['id' => 2, 'name' => 'Bob', 'status' => 'pending', 'secret' => 'hunter3']]";

it('sends only the declared columns and the row key to the browser', function () use ($columns, $rows) {
    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" />")
        ->assertSee('Alice')
        ->assertSee('Bob')
        ->assertDontSee('hunter2')
        ->assertDontSee('hunter3');
});

it('accepts models and objects through toArray and array casting', function () use ($columns) {
    $model = new class
    {
        public function toArray(): array
        {
            return ['id' => 9, 'name' => 'Carol', 'status' => 'active', 'password' => 'x-hidden'];
        }
    };

    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"\$rows\" />", ['rows' => collect([$model, (object) ['id' => 10, 'name' => 'Dave', 'status' => 'pending']])])
        ->assertSee('Carol')
        ->assertSee('Dave')
        ->assertDontSee('x-hidden');
});

it('renders the search box, sort buttons and pagination controls', function () use ($columns, $rows) {
    app()->setLocale('en');

    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" caption=\"Users\" />")
        ->assertSee('type="search"', false)
        ->assertSee('role="search"', false)
        ->assertSee('<caption class="sr-only">Users</caption>', false)
        ->assertSee('aria-label="Previous"', false)
        ->assertSee('aria-label="Next"', false)
        ->assertSee('Rows per page')
        ->assertSee('Sort by :column');
});

it('can hide the search box', function () use ($columns, $rows) {
    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" :searchable=\"false\" />")
        ->assertDontSee('type="search"', false);
});

it('adds a selection column, bulk slot and hidden inputs only when selectable', function () use ($columns, $rows) {
    app()->setLocale('en');

    $selectable = (string) $this->blade("<x-ui.data-table name=\"users\" selectable :columns=\"{$columns}\" :rows=\"{$rows}\"><x-slot:bulk>BULK-ACTION</x-slot:bulk></x-ui.data-table>");

    expect($selectable)->toContain('aria-label="Select all rows on this page"')
        ->and($selectable)->toContain('name="users[]"')
        ->and($selectable)->toContain('BULK-ACTION')
        ->and($selectable)->toContain('colspan="3"');

    $plain = (string) $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" />");

    expect($plain)->not->toContain('Select all rows')
        ->and($plain)->not->toContain('users[]')
        ->and($plain)->toContain('colspan="2"');
});

it('renders the actions slot and widens the empty-state cell', function () use ($columns, $rows) {
    app()->setLocale('en');

    $html = (string) $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\"><x-slot:actions><a x-bind:href=\"'/users/' + row.id\">VIEW</a></x-slot:actions></x-ui.data-table>");

    expect($html)->toContain('VIEW')
        ->and($html)->toContain('colspan="3"')
        ->and($html)->toContain('<span class="sr-only">Actions</span>');
});

it('normalises the page size options to include the current page size', function () use ($columns, $rows) {
    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" :per-page=\"5\" :page-sizes=\"[10, 25]\" />")
        ->assertSee('[5,10,25]');
});

it('ships the badge palette and keeps dark variants', function () use ($columns, $rows) {
    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" />")
        ->assertSee('bg-emerald-50')
        ->assertSee('dark:bg-slate-900', false);
});

it('translates its labels with the application locale', function () use ($columns, $rows) {
    app()->setLocale('en');
    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" />")->assertSee('Search the table', false);

    app()->setLocale('ar');
    $this->blade("<x-ui.data-table :columns=\"{$columns}\" :rows=\"{$rows}\" />")->assertSee('ابحث في الجدول', false);
});
