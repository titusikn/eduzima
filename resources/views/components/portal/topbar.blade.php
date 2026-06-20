@props(['title' => null])

<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90">
    <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <button type="button"
                    @click.stop="$store.layout.openSidebar()"
                    class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800"
                    aria-label="Open menu">
                <x-heroicon-o-bars-3 class="h-6 w-6" />
            </button>
            <h1 class="truncate text-lg font-semibold text-slate-900 dark:text-white">
                {{ $title ?? config('cbt_portal.name') }}
            </h1>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            @auth('portal')
            <livewire:portal.community-notification-bell />
            @endauth

            <livewire:portal.theme-toggle />

            <a href="{{ route('learn.profile') }}"
               class="hidden max-w-[10rem] truncate text-sm text-slate-500 hover:text-emerald-600 sm:inline dark:text-slate-400 dark:hover:text-emerald-400"
               title="My profile">
                {{ auth('portal')->user()?->name }}
            </a>

            <form method="POST" action="{{ route('learn.logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">
                    Sign out
                </button>
            </form>
        </div>
    </div>
</header>
