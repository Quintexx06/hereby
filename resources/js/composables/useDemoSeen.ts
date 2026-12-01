import { onBeforeUnmount, onMounted } from 'vue';
import { ping } from '@/lib/http';

/* On screen this long before it counts: scanners that run pages rarely wait. */
const DWELL_MS = 2000;

/**
 * Tells the team that a venue's demo was really looked at (spec
 * 2026-12-01-demo-opens): once, after the page has been visible for two
 * seconds. Link scanners in mail gateways fetch the page but rarely run it,
 * so they never get here. No beacon URL (the team's own look), no request.
 */
export function useDemoSeen(url: () => string | null | undefined): void {
    let timer: ReturnType<typeof setTimeout> | undefined;
    let sent = false;

    function countWhileVisible(): void {
        clearTimeout(timer);

        if (sent || document.visibilityState !== 'visible') {
            return;
        }

        timer = setTimeout(() => {
            const target = url();

            if (target) {
                sent = true;
                ping(target);
            }
        }, DWELL_MS);
    }

    onMounted(() => {
        if (!url()) {
            return;
        }

        document.addEventListener('visibilitychange', countWhileVisible);
        countWhileVisible();
    });

    onBeforeUnmount(() => {
        clearTimeout(timer);
        document.removeEventListener('visibilitychange', countWhileVisible);
    });
}
