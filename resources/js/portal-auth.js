/**
 * Minimal JS for portal auth & marketing pages.
 * No Echo/Pusher — keeps login/register fast and reliable.
 */
import collapse from '@alpinejs/collapse';

document.addEventListener('alpine:init', () => {
    if (! window.Alpine) {
        return;
    }

    window.Alpine.plugin(collapse);

    window.Alpine.store('portalTheme', {
        dark: true,
        init() {
            const stored = localStorage.getItem('portal-theme');
            this.dark = stored
                ? stored === 'dark'
                : window.matchMedia('(prefers-color-scheme: dark)').matches;
            this.apply();
        },
        toggle() {
            this.dark = ! this.dark;
            this.apply();
        },
        apply() {
            localStorage.setItem('portal-theme', this.dark ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', this.dark);
        },
    });
});