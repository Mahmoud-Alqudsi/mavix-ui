{{--
|--------------------------------------------------------------------------
| forms/range — range slider
|--------------------------------------------------------------------------
| Props:
|   name, id, label, hint, required, disabled, wrapperClass
|   min, max, step : bounds and step increment (0 / 100 / 1)
|   value          : current value (defaults to min; restored from old())
|   unit           : suffix displayed next to the value (e.g. "%" or "km")
|   showValue      : show the live value next to the label (defaults to true)
| Native input[type=range]: full keyboard and screen-reader support, and follows RTL automatically.
| Example: <x-forms.range name="volume" label="Volume" :value="40" unit="%" />
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'min' => 0,
    'max' => 100,
    'step' => 1,
    'value' => null,
    'unit' => '',
    'showValue' => true,
    'required' => false,
    'disabled' => false,
    'wrapperClass' => null,
])

@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;

    $key = $name ? trim(str_replace(['[', ']'], ['.', ''], $name), '.') : null;
    $id ??= $key ? 'range-'.str_replace('.', '-', $key) : 'range-'.\Illuminate\Support\Str::random(6);

    $hasError = $key && $errors->has($key);
    $current = (float) ($key ? old($key, $value ?? $min) : ($value ?? $min));

    $describedBy = collect([$hasError ? "{$id}-error" : null, ($hint && ! $hasError) ? "{$id}-hint" : null])
        ->filter()->implode(' ');
@endphp

<div @class(['w-full', $wrapperClass]) x-data="{ value: @js($current), unit: @js((string) $unit) }">
    @if ($label || $showValue)
        <div class="mb-1.5 flex items-center justify-between gap-3">
            @if ($label)
                <x-mavix-ui::forms.label :for="$id" :required="$required">{{ $label }}</x-mavix-ui::forms.label>
            @endif

            @if ($showValue)
                <output for="{{ $id }}" class="ms-auto text-sm font-medium tabular-nums text-slate-700 dark:text-slate-200"
                        x-text="value + unit">{{ $current + 0 }}{{ $unit }}</output>
            @endif
        </div>
    @endif

    <input type="range" id="{{ $id }}" name="{{ $name }}"
           min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ $current + 0 }}"
           x-model.number="value" x-bind:aria-valuetext="value + unit"
           @if ($required) required @endif
           @if ($disabled) disabled @endif
           @if ($hasError) aria-invalid="true" @endif
           @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
           {{ $attributes->twClass('h-6 w-full cursor-pointer rounded-full accent-brand-600 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500/40 disabled:cursor-not-allowed disabled:opacity-60 dark:accent-brand-500') }}>

    @if ($key)
        @error($key)
            <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint && ! $hasError)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
