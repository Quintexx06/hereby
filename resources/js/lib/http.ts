/**
 * JSON requests outside Inertia visits (e.g. the import preview). Sends
 * Laravel's XSRF token from its cookie, like Inertia does.
 */
function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export class HttpError extends Error {
    constructor(
        message: string,
        public readonly errors: Record<string, string[]> = {},
    ) {
        super(message);
    }
}

/**
 * Fire and forget: a small POST whose answer nobody waits for, e.g. the
 * venue demo's beacon. It may fail quietly.
 */
export function ping(url: string): void {
    void fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
    }).catch(() => undefined);
}

export async function postForm<T>(url: string, body: FormData): Promise<T> {
    const response = await fetch(url, {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new HttpError(
            data.message ??
                'Etwas ist schiefgelaufen. Versucht es noch einmal.',
            data.errors,
        );
    }

    return data as T;
}
