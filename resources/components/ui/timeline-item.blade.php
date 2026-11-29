{{-- Timeline item used inside ui/timeline. Props: title, time, datetime, variant, icon. --}}
@props(['title', 'time' => null, 'datetime' => null, 'variant' => 'neutral', 'icon' => null])

@php
    $dotClass = match ($variant) {
        'brand' => 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300',
        'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        'warning' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
        'danger' => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300',
        default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
    };
@endphp

<li {{ $attributes->twClass('group flex gap-4') }}>
    <div class="flex flex-col items-center">
        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full {{ $dotClass }}" aria-hidden="true">
            @if ($icon)
                <x-mavix-ui::ui.icon :name="$icon" size="size-4" />
            @else
                <span class="size-2 rounded-full bg-current"></span>
            @endif
        </span>
        <span class="mt-1 w-px flex-1 bg-slate-200 group-last:hidden dark:bg-slate-800" aria-hidden="true"></span>
    </div>

    <div class="min-w-0 flex-1 pb-8 group-last:pb-0">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</p>

            @if ($time)
                @if ($datetime)
                    <time datetime="{{ $datetime }}" class="text-xs text-slate-500 dark:text-slate-400">{{ $time }}</time>
                @else
                    <time class="text-xs text-slate-500 dark:text-slate-400">{{ $time }}</time>
                @endif
            @endif
        </div>

        @if ($slot->isNotEmpty())
            <div class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $slot }}</div>
        @endif
    </div>
</li>
