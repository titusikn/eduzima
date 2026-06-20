@props([
    'pageLength' => 25,
    'paging' => true,
    'search' => true,
    'emptyMessage' => 'No data available',
])

<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <table
        {{ $attributes->merge(['class' => 'min-w-full text-sm portal-datatable']) }}
        data-portal-datatable
        data-portal-datatable-page-length="{{ $pageLength }}"
        data-portal-datatable-empty="{{ $emptyMessage }}"
        @unless($paging) data-portal-datatable-paging="false" @endunless
        @unless($search) data-portal-datatable-search="false" @endunless
    >
        {{ $slot }}
    </table>
</div>
