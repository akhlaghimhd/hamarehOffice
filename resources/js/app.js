import '../css/app.css';
import logoMark from '../images/branding/logo-mark.png';
import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { ConfigProvider } from 'reka-ui';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

const favicon = document.querySelector('link[rel="icon"]');
if (favicon) favicon.href = logoMark;

createInertiaApp({
    title: (title) => title ? (title + ' - هماره‌یار') : 'هماره‌یار',
    resolve: (name) => resolvePageComponent('./Pages/' + name + '.vue', import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h(
                ConfigProvider,
                { dir: 'rtl', locale: 'fa-IR' },
                { default: () => h(App, props) },
            ),
        })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});