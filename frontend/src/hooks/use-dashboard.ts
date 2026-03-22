'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch } from '@/lib/api';
import type { DashboardConfigPayload, DashboardUserOverrides } from '@/lib/dashboard-config';

export function useDashboardConfig(options?: { enabled?: boolean }) {
  const [data, setData] = useState<DashboardConfigPayload | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [nonce, setNonce] = useState(0);

  const refetch = useCallback(() => {
    setNonce((value) => value + 1);
  }, []);

  useEffect(() => {
    if (options?.enabled === false) {
      setData(null);
      setLoading(false);
      setError(null);
      return;
    }

    let cancelled = false;

    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const response = await apiFetch<ApiResponse<DashboardConfigPayload>>('/api/v1/dashboard/config');
        if (!cancelled) {
          setData(response.data);
        }
      } catch (err) {
        if (!cancelled) {
          setError(err as ApiError);
        }
      } finally {
        if (!cancelled) {
          setLoading(false);
        }
      }
    };

    void run();

    return () => {
      cancelled = true;
    };
  }, [options?.enabled, nonce]);

  return useMemo(() => ({ data, loading, error, refetch }), [data, loading, error, refetch]);
}

export function useSaveDashboardOverrides() {
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  const save = useCallback(async (payload: DashboardUserOverrides): Promise<DashboardUserOverrides> => {
    setIsSaving(true);
    setError(null);

    try {
      const response = await apiFetch<ApiResponse<DashboardUserOverrides>>('/api/v1/dashboard/overrides', {
        method: 'PUT',
        body: JSON.stringify(payload),
      });

      return response.data;
    } catch (err) {
      const apiError = err as ApiError;
      setError(apiError);
      throw apiError;
    } finally {
      setIsSaving(false);
    }
  }, []);

  return { save, isSaving, error };
}

export type DashboardWidgetItem = {
  status: 'ok' | 'empty' | 'error';
  data: unknown;
};

export function useDashboardWidgets(options: {
  keys: string[];
  allTeams?: boolean;
  enabled?: boolean;
}) {
  const [data, setData] = useState<Record<string, DashboardWidgetItem>>({});
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [nonce, setNonce] = useState(0);

  const keysHash = useMemo(() => JSON.stringify([...options.keys].sort()), [options.keys]);
  const keysCsv = useMemo(() => options.keys.join(','), [options.keys]);

  const refetch = useCallback(() => {
    setNonce((value) => value + 1);
  }, []);

  useEffect(() => {
    if (options.enabled === false || keysCsv.length === 0) {
      setData({});
      setLoading(false);
      setError(null);
      return;
    }

    let cancelled = false;

    const run = async () => {
      setLoading(true);
      setError(null);

      try {
        const query = new URLSearchParams();
        query.set('keys', keysCsv);
        if (options.allTeams) {
          query.set('all_teams', '1');
        }

        const response = await apiFetch<ApiResponse<{ items: Record<string, DashboardWidgetItem> }>>(
          `/api/v1/dashboard/widgets?${query.toString()}`,
        );

        if (!cancelled) {
          setData(response.data.items ?? {});
        }
      } catch (err) {
        if (!cancelled) {
          setError(err as ApiError);
        }
      } finally {
        if (!cancelled) {
          setLoading(false);
        }
      }
    };

    void run();

    return () => {
      cancelled = true;
    };
  }, [options.enabled, options.allTeams, keysHash, keysCsv, nonce]);

  return useMemo(() => ({ data, loading, error, refetch }), [data, loading, error, refetch]);
}
