<?php

it('renders a radio group with one checked option and a single error message', function () {
    $html = (string) $this->withViewErrors(['plan' => 'Pick a plan'])
        ->blade('<x-forms.radio-group name="plan" label="Plan" value="pro" :options="[\'free\' => \'Free\', \'pro\' => [\'label\' => \'Pro\', \'hint\' => \'9 per month\'], \'team\' => \'Team\']" />');

    expect($html)->toContain('role="radiogroup"')
        ->and($html)->toContain('aria-labelledby="radio-group-plan-label"')
        ->and($html)->toContain('aria-invalid="true"')
        ->and($html)->toContain('9 per month')
        ->and(substr_count($html, 'type="radio"'))->toBe(3)
        ->and(substr_count($html, 'checked="checked"'))->toBe(1)
        ->and(substr_count($html, 'Pick a plan'))->toBe(1);
});

it('lays radio options out inline when requested', function () {
    $this->blade('<x-forms.radio-group name="p" inline :options="[\'a\' => \'A\']" />')
        ->assertSee('flex-row', false)
        ->assertDontSee('flex-col', false);
});

it('lets standalone radios and checkboxes hide their own error', function () {
    $this->withViewErrors(['terms' => 'Must accept'])
        ->blade('<x-forms.checkbox name="terms" label="Terms" :show-error="false" />')
        ->assertDontSee('Must accept');

    $this->withViewErrors(['terms' => 'Must accept'])
        ->blade('<x-forms.checkbox name="terms" label="Terms" />')
        ->assertSee('Must accept');
});

it('renders the OTP input with labelled digits and a hidden value', function () {
    app()->setLocale('en');

    $html = (string) $this->blade('<x-forms.otp-input name="code" label="Code" value="123" />');

    expect(substr_count($html, 'maxlength="1"'))->toBe(6)
        ->and($html)->toContain('aria-label="Digit 1 of 6"')
        ->and($html)->toContain('aria-label="Digit 6 of 6"')
        ->and($html)->toContain('autocomplete="one-time-code"')
        ->and($html)->toContain('id="otp-code"')
        ->and($html)->toContain('type="hidden" name="code" value="123"')
        ->and($html)->toContain('inputmode="numeric"')
        ->and($html)->toContain('dir="ltr"')
        ->and($html)->toContain('value="3"');
});

it('supports other OTP lengths and alphanumeric codes, clamped to a sane range', function () {
    $short = (string) $this->blade('<x-forms.otp-input name="c" :length="4" type="alphanumeric" />');
    expect(substr_count($short, 'maxlength="1"'))->toBe(4)->and($short)->toContain('inputmode="text"');

    $huge = (string) $this->blade('<x-forms.otp-input name="c" :length="50" />');
    expect(substr_count($huge, 'maxlength="1"'))->toBe(12);
});

it('flags OTP validation errors', function () {
    $this->withViewErrors(['code' => 'Invalid code'])
        ->blade('<x-forms.otp-input name="code" />')
        ->assertSee('Invalid code')
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="otp-code-error"', false);
});

it('renders the tag input with hidden array inputs, placeholder and announcements', function () {
    app()->setLocale('en');

    $this->blade('<x-forms.tag-input name="tags" label="Tags" :value="[\'laravel\', \'blade\']" :max="3" />')
        ->assertSee('name="tags[]"', false)
        ->assertSee('laravel')
        ->assertSee('placeholder="Add a tag and press Enter"', false)
        ->assertSee('role="status"', false)
        ->assertSee('Remove :tag');
});

it('shows array-style validation errors on the tag input', function () {
    $this->withViewErrors(['tags.0' => 'Tag too long'])
        ->blade('<x-forms.tag-input name="tags[]" />')
        ->assertSee('Tag too long')
        ->assertSee('aria-invalid="true"', false);
});

it('renders an interactive rating as real radios', function () {
    app()->setLocale('en');

    $html = (string) $this->blade('<x-forms.rating name="rating" label="Rate" :value="4" />');

    expect(substr_count($html, 'type="radio"'))->toBe(5)
        ->and(preg_match_all('/<input[^>]*\schecked[\s>]/', $html))->toBe(1)
        ->and($html)->toContain('aria-label="4 of 5"')
        ->and($html)->toContain('role="radiogroup"')
        ->and($html)->toContain('id="rating-rating"');
});

it('renders a read-only rating as a described image', function () {
    app()->setLocale('en');

    $html = (string) $this->blade('<x-forms.rating :value="3" readonly />');

    expect($html)->toContain('role="img"')
        ->and($html)->toContain('aria-label="Rated 3 out of 5"')
        ->and($html)->not->toContain('type="radio"')
        ->and(substr_count($html, 'fill-current'))->toBe(3);
});

it('clamps rating values and star counts', function () {
    app()->setLocale('en');

    $html = (string) $this->blade('<x-forms.rating name="r" :value="99" :max="50" />');

    expect(substr_count($html, 'type="radio"'))->toBe(10)
        ->and(preg_match_all('/<input[^>]*\schecked[\s>]/', $html))->toBe(1)
        ->and($html)->toContain('aria-label="10 of 10"');
});

it('renders a range slider with its live value and unit', function () {
    $html = (string) $this->blade('<x-forms.range name="volume" label="Volume" :min="10" :max="90" :step="5" :value="40" unit="%" />');

    expect($html)->toContain('type="range"')
        ->and($html)->toContain('min="10"')
        ->and($html)->toContain('max="90"')
        ->and($html)->toContain('step="5"')
        ->and($html)->toContain('value="40"')
        ->and($html)->toContain('<output')
        ->and($html)->toContain('40%')
        ->and($html)->toContain('x-bind:aria-valuetext');
});

it('defaults the range to its minimum and can hide the live value', function () {
    $html = (string) $this->blade('<x-forms.range name="r" :min="5" :show-value="false" />');

    expect($html)->toContain('value="5"')->and($html)->not->toContain('<output');
});

it('uses accent colors for the range slider in both themes', function () {
    $this->blade('<x-forms.range name="r" />')
        ->assertSee('accent-brand-600', false)
        ->assertSee('dark:accent-brand-500', false);
});
