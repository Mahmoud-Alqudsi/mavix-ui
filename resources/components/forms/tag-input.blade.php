{{--
|--------------------------------------------------------------------------
| forms/tag-input — tag / chip input
|--------------------------------------------------------------------------
| Props:
|   name, id, label, hint, required, disabled, wrapperClass, placeholder
|   value : initial tags array (restored from old())
|   max   : maximum number of tags (0 = unlimited)
| Behavior: Enter or comma adds a tag, Backspace on an empty input removes the last tag, and pasting
|   comma- or newline-separated text adds multiple tags without duplicates (case-insensitive).
|   Tags are submitted as hidden name[] inputs.
| Accessibility: additions and removals are announced to screen readers.
| Example: <x-forms.tag-input name="tags" label="Tags" :value="['Laravel', 'Blade']" :max="5" />
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'value' => [],
    'max' => 0,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'wrapperClass' => null,
])

@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;

    $placeholder ??= __('mavix-ui::messages.tag_placeholder');

    $key = $name ? trim(str_replace(['[', ']'], ['.', ''], $name), '.') : null;
    $id ??= $key ? 'tags-'.str_replace('.', '-', $key) : 'tags-'.\Illuminate\Support\Str::random(6);

    $hasError = $key && ($errors->has($key) || collect($errors->keys())->contains(fn ($errorKey) => str_starts_with($errorKey, $key.'.')));
    $errorMessage = $key ? ($errors->first($key) ?: $errors->first($key.'.*')) : null;

    $initial = collect($key ? old($key, $value) : $value)
        ->map(fn ($tag) => trim((string) $tag))->filter(fn ($tag) => $tag !== '')->unique()->values()->all();

    $describedBy = collect([$hasError ? "{$id}-error" : null, ($hint && ! $hasError) ? "{$id}-hint" : null])
        ->filter()->implode(' ');

    $labels = [
        'remove' => __('mavix-ui::messages.remove_tag'),
        'added' => __('mavix-ui::messages.tag_added'),
        'removed' => __('mavix-ui::messages.tag_removed'),
    ];

    $boxClass = [
        'flex min-h-11 w-full flex-wrap items-center gap-1.5 rounded-lg border bg-white px-2 py-1.5 shadow-xs transition-colors',
        'focus-within:ring-2',
        'dark:bg-slate-900',
        $hasError
            ? 'border-red-500 focus-within:ring-red-500/40 dark:border-red-400'
            : 'border-slate-300 focus-within:border-brand-500 focus-within:ring-brand-500/40 dark:border-slate-700 dark:focus-within:border-brand-400',
        'opacity-60' => $disabled,
    ];
@endphp

<div @class(['w-full', $wrapperClass])
     x-data="{
         tags: @js($initial),
         draft: '',
         max: @js((int) $max),
         announce: '',
         t: @js($labels),
         fmt(text, vars) {
             return text.replace(/:(\w+)/g, (match, key) => (key in vars ? String(vars[key]) : match));
         },
         add(raw) {
             const parts = String(raw).split(/[,\n]/).map((part) => part.trim()).filter(Boolean);
             for (const tag of parts) {
                 if (this.max > 0 && this.tags.length >= this.max) break;
                 if (this.tags.some((existing) => existing.toLowerCase() === tag.toLowerCase())) continue;
                 this.tags.push(tag);
                 this.announce = this.fmt(this.t.added, { tag: tag });
             }
             this.draft = '';
         },
         remove(index) {
             const [removed] = this.tags.splice(index, 1);
             this.announce = this.fmt(this.t.removed, { tag: removed });
             this.$refs.input.focus();
         },
         keydown(event) {
             if (event.key === 'Enter' || event.key === ',') {
                 if (this.draft.trim() !== '') { event.preventDefault(); this.add(this.draft); }
                 else if (event.key === ',') { event.preventDefault(); }
             } else if (event.key === 'Backspace' && this.draft === '' && this.tags.length > 0) {
                 this.remove(this.tags.length - 1);
             }
         },
         paste(event) {
             const text = (event.clipboardData || window.clipboardData).getData('text');
             if (/[,\n]/.test(text)) { event.preventDefault(); this.add(text); }
         },
     }">
    @if ($label)
        <x-mavix-ui::forms.label :for="$id" :required="$required" class="mb-1.5">{{ $label }}</x-mavix-ui::forms.label>
    @endif

    <div @class($boxClass) x-on:click="$refs.input.focus()">
        <template x-for="(tag, index) in tags" x-bind:key="tag">
            <span class="inline-flex items-center gap-1 rounded-md bg-brand-50 py-1 ps-2 pe-1 text-sm font-medium text-brand-700 ring-1 ring-inset ring-brand-600/20 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/30">
                <span x-text="tag"></span>
                <button type="button" x-on:click.stop="remove(index)" @if ($disabled) disabled @endif
                        x-bind:aria-label="fmt(t.remove, { tag: tag })"
                        class="rounded p-0.5 transition-colors hover:bg-brand-100 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 dark:hover:bg-brand-500/20">
                    <x-mavix-ui::ui.icon name="x-mark" size="size-3.5" />
                </button>
            </span>
        </template>

        <input type="text" x-ref="input" id="{{ $id }}" x-model="draft"
               x-on:keydown="keydown($event)" x-on:paste="paste($event)" x-on:blur="add(draft)"
               placeholder="{{ $placeholder }}" autocomplete="off"
               @if ($disabled) disabled @endif
               @if ($hasError) aria-invalid="true" @endif
               @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               class="min-w-32 flex-1 border-0 bg-transparent p-1 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-hidden dark:text-slate-100 dark:placeholder:text-slate-400">
    </div>

    <template x-for="tag in tags" x-bind:key="tag">
        <input type="hidden" name="{{ $name }}[]" x-bind:value="tag">
    </template>

    <p role="status" class="sr-only" x-text="announce"></p>

    @if ($hasError && $errorMessage)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $errorMessage }}</p>
    @endif

    @if ($hint && ! $hasError)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
