import type { ApiEnvelope } from './types';

const BASE = import.meta.env.VITE_API_URL ?? '/api/v1';
const TOKEN_KEY = 'rb_token';
const DEVICE_KEY = 'rb_device_id';

export class ApiError extends Error {
    status: number;
    code?: string;
    errors?: Record<string, string[]>;

    constructor(message: string, status: number, code?: string, errors?: Record<string, string[]>) {
        super(message);
        this.status = status;
        this.code = code;
        this.errors = errors;
    }
}

export const tokenStore = {
    get(): string | null {
        return localStorage.getItem(TOKEN_KEY);
    },
    set(token: string) {
        localStorage.setItem(TOKEN_KEY, token);
    },
    clear() {
        localStorage.removeItem(TOKEN_KEY);
    },
};

export function deviceId(): string {
    let id = localStorage.getItem(DEVICE_KEY);
    if (!id) {
        id = typeof crypto !== 'undefined' && 'randomUUID' in crypto ? crypto.randomUUID() : `dev-${Date.now()}`;
        localStorage.setItem(DEVICE_KEY, id);
    }
    return id;
}

async function request<T>(path: string, options: RequestInit = {}): Promise<ApiEnvelope<T>> {
    const token = tokenStore.get();
    const headers = new Headers(options.headers ?? {});
    headers.set('Accept', 'application/json');

    if (!(options.body instanceof FormData)) {
        headers.set('Content-Type', 'application/json');
    }

    if (token) {
        headers.set('Authorization', `Bearer ${token}`);
    }

    let response: Response;

    try {
        response = await fetch(`${BASE}${path}`, { ...options, headers });
    } catch {
        throw new ApiError('Tidak ada koneksi internet. Periksa jaringan Anda.', 0, 'OFFLINE');
    }

    if (response.status === 204) {
        return { data: null as T, meta: null, message: null };
    }

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        throw new ApiError(
            payload?.message ?? 'Permintaan gagal. Coba lagi.',
            response.status,
            payload?.code,
            payload?.errors,
        );
    }

    return payload as ApiEnvelope<T>;
}

export const api = {
    get: <T>(path: string) => request<T>(path),
    post: <T>(path: string, body?: unknown) => request<T>(path, { method: 'POST', body: body ? JSON.stringify(body) : undefined }),
    put: <T>(path: string, body?: unknown) => request<T>(path, { method: 'PUT', body: body ? JSON.stringify(body) : undefined }),
    del: <T>(path: string, body?: unknown) => request<T>(path, { method: 'DELETE', body: body ? JSON.stringify(body) : undefined }),
    postForm: <T>(path: string, body: FormData) => request<T>(path, { method: 'POST', body }),
};

export function query(params: Record<string, string | number | undefined | null>): string {
    const search = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') search.set(key, String(value));
    });
    const result = search.toString();
    return result ? `?${result}` : '';
}
