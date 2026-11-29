<?php

namespace MavixUi\Support;

use Illuminate\Support\Arr;

/**
 * Server-side toast notifications: flashed to the session and displayed by <x-ui.toast /> on the next page.
 *
 *     return redirect()->route('users.index')->toast('Saved');
 *     return redirect()->back()->toast('Unable to delete', 'danger', title: 'Error');
 *     return redirect()->back()->with('toast', ['type' => 'success', 'message' => 'Done']);
 *     Toast::warning('Your subscription is about to expire');   // call anywhere before redirecting
 */
final class Toast
{
    public const TYPES = ['info', 'success', 'warning', 'danger'];

    /**
     * Normalizes any accepted shape (string, single toast, or list of toasts) into a valid toast list.
     *
     * @return list<array{type: string, title: string, message: string, duration: int|null}>
     */
    public static function normalize(mixed $value): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [];
        }

        if (is_string($value)) {
            $value = [['message' => $value]];
        } elseif (is_array($value) && Arr::isAssoc($value)) {
            $value = [$value];
        }

        $toasts = [];

        foreach ((array) $value as $toast) {
            if (is_string($toast)) {
                $toast = ['message' => $toast];
            }

            if (! is_array($toast)) {
                continue;
            }

            $message = (string) ($toast['message'] ?? '');
            $title = (string) ($toast['title'] ?? '');

            if ($message === '' && $title === '') {
                continue;
            }

            $toasts[] = [
                'type' => in_array($toast['type'] ?? null, self::TYPES, true) ? $toast['type'] : 'info',
                'title' => $title,
                'message' => $message,
                'duration' => isset($toast['duration']) ? max(0, (int) $toast['duration']) : null,
            ];
        }

        return $toasts;
    }

    /**
     * Appends a toast notification to the next request's session without overwriting earlier ones.
     *
     * @param  string|array<string, mixed>  $toast  Message string or array (type, title, message, duration)
     */
    public static function flash(string|array $toast, string $type = 'success', ?string $title = null, ?int $duration = null): void
    {
        $new = is_array($toast)
            ? $toast
            : array_filter(['message' => $toast, 'type' => $type, 'title' => $title, 'duration' => $duration], fn ($v) => $v !== null);

        session()->flash('toast', [...self::normalize(session()->get('toast')), ...self::normalize($new)]);
    }

    public static function success(string $message, ?string $title = null): void
    {
        self::flash($message, 'success', $title);
    }

    public static function info(string $message, ?string $title = null): void
    {
        self::flash($message, 'info', $title);
    }

    public static function warning(string $message, ?string $title = null): void
    {
        self::flash($message, 'warning', $title);
    }

    public static function danger(string $message, ?string $title = null): void
    {
        self::flash($message, 'danger', $title);
    }
}
