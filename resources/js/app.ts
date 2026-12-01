import { createInertiaApp, router } from '@inertiajs/vue3';
import { defineAsyncComponent } from 'vue';
import { registerDirectives } from '@/directives';
import { initializeFlashToast } from '@/lib/flashToast';
import { trackMailClick } from '@/lib/mailClick';

/*
 * Layouts load on demand: a guest opening a personal link must not download
 * the couple's app (sidebar, dialogs, auth) to see an invitation (rule 2).
 */
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'));
const AuthLayout = defineAsyncComponent(
    () => import('@/layouts/AuthLayout.vue'),
);
const MarketingLayout = defineAsyncComponent(
    () => import('@/layouts/MarketingLayout.vue'),
);
const SettingsLayout = defineAsyncComponent(
    () => import('@/layouts/settings/Layout.vue'),
);

const appName = import.meta.env.VITE_APP_NAME || 'Hereby';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome' ||
                name.startsWith('topics/') ||
                name.startsWith('legal/') ||
                name.startsWith('venues/'):
                return MarketingLayout;
            case name === 'ErrorPage' ||
                name.startsWith('invitation/') ||
                name.startsWith('setup/') ||
                name.startsWith('witness/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => registerDirectives(app),
    defaults: {
        /*
         * Moving to another page cross-fades through the View Transitions API
         * (motion.css); form posts, partial reloads and kept state swap at once.
         */
        visitOptions: (_href, options) =>
            (options.method ?? 'get') === 'get' &&
            !options.preserveState &&
            !options.only?.length
                ? { viewTransition: true }
                : {},
    },
    // The brand's claret, visible on porcelain and on the dark sidebar.
    progress: {
        color: 'oklch(0.52 0.16 6)',
        delay: 120,
    },
});

/*
 * Nav links prefetch on hover so a page opens the moment it is clicked.
 * Anything the couple saves makes those copies stale, so drop them.
 */
router.on('finish', (event) => {
    if (event.detail.visit.method !== 'get') {
        router.flushAll();
    }
});

// This will listen for flash toast data from the server...
initializeFlashToast();

// A plain link from a pitch mail, «?von=<ref>»: the team sees it was opened.
trackMailClick();
