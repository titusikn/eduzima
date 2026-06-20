<div>
    <div class="mb-6">
        <a href="{{ route('platform.schools') }}" class="text-sm text-indigo-600 hover:underline">← Schools</a>
        <h2 class="mt-2 text-2xl font-bold">{{ $school->name }}</h2>
        <p class="text-sm text-slate-500">Tenant: {{ $school->slug }} · {{ $canOperate ? 'Operational' : 'Blocked (trial/subscription)' }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">School settings</h3>
            <form wire:submit="save" class="mt-4 space-y-4">
                <div>
                    <label class="text-sm font-medium">Name</label>
                    <input wire:model="name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('name') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Email</label>
                    <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-sm font-medium">Status</label>
                    <select wire:model="status" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach(\App\Enums\SchoolStatus::cases() as $s)
                            <option value="{{ $s->value }}">{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium">Database strategy</label>
                    <select wire:model="databaseStrategy" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="shared">Shared (row-level isolation)</option>
                        <option value="dedicated">Dedicated database (provisioned)</option>
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save</button>
            </form>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Usage vs limits</h3>
                <dl class="mt-4 space-y-2 text-sm">
                    @foreach($usage as $metric => $count)
                        <div class="flex justify-between">
                            <dt class="capitalize text-slate-500">{{ $metric }}</dt>
                            <dd class="font-medium">
                                {{ $count }}
                                @if(isset($planLimits[$metric]))
                                    / {{ $planLimits[$metric] ?? '∞' }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Activate plan</h3>
                @if($subscription)
                    <p class="mt-1 text-sm text-slate-500">Current: {{ $subscription->plan }} ({{ $subscription->status->label() }})</p>
                @endif
                <form wire:submit="activatePlan" class="mt-4 space-y-3">
                    <select wire:model="planId" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="">Select plan</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} — ${{ number_format($plan->price_monthly, 2) }}/mo</option>
                        @endforeach
                    </select>
                    <select wire:model="billingCycle" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach(\App\Models\SubscriptionPlan::BILLING_DURATIONS as $duration => $config)
                            <option value="{{ $duration }}">{{ $config['label'] }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Activate & invoice</button>
                </form>
            </div>
        </div>
    </div>
</div>
