{{-- Flows after the content on a phone, where it wraps to several lines and would cover the page if pinned. --}}
<footer
    class="flex flex-wrap [grid-area:footer] items-center justify-center gap-x-3 gap-y-1 border border-t-2 border-neutral-200 bg-linear-to-r from-emerald-400/20 via-green-200/20 to-teal-400/20 p-2 text-center sm:fixed sm:inset-x-0 sm:bottom-0 sm:justify-between dark:border-neutral-500/50"
>
    <span class="text-sm text-slate-500 dark:text-slate-200">&copy; {{ date('Y') }} ActKind . online</span>
    <span class="mx-2 text-slate-700">
        <a
            href="{{ route('terms') }}"
            class="p-2 pr-1 text-sm text-slate-500 hover:rounded-md hover:border hover:border-gray-300 hover:border-gray-300/20 hover:bg-green-600/20 dark:text-slate-200"
        >
            Terms, Conditions and Community Guidelines
        </a>
        &bull;
        <a
            href="{{ route('policy') }}"
            class="p-2 pl-1 text-sm text-slate-500 hover:rounded-md hover:border hover:border-gray-300 hover:border-gray-300/20 hover:bg-green-600/20 dark:text-slate-200"
        >
            Privacy Policy
        </a>
    </span>
    @env(['local', 'staging'])
        <span class="text-sm text-slate-500 dark:text-slate-200">Laravel v{{ Illuminate\Foundation\Application::VERSION }} (PHP v{{ PHP_VERSION }})</span>
    @endenv
</footer>
