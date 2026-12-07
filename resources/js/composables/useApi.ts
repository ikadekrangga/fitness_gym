import { toast } from 'vue-sonner';
import { getCsrfToken } from '@/lib/utils';

/** Error thrown for non-2xx API responses, carrying the standard envelope. */
export class ApiError extends Error {
    constructor(
        message: string,
        public readonly status: number,
        public readonly errors: Record<string, string[]> | null = null,
    ) {
        super(message);
    }

    /** First validation message for a field, if any. */
    field(name: string): string | undefined {
        return this.errors?.[name]?.[0];
    }
}

export interface ApiEnvelope<T> {
    success: boolean;
    message: string;
    data: T;
    meta?: {
        current_page: number;
        per_page: number;
        total: number;
        last_page: number;
    };
}

type Query = Record<string, string | number | boolean | null | undefined>;

const buildUrl = (path: string, query?: Query): string => {
    const url = new URL(
        `/api/${path.replace(/^\//, '')}`,
        window.location.origin,
    );
    Object.entries(query ?? {}).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            url.searchParams.set(key, String(value));
        }
    });

    return url.toString();
};

const xsrfToken = (): string => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
};

/*
 * Laravel checks X-CSRF-TOKEN before X-XSRF-TOKEN. The page's csrf_token is a
 * snapshot from the last Inertia load and goes stale when the session is
 * regenerated elsewhere (e.g. logging in as another account in a second tab),
 * while the XSRF-TOKEN cookie is refreshed on every response. So send only the
 * cookie when it exists and fall back to the page token otherwise.
 */
const csrfHeaders = (): Record<string, string> => {
    const cookie = xsrfToken();

    return cookie
        ? { 'X-XSRF-TOKEN': cookie }
        : { 'X-CSRF-TOKEN': getCsrfToken() };
};

async function request<T>(
    method: string,
    path: string,
    body?: unknown,
    query?: Query,
): Promise<ApiEnvelope<T>> {
    const response = await fetch(buildUrl(path, query), {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            ...(body !== undefined
                ? { 'Content-Type': 'application/json' }
                : {}),
            ...csrfHeaders(),
        },
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    const payload = (await response
        .json()
        .catch(() => null)) as ApiEnvelope<T> & {
        errors?: Record<string, string[]>;
    };

    if (!response.ok || !payload?.success) {
        throw new ApiError(
            payload?.message ?? 'Terjadi kesalahan pada server.',
            response.status,
            payload?.errors ?? null,
        );
    }

    return payload;
}

/**
 * Thin client for the NR Gym API (/api/*), sharing the session cookie with Inertia.
 * Every call resolves to the { success, message, data, meta } envelope or throws ApiError.
 */
export function useApi() {
    return {
        get: <T>(path: string, query?: Query) =>
            request<T>('GET', path, undefined, query),
        post: <T>(path: string, body: unknown = {}) =>
            request<T>('POST', path, body),
        put: <T>(path: string, body: unknown) => request<T>('PUT', path, body),
        del: <T>(path: string) => request<T>('DELETE', path),
        /** Shows the API message as a toast and re-throws nothing: use for fire-and-forget actions. */
        notifyError: (error: unknown) => {
            toast.error(
                error instanceof ApiError
                    ? error.message
                    : 'Tidak dapat terhubung ke server.',
            );
        },
        exportUrl: (path: string, query?: Query) => buildUrl(path, query),
    };
}
