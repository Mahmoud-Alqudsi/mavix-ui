{{--
| Note: This template uses the default <x-ui.*>, <x-forms.*>, and <x-layouts.*> tags.
| If you configured mavix-ui.prefix (e.g. "mui"), rewrite the tags after publishing (see README -> Component prefix).
--}}
<x-layouts.guest title="إنشاء حساب">
    <x-ui.card padding="lg" class="w-full max-w-md">
        <x-slot:header>إنشاء حساب</x-slot:header>

        <div class="space-y-5">
            @if ($errors->any())
                <x-ui.alert type="danger" title="تعذّر إنشاء الحساب" dismissible>
                    راجع الحقول المحددة أدناه ثم أعد المحاولة.
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-5"
                  x-data="{ submitting: false }" x-on:submit="submitting = true">
                @csrf

                <x-forms.input name="name" label="الاسم الكامل" autocomplete="name" autofocus required>
                    <x-slot:icon-left><x-ui.icon name="user" /></x-slot:icon-left>
                </x-forms.input>

                <x-forms.input name="email" type="email" label="البريد الإلكتروني" placeholder="name@example.com"
                               autocomplete="email" required>
                    <x-slot:icon-left><x-ui.icon name="mail" /></x-slot:icon-left>
                </x-forms.input>

                <x-forms.password name="password" autocomplete="new-password" hint="8 أحرف على الأقل" required />

                <x-forms.password name="password_confirmation" label="تأكيد كلمة المرور" autocomplete="new-password" required />

                <x-forms.checkbox name="terms" label="أوافق على الشروط وسياسة الخصوصية" />

                <x-ui.button type="submit" block size="lg" loading-when="submitting">إنشاء الحساب</x-ui.button>
            </form>
        </div>

        <x-slot:footer>
            <p class="text-center text-slate-600 dark:text-slate-400">
                لديك حساب بالفعل؟
                <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">تسجيل الدخول</a>
            </p>
        </x-slot:footer>
    </x-ui.card>
</x-layouts.guest>
