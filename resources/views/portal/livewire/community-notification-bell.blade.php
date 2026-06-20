<div class="relative" wire:poll.30s.keep-alive="refreshNotifications" x-data="{ open: false }">
    <button type="button"
            @click="open = !open"
            :aria-expanded="open"
            aria-haspopup="true"
            class="relative rounded-lg border border-slate-300 p-2 hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800"
            aria-label="Notifications">
        <svg class="h-5 w-5 text-slate-600 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        @if($unreadCount > 0)
        <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    <div x-show="open"
         x-transition
         x-cloak
         @click.outside="open = false"
         @keydown.escape.window="open = false"
         class="absolute right-0 z-50 mt-2 w-80 rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b px-4 py-3 dark:border-slate-700">
            <h3 class="font-semibold">Notifications</h3>
            @if($unreadCount > 0)
            <button wire:click="markAllRead" type="button" @click="open = false" class="text-xs text-indigo-600 hover:underline dark:text-indigo-400">Mark all read</button>
            @endif
        </div>
        <div class="max-h-96 overflow-y-auto">
            @forelse($items as $notification)
            <a href="{{ $notification->link ?? route('learn.notifications') }}"
               wire:click="markRead('{{ $notification->uuid }}')"
               @click="open = false"
               wire:key="bell-notif-{{ $notification->uuid }}"
               class="block border-b px-4 py-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/80 {{ $notification->isUnread() ? 'bg-indigo-50/50 dark:bg-indigo-950/30' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm font-medium text-slate-900 dark:text-white">{{ $notification->title }}</p>
                    @if($notification->isUnread())
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-rose-500"></span>
                    @endif
                </div>
                @if($notification->body)
                <p class="mt-0.5 text-xs text-slate-500">{{ Str::limit($notification->body, 80) }}</p>
                @endif
                <p class="mt-1 text-[10px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
            </a>
            @empty
            <p class="px-4 py-8 text-center text-sm text-slate-500">No notifications yet.</p>
            @endforelse
        </div>
        <div class="border-t px-4 py-2.5 text-center dark:border-slate-700">
            <a href="{{ route('learn.notifications') }}" @click="open = false" class="text-xs font-semibold text-emerald-600 hover:underline dark:text-emerald-400">View all notifications →</a>
        </div>
    </div>
</div>
