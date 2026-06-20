<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Subscription & billing</h2>
        <p class="text-sm text-slate-500">
            @if($isSuperAdmin)
                Assign a plan to the school selected in the top bar. Edit plan prices under <strong>Platform → SaaS Plans</strong>.
            @else
                Your SchoolSaaS plan, trial status, and usage limits
            @endif
        </p>
    </div>

    @if(session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    @unless($canOperate)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950">
            Your trial has ended or subscription is inactive. Select a plan below and submit an upgrade request.
        </div>
    @endunless

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs uppercase text-slate-500">Current plan</p>
            <p class="mt-1 text-lg font-bold">{{ $plan?->name ?? 'None' }}</p>
            @if($subscription?->starts_at || $subscription?->ends_at)
                <p class="mt-1 text-xs text-slate-500">Valid from: {{ $subscription?->starts_at?->format('M d, Y H:i') ?? '—' }}</p>
                <p class="text-xs text-slate-500">Valid to: {{ $subscription?->ends_at?->format('M d, Y H:i') ?? '—' }}</p>
            @endif
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs uppercase text-slate-500">Subscription</p>
            <p class="mt-1 text-lg font-bold">{{ $subscription?->status?->label() ?? '—' }}</p>
            @if($school?->trial_ends_at)
                <p class="text-xs text-slate-500">Trial ends {{ $school->trial_ends_at->format('M j, Y') }}</p>
            @endif
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs uppercase text-slate-500">Database</p>
            <p class="mt-1 text-sm font-medium">{{ $school->database_strategy?->label() ?? 'Shared' }}</p>
        </div>
    </div>

    <div class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h3 class="font-semibold">Usage</h3>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($usage as $metric => $count)
                @php
                    $cap = $planLimits[$metric] ?? null;
                    $pct = $cap ? min(100, round(($count / max(1, $cap)) * 100)) : 0;
                    $quotaInfo = $commQuota[$metric] ?? null;
                    $usesPlatform = $quotaInfo['uses_platform'] ?? true;
                @endphp
                <div>
                    <div class="flex justify-between text-sm">
                        <span class="capitalize">{{ str_replace('_', ' ', $metric) }}</span>
                        @if(in_array($metric, ['emails_per_month', 'sms_per_month'], true) && ! $usesPlatform)
                            <span class="text-emerald-600">School gateway</span>
                        @else
                            <span>{{ $count }}{{ $cap ? " / {$cap}" : '' }}</span>
                        @endif
                    </div>
                    @if($cap && ($usesPlatform || ! in_array($metric, ['emails_per_month', 'sms_per_month'], true)))
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $pct >= 90 ? 'bg-rose-500' : 'bg-indigo-500' }}" style="width: {{ $pct }}%"></div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-xs text-slate-500">Email and SMS limits apply only when your school uses the platform gateway. Configure your own SMTP/SMS under <a href="{{ route('admin.school-settings') }}" wire:navigate class="font-medium text-indigo-600 hover:underline">School Settings</a>.</p>
    </div>

    <h3 class="mb-4 font-semibold">Available plans</h3>
    @if($plans->isEmpty())
        <p class="text-slate-500">No active plans are configured. Contact the platform administrator.</p>
    @else
    <div class="grid gap-4 md:grid-cols-3">
        @foreach($plans as $p)
            <div class="rounded-2xl border p-5 transition dark:border-slate-800 {{ $selectedPlanId === $p->id ? 'border-indigo-500 ring-2 ring-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/30' : 'border-slate-200 bg-white dark:bg-slate-900' }} {{ $plan?->id === $p->id ? 'ring-1 ring-emerald-400' : '' }}">
                <h4 class="font-bold">{{ $p->name }}</h4>
                @if($plan?->id === $p->id)
                <span class="text-xs font-medium text-emerald-600">Current plan</span>
                @endif
                <p class="mt-2 text-2xl font-bold">{{ $p->formattedMonthlyPrice() }}<span class="text-sm font-normal text-slate-500">/mo</span></p>
                <p class="text-sm text-slate-500">{{ $p->formattedPriceForDuration('6_months') }}/6 months</p>
                <p class="text-sm text-slate-500">{{ $p->formattedYearlyPrice() }}/year</p>
                <p class="text-sm text-slate-500">{{ $p->formattedPriceForDuration('2_years') }}/2 years</p>
                <p class="text-sm text-slate-500">{{ $p->formattedPriceForDuration('5_years') }}/5 years</p>
                <ul class="mt-3 space-y-1 text-sm text-slate-500">
                    @foreach($p->limits ?? [] as $k => $v)
                        <li>{{ ucfirst($k) }}: {{ $v ?? 'Unlimited' }}</li>
                    @endforeach
                </ul>
                <button
                    type="button"
                    @if($plan?->id === $p->id) disabled @endif
                    wire:click="selectPlan({{ $p->id }})"
                    class="mt-4 w-full rounded-lg px-3 py-2 text-sm font-semibold {{ $plan?->id === $p->id ? 'bg-slate-100 text-slate-400 dark:bg-slate-800' : ($selectedPlanId === $p->id ? 'bg-indigo-600 text-white' : 'border hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800') }}"
                >
                    @if($plan?->id === $p->id)
                        Current plan
                    @elseif($plan && $p->sort_order > $plan->sort_order)
                        {{ $selectedPlanId === $p->id ? 'Selected for upgrade' : 'Upgrade' }}
                    @else
                        {{ $selectedPlanId === $p->id ? 'Selected' : 'Select' }}
                    @endif
                </button>
            </div>
        @endforeach
    </div>

    @if($selectedPlanId)
        <form wire:submit="requestUpgrade" class="mt-6 rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-900 dark:bg-indigo-950/30">
            <p class="mb-3 text-sm font-medium text-indigo-900 dark:text-indigo-100">
                Selected: <strong>{{ $selectedPlan?->name }}</strong>
                ({{ $selectedPlan?->formattedPriceForDuration($billingCycle) }} for {{ \App\Models\SubscriptionPlan::durationLabel($billingCycle) }})
            </p>
            @if($upgradeQuote)
            <div class="mb-3 grid gap-2 rounded-lg border border-indigo-200 bg-white p-3 text-sm dark:border-indigo-900 dark:bg-slate-900 sm:grid-cols-3">
                <p>Base: <strong>{{ $selectedPlan?->currency }} {{ number_format($upgradeQuote['base_amount'], 2) }}</strong></p>
                <p>Credit ({{ $upgradeQuote['remaining_days'] }} days left): <strong>{{ $selectedPlan?->currency }} {{ number_format($upgradeQuote['credit_amount'], 2) }}</strong></p>
                <p>Payable now: <strong>{{ $selectedPlan?->currency }} {{ number_format($upgradeQuote['payable_amount'], 2) }}</strong></p>
            </div>
            @endif
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="text-sm font-medium">Billing cycle</label>
                    <select wire:model.live="billingCycle" class="mt-1 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="monthly">Monthly</option>
                        <option value="6_months">6 Months</option>
                        <option value="yearly">Yearly</option>
                        <option value="2_years">2 Years</option>
                        <option value="5_years">5 Years</option>
                    </select>
                </div>
                @unless($isSuperAdmin)
                <div>
                    <label class="text-sm font-medium">Payment method</label>
                    <select wire:model.live="paymentMethod" class="mt-1 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach($paymentMethods as $method)
                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                        @endforeach
                    </select>
                </div>
                @endunless
                <button type="submit" wire:loading.attr="disabled" wire:target="requestUpgrade" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">
                    <span wire:loading.remove wire:target="requestUpgrade">
                        @if($isSuperAdmin) Activate plan for school @else Continue to payment @endif
                    </span>
                    <span wire:loading wire:target="requestUpgrade">Processing…</span>
                </button>
                <button type="button" wire:click="$set('selectedPlanId', null)" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Clear</button>
            </div>
            @unless($isSuperAdmin)
            <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">You will be redirected to the payment page. After successful payment, the selected plan becomes your current plan automatically.</p>
            @endunless
        </form>
    @endif
    @endif

    @if($school?->platformInvoices?->isNotEmpty())
        <h3 class="mb-3 mt-8 font-semibold">Invoices</h3>
        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-2 text-left">Number</th><th class="px-4 py-2 text-left">Amount</th><th class="px-4 py-2 text-left">Status</th><th class="px-4 py-2 text-right">Action</th></tr></thead>
                <tbody>
                    @foreach($school->platformInvoices as $inv)
                        <tr class="border-t dark:border-slate-700">
                            <td class="px-4 py-2">{{ $inv->invoice_number }}</td>
                            <td class="px-4 py-2">{{ $inv->currency }} {{ number_format($inv->amount, 2) }}</td>
                            <td class="px-4 py-2">{{ $inv->status->label() }}</td>
                            <td class="px-4 py-2 text-right">
                                @if($inv->status === \App\Enums\PlatformInvoiceStatus::Pending)
                                    <a href="{{ route('admin.billing.checkout', ['invoiceUuid' => $inv->uuid]) }}" wire:navigate class="text-xs font-medium text-indigo-600 hover:underline">Pay</a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
