/**
 * Minimal JSON fetch wrapper used by the polling loops (notification bell,
 * messages hub). Laravel's CSRF is handled via the XSRF-TOKEN cookie, which
 * is exactly how axios does it behind the scenes.
 */

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : null;
}

export async function api<T>(url: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers(options.headers);
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    const token = xsrfToken();
    if (token) {
        headers.set('X-XSRF-TOKEN', token);
    }
    if (typeof options.body === 'string') {
        headers.set('Content-Type', 'application/json');
    }

    const response = await fetch(url, { ...options, headers });

    if (!response.ok) {
        let message = `Request failed (${response.status})`;
        try {
            const data = await response.json() as {
                message?: string;
                error?: string;
            };
            message = data.message ?? data.error ?? message;
        } catch {
            // Non-JSON error body — keep the generic message.
        }
        throw new Error(message);
    }

    return response.json() as Promise<T>;
}
