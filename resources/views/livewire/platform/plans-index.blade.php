<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Subscription plans</h2>
            <p class="text-sm text-slate-500">Super admin: configure SaaS pricing, currency, limits, and titles</p>
        </div>
        <button type="button" wire:click="openCreate" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Add plan</button>
    </div>

    @if($showForm)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 dark:border-indigo-900 dark:bg-indigo-950/30">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit plan' : 'New plan' }}</h3>
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium">Plan code *</label>
                <input wire:model.live="code" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('code') border-red-500 @enderror" placeholder="starter">
                @error('code')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Title / name *</label>
                <input wire:model.live="name" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('name') border-red-500 @enderror">
                @error('name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Description</label>
                <textarea wire:model.live="description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
            </div>
            <div>
                <label class="text-sm font-medium">Currency *</label>
                <select wire:model.live="currency" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    @foreach($currencies as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-sm font-medium">Trial days</label>
                <input wire:model.live="trial_days" type="number" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">Monthly price *</label>
                <input wire:model.live="price_monthly" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">6-month price *</label>
                <input wire:model.live="price_6_months" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">Yearly price *</label>
                <input wire:model.live="price_yearly" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">2-year price *</label>
                <input wire:model.live="price_2_years" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">5-year price *</label>
                <input wire:model.live="price_5_years" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">Sort order</label>
                <input wire:model.live="sort_order" type="number" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div class="sm:col-span-2">
                <p class="text-sm font-medium">Usage limits <span class="font-normal text-slate-500">(leave blank for unlimited)</span></p>
                <div class="mt-2 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <div><label class="text-xs text-slate-500">Students</label><input wire:model.live="limit_students" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"></div>
                    <div><label class="text-xs text-slate-500">Teachers</label><input wire:model.live="limit_teachers" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"></div>
                    <div><label class="text-xs text-slate-500">Users</label><input wire:model.live="limit_users" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"></div>
                    <div><label class="text-xs text-slate-500">Parents</label><input wire:model.live="limit_parents" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"></div>
                    <div><label class="text-xs text-slate-500">Emails / month</label><input wire:model.live="limit_emails_per_month" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800" placeholder="Platform gateway"></div>
                    <div><label class="text-xs text-slate-500">SMS / month</label><input wire:model.live="limit_sms_per_month" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800" placeholder="Platform gateway"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Email and SMS limits apply only when schools use the platform gateway from <code>.env</code>. Schools with their own SMTP/SMS credentials in School Settings are not counted.</p>
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Features <span class="font-normal text-slate-500">(comma-separated)</span></label>
                <input wire:model.live="features" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="admissions, finance, cbt">
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="allows_dedicated_database" class="rounded"> Dedicated database option</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="is_active" class="rounded"> Active (visible to schools)</label>
            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save plan</button>
                <button type="button" wire:click="cancelForm" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Cancel</button>
            </div>
        </form>
    </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach($plans as $plan)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 {{ !$plan->is_active ? 'opacity-60' : '' }}">
            <div class="flex items-start justify-between gap-2">
                <h3 class="text-lg font-bold">{{ $plan->name }}</h3>
                @unless($plan->is_active)<span class="text-xs text-amber-600">Inactive</span>@endunless
            </div>
            <p class="text-xs text-slate-500">{{ $plan->code }}</p>
            <p class="mt-3 text-2xl font-bold">{{ $plan->formattedMonthlyPrice() }}<span class="text-sm font-normal text-slate-500">/mo</span></p>
            <p class="text-sm text-slate-500">{{ $plan->formattedPriceForDuration('6_months') }}/6 months</p>
            <p class="text-sm text-slate-500">{{ $plan->formattedYearlyPrice() }}/year</p>
            <p class="text-sm text-slate-500">{{ $plan->formattedPriceForDuration('2_years') }}/2 years</p>
            <p class="text-sm text-slate-500">{{ $plan->formattedPriceForDuration('5_years') }}/5 years · {{ $plan->trial_days }} day trial</p>
            @if($plan->description)
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $plan->description }}</p>
            @endif
            <ul class="mt-4 space-y-1 text-sm text-slate-600 dark:text-slate-400">
                @foreach($plan->limits ?? [] as $key => $limit)
                <li>{{ ucfirst($key) }}: {{ $limit === null ? 'Unlimited' : $limit }}</li>
                @endforeach
            </ul>
            @if($plan->allows_dedicated_database)
            <p class="mt-2 text-xs font-medium text-violet-600">Dedicated DB ready</p>
            @endif
            <div class="mt-4 flex gap-2">
                <button type="button" wire:click="editPlan('{{ $plan->uuid }}')" class="text-xs font-semibold text-indigo-600 hover:underline">Edit</button>
                <button type="button" wire:click="deletePlan('{{ $plan->uuid }}')" wire:confirm="Delete this plan?" class="text-xs text-red-600 hover:underline">Delete</button>
            </div>
        </div>
        @endforeach
    </div>
</div>
