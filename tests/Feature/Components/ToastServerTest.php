<?php

use MavixUi\Support\Toast;

it('normalizes every accepted shape into a toast list', function () {
    expect(Toast::normalize('Saved'))->toBe([['type' => 'info', 'title' => '', 'message' => 'Saved', 'duration' => null]])
        ->and(Toast::normalize(['type' => 'success', 'message' => 'Done', 'duration' => '3000']))
        ->toBe([['type' => 'success', 'title' => '', 'message' => 'Done', 'duration' => 3000]])
        ->and(Toast::normalize([['message' => 'A'], 'B']))->toHaveCount(2)
        ->and(Toast::normalize(null))->toBe([])
        ->and(Toast::normalize([]))->toBe([])
        ->and(Toast::normalize(''))->toBe([]);
});

it('falls back to info for unknown types and drops empty toasts', function () {
    expect(Toast::normalize(['type' => 'explosive', 'message' => 'x'])[0]['type'])->toBe('info')
        ->and(Toast::normalize([['message' => ''], ['title' => '', 'message' => ''], 42]))->toBe([])
        ->and(Toast::normalize(['title' => 'Only a title'])[0]['title'])->toBe('Only a title')
        ->and(Toast::normalize(['message' => 'x', 'duration' => -5])[0]['duration'])->toBe(0);
});

it('flashes toasts through the redirect macro', function () {
    redirect('/somewhere')->toast('Saved');

    expect(session('toast'))->toBe([['type' => 'success', 'title' => '', 'message' => 'Saved', 'duration' => null]]);
});

it('supports a type, a title and a duration in the macro', function () {
    redirect('/somewhere')->toast('Failed', 'danger', title: 'Error', duration: 8000);

    expect(session('toast'))->toBe([['type' => 'danger', 'title' => 'Error', 'message' => 'Failed', 'duration' => 8000]]);
});

it('accepts a full toast array in the macro', function () {
    redirect('/somewhere')->toast(['type' => 'warning', 'message' => 'Careful']);

    expect(session('toast')[0]['type'])->toBe('warning');
});

it('keeps earlier toasts when more are added', function () {
    redirect('/somewhere')->toast('First')->toast('Second', 'info');
    Toast::danger('Third', 'Oops');

    expect(array_column(session('toast'), 'message'))->toBe(['First', 'Second', 'Third'])
        ->and(session('toast')[2]['title'])->toBe('Oops');
});

it('reads a plain with() flash', function () {
    redirect('/somewhere')->with('toast', ['type' => 'success', 'message' => 'Plain flash']);

    $this->blade('<x-ui.toast />')->assertSee('Plain flash');
});

it('renders flashed toasts into the container for the browser to show', function () {
    session()->flash('toast', [['type' => 'success', 'title' => 'Done', 'message' => 'Saved from server', 'duration' => 0]]);

    $this->blade('<x-ui.toast />')
        ->assertSee('Saved from server')
        ->assertSee('forEach', false);
});

it('has nothing to show when nothing was flashed', function () {
    expect(Toast::normalize(session('toast')))->toBe([]);

    $this->blade('<x-ui.toast />')->assertDontSee('Saved from server');
});

it('treats a zero duration as sticky in the container script', function () {
    $this->blade('<x-ui.toast />')->assertSee('if (duration > 0)', false);
});
