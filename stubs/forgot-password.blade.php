{{--
| Note: This template uses the default <x-ui.*>, <x-forms.*>, and <x-layouts.*> tags.
| If you configured mavix-ui.prefix (e.g. "mui"), rewrite the tags after publishing (see README -> Component prefix).
--}}
<x-layouts.guest title="استعادة كلمة المرور">
    <x-ui.card padding="lg" class="w-full max-w-md">
        <x-slot:header>استعادة كلمة المرور</x-slot:header>

        <div class="space-y-5">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                أدخل بريدك الإلكتروني وسنرسل لك رابطًا لإعادة تعيين كلمة المرور.
            </p>

            @if (session('status'))
                <x-ui.alert type="success" dismissible>{{ session('status') }}</x-ui.alert>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-5"
                  x-data="{ submitting: false }" x-on:submit="submitting = true">
                @csrf

                <x-forms.input name="email" type="email" label="البريد الإلكتروني" placeholder="name@example.com"
                               autocomplete="email" autofocus required>
                    <x-slot:icon-left><x-ui.icon name="mail" /></x-slot:icon-left>
                </x-forms.input>

                <x-ui.button type="submit" block size="lg" loading-when="submitting">إرسال رابط الاستعادة</x-ui.button>
            </form>
        </div>

        <x-slot:footer>
            <p class="text-center">
                <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">العودة إلى تسجيل الدخول</a>
            </p>
        </x-slot:footer>
    </x-ui.card>
</x-layouts.guest>
