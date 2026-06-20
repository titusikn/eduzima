<div>
    <x-portal.page-header badge="Communication" title="Broadcast messages"
        description="Send updates and important announcements to portal users via in-app notifications, registered email addresses, or both." />

    @if(session('status'))
    <div class="mb-6 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
        {{ session('status') }}
    </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-5">
        {{-- Compose --}}
        <form wire:submit="send" class="lg:col-span-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="mb-5 text-lg font-semibold">Compose announcement</h3>

                <div class="space-y-5">
                    <div>
                        <label class="text-sm font-medium">Delivery channels</label>
                        <p class="mt-0.5 text-xs text-slate-500">Choose how recipients should receive this message.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $notifyInApp ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40' : 'border-slate-200 hover:border-slate-300 dark:border-slate-700' }}">
                                <input type="checkbox" wire:model.live="notifyInApp" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>
                                    <span class="flex items-center gap-2 text-sm font-medium">
                                        <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                        In-app notification
                                    </span>
                                    <span class="mt-1 block text-xs text-slate-500">Instant alert in the notification bell.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $notifyEmail ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950/40' : 'border-slate-200 hover:border-slate-300 dark:border-slate-700' }}">
                                <input type="checkbox" wire:model.live="notifyEmail" class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span>
                                    <span class="flex items-center gap-2 text-sm font-medium">
                                        <svg class="h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                                        Email
                                    </span>
                                    <span class="mt-1 block text-xs text-slate-500">Delivered to each user's registered email address.</span>
                                </span>
                            </label>
                        </div>
                        @error('notifyInApp')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        @error('notifyEmail')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Audience</label>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            @foreach($audiences as $a)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition {{ $audience === $a['value'] ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40' : 'border-slate-200 hover:border-slate-300 dark:border-slate-700' }}">
                                <input type="radio" wire:model.live="audience" value="{{ $a['value'] }}" class="mt-0.5 border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-medium">{{ $a['label'] }}</span>
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300" title="Total users">{{ number_format($a['count']) }} users</span>
                                        @if($notifyEmail)
                                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300" title="Users with email">{{ number_format($a['email_count']) }} emails</span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $a['description'] }}</span>
                                </span>
                            </label>
                            @endforeach
                        </div>
                        @error('audience')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Title</label>
                        <input wire:model="title" type="text" maxlength="150" placeholder="e.g. JAMB mock exam opens this Saturday"
                               class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Message</label>
                        <textarea wire:model="body" rows="5" maxlength="2000" placeholder="Write the announcement students should see…"
                                  class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></textarea>
                        @error('body')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Link <span class="font-normal text-slate-400">(optional)</span></label>
                        <input wire:model="link" type="url" placeholder="https://…"
                               class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <p class="mt-1 text-xs text-slate-400">Used in the notification and as the email call-to-action button. Defaults to the recipient's dashboard.</p>
                        @error('link')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <p class="text-xs text-slate-500">
                        @if($notifyInApp && $notifyEmail)
                            Delivers in-app notifications and sends email to registered addresses.
                        @elseif($notifyEmail)
                            Sends email immediately to every selected user's registered address.
                        @else
                            Delivers an instant in-app notification to every selected user.
                        @endif
                        This action cannot be undone.
                    </p>
                    <button type="submit" wire:loading.attr="disabled" wire:target="send"
                            class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-60">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.3 4.6a.6.6 0 0 1 .82-.74l16 8a.6.6 0 0 1 0 1.08l-16 8a.6.6 0 0 1-.82-.74L6 12Zm0 0h7"/></svg>
                        <span wire:loading.remove wire:target="send">Send broadcast</span>
                        <span wire:loading wire:target="send">Sending…</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- History --}}
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="mb-4 text-lg font-semibold">Recent broadcasts</h3>
                <div class="space-y-3">
                    @forelse($broadcasts as $broadcast)
                    <div class="rounded-xl border border-slate-100 p-4 dark:border-slate-800">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $broadcast->title }}</p>
                            <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">{{ $broadcast->audience->label() }}</span>
                        </div>
                        <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($broadcast->body, 120) }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @if($broadcast->notify_in_app)
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">🔔 {{ number_format($broadcast->recipients_count) }} in-app</span>
                            @endif
                            @if($broadcast->notify_email)
                            <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">✉️ {{ number_format($broadcast->emails_queued_count) }} emailed</span>
                            @endif
                        </div>
                        <p class="mt-2 text-[11px] text-slate-400">
                            {{ $broadcast->sent_at?->diffForHumans() }}
                            @if($broadcast->sender) · by {{ $broadcast->sender->name }} @endif
                        </p>
                    </div>
                    @empty
                    <p class="py-8 text-center text-sm text-slate-500">No broadcasts sent yet.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $broadcasts->links() }}</div>
            </div>
        </div>
    </div>
</div>
