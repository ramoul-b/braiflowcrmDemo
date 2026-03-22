import createClient from 'openapi-fetch';
import type { paths } from '@/api/types.gen';
import { getAuthToken } from '@/lib/api';

// Keep base URL logic aligned with api.ts
// Prefer NEXT_PUBLIC_API_URL; in dev fallback to localhost.
// In production, avoid hardcoded API host.
const API_BASE_URL = (process.env.NEXT_PUBLIC_API_URL || '').trim() || (
  process.env.NODE_ENV === 'production' ? '' : 'http://127.0.0.1:8000/'
);

function withDefaultHeaders(init?: RequestInit): RequestInit {
  const headers = new Headers(init?.headers ?? {});

  if (!headers.has('Accept')) headers.set('Accept', 'application/json');
  if (!headers.has('X-Requested-With')) headers.set('X-Requested-With', 'XMLHttpRequest');

  // If the browser has the XSRF-TOKEN cookie, forward it
  if (typeof document !== 'undefined') {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    if (match) {
      try {
        const token = decodeURIComponent(match[1]);
        if (!headers.has('X-XSRF-TOKEN')) headers.set('X-XSRF-TOKEN', token);
      } catch {
        // ignore
      }
    }
  }

  if (!headers.has('Authorization')) {
    const token = getAuthToken();
    if (token) headers.set('Authorization', `Bearer ${token}`);
  }

  return { ...init, headers, credentials: 'include' } satisfies RequestInit;
}

// Custom fetch that injects our headers/cookies behavior
async function customFetch(input: RequestInfo | URL, init?: RequestInit): Promise<Response> {
  return fetch(input, withDefaultHeaders(init));
}

export const client = createClient<paths>({
  baseUrl: API_BASE_URL,
  fetch: customFetch,
});

export type TypedClient = typeof client;
