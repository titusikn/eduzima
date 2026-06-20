@php
    use App\Portal\Support\PortalNavigation;

    $user = auth('portal')->user();
    $nav = PortalNavigation::items($user);
    $currentSection = null;
@endphp

<aside class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out dark:border-slate-800 dark:bg-slate-900 lg:translate-x-0"
       :class="$store.layout.sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       @click.outside="$store.layout.closeSidebar()"
       x-cloak>

    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-5 dark:border-slate-800">
        <div class="min-w-0">
            <a href="{{ $user ? route($user->portalDashboardRoute()) : route('learn.dashboard') }}"
               class="block truncate text-lg font-bold text-emerald-700 dark:text-emerald-400">
                {{ config('cbt_portal.name') }}
            </a>
            @if($user)
            <p class="mt-1 truncate text-xs text-slate-500">{{ $user->email }}</p>
            <span class="mt-2 inline-block rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200">
                {{ $user->role->label() }}
            </span>
            @endif
        </div>
        <button type="button"
                @click="$store.layout.closeSidebar()"
                class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                aria-label="Close menu">
            <x-heroicon-o-x-mark class="h-5 w-5" />
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto p-3">
        @foreach($nav as $item)
            @if(($item['section'] ?? null) !== $currentSection)
                @php $currentSection = $item['section'] ?? null; @endphp
                @if($currentSection)
                <p class="mb-2 mt-4 px-3 text-xs font-semibold uppercase tracking-wide text-slate-400 first:mt-0">{{ $currentSection }}</p>
                @endif
            @endif

            @php
                $href = $item['route'] === 'learn.dashboard' && $user?->role->isStaff()
                    ? route('learn.dashboard').'?preview=1'
                    : route($item['route']);
                $active = request()->routeIs($item['route']) || ($item['route'] === 'learn.dashboard' && request()->routeIs('learn.dashboard'));
            @endphp

            @if(! empty($item['deprecated']))
            <span class="mb-0.5 flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-400 line-through opacity-60 dark:text-slate-500"
                  title="Not currently needed">
                <x-portal.icon :name="$item['icon']" />
                {{ $item['label'] }}
            </span>
            @else
            <a href="{{ $href }}"
               @click="$store.layout.closeSidebar()"
               class="mb-0.5 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $active ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                <x-portal.icon :name="$item['icon']" />
                {{ $item['label'] }}
            </a>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-slate-200 p-3 text-xs text-slate-400 dark:border-slate-800">
        Role-based access · separate database
    </div>
</aside>
