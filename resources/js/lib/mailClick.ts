import { ping } from '@/lib/http';
import { afterSeen } from '@/lib/seen';
import { store } from '@/routes/visits';

const REF = /^[a-z0-9-]{2,60}$/;

/**
 * A plain hereby.ch link from a pitch mail carries «?von=<ref>» (spec
 * 2026-12-01-demo-opens). Once the page has been on screen, the browser
 * tells the team, then drops the ref from the address bar so it doesn't
 * travel on when the page is shared.
 */
export function trackMailClick(): void {
    const params = new URLSearchParams(window.location.search);
    const ref = params.get('von');

    if (!ref || !REF.test(ref)) {
        return;
    }

    afterSeen(() => {
        ping(store.url({ query: { von: ref } }));
        params.delete('von');
        const query = params.toString();
        window.history.replaceState(
            window.history.state,
            '',
            `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`,
        );
    });
}
