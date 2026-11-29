{{--
|--------------------------------------------------------------------------
| forms/radio-group — radio option group with a shared label and error
|--------------------------------------------------------------------------
| Props:
|   name, id, label, hint, value, required, disabled, wrapperClass
|   options : [value => label] or [value => ['label' => 'Text', 'hint' => 'Description']]
|   inline  : display options on a single horizontal row
| Uses role="radiogroup" linked to the label; arrow-key navigation is native in the browser.
| Example: <x-forms.radio-group name="plan" label="Plan" :options="['free' => 'Free', 'pro' => ['label' => 'Pro', 'hint' => '$9/month']]" />
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'options' => [],
    'value' => null,
    'required' => false,
    'disabled' => false,
    'inline' => false,
    'wrapperClass' => null,
])

@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;

    $key = $name ? trim(str_replace(['[', ']'], ['.', ''], $name), '.') : null;
    $id ??= $key ? 'radio-group-'.str_replace('.', '-', $key) : 'radio-group-'.\Illuminate\Support\Str::random(6);

    $hasError = $key && $errors->has($key);
    $current = (string) ($key ? old($key, $value) : $value);

    $describedBy = collect([$hasError ? "{$id}-error" : null, ($hint && ! $hasError) ? "{$id}-hint" : null])
        ->filter()->implode(' ');
@endphp

<div @class(['w-full', $wrapperClass])>
    @if ($label)
        <p id="{{ $id }}-label" class="mb-2 text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ $label }}@if ($required)<span class="ms-0.5 text-red-600 dark:text-red-400" aria-hidden="true">*</span>@endif
        </p>
    @endif

    <div role="radiogroup"
         @if ($label) aria-labelledby="{{ $id }}-label" @endif
         @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
         @if ($hasError) aria-invalid="true" @endif
         @if ($required) aria-required="true" @endif
         {{ $attributes->twClass(['flex gap-3', 'flex-col' => ! $inline, 'flex-row flex-wrap gap-x-6' => $inline]) }}>
        @foreach ($options as $optionValue => $option)
            @php
                $optionLabel = is_array($option) ? ($option['label'] ?? $optionValue) : $option;
                $optionHint = is_array($option) ? ($option['hint'] ?? null) : null;
            @endphp

            <x-mavix-ui::forms.radio :name="$name" :value="(string) $optionValue" :label="$optionLabel" :hint="$optionHint"
                                     :checked="$current === (string) $optionValue" :disabled="$disabled" :show-error="false" />
        @endforeach
    </div>

    @if ($key)
        @error($key)
            <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint && ! $hasError)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
