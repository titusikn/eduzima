<?php

?>

<button type="button"
        x-data
        @click="$store.portalTheme.toggle()"
        class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
        aria-label="Toggle dark mode">
    <x-heroicon-o-moon class="h-5 w-5" x-show="!$store.portalTheme.dark" />
    <x-heroicon-o-sun class="h-5 w-5" x-show="$store.portalTheme.dark" x-cloak />
</button>
