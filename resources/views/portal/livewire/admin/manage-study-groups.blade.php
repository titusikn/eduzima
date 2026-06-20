<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-6">
        <h2 class="text-2xl font-bold">Study groups</h2>
        <p class="text-sm text-slate-500">Oversee all student study groups, membership, and activity</p>
    </div>

    <div class="overflow-x-auto rounded-2xl border bg-white">
        <table class="min-w-full text-sm">
            <thead class="border-b bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3">Group</th>
                    <th class="px-4 py-3">Owner</th>
                    <th class="px-4 py-3">Members</th>
                    <th class="px-4 py-3">Resources</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($groups as $group)
                <tr>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $group->name }}</p>
                        <p class="text-xs text-slate-500">{{ $group->exam_focus ?? 'General' }} · {{ $group->visibility->label() }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $group->owner->name }}</td>
                    <td class="px-4 py-3">{{ $group->members_count }}</td>
                    <td class="px-4 py-3">{{ $group->resources_count }}</td>
                    <td class="px-4 py-3">
                        @if($group->is_active)
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-700">Active</span>
                        @else
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">Inactive</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <a href="{{ route('learn.study-groups.show', $group) }}" class="text-orange-600 hover:underline">View</a>
                        <button wire:click="toggleActive('{{ $group->uuid }}')" class="ml-2 text-indigo-600 hover:underline">{{ $group->is_active ? 'Deactivate' : 'Activate' }}</button>
                        <button wire:click="deleteGroup('{{ $group->uuid }}')" wire:confirm="Delete this group and all resources?" class="ml-2 text-rose-600 hover:underline">Delete</button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">No study groups yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $groups->links() }}</div>
</div>
