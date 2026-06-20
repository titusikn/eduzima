import collapse from '@alpinejs/collapse';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { initPortalUi } from './portal-ui.js';
import './portal-group-chat.js';

window.Pusher = Pusher;

document.addEventListener('alpine:init', () => {
    window.Alpine.plugin(collapse);

    window.Alpine.store('layout', {
        sidebarOpen: false,
        openSidebar() {
            this.sidebarOpen = true;
        },
        closeSidebar() {
            this.sidebarOpen = false;
        },
    });

    window.Alpine.store('portalTheme', {
        dark: false,
        init() {
            const stored = localStorage.getItem('portal-theme');
            this.dark = stored
                ? stored === 'dark'
                : window.matchMedia('(prefers-color-scheme: dark)').matches;
            this.apply();
        },
        toggle() {
            this.dark = !this.dark;
            this.apply();
        },
        apply() {
            localStorage.setItem('portal-theme', this.dark ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', this.dark);
        },
    });
});

const portalUserUuid = document.querySelector('meta[name="portal-user-uuid"]')?.content;
const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;

if (portalUserUuid && reverbKey) {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/learn/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
        },
    });

    window.Echo.private(`portal.user.${portalUserUuid}`)
        .listen('.notification.sent', (payload) => {
            window.dispatchEvent(new CustomEvent('portal-notification', { detail: payload }));
            if (window.Livewire) {
                window.Livewire.dispatch('portal-notification-received');
            }
        });
}

document.addEventListener('livewire:init', () => {
    initPortalUi();
});

if (document.querySelector('[data-portal-chart]')) {
    import('./portal-charts.js');
}
