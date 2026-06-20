@props([
    'settings' => [],
    'currency' => '₦',
    'whatsappUrl' => null,
    'whatsappMessage' => 'Hello, I would like to submit proof of school fee payment.',
])

@php
    $hasBank = filled($settings['bank_name'] ?? null)
        || filled($settings['account_number'] ?? null)
        || filled($settings['account_name'] ?? null);

    if (! $whatsappUrl && filled($settings['whatsapp_number'] ?? null)) {
        $digits = preg_replace('/\D/', '', (string) $settings['whatsapp_number']);
        if ($digits !== '') {
            $whatsappUrl = 'https://wa.me/'.$digits.'?text='.rawurlencode($whatsappMessage);
        }
    }
@endphp

@if($hasBank)
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-indigo-200 bg-indigo-50/60 p-5 dark:border-indigo-900 dark:bg-indigo-950/30']) }}>
    <h3 class="font-semibold text-indigo-900 dark:text-indigo-100">Pay by bank transfer</h3>
    <p class="mt-1 text-sm text-indigo-800/80 dark:text-indigo-200/80">Transfer the fee amount to the school account below, then send your proof of payment via WhatsApp.</p>
    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
        @if(filled($settings['bank_name'] ?? null))
        <div><dt class="text-slate-500">Bank</dt><dd class="font-medium text-slate-900 dark:text-slate-100">{{ $settings['bank_name'] }}</dd></div>
        @endif
        @if(filled($settings['account_name'] ?? null))
        <div><dt class="text-slate-500">Account name</dt><dd class="font-medium text-slate-900 dark:text-slate-100">{{ $settings['account_name'] }}</dd></div>
        @endif
        @if(filled($settings['account_number'] ?? null))
        <div><dt class="text-slate-500">Account number</dt><dd class="font-mono text-base font-semibold text-slate-900 dark:text-slate-100">{{ $settings['account_number'] }}</dd></div>
        @endif
        @if(filled($settings['bank_branch'] ?? null))
        <div><dt class="text-slate-500">Branch</dt><dd class="font-medium text-slate-900 dark:text-slate-100">{{ $settings['bank_branch'] }}</dd></div>
        @endif
    </dl>
    @if(filled($settings['payment_instructions'] ?? null))
    <p class="mt-4 rounded-lg bg-white/70 p-3 text-sm text-slate-700 dark:bg-slate-900/50 dark:text-slate-300">{{ $settings['payment_instructions'] }}</p>
    @endif
    @if(filled($settings['whatsapp_number'] ?? null) && $whatsappUrl)
    <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">
        WhatsApp for proof:
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="ml-1 inline-flex items-center gap-1.5 font-medium text-emerald-600 hover:text-emerald-700 hover:underline dark:text-emerald-400 dark:hover:text-emerald-300">
            <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.884 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            {{ $settings['whatsapp_number'] }}
        </a>
    </p>
    @endif
</div>
@endif
