'use client';

import { useCallback, useEffect, useState } from 'react';
import { portalFetch, PortalResponse, setPortalToken } from '@/lib/portal-api';

type PortalUser = { id: string; name: string; email: string };

export function usePortalAuth() {
  const [user, setUser] = useState<PortalUser | null>(null);
  const [status, setStatus] = useState<'loading'|'authenticated'|'unauthenticated'>('loading');

  const refresh = useCallback(async () => {
    try {
      const resp = await portalFetch<PortalResponse<PortalUser>>('/api/v1/portal/me', { method: 'GET' });
      setUser(resp.data);
      setStatus('authenticated');
      return true;
    } catch {
      setUser(null);
      setStatus('unauthenticated');
      return false;
    }
  }, []);

  useEffect(() => { void refresh(); }, [refresh]);

  const requestLink = useCallback(async (email: string) => {
    await portalFetch<PortalResponse<unknown>>('/api/v1/portal/auth/request', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email }),
    });
  }, []);

  const loginWithToken = useCallback(async (token: string) => {
    const resp = await portalFetch<PortalResponse<{ token: string; contact: PortalUser }>>(`/api/v1/portal/auth/login?token=${encodeURIComponent(token)}`, { method: 'GET' });
    setPortalToken(resp.data.token);
    setUser(resp.data.contact);
    setStatus('authenticated');
  }, []);

  const logout = useCallback(async () => {
    try { await portalFetch('/api/v1/portal/auth/logout', { method: 'POST' }); } catch {}
    setPortalToken(null);
    setUser(null);
    setStatus('unauthenticated');
  }, []);

  return { user, status, requestLink, loginWithToken, logout, refresh } as const;
}

