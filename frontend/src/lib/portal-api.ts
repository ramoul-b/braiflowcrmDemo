'use client';

export type PortalResponse<T> = { message: string; data: T };

export function getPortalToken(): string | null {
  try { return localStorage.getItem('portal_token'); } catch { return null; }
}

export function setPortalToken(token: string | null): void {
  try {
    if (token) localStorage.setItem('portal_token', token);
    else localStorage.removeItem('portal_token');
  } catch {}
}

export async function portalFetch<T = any>(path: string, init?: RequestInit): Promise<T> {
  const token = getPortalToken();
  const headers: HeadersInit = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(init?.headers || {}) };
  if (token) (headers as any)['X-Portal-Token'] = token;
  const resp = await fetch(path, { ...init, headers, credentials: 'include' });
  const contentType = resp.headers.get('content-type') || '';
  const payload = contentType.includes('application/json') ? await resp.json() : await resp.text();
  if (!resp.ok) throw new Error(typeof payload === 'string' ? payload : (payload?.message || 'Portal API error'));
  return payload as T;
}

