{{--
|--------------------------------------------------------------------------
| layouts/base — shared document shell (html + head + body + toasts)
|--------------------------------------------------------------------------
| Used by layouts/guest and layouts/app, and can also be used for your own custom layouts.
| Props: title, bodyClass
| Sets lang and dir automatically from the application locale, applies dark mode before rendering
| to prevent a flash, and includes <x-ui.toast /> (browser and server-side notifications).
| Settings (config/mavix-ui.php): vite, font_url, rtl_locales
--}}
@props(['title' => null, 'bodyClass' => 'min-h-screen bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100'])

@php
    $locale = app()->getLocale();
    $dir = in_array($locale, config('mavix-ui.rtl_locales', ['ar', 'fa', 'he', 'ur']), true) ? 'rtl' : 'ltr';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name') }}</title>

    <script>
        (() => {
            const saved = localStorage.getItem('theme');
            if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @if ($fontUrl = config('mavix-ui.font_url'))
        <link rel="preconnect" href="{{ parse_url($fontUrl, PHP_URL_SCHEME) }}://{{ parse_url($fontUrl, PHP_URL_HOST) }}">
        <link href="{{ $fontUrl }}" rel="stylesheet">
    @endif

    @vite(config('mavix-ui.vite', ['resources/css/app.css', 'resources/js/app.js']))
</head>
<body class="{{ $bodyClass }}">
    {{ $slot }}

    <x-mavix-ui::ui.toast />
</body>
</html>
