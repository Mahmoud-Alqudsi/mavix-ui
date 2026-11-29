{{--
|--------------------------------------------------------------------------
| ui/popover — floating panel for arbitrary content (Disclosure pattern)
|--------------------------------------------------------------------------
| For arbitrary content (text, mini form, details). Use ui/dropdown for action menus.
| Props:
|   side  : bottom (default) | top
|   align : start (default) | end   — logical alignment that mirrors in RTL
|   width : Tailwind width class (defaults to w-72)
|   label : optional accessible panel label
| Slots: trigger (button) and default content
| Behavior: Esc closes and returns focus to the trigger, clicking outside or moving focus out closes it,
|   and focus moves to the first focusable element inside when opened. The trigger sets aria-expanded and aria-controls.
| Example:
|   <x-ui.popover align="end">
|       <x-slot:trigger><x-ui.button variant="outline" size="sm">Details</x-ui.button></x-slot:trigger>
|       Custom content…
|   </x-ui.popover>
--}}
@props(['side' => 'bottom', 'align' => 'start', 'width' => 'w-72', 'label' => null])

@php
    $uid = 'popover-'.\Illuminate\Support\Str::random(6);
    $sideClass = $side === 'top' ? 'bottom-full mb-2' : 'top-full mt-2';
    $alignClass = $align === 'end' ? 'end-0' : 'start-0';
@endphp

<div class="relative inline-block"
     x-data="{
         open: false,
         uid: @js($uid),
         sync() {
             const trigger = this.$refs.trigger.firstElementChild;
             if (trigger) {
                 trigger.setAttribute('aria-expanded', this.open ? 'true' : 'false');
                 trigger.setAttribute('aria-controls', this.uid);
             }
         },
         close() {
             this.open = false;
             this.$refs.trigger.firstElementChild?.focus();
         },
     }"
     x-effect="sync()"
     x-init="$watch('open', (value) => value && $nextTick(() => $focus.within($refs.panel).first()))"
     x-on:click.outside="open = false"
     x-on:focusin.window="if (open && !$root.contains($event.target)) open = false"
     x-on:keydown.escape="if (open) close()">
    <div x-ref="trigger" x-on:click="open = !open">{{ $trigger }}</div>

    <div x-ref="panel" x-show="open" x-cloak id="{{ $uid }}"
         @if ($label) role="group" aria-label="{{ $label }}" @endif
         x-transition:enter="transition ease-out duration-100 motion-reduce:transition-none"
         x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75 motion-reduce:transition-none"
         x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
         {{ $attributes->twClass(['absolute z-40 origin-top rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700 shadow-lg dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200', $width, $sideClass, $alignClass]) }}>
        {{ $slot }}
    </div>
</div>
