import '../css/app.css';
// Gaya glassmorphism dari aplikasi lama, disalin apa adanya. Dimuat setelah
// Tailwind agar aturan kaca menang atas preflight. Urutan base → dashboard →
// lapangan mengikuti docs/RENCANA-PINDAH-UI.md.
import '../css/base.css';
import '../css/dashboard.css';
import '../css/lapangan.css';
import '../css/glass-helper.css';
import '../css/auth.css';


import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx', { eager: true }),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(<App {...props} />);
    },
    progress: {
        color: '#10b981',
        showSpinner: true,
    },
});
