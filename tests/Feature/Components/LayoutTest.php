<?php

use Illuminate\Http\Request;

it('marks the current sidebar link and keeps others plain', function () {
    $this->blade('<x-ui.sidebar-link href="/" icon="home">Home</x-ui.sidebar-link>')
        ->assertSee('aria-current="page"', false);

    $this->blade('<x-ui.sidebar-link href="/users" icon="user">Users</x-ui.sidebar-link>')
        ->assertDontSee('aria-current', false);
});

it('treats nested paths as active without matching similar prefixes', function () {
    app('url')->setRequest(Request::create('/users/5'));

    $this->blade('<x-ui.sidebar-link href="/users">A</x-ui.sidebar-link>')->assertSee('aria-current="page"', false);
    $this->blade('<x-ui.sidebar-link href="/user">B</x-ui.sidebar-link>')->assertDontSee('aria-current', false);
    $this->blade('<x-ui.sidebar-link href="/">C</x-ui.sidebar-link>')->assertDontSee('aria-current', false);
    $this->blade('<x-ui.sidebar-link href="/users" :active="false">D</x-ui.sidebar-link>')->assertDontSee('aria-current', false);
});

it('keeps sidebar labels available to assistive technology when collapsed', function () {
    $this->blade('<x-ui.sidebar-link href="/users">Users</x-ui.sidebar-link>')
        ->assertSee("'sr-only'", false)
        ->assertSee('Users');
});

it('renders the dashboard shell with landmarks, skip link and slots', function () {
    app()->setLocale('en');

    $this->withoutVite()
        ->blade('<x-layouts.app title="Dash"><x-slot:brand>BRAND</x-slot:brand><x-slot:sidebar>SIDE-LINKS</x-slot:sidebar><x-slot:sidebarFooter>SIDE-FOOT</x-slot:sidebarFooter><x-slot:header>HEAD</x-slot:header><x-slot:topbar>TOP</x-slot:topbar> PAGE-BODY</x-layouts.app>')
        ->assertSee('id="app-sidebar"', false)
        ->assertSee('aria-label="Main navigation"', false)
        ->assertSee('href="#main"', false)
        ->assertSee('Skip to content')
        ->assertSee('<main id="main"', false)
        ->assertSee('BRAND')
        ->assertSee('SIDE-LINKS')
        ->assertSee('SIDE-FOOT')
        ->assertSee('HEAD')
        ->assertSee('TOP')
        ->assertSee('PAGE-BODY')
        ->assertSee('<title>Dash', false)
        ->assertSee('aria-live="polite"', false);
});

it('falls back to the app name as the brand and omits an empty footer', function () {
    config(['app.name' => 'Acme Panel']);

    $html = (string) $this->withoutVite()->blade('<x-layouts.app>x</x-layouts.app>');

    expect($html)->toContain('Acme Panel')
        ->and($html)->not->toContain('shrink-0 border-t border-slate-200 p-3');
});

it('collapses the sidebar with logical, direction-safe classes', function () {
    $html = (string) $this->withoutVite()->blade('<x-layouts.app>x</x-layouts.app>');

    expect($html)->toContain('max-lg:ltr:-translate-x-full')
        ->and($html)->toContain('max-lg:rtl:translate-x-full')
        ->and($html)->toContain('lg:ps-16')
        ->and($html)->toContain('lg:ps-64')
        ->and($html)->toContain('x-trap.noscroll="mobileOpen"');
});

it('builds the guest layout on the shared base document', function () {
    app()->setLocale('ar');

    $this->withoutVite()
        ->blade('<x-layouts.guest title="دخول">BODY</x-layouts.guest>')
        ->assertSee('dir="rtl"', false)
        ->assertSee('lang="ar"', false)
        ->assertSee('BODY')
        ->assertSee('aria-live="polite"', false);
});
