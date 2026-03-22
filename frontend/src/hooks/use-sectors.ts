'use client';

import { apiFetch, ApiResponse } from '@/lib/api';
import { useEffect, useState } from 'react';

export type Sector = { id: string; name: string; slug: string };

export function useSectors(options?: { enabled?: boolean }) {
  const [data, setData] = useState<Sector[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<Error | null>(null);

  useEffect(() => {
    if (options?.enabled === false) return;
    let cancelled = false;
    (async () => {
      setLoading(true); setError(null);
      try {
        const resp = await apiFetch<ApiResponse<Sector[]>>('/api/v1/sectors');
        if (!cancelled) setData(resp.data ?? []);
      } catch (e) {
        if (!cancelled) setError(e as Error);
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => { cancelled = true; };
  }, [options?.enabled]);

  return { sectors: data, loading, error };
}

