'use client';

import { useCallback, useRef, useState } from 'react';
import { apiFetch } from '@/lib/api';

export type SearchResults = {
  contacts?: unknown[];
  leads?: unknown[];
  companies?: unknown[];
  [key: string]: unknown;
};

export type SearchParams = {
  q: string;
  types?: string[]; // e.g., ['contacts','leads','companies']
  limit?: number; // total or per type depending on backend
  all_teams?: boolean; // if true, search across all teams
};

export function useSearch() {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [results, setResults] = useState<SearchResults>({});
  const controllerRef = useRef<AbortController | null>(null);

  const search = useCallback(async ({ q, types, limit, all_teams }: SearchParams): Promise<SearchResults> => {
    setLoading(true);
    setError(null);
    try {
      // cancel previous in-flight
      if (controllerRef.current) {
        try { controllerRef.current.abort(); } catch {}
      }
      const controller = new AbortController();
      controllerRef.current = controller;

      const params = new URLSearchParams();
      params.set('q', q);
      if (types && types.length > 0) params.set('types', types.join(','));
      if (limit != null) params.set('limit', String(limit));
      if (all_teams) params.set('all_teams', '1');

      // timeout after 5s by default
      const timeout = setTimeout(() => { try { controller.abort(); } catch {} }, 5000);
      const resp = await apiFetch<{ data: SearchResults }>(`/api/v1/search?${params.toString()}`, { signal: controller.signal });
      clearTimeout(timeout);
      const data = resp?.data ?? {};
      setResults(data);
      return data;
    } catch (e) {
      const message = e instanceof Error ? e.message : 'Search failed';
      setError(message);
      setResults({});
      return {};
    } finally {
      setLoading(false);
    }
  }, []);

  const reset = useCallback(() => {
    setResults({});
    setError(null);
    setLoading(false);
  }, []);

  return { loading, error, results, search, reset };
}
