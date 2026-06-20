<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold">Post-UTME schools</h2>
            <p class="text-sm text-slate-500">Manage universities used for Post-UTME mock exams and past questions.</p>
        </div>
        <button wire:click="create" class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-500">Add school</button>
    </div>

    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search by name or code…" class="mb-4 w-full max-w-md rounded-lg border-slate-300">

    @if($showForm)
    <form wire:submit="save" class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit' : 'New' }} school</h3>

        @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="text-sm font-medium">School name</label>
                <input wire:model="name" type="text" class="mt-1 w-full rounded-lg border-slate-300" placeholder="University of Lagos" required>
                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Code</label>
                <input wire:model="code" type="text" class="mt-1 w-full rounded-lg border-slate-300 uppercase" placeholder="UNILAG" required>
                @error('code')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label class="text-sm font-medium">Description</label>
                <textarea wire:model="description" rows="2" class="mt-1 w-full rounded-lg border-slate-300" placeholder="Optional notes about this institution"></textarea>
                @error('description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Sort order</label>
                <input wire:model="sort_order" type="number" min="0" class="mt-1 w-full rounded-lg border-slate-300">
                @error('sort_order')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex items-center gap-2 pt-6">
                <input wire:model="is_active" type="checkbox" id="school-active">
                <label for="school-active" class="text-sm">Active (visible to students)</label>
            </div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">
                <span wire:loading.remove wire:target="save">Save school</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
            <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    <x-portal.datatable :paging="false" :search="false">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-3 text-left">School</th>
                <th class="px-4 py-3 text-left">Code</th>
                <th class="px-4 py-3 text-left">Faculties</th>
                <th class="px-4 py-3 text-left">Exam packs</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse($schools as $school)
            <tr>
                <td class="px-4 py-3">
                    <p class="font-medium">{{ $school->name }}</p>
                    @if($school->description)
                    <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($school->description, 80) }}</p>
                    @endif
                </td>
                <td class="px-4 py-3 font-mono text-sm">{{ $school->code }}</td>
                <td class="px-4 py-3">{{ $school->faculties_count }}</td>
                <td class="px-4 py-3">{{ $school->packs_count }}</td>
                <td class="px-4 py-3">
                    @if($school->is_active)
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Active</span>
                    @else
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Inactive</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-right">
                    <button wire:click="edit('{{ $school->uuid }}')" class="text-violet-600 hover:underline">Edit</button>
                    <button wire:click="delete('{{ $school->uuid }}')" wire:confirm="Delete this school? Faculties and departments under it will also be removed." class="ml-3 text-rose-600 hover:underline">Delete</button>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-4 py-8 text-center text-slate-500">No Post-UTME schools yet. Add your first university above.</td>
            </tr>
            @endforelse
        </tbody>
    </x-portal.datatable>
    <div class="mt-4">{{ $schools->links() }}</div>
</div>
