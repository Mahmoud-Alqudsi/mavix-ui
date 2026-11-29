{{--
|--------------------------------------------------------------------------
| forms/rating — star rating
|--------------------------------------------------------------------------
| Props:
|   name, id, label, hint, required, disabled, wrapperClass
|   max      : number of stars (1–10, defaults to 5)
|   value    : current rating (restored from old())
|   readonly : display-only mode (role="img" with an accessible label such as "Rated 4 out of 5")
|   size     : sm | md | lg
| Interactive mode is built on real radio inputs: keyboard arrows, form submission, and screen readers work natively.
| Example: <x-forms.rating name="rating" label="Rate the service" :value="4" />
|          <x-forms.rating :value="3.0" readonly />
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'max' => 5,
    'value' => null,
    'readonly' => false,
    'size' => 'md',
    'required' => false,
    'disabled' => false,
    'wrapperClass' => null,
])

@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;

    $max = max(1, min(10, (int) $max));

    $key = $name ? trim(str_replace(['[', ']'], ['.', ''], $name), '.') : null;
    $id ??= $key ? 'rating-'.str_replace('.', '-', $key) : 'rating-'.\Illuminate\Support\Str::random(6);

    $hasError = $key && $errors->has($key);
    $current = max(0, min($max, (int) round((float) ($key ? old($key, $value) : $value))));

    $iconSize = match ($size) {
        'sm' => 'size-5',
        'lg' => 'size-8',
        default => 'size-6',
    };

    $filled = 'fill-current text-amber-600 dark:text-amber-400';
    $empty = 'text-slate-500 dark:text-slate-400';

    $describedBy = collect([$hasError ? "{$id}-error" : null, ($hint && ! $hasError) ? "{$id}-hint" : null])
        ->filter()->implode(' ');
@endphp

<div @class(['w-full', $wrapperClass])>
    @if ($label)
        <p id="{{ $id }}-label" class="mb-1.5 text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ $label }}@if ($required)<span class="ms-0.5 text-red-600 dark:text-red-400" aria-hidden="true">*</span>@endif
        </p>
    @endif

    @if ($readonly)
        <div role="img" aria-label="{{ __('mavix-ui::messages.rating_value', ['value' => $current, 'max' => $max]) }}"
             {{ $attributes->twClass('inline-flex items-center gap-0.5') }}>
            @for ($star = 1; $star <= $max; $star++)
                <x-mavix-ui::ui.icon name="star" :size="$iconSize" :class="$star <= $current ? $filled : $empty" />
            @endfor
        </div>
    @else
        <div role="radiogroup"
             @if ($label) aria-labelledby="{{ $id }}-label" @endif
             @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
             @if ($hasError) aria-invalid="true" @endif
             x-data="{ selected: @js($current), hover: 0 }"
             x-on:mouseleave="hover = 0"
             {{ $attributes->twClass('inline-flex items-center gap-0.5') }}>
            @for ($star = 1; $star <= $max; $star++)
                <label class="cursor-pointer" x-on:mouseenter="hover = {{ $star }}">
                    <input type="radio" class="peer sr-only"
                           @if ($star === 1) id="{{ $id }}" @endif
                           name="{{ $name }}" value="{{ $star }}"
                           aria-label="{{ __('mavix-ui::messages.rating_option', ['value' => $star, 'max' => $max]) }}"
                           x-on:change="selected = {{ $star }}"
                           @checked($current === $star)
                           @disabled($disabled)
                           @if ($required && $star === 1) required @endif>
                    <span class="block rounded peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 peer-focus-visible:ring-offset-1 dark:peer-focus-visible:ring-offset-slate-900">
                        <x-mavix-ui::ui.icon name="star" :size="$iconSize"
                            x-bind:class="(hover || selected) >= {{ $star }} ? @js($filled) : @js($empty)" />
                    </span>
                </label>
            @endfor
        </div>
    @endif

    @if ($key)
        @error($key)
            <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint && ! $hasError)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
