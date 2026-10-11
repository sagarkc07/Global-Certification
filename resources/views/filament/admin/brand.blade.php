<span class="flex items-center gap-2">
    <img src="{{ asset('images/logo-sm.png') }}" alt="" width="240" height="228" class="h-9 w-auto shrink-0">
    <span class="flex flex-col leading-tight">
        <span class="text-[14px] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">{{ app(\App\Support\SiteSettings::class)->string('company_name') }}</span>
        <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Admin</span>
    </span>
</span>
