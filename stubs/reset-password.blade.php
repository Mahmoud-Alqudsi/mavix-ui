{{--
| Note: This template uses the default <x-ui.*>, <x-forms.*>, and <x-layouts.*> tags.
| If you configured mavix-ui.prefix (e.g. "mui"), rewrite the tags after publishing (see README -> Component prefix).
--}}
{{-- Variables: $token (from the route) and $email (from the query string, optional). --}}
<x-layouts.guest title="إعادة تعيين كلمة المرور">
    <x-ui.card padding="lg" class="w-full max-w-md">
        <x-slot:header>إعادة تعيين كلمة المرور</x-slot:header>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-5"
              x-data="{ submitting: false }" x-on:submit="submitting = true">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-forms.input name="email" type="email" label="البريد الإلكتروني" :value="$email ?? null"
                           autocomplete="email" required>
                <x-slot:icon-left><x-ui.icon name="mail" /></x-slot:icon-left>
            </x-forms.input>

            <x-forms.password name="password" label="كلمة المرور الجديدة" autocomplete="new-password" hint="8 أحرف على الأقل" autofocus required />

            <x-forms.password name="password_confirmation" label="تأكيد كلمة المرور" autocomplete="new-password" required />

            <x-ui.button type="submit" block size="lg" loading-when="submitting">حفظ كلمة المرور</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.guest>
