{{--
| Note: This template uses the default <x-ui.*>, <x-forms.*>, and <x-layouts.*> tags.
| If you configured mavix-ui.prefix (e.g. "mui"), rewrite the tags after publishing (see README -> Component prefix).
--}}
{{-- Example dashboard page: replace the sample data below with your application data. --}}
@php
    $columns = [
        ['key' => 'name', 'label' => 'الاسم', 'sortable' => true],
        ['key' => 'email', 'label' => 'البريد', 'sortable' => true],
        ['key' => 'role', 'label' => 'الدور', 'sortable' => true],
        ['key' => 'status', 'label' => 'الحالة', 'sortable' => true, 'type' => 'badge', 'variants' => ['نشط' => 'success', 'معلّق' => 'warning']],
        ['key' => 'joined', 'label' => 'الانضمام', 'sortable' => true, 'type' => 'date'],
    ];

    $users = [
        ['id' => 1, 'name' => 'سارة أحمد', 'email' => 'sara@example.com', 'role' => 'مدير', 'status' => 'نشط', 'joined' => '2026-01-14'],
        ['id' => 2, 'name' => 'خالد علي', 'email' => 'khaled@example.com', 'role' => 'محرر', 'status' => 'معلّق', 'joined' => '2026-03-02'],
        ['id' => 3, 'name' => 'نورة سعد', 'email' => 'noura@example.com', 'role' => 'مشاهد', 'status' => 'نشط', 'joined' => '2026-05-21'],
    ];
@endphp

<x-layouts.app title="لوحة التحكم">
    <x-slot:sidebar>
        <x-ui.sidebar-link href="/dashboard" icon="home">الرئيسية</x-ui.sidebar-link>
        <x-ui.sidebar-link href="/users" icon="user">المستخدمون</x-ui.sidebar-link>
        <x-ui.sidebar-link href="/activity" icon="clock">النشاط</x-ui.sidebar-link>
    </x-slot:sidebar>

    <x-slot:header>
        <x-ui.breadcrumb :items="[['label' => 'الرئيسية', 'href' => '/dashboard'], ['label' => 'نظرة عامة']]" />
    </x-slot:header>

    <x-slot:topbar>
        <x-ui.avatar name="سارة أحمد" status="online" size="sm" />
    </x-slot:topbar>

    <div class="space-y-8">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.stat-card label="المستخدمون" value="1,284" change="+8%" trend="up" description="هذا الشهر" icon="user" />
            <x-ui.stat-card label="الجلسات" value="9,240" change="+2%" trend="up" description="هذا الأسبوع" icon="clock" />
            <x-ui.stat-card label="الأخطاء" value="12" change="-30%" trend="down" description="هذا الأسبوع" icon="inbox" />
        </div>

        <x-ui.data-table name="users" selectable caption="المستخدمون" :columns="$columns" :rows="$users" :per-page="10">
            <x-slot:bulk>
                <x-ui.button size="xs" variant="danger">حذف المحدد</x-ui.button>
            </x-slot:bulk>
            <x-slot:actions>
                <a x-bind:href="'/users/' + row.id" class="text-sm font-medium text-brand-600 hover:underline dark:text-brand-400">عرض</a>
            </x-slot:actions>
        </x-ui.data-table>

        <x-ui.card>
            <x-slot:header>آخر الأنشطة</x-slot:header>
            <x-ui.timeline>
                <x-ui.timeline-item title="تسجيل مستخدم جديد" time="منذ ساعة" variant="success" icon="check">انضمّت نورة سعد.</x-ui.timeline-item>
                <x-ui.timeline-item title="تحديث الإعدادات" time="أمس" variant="brand" icon="clock">عدّل خالد علي إعدادات الفوترة.</x-ui.timeline-item>
            </x-ui.timeline>
        </x-ui.card>
    </div>
</x-layouts.app>
