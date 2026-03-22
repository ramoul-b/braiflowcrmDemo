// Resolve API base URL
// - Prefer NEXT_PUBLIC_API_URL
// - In development, fallback to localhost:8000
// - In production, no hardcoded fallback: use same-origin if available, otherwise fail with a clear message.
const API_BASE_URL = (process.env.NEXT_PUBLIC_API_URL || '').trim() || (
  process.env.NODE_ENV === 'production' ? '' : 'http://127.0.0.1:8000/'
);

let AUTH_TOKEN: string | null = null;
let PREFERRED_LOCALE: string | null = null;

export function setPreferredLocale(locale: string | null): void {
  PREFERRED_LOCALE = locale;
}

export function setAuthToken(token: string | null): void {
  AUTH_TOKEN = token;
  if (typeof window !== 'undefined') {
    if (token) {
      try {
        window.localStorage.setItem('auth_token', token);
      } catch {
        // ignore storage errors
      }
    } else {
      try {
        window.localStorage.removeItem('auth_token');
      } catch {
        // ignore storage errors
      }
    }
  }
}

export function getAuthToken(): string | null {
  if (typeof window !== 'undefined') {
    try {
      const token = window.localStorage.getItem('auth_token');
      AUTH_TOKEN = token;
      return token;
    } catch {
      // ignore storage errors
    }
  }

  return AUTH_TOKEN;
}

export type ApiResponse<T> = {
  message: string;
  data: T;
};

export type ApiErrorPayload = {
  message: string;
  errors?: Record<string, string[]>;
};

export class ApiError extends Error {
  public status: number;
  public errors?: Record<string, string[]>;

  constructor(message: string, status: number, errors?: Record<string, string[]>) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

function resolveUrl(path: string): string {
  if (!API_BASE_URL) {
    if (typeof window !== 'undefined' && window.location?.origin) {
      return new URL(path, window.location.origin).toString();
    }
    throw new ApiError(
      'NEXT_PUBLIC_API_URL is required in production when resolving API URLs outside the browser context.',
      0,
    );
  }

  try {
    return new URL(path, API_BASE_URL).toString();
  } catch {
    return `${API_BASE_URL.replace(/\/$/, '')}/${path.replace(/^\//, '')}`;
  }
}

export function resolveApiUrl(path: string): string {
  if (path.startsWith('http')) return path;
  return resolveUrl(path);
}

async function parseResponse(response: Response): Promise<unknown> {
  const contentType = response.headers.get('content-type');

  if (contentType?.includes('application/json')) {
    return response.json();
  }

  return response.text();
}

export async function apiFetch<T>(path: string, init: RequestInit = {}): Promise<T> {
  const url = path.startsWith('http') ? path : resolveUrl(path);
  const headers = new Headers(init.headers ?? {});

  if (!headers.has('Accept')) {
    headers.set('Accept', 'application/json');
  }

  // Accept-Language piloté par la locale du tenant si fournie
  if (!headers.has('Accept-Language')) {
    if (PREFERRED_LOCALE) {
      headers.set('Accept-Language', PREFERRED_LOCALE);
    } else {
      const nav = (typeof navigator !== 'undefined' && navigator.language) ? navigator.language.slice(0, 2) : 'en';
      headers.set('Accept-Language', (nav || 'en'));
    }
  }

  if (init.body && typeof init.body === 'string' && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json');
  }

  // Align with Laravel Sanctum SPA expectations
  if (!headers.has('X-Requested-With')) {
    headers.set('X-Requested-With', 'XMLHttpRequest');
  }

  // If the browser has the XSRF-TOKEN cookie, forward it as X-XSRF-TOKEN header
  if (typeof document !== 'undefined') {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    if (match) {
      try {
        const token = decodeURIComponent(match[1]);
        if (!headers.has('X-XSRF-TOKEN')) {
          headers.set('X-XSRF-TOKEN', token);
        }
      } catch {
        // ignore decode errors
      }
    }
  }

  // Add Bearer token if present
  if (!headers.has('Authorization')) {
    const token = getAuthToken();
    if (token) {
      headers.set('Authorization', `Bearer ${token}`);
    }
  }

  let response: Response;
  try {
    response = await fetch(url, {
      credentials: 'include',
      ...init,
      headers,
    });
  } catch (err) {
    // Surface clearer info for network/CORS issues instead of generic TypeError
    const hint = `Network/CORS error while requesting ${url}. ` +
      `Verify NEXT_PUBLIC_API_URL, API is reachable, and CORS/stateful cookies are configured.`;
    throw new ApiError(hint, 0);
  }

  const payload = await parseResponse(response);

  if (!response.ok) {
    const data = payload as ApiErrorPayload | string;
    const message = typeof data === 'string' ? data : data?.message ?? response.statusText;
    const errors = typeof data === 'string' ? undefined : data?.errors;

    throw new ApiError(message, response.status, errors);
  }

  return payload as T;
}

export function getApiBaseUrl(): string {
  return API_BASE_URL;
}

export function normalizeFieldErrors(errors?: Record<string, string[]>): Record<string, string> {
  if (!errors) {
    return {};
  }

  return Object.entries(errors).reduce<Record<string, string>>((acc, [field, messages]) => {
    if (messages.length > 0) {
      acc[field] = messages[0];
    }

    return acc;
  }, {});
}

export async function fetchCsrfCookie(): Promise<void> {
  await apiFetch('/sanctum/csrf-cookie', {
    method: 'GET',
    credentials: 'include',
  });
}
