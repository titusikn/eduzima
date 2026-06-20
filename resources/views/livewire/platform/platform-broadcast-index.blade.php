<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Platform email broadcasts</h2>
        <p class="text-sm text-slate-500">Send categorized emails across all schools for announcements and future ad campaigns</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Compose broadcast</h3>
            <form wire:submit="send" class="mt-4 space-y-4">
                <div>
                    <label class="text-sm font-medium">Audience</label>
                    <select wire:model.live="audience" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach($audiences as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                @if($showStudentFilter)
                <div>
                    <label class="text-sm font-medium">Student status</label>
                    <select wire:model.live="studentFilter" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach($studentFilters as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">“Still in school” excludes graduated, transferred, and archived students.</p>
                </div>
                @endif

                @if($showStaffFilter)
                <div>
                    <label class="text-sm font-medium">Employment / account status</label>
                    <select wire:model.live="staffFilter" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach($staffFilters as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900 dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-100">
                    <strong>{{ $recipientPreview ?? 0 }}</strong> recipient(s) will receive this email (unique addresses with valid email).
                </div>

                <div>
                    <label class="text-sm font-medium">Subject</label>
                    <input wire:model="subject" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" placeholder="e.g. Platform maintenance notice">
                    @error('subject') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium">Message</label>
                    <textarea wire:model="body" rows="8" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" placeholder="Write your broadcast message…"></textarea>
                    @error('body') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="send" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                    <span wire:loading.remove wire:target="send">Send email broadcast</span>
                    <span wire:loading wire:target="send">Sending…</span>
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Audience guide</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="font-medium text-slate-700 dark:text-slate-200">Everyone</dt>
                    <dd class="text-slate-500">All users and students with a valid email on the platform.</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-700 dark:text-slate-200">Students</dt>
                    <dd class="text-slate-500">Filter by still in school or graduated.</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-700 dark:text-slate-200">Teachers / Accountants / Admins</dt>
                    <dd class="text-slate-500">Filter by serving (active) or not serving (inactive/suspended).</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-700 dark:text-slate-200">Super admins</dt>
                    <dd class="text-slate-500">Included when audience is “Everyone”. Listed separately on the platform dashboard.</dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="mt-8">
        <h3 class="mb-3 font-semibold">Broadcast history</h3>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Sent</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Subject</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Audience</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Filter</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Results</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($history as $item)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $item->sent_at?->format('M d, Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $item->subject }}</td>
                            <td class="px-4 py-3">{{ $item->audience->label() }}</td>
                            <td class="px-4 py-3 text-slate-500">
                                @if($item->student_filter)
                                    {{ $item->student_filter->label() }}
                                @elseif($item->staff_filter)
                                    {{ $item->staff_filter->label() }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $item->sent_count }} sent@if($item->failed_count > 0), {{ $item->failed_count }} failed@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No broadcasts sent yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($history->hasPages())
            <div class="border-t px-4 py-3">{{ $history->links() }}</div>
            @endif
        </div>
    </div>
</div>
