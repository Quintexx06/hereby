/* On screen this long before it counts: scanners that run pages rarely wait. */
const DWELL_MS = 2000;

/**
 * Runs `callback` once, after the page has been visible for two seconds
 * (spec 2026-12-01-demo-opens): a person looked, not a mail link scanner
 * that fetched it. Hidden again before that, the clock starts over.
 * Returns a function that stops waiting.
 */
export function afterSeen(callback: () => void): () => void {
    let timer: ReturnType<typeof setTimeout> | undefined;
    let done = false;

    function countWhileVisible(): void {
        clearTimeout(timer);

        if (done || document.visibilityState !== 'visible') {
            return;
        }

        timer = setTimeout(() => {
            done = true;
            document.removeEventListener('visibilitychange', countWhileVisible);
            callback();
        }, DWELL_MS);
    }

    document.addEventListener('visibilitychange', countWhileVisible);
    countWhileVisible();

    return () => {
        clearTimeout(timer);
        document.removeEventListener('visibilitychange', countWhileVisible);
    };
}
