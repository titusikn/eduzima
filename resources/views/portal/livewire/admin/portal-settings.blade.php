<div>
    <x-portal.page-header title="Portal settings" description="Configure registration, exam timings, and platform details. Payment API keys remain in .env." />

    <form wire:submit="save" class="space-y-8">
        <x-portal.card title="General">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="text-sm font-medium">Portal name</label>
                    <input wire:model="portal_name" type="text" class="mt-1 w-full rounded-lg border-slate-300" required>
                    @error('portal_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Support email</label>
                    <input wire:model="support_email" type="email" class="mt-1 w-full rounded-lg border-slate-300" placeholder="support@example.com">
                </div>
                <div class="flex items-center gap-2 pt-6">
                    <input wire:model="registration_enabled" type="checkbox" id="registration_enabled" class="rounded border-slate-300">
                    <label for="registration_enabled" class="text-sm font-medium">Allow new student registration</label>
                </div>
                <div class="md:col-span-2">
                    <label class="text-sm font-medium">Dashboard announcement</label>
                    <textarea wire:model="announcement" rows="3" class="mt-1 w-full rounded-lg border-slate-300" placeholder="Optional message shown to students…"></textarea>
                </div>
            </div>
        </x-portal.card>

        <x-portal.card title="Exam & study groups">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="text-sm font-medium">JAMB timed exam (minutes)</label>
                    <input wire:model="jamb_timed_minutes" type="number" min="30" max="300" class="mt-1 w-full rounded-lg border-slate-300">
                </div>
                <div>
                    <label class="text-sm font-medium">Post-UTME timed exam (minutes)</label>
                    <input wire:model="post_utme_timed_minutes" type="number" min="15" max="180" class="mt-1 w-full rounded-lg border-slate-300">
                </div>
                <div>
                    <label class="text-sm font-medium">Default max group members</label>
                    <input wire:model="group_max_members" type="number" min="5" max="500" class="mt-1 w-full rounded-lg border-slate-300">
                </div>
            </div>
        </x-portal.card>

        <x-portal.card title="Payment gateways (read-only)" description="Enable and configure keys in your .env file.">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <p class="font-medium">Paystack</p>
                    <p class="mt-1 text-sm {{ ($payment['paystack_enabled'] ?? false) ? 'text-emerald-600' : 'text-slate-500' }}">
                        {{ ($payment['paystack_enabled'] ?? false) ? 'Enabled' : 'Disabled' }}
                        @if(!empty($payment['paystack_public_key'])) · key configured @endif
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <p class="font-medium">Flutterwave</p>
                    <p class="mt-1 text-sm {{ ($payment['flutterwave_enabled'] ?? false) ? 'text-emerald-600' : 'text-slate-500' }}">
                        {{ ($payment['flutterwave_enabled'] ?? false) ? 'Enabled' : 'Disabled' }}
                        @if(!empty($payment['flutterwave_public_key'])) · key configured @endif
                    </p>
                </div>
            </div>
        </x-portal.card>

        <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">
            Save settings
        </button>
    </form>
</div>
