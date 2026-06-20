<div wire:poll.30s.keep-alive="refreshInbox">
    <x-portal.page-header badge="Inbox" title="Notifications"
        description="Announcements, study group updates, exam alerts, and messages from the portal team." />

    @if(session('status'))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
        {{ session('status') }}
    </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">
            @if($unreadCount > 0)
                <span class="font-semibold text-rose-600">{{ $unreadCount }} unread</span>
            @else
                You're all caught up.
            @endif
        </p>
        @if($unreadCount > 0)
        <button wire:click="markAllRead" type="button"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">
            Mark all as read
        </button>
        @endif
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notification)
        <div wire:key="notif-{{ $notification->uuid }}"
             class="rounded-2xl border p-4 transition {{ $notification->isUnread() ? 'border-indigo-200 bg-indigo-50/50 dark:border-indigo-900 dark:bg-indigo-950/30' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ $notification->title }}</p>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            {{ $notification->type->label() }}
                        </span>
                        @if($notification->isUnread())
                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-950 dark:text-rose-300">New</span>
                        @endif
                    </div>
                    @if($notification->body)
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $notification->body }}</p>
                    @endif
                    @if($notification->actor)
                    <p class="mt-1 text-xs text-slate-400">From {{ $notification->actor->name }}</p>
                    @endif
                    <p class="mt-2 text-xs text-slate-400">{{ $notification->created_at->format('M j, Y g:i A') }} · {{ $notification->created_at->diffForHumans() }}</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-2">
                    @if($notification->link)
                    <a href="{{ $notification->link }}"
                       class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">
                        Open
                    </a>
                    @endif
                    @if($notification->isUnread())
                    <button wire:click="markRead('{{ $notification->uuid }}')" type="button"
                            class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                        Mark read
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="rounded-2xl border border-dashed border-slate-200 px-6 py-16 text-center dark:border-slate-700">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-2xl dark:bg-slate-800">🔔</div>
            <p class="mt-4 font-medium text-slate-700 dark:text-slate-200">No notifications yet</p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">When admins send broadcasts or you get study group and community updates, they will appear here.</p>
        </div>
        @endforelse
    </div>

    @if($notifications instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $notifications->hasPages())
    <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</div>
