import '../css/app.css';
import './bootstrap';
import axios from 'axios'

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'
window.axios = axios

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

// 💡 1. IMPORT TOAST DAN STYLE CSS-NYA DI SINI
import Toast from "vue-toastification";
import "vue-toastification/dist/index.css";


const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    // setup({ el, App, props, plugin }) {
    //     return createApp({ render: () => h(App, props) })
    //         .use(plugin)
    //         .use(ZiggyVue)
    //         .mount(el);
    // },
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(Toast, {
                // 💡 2. DAFTARKAN PLUGIN TOAST SECARA GLOBAL DI SINI
                position: "top-right",
                timeout: 3000,
                closeOnClick: true,
                pauseOnHover: true
            })
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
