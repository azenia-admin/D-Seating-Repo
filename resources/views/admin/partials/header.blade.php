<header class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8">
    <div class="flex min-w-0 items-center gap-3">
        <button
            type="button"
            data-admin-sidebar-toggle
            class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-slate-200 text-slate-700 transition-colors hover:bg-slate-50 lg:hidden"
            aria-controls="admin-sidebar"
            aria-expanded="false"
        >
            <span class="sr-only">{{ __('Open menu') }}</span>
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>
        <div class="min-w-0">
            <h1 class="truncate text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">@yield('page_title', __('Overview'))</h1>
            @hasSection('page_subtitle')
                <p class="mt-0.5 truncate text-sm leading-relaxed text-slate-600">@yield('page_subtitle')</p>
            @endif
        </div>
    </div>
    <div class="flex shrink-0 items-center gap-2">
        <span class="hidden text-sm text-slate-600 sm:inline">{{ auth('admin')->user()->name }}</span>
        <button
            type="button"
            data-admin-logout
            data-logout-url="{{ route('admin.logout') }}"
            class="inline-flex h-10 items-center justify-center rounded-md border border-slate-200 px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
        >
            {{ __('Log out') }}
        </button>
    </div>
</header>
