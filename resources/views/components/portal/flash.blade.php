@if(session('status'))
<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"
     x-data x-init="window.dispatchEvent(new CustomEvent('portal-toast', { detail: { message: @js(session('status')), type: 'success' } }))">
    {{ session('status') }}
</div>
@endif

@if(session('error'))
<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200"
     x-data x-init="window.dispatchEvent(new CustomEvent('portal-toast', { detail: { message: @js(session('error')), type: 'error' } }))">
    {{ session('error') }}
</div>
@endif
