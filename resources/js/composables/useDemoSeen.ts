import { onBeforeUnmount, onMounted } from 'vue';
import { ping } from '@/lib/http';
import { afterSeen } from '@/lib/seen';

/**
 * Tells the team that a venue's demo was really looked at (spec
 * 2026-12-01-demo-opens): once, after the page has been visible for two
 * seconds. Link scanners in mail gateways fetch the page but rarely run it,
 * so they never get here. No beacon URL (the team's own look), no request.
 */
export function useDemoSeen(url: () => string | null | undefined): void {
    let stop: (() => void) | undefined;

    onMounted(() => {
        const target = url();

        if (target) {
            stop = afterSeen(() => ping(target));
        }
    });

    onBeforeUnmount(() => stop?.());
}
