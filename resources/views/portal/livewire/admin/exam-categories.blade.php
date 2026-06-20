<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold">Exam categories</h2>
            <p class="text-sm text-slate-500">JAMB Mock, WAEC Mock, NECO Mock, Post-UTME Mock, Scholarship Mock</p>
        </div>
        <button wire:click="create" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Add category</button>
    </div>

    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search categories…" class="mb-4 w-full max-w-md rounded-lg border-slate-300 dark:bg-slate-900">

    @if($showForm)
    <form wire:submit="save" class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit' : 'New' }} category</h3>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="text-sm font-medium">Name</label><input wire:model="name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" required></div>
            <div><label class="text-sm font-medium">Slug</label><input wire:model="slug" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="auto-generated"></div>
            <div class="md:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model="description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            <div><label class="text-sm font-medium">Sort order</label><input wire:model="sort_order" type="number" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Access fee ({{ config('cbt_portal.currency_symbol') }})</label><input wire:model="access_fee" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="0 = free"></div>
            <div><label class="text-sm font-medium">CBT attempts per purchase</label><input wire:model="plan_attempt_limit" type="number" min="1" max="999" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="{{ config('cbt_portal.default_plan_attempts', 5) }}"><p class="mt-1 text-xs text-slate-500">Number of exam attempts each student gets when they pay for this category.</p></div>
            <div class="flex items-center gap-2 pt-6"><input wire:model="is_active" type="checkbox" id="cat_active"><label for="cat_active" class="text-sm">Active</label></div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Save</button>
            <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    <x-portal.datatable :paging="false" :search="false">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr>
                <th class="px-4 py-3 text-left">Name</th><th class="px-4 py-3 text-left">Fee</th><th class="px-4 py-3 text-left">Attempts</th><th class="px-4 py-3 text-left">Exams</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($categories as $cat)
                @php $plan = $cat->product?->plans->first(); @endphp
                <tr>
                    <td class="px-4 py-3"><p class="font-medium">{{ $cat->name }}</p><p class="text-xs text-slate-500">{{ $cat->slug }}</p></td>
                    <td class="px-4 py-3">{{ $cat->access_fee > 0 ? config('cbt_portal.currency_symbol').number_format($cat->access_fee, 0) : 'Free' }}</td>
                    <td class="px-4 py-3">{{ $cat->access_fee > 0 ? ($plan?->planAttemptLimit() ?? config('cbt_portal.default_plan_attempts', 5)).' per purchase' : '—' }}</td>
                    <td class="px-4 py-3">{{ $cat->packs_count }}</td>
                    <td class="px-4 py-3">{{ $cat->is_active ? 'Active' : 'Inactive' }}</td>
                    <td class="px-4 py-3 text-right">
                        <button wire:click="edit('{{ $cat->uuid }}')" class="text-emerald-600 hover:underline">Edit</button>
                        <button wire:click="delete('{{ $cat->uuid }}')" wire:confirm="Delete this category?" class="ml-3 text-rose-600 hover:underline">Delete</button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
    </x-portal.datatable>
    <div class="mt-4">{{ $categories->links() }}</div>
</div>
