<?php

it('renders a popover as a disclosure with a wired trigger', function () {
    $html = (string) $this->blade('<x-ui.popover><x-slot:trigger><button>Open</button></x-slot:trigger> CONTENT</x-ui.popover>');

    expect($html)->toContain('Open')
        ->and($html)->toContain('CONTENT')
        ->and($html)->toContain("setAttribute('aria-controls'")
        ->and($html)->toContain("setAttribute('aria-expanded'")
        ->and($html)->toContain('x-on:keydown.escape')
        ->and($html)->toContain('x-on:click.outside')
        ->and($html)->toContain('x-on:focusin.window')
        ->and($html)->toMatch('/id="popover-[A-Za-z0-9]{6}"/');
});

it('aligns and places the popover on logical edges', function () {
    $end = (string) $this->blade('<x-ui.popover align="end" side="top"><x-slot:trigger><button>t</button></x-slot:trigger> x</x-ui.popover>');

    expect($end)->toContain('end-0')->toContain('bottom-full');

    $start = (string) $this->blade('<x-ui.popover><x-slot:trigger><button>t</button></x-slot:trigger> x</x-ui.popover>');

    expect($start)->toContain('start-0')->toContain('top-full');
});

it('gives a labelled popover a group role', function () {
    $this->blade('<x-ui.popover label="Details"><x-slot:trigger><button>t</button></x-slot:trigger> x</x-ui.popover>')
        ->assertSee('role="group"', false)
        ->assertSee('aria-label="Details"', false);
});

it('renders the command palette as a modal combobox listening for its own event', function () {
    app()->setLocale('en');

    $html = (string) $this->blade('<x-ui.command-palette name="app" :items="[[\'label\' => \'Profile\', \'group\' => \'Go\', \'href\' => \'/profile\'], [\'label\' => \'\']]" />');

    expect($html)->toContain('role="dialog"')
        ->and($html)->toContain('aria-modal="true"')
        ->and($html)->toContain('aria-label="Command palette"')
        ->and($html)->toContain('x-on:open-command-palette-app.window')
        ->and($html)->toContain('x-on:close-command-palette-app.window')
        ->and($html)->toContain('role="combobox"')
        ->and($html)->toContain('role="listbox"')
        ->and($html)->toContain('placeholder="Type a command or search…"')
        ->and($html)->toContain('Use the arrow keys to move and Enter to run')
        ->and($html)->toContain('Profile')
        ->and($html)->toContain('x-trap.noscroll="show"');
});

it('drops palette items without a label and lets the shortcut be disabled', function () {
    $html = (string) $this->blade('<x-ui.command-palette :shortcut="null" :items="[[\'label\' => \'\'], [\'href\' => \'/forbidden-path\'], [\'label\' => \'Keep\']]" />');

    expect($html)->toContain('Keep')
        ->and($html)->toContain('shortcut: null')
        ->and($html)->not->toContain('/forbidden-path');
});

it('renders a timeline with semantic time elements and no connector after the last item', function () {
    $html = (string) $this->blade('<x-ui.timeline><x-ui.timeline-item title="Created" time="1h ago" datetime="2026-11-01T10:00" variant="success" icon="check">Done</x-ui.timeline-item><x-ui.timeline-item title="Reviewed" /></x-ui.timeline>');

    expect($html)->toContain('<ol')
        ->and($html)->toContain('<time datetime="2026-11-01T10:00"')
        ->and($html)->toContain('1h ago')
        ->and($html)->toContain('<svg')
        ->and($html)->toContain('bg-emerald-100')
        ->and($html)->toContain('group-last:hidden')
        ->and(substr_count($html, '<li'))->toBe(2);
});

it('renders a timeline item dot when no icon is given', function () {
    $this->blade('<x-ui.timeline-item title="Plain" />')->assertSee('rounded-full bg-current', false);
});

it('stacks avatars and summarises the rest', function () {
    app()->setLocale('en');

    $users = "[['name' => 'Sara Ahmed'], ['name' => 'Khaled Ali'], ['name' => 'Noura Saad'], ['name' => 'Yaser Hassan'], ['name' => 'Layla Murad']]";

    $html = (string) $this->blade("<x-ui.avatar-group :users=\"{$users}\" :max=\"3\" />");

    expect($html)->toContain('role="group"')
        ->and($html)->toContain('aria-label="Team members"')
        ->and($html)->toContain('+2')
        ->and($html)->toContain('aria-label="2 more"')
        ->and($html)->toContain('-ms-2')
        ->and(substr_count($html, 'role="img"'))->toBe(4);
});

it('shows no counter when every avatar fits', function () {
    $this->blade('<x-ui.avatar-group :users="[[\'name\' => \'A B\']]" />')
        ->assertDontSee('more')
        ->assertDontSee('+');
});
