<div wire:poll.30s class="relative" x-data="{ open: false }">
    <button type="button"
            @click="open = !open"
            class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
            aria-label="Notifications">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if($unreadCount > 0)
        <span class="absolute right-1 top-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">
            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
        </span>
        @endif
    </button>

    <div x-show="open"
         @click.outside="open = false"
         x-transition
         x-cloak
         class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-800 sm:w-96">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-700">
            <p class="text-sm font-semibold">Notifications</p>
            @if($unreadCount > 0)
            <button type="button" wire:click="markAllRead" @click="open = false" class="text-xs font-medium text-indigo-600 hover:underline">Mark all read</button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto">
            @forelse($recent as $notification)
            @php $data = $notification->data; @endphp
            <div class="border-b border-slate-50 px-4 py-3 last:border-0 dark:border-slate-700/50 {{ $notification->read_at ? '' : 'bg-indigo-50/50 dark:bg-indigo-950/20' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ $data['title'] ?? 'Notification' }}</p>
                        <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ $data['message'] ?? '' }}</p>
                        @php $billingUrl = app(\App\Services\InAppNotificationService::class)->actionUrlFor($data); @endphp
                        @if($billingUrl)
                        <a href="{{ $billingUrl }}" wire:navigate @click="open = false" class="mt-1 inline-block text-[10px] font-medium text-indigo-600 hover:underline">Billing →</a>
                        @endif
                        <p class="mt-1 text-[10px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @if(! $notification->read_at)
                    <button type="button" wire:click="markRead('{{ $notification->id }}')" class="shrink-0 text-[10px] font-medium text-indigo-600 hover:underline">Read</button>
                    @endif
                </div>
            </div>
            @empty
            <p class="px-4 py-8 text-center text-sm text-slate-500">No notifications yet.</p>
            @endforelse
        </div>

        @if($indexRoute)
        <div class="border-t border-slate-100 px-4 py-2 dark:border-slate-700">
            <a href="{{ $indexRoute }}" class="block text-center text-xs font-medium text-indigo-600 hover:underline">View all notifications</a>
        </div>
        @endif
    </div>
</div>
