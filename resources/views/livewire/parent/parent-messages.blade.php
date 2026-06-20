<div>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Messages</h2>
            <p class="text-sm text-slate-500">Communicate with the school</p>
        </div>
        <button wire:click="openCompose" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">New message</button>
    </div>

    <x-parent.child-picker :children="$children" :selected="$selectedStudentUuid" />

    @if($showCompose)
    <form wire:submit="send" class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-5 dark:border-indigo-900 dark:bg-indigo-950/30">
        <h3 class="mb-4 font-semibold">Compose message</h3>
        @if($children->count() > 1)
        <div class="mb-3">
            <label class="text-sm font-medium">Regarding child (optional)</label>
            <select wire:model="messageStudentId" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                <option value="">General</option>
                @foreach($children as $child)
                <option value="{{ $child->id }}">{{ $child->fullName() }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="mb-3">
            <label class="text-sm font-medium">Subject</label>
            <input wire:model="subject" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            @error('subject')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="mb-4">
            <label class="text-sm font-medium">Message</label>
            <textarea wire:model="body" rows="4" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
            @error('body')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Send</button>
            <button type="button" wire:click="$set('showCompose', false)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm dark:border-slate-600">Cancel</button>
        </div>
    </form>
    @endif

    <div class="space-y-3">
        @forelse($messages as $msg)
        <div wire:click="markRead('{{ $msg->uuid }}')"
             class="cursor-pointer rounded-2xl border p-4 transition hover:shadow-sm {{ ! $msg->is_from_parent && ! $msg->read_at ? 'border-indigo-200 bg-indigo-50/30 dark:border-indigo-900 dark:bg-indigo-950/20' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold">{{ $msg->subject }}</p>
                        <span class="rounded-full px-2 py-0.5 text-xs {{ $msg->is_from_parent ? 'bg-slate-100 text-slate-600 dark:bg-slate-800' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900 dark:text-indigo-200' }}">
                            {{ $msg->is_from_parent ? 'You' : 'School' }}
                        </span>
                    </div>
                    @if($msg->student)
                    <p class="mt-0.5 text-xs text-slate-500">Re: {{ $msg->student->fullName() }}</p>
                    @endif
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ Str::limit($msg->body, 180) }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $msg->created_at->format('M j, Y g:i A') }}</p>
                </div>
            </div>
        </div>
        @empty
        <p class="rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-slate-500 dark:border-slate-700">No messages yet. Send one to the school.</p>
        @endforelse
    </div>
</div>
