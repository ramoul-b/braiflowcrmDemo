'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch } from '@/lib/api';
import type { Paginated } from '@/types/crm';

type Options = {
  enabled?: boolean;
  immediate?: boolean;
};

type State<T> = {
  data: Paginated<T> | null;
  loading: boolean;
  error: ApiError | null;
};

export function usePaginatedResource<T>(path: string, { enabled = true, immediate = true }: Options = {}) {
  const [state, setState] = useState<State<T>>({ data: null, loading: immediate && enabled, error: null });
  const [nonce, setNonce] = useState(0);

  const refetch = useCallback(() => {
    setNonce((value) => value + 1);
  }, []);

  useEffect(() => {
    if (!enabled) {
      setState((current) => ({ ...current, loading: false }));
      return;
    }

    let cancelled = false;

    const fetchData = async () => {
      setState((current) => ({ ...current, loading: true, error: null }));

      try {
        const response = await apiFetch<ApiResponse<Paginated<T>>>(path);

        if (cancelled) {
          return;
        }

        setState({ data: response.data, loading: false, error: null });
      } catch (error) {
        if (cancelled) {
          return;
        }

        setState({
          data: null,
          loading: false,
          error: error instanceof ApiError ? error : new ApiError('Unable to load data', 500),
        });
      }
    };

    void fetchData();

    return () => {
      cancelled = true;
    };
  }, [enabled, path, nonce]);

  const value = useMemo(
    () => ({
      data: state.data,
      loading: state.loading,
      error: state.error,
      refetch,
    }),
    [refetch, state.data, state.error, state.loading]
  );

  return value;
}
