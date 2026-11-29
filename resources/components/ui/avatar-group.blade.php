{{--
|--------------------------------------------------------------------------
| ui/avatar-group — stacked avatars with an overflow counter
|--------------------------------------------------------------------------
| Props:
|   users : [['name' => 'Sarah Ahmed', 'src' => '/img/sara.jpg'], …]  (src is optional)
|   max   : maximum avatars shown before "+N" (defaults to 4)
|   size  : xs | sm | md | lg | xl (same as ui/avatar)
|   label : accessible group label (defaults to translated "Team members")
| Overlap uses logical negative margin (-ms), so it follows RTL automatically.
| Example: <x-ui.avatar-group :users="$team" :max="3" size="sm" />
--}}
@props(['users' => [], 'max' => 4, 'size' => 'md', 'label' => null])

@php
    $label ??= __('mavix-ui::messages.avatar_group');

    $users = collect($users)->values();
    $shown = $users->take(max(1, (int) $max));
    $extra = $users->count() - $shown->count();

    $chipSize = match ($size) {
        'xs' => 'size-6 text-[10px]',
        'sm' => 'size-8 text-xs',
        'lg' => 'size-12 text-base',
        'xl' => 'size-16 text-lg',
        default => 'size-10 text-sm',
    };
@endphp

<div role="group" aria-label="{{ $label }}" {{ $attributes->twClass('flex items-center') }}>
    @foreach ($shown as $user)
        <x-mavix-ui::ui.avatar :name="$user['name'] ?? null" :src="$user['src'] ?? null" :size="$size"
                               :class="'ring-2 ring-white dark:ring-slate-900'.(! $loop->first ? ' -ms-2' : '')" />
    @endforeach

    @if ($extra > 0)
        <span role="img" aria-label="{{ __('mavix-ui::messages.more_users', ['count' => $extra]) }}"
              class="-ms-2 inline-flex shrink-0 items-center justify-center rounded-full bg-slate-100 font-semibold text-slate-700 ring-2 ring-white dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-900 {{ $chipSize }}">+{{ $extra }}</span>
    @endif
</div>
