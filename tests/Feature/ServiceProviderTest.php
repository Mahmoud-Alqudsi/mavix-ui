<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

it('merges the default configuration', function () {
    expect(config('mavix-ui.rtl_locales'))->toContain('ar')
        ->and(config('mavix-ui.pagination.default'))->toBeFalse()
        ->and(config('mavix-ui.vite'))->toBe(['resources/css/app.css', 'resources/js/app.js'])
        ->and(config('mavix-ui.prefix'))->toBeNull()
        ->and(config('mavix-ui.merge_classes'))->toBe('auto');
});

it('resolves package components without publishing anything', function () {
    $this->blade('<x-ui.button>تجربة</x-ui.button>')->assertSee('تجربة');
    $this->blade('<x-forms.input name="q" />')->assertSee('id="input-q"', false);
});

it('loads the package view namespace', function () {
    expect(view()->exists('mavix-ui::demo'))->toBeTrue()
        ->and(view()->exists('mavix-ui::pagination'))->toBeTrue();
});

it('registers the install command', function () {
    expect(array_keys(Artisan::all()))->toContain('mavix-ui:install');
});

it('does not expose the demo page unless it is enabled', function () {
    expect(Route::has('mavix-ui.demo'))->toBeFalse();
});
