{{--
|--------------------------------------------------------------------------
| forms/otp-input — one-time verification code input (separate boxes)
|--------------------------------------------------------------------------
| Props:
|   name, id, label, hint, value, required, disabled, wrapperClass
|   length     : number of boxes (1–12, defaults to 6)
|   type       : numeric (default) | alphanumeric
|   autosubmit : submit the enclosing form automatically once all boxes are filled
| Behavior: auto-advances to the next box, Backspace moves back, Left/Right arrows navigate,
|   pasting a full code distributes across boxes, and autocomplete="one-time-code" enables SMS autofill.
| Value is submitted via a hidden input named `name`, and an `otp-complete` event is dispatched on completion.
| Boxes always stay left-to-right (LTR), even on RTL pages, because code digits are read left to right.
| Example: <x-forms.otp-input name="code" label="Verification code" autosubmit />
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'length' => 6,
    'type' => 'numeric',
    'value' => null,
    'autosubmit' => false,
    'required' => false,
    'disabled' => false,
    'wrapperClass' => null,
])

@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;

    $length = max(1, min(12, (int) $length));
    $numeric = $type !== 'alphanumeric';

    $key = $name ? trim(str_replace(['[', ']'], ['.', ''], $name), '.') : null;
    $id ??= $key ? 'otp-'.str_replace('.', '-', $key) : 'otp-'.\Illuminate\Support\Str::random(6);

    $hasError = $key && $errors->has($key);
    $current = (string) ($key ? old($key, $value) : $value);

    $chars = array_pad(array_slice(preg_split('//u', $current, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, $length), $length, '');

    $describedBy = collect([$hasError ? "{$id}-error" : null, ($hint && ! $hasError) ? "{$id}-hint" : null])
        ->filter()->implode(' ');

    $digitClass = [
        'size-11 rounded-lg border bg-white text-center text-lg font-semibold text-slate-900 shadow-xs transition-colors',
        'focus-visible:outline-hidden focus-visible:ring-2',
        'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:opacity-60',
        'dark:bg-slate-900 dark:text-slate-100',
        $hasError
            ? 'border-red-500 focus-visible:ring-red-500/40 dark:border-red-400'
            : 'border-slate-300 focus-visible:border-brand-500 focus-visible:ring-brand-500/40 dark:border-slate-700 dark:focus-visible:border-brand-400',
    ];
@endphp

<div @class(['w-full', $wrapperClass])
     x-data="{
         length: @js($length),
         chars: @js($chars),
         pattern: new RegExp(@js($numeric ? '^[0-9]$' : '^[A-Za-z0-9]$')),
         name: @js($name),
         autosubmit: @js((bool) $autosubmit),
         init() {
             this.$watch('value', (value) => {
                 if (value.length !== this.length) return;
                 this.$dispatch('otp-complete', { name: this.name, value: value });
                 if (this.autosubmit) this.$el.closest('form')?.requestSubmit();
             });
         },
         get value() { return this.chars.join(''); },
         focusAt(index) {
             const element = this.$refs['digit' + index];
             if (element) { element.focus(); element.select(); }
         },
         type(index, event) {
             const character = event.target.value.slice(-1);
             if (character && this.pattern.test(character)) {
                 this.chars[index] = character;
                 event.target.value = character;
                 if (index < this.length - 1) this.focusAt(index + 1);
             } else {
                 this.chars[index] = '';
                 event.target.value = '';
             }
         },
         back(index, event) {
             if (event.key === 'Backspace' && this.chars[index] === '' && index > 0) {
                 event.preventDefault();
                 this.chars[index - 1] = '';
                 this.focusAt(index - 1);
             }
         },
         paste(index, event) {
             event.preventDefault();
             const text = (event.clipboardData || window.clipboardData).getData('text');
             const accepted = [...text].filter((character) => this.pattern.test(character)).slice(0, this.length - index);
             accepted.forEach((character, offset) => { this.chars[index + offset] = character; });
             this.focusAt(Math.min(index + accepted.length, this.length - 1));
         },
     }">
    @if ($label)
        <p id="{{ $id }}-label" class="mb-1.5 text-sm font-medium text-slate-700 dark:text-slate-200">
            <label for="{{ $id }}">{{ $label }}</label>@if ($required)<span class="ms-0.5 text-red-600 dark:text-red-400" aria-hidden="true">*</span>@endif
        </p>
    @endif

    <div role="group" dir="ltr" class="flex flex-wrap gap-2"
         @if ($label) aria-labelledby="{{ $id }}-label" @endif
         @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        @for ($index = 0; $index < $length; $index++)
            <input type="text" x-ref="digit{{ $index }}"
                   @if ($index === 0) id="{{ $id }}" @endif
                   inputmode="{{ $numeric ? 'numeric' : 'text' }}" maxlength="1"
                   autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}"
                   aria-label="{{ __('mavix-ui::messages.otp_digit', ['index' => $index + 1, 'total' => $length]) }}"
                   @if ($hasError) aria-invalid="true" @endif
                   @if ($disabled) disabled @endif
                   value="{{ $chars[$index] }}"
                   x-bind:value="chars[{{ $index }}]"
                   x-on:input="type({{ $index }}, $event)"
                   x-on:keydown="back({{ $index }}, $event)"
                   x-on:keydown.arrow-left.prevent="focusAt({{ max(0, $index - 1) }})"
                   x-on:keydown.arrow-right.prevent="focusAt({{ min($length - 1, $index + 1) }})"
                   x-on:paste="paste({{ $index }}, $event)"
                   x-on:focus="$el.select()"
                   @class($digitClass)>
        @endfor
    </div>

    <input type="hidden" name="{{ $name }}" value="{{ $current }}" x-bind:value="value">

    @if ($key)
        @error($key)
            <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint && ! $hasError)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
