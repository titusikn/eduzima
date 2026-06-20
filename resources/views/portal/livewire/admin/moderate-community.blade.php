<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-6">
        <h2 class="text-2xl font-bold">Community moderation</h2>
        <p class="text-sm text-slate-500">Review reports, remove posts, and suspend users</p>
    </div>

    <div class="mb-6 flex gap-2 border-b">
        @foreach(['reports' => 'Reports', 'posts' => 'Posts', 'users' => 'Suspended users'] as $key => $label)
        <button wire:click="$set('tab', '{{ $key }}')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $tab === $key ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($tab === 'reports')
    <div class="space-y-3">
        @forelse($reports as $report)
        <div class="rounded-2xl border bg-white p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold">{{ $report->reason }} · {{ $report->status->label() }}</p>
                    <p class="mt-1 text-xs text-slate-500">Reported by {{ $report->reporter->name }} · {{ $report->created_at->diffForHumans() }}</p>
                    @if($report->details)<p class="mt-2 text-sm text-slate-600">{{ $report->details }}</p>@endif
                </div>
                @if($report->status->value === 'pending')
                <div class="flex gap-2">
                    <button wire:click="reviewReport('{{ $report->uuid }}', 'review')" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs text-white">Mark reviewed</button>
                    <button wire:click="reviewReport('{{ $report->uuid }}', 'dismiss')" class="rounded-lg border px-3 py-1.5 text-xs">Dismiss</button>
                </div>
                @endif
            </div>
        </div>
        @empty
        <p class="py-12 text-center text-slate-500">No pending reports.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
    @endif

    @if($tab === 'posts')
    <div class="space-y-3">
        @foreach($recentPosts as $post)
        <div class="rounded-2xl border bg-white p-4">
            <p class="text-xs text-slate-500">{{ $post->category->label() }} · {{ $post->author->name }} · {{ $post->created_at->diffForHumans() }}</p>
            <p class="mt-1 font-semibold">{{ $post->title }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ Str::limit(strip_tags($post->body), 160) }}</p>
            <div class="mt-3 flex gap-2">
                <a href="{{ route('learn.community.show', $post) }}" class="text-sm text-indigo-600 hover:underline">View</a>
                <button wire:click="deletePost('{{ $post->uuid }}')" wire:confirm="Delete this post?" class="text-sm text-rose-600 hover:underline">Delete</button>
                <button wire:click="openSuspend('{{ $post->author->uuid }}')" class="text-sm text-amber-600 hover:underline">Suspend author</button>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    @if($tab === 'users')
    <div class="space-y-3">
        @forelse($suspendedUsers as $user)
        <div class="rounded-2xl border bg-white p-4">
            <p class="font-semibold">{{ $user->name }} <span class="text-sm font-normal text-slate-500">({{ $user->email }})</span></p>
            @if($user->suspension_reason)<p class="mt-1 text-sm text-slate-600">{{ $user->suspension_reason }}</p>@endif
            <p class="mt-1 text-xs text-slate-400">Suspended {{ $user->suspended_at?->diffForHumans() }}</p>
            <button wire:click="reinstateUser('{{ $user->uuid }}')" class="mt-2 text-sm text-emerald-600 hover:underline">Reinstate</button>
        </div>
        @empty
        <p class="py-12 text-center text-slate-500">No suspended users.</p>
        @endforelse
    </div>
    @endif

    @if($suspendUserUuid)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
        <form wire:submit="suspendUser" class="w-full max-w-md rounded-2xl bg-white p-6">
            <h3 class="font-semibold">Suspend user</h3>
            <textarea wire:model="suspendReason" rows="3" class="mt-3 w-full rounded-lg border-slate-300" placeholder="Reason for suspension…" required></textarea>
            <div class="mt-4 flex gap-2">
                <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm text-white">Suspend</button>
                <button type="button" wire:click="$set('suspendUserUuid', null)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
            </div>
        </form>
    </div>
    @endif
</div>
