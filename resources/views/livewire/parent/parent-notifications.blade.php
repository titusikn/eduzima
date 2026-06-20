<div>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Notifications</h2>
            <p class="text-sm text-slate-500">School alerts and updates</p>
        </div>
        <button wire:click="markAllRead" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">Mark all read</button>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notification)
        @php $data = $notification->data; @endphp
        <div class="rounded-2xl border p-4 {{ $notification->read_at ? 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' : 'border-indigo-200 bg-indigo-50/50 dark:border-indigo-900 dark:bg-indigo-950/30' }}">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold">{{ $data['title'] ?? 'Notification' }}</p>
                        @if(!empty($data['category']))
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs capitalize text-slate-600 dark:bg-slate-800">{{ $data['category'] }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $data['message'] ?? '' }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $notification->created_at->diffForHumans() }}</p>
                </div>
                @if(! $notification->read_at)
                <button wire:click="markRead('{{ $notification->id }}')" class="shrink-0 text-xs font-medium text-indigo-600 hover:underline">Mark read</button>
                @endif
            </div>
        </div>
        @empty
        <p class="rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-slate-500 dark:border-slate-700">No notifications yet.</p>
        @endforelse
    </div>
</div>
