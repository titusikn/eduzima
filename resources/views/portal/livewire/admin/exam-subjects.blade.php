<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold">Subjects</h2>
            <p class="text-sm text-slate-500">Mathematics, English, Physics, Chemistry, Biology, Economics, Government…</p>
        </div>
        <button wire:click="create" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Add subject</button>
    </div>

    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search subjects…" class="mb-4 w-full max-w-md rounded-lg border-slate-300">

    @if($showForm)
    <form wire:submit="save" class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit' : 'New' }} subject</h3>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="text-sm font-medium">Name</label><input wire:model="name" class="mt-1 w-full rounded-lg border-slate-300" required></div>
            <div><label class="text-sm font-medium">Slug</label><input wire:model="slug" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div class="md:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model="description" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            <div><label class="text-sm font-medium">Sort order</label><input wire:model="sort_order" type="number" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div class="flex items-center gap-2 pt-6"><input wire:model="is_active" type="checkbox"><span class="text-sm">Active</span></div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Save</button>
            <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    <x-portal.datatable :paging="false" :search="false">
            <thead class="bg-slate-50"><tr><th class="px-4 py-3 text-left">Subject</th><th class="px-4 py-3 text-left">Questions</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y">
                @forelse($subjects as $subject)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $subject->name }}</td>
                    <td class="px-4 py-3">{{ $subject->questions_count }}</td>
                    <td class="px-4 py-3">{{ $subject->is_active ? 'Active' : 'Inactive' }}</td>
                    <td class="px-4 py-3 text-right">
                        <button wire:click="edit('{{ $subject->uuid }}')" class="text-emerald-600 hover:underline">Edit</button>
                        <button wire:click="delete('{{ $subject->uuid }}')" wire:confirm="Delete?" class="ml-3 text-rose-600 hover:underline">Delete</button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No subjects yet.</td></tr>
                @endforelse
            </tbody>
    </x-portal.datatable>
    <div class="mt-4">{{ $subjects->links() }}</div>
</div>
