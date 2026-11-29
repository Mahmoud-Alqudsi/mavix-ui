{{--
|--------------------------------------------------------------------------
| layouts/guest — public page layout (sign-in, demos, etc.)
|--------------------------------------------------------------------------
| Props: title, centered (vertically center the content)
| Sets lang and dir from the application locale and applies dark mode before rendering to prevent a flash.
| Settings (config/mavix-ui.php): vite, font_url, rtl_locales
--}}
@props(['title' => null, 'centered' => true])

<x-mavix-ui::layouts.base :title="$title">
    <div class="absolute end-4 top-4">
        <x-mavix-ui::ui.theme-toggle />
    </div>

    <main @class(['min-h-screen p-4', 'flex items-center justify-center' => $centered])>
        {{ $slot }}
    </main>
</x-mavix-ui::layouts.base>
