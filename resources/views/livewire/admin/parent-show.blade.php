<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('admin.parents.index') }}" class="text-sm text-indigo-600 hover:underline">← All parents</a>
            <h2 class="mt-2 text-2xl font-bold">{{ $user?->name ?? 'Parent profile' }}</h2>
            <p class="mt-1 text-sm text-slate-500 capitalize">{{ $parent->relation }}@if($parent->occupation) · {{ $parent->occupation }}@endif</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $parent)
            <a href="{{ route('admin.parents.edit', $parent) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Edit</a>
            @endcan
            @can('delete', $parent)
            <button wire:click="delete" wire:confirm="Remove this parent and their login? Linked students will be unlinked." class="rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-300 dark:hover:bg-rose-950">Delete</button>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Login &amp; account</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-500">Email</dt>
                    <dd class="font-medium text-right">{{ $user?->email ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-500">Phone</dt>
                    <dd class="font-medium text-right">{{ $user?->phone ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-500">Status</dt>
                    <dd class="font-medium text-right">{{ $user?->status?->label() ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-500">Email verified</dt>
                    <dd class="font-medium text-right">
                        @if($user?->email_verified_at)
                            {{ $user->email_verified_at->format('M j, Y') }}
                        @else
                            <span class="text-amber-600">Pending verification</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Last login</dt>
                    <dd class="font-medium text-right">
                        {{ $user?->last_login_at?->format('M j, Y H:i') ?? 'Never' }}
                    </dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Guardian details</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-500">Relationship</dt>
                    <dd class="font-medium capitalize text-right">{{ $parent->relation }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-500">Occupation</dt>
                    <dd class="font-medium text-right">{{ $parent->occupation ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Registered</dt>
                    <dd class="font-medium text-right">{{ $parent->created_at?->format('M j, Y') }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-slate-800">
            <div>
                <h3 class="font-semibold">Linked children</h3>
                <p class="text-sm text-slate-500">Students this parent can view in the portal</p>
            </div>
            @can('update', $parent)
            <a href="{{ route('admin.parents.edit', $parent) }}" class="text-sm font-medium text-indigo-600 hover:underline">Manage links</a>
            @endcan
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-slate-800">
                    <tr>
                        <th class="px-6 py-3">Student</th>
                        <th class="px-6 py-3">Class</th>
                        <th class="px-6 py-3">Admission no.</th>
                        <th class="px-6 py-3 text-right">Profile</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($children as $student)
                    <tr>
                        <td class="px-6 py-3 font-medium">{{ $student->fullName() }}</td>
                        <td class="px-6 py-3 text-slate-600 dark:text-slate-300">
                            {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}
                        </td>
                        <td class="px-6 py-3 font-mono text-slate-500">{{ $student->admission_number ?? '—' }}</td>
                        <td class="px-6 py-3 text-right">
                            <a href="{{ route('admin.students.show', $student) }}" class="font-medium text-indigo-600 hover:underline">View student</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-slate-500">No students linked. Edit this parent to assign children.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
