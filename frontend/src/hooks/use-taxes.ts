'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { Paginated, Tax } from '@/types/crm';

export type TaxFormValues = {
  name: string;
  code: string;
  rate: number;
  active?: boolean;
};

export function useTaxes(options?: { enabled?: boolean }) {
  const [data, setData] = useState<Tax[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (options?.enabled === false) return;
    let cancelled = false;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        // Fetch active taxes with a high per_page and read paginated shape
        const resp = await apiFetch<ApiResponse<Paginated<Tax>>>(`/api/v1/taxes?active=1&per_page=1000`);
        if (!cancelled) setData(resp.data?.data ?? []);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [options?.enabled]);

  return useMemo(() => ({ taxes: data, loading, error }), [data, error, loading]);
}

export async function getTax(id: string): Promise<Tax> {
  const resp = await apiFetch<ApiResponse<Tax>>(`/api/v1/taxes/${id}`);
  return resp.data;
}

export async function createTax(values: TaxFormValues & { account_id: string }): Promise<Tax> {
  try {
    const resp = await apiFetch<ApiResponse<Tax>>('/api/v1/taxes', { method: 'POST', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message, error.status, error.errors);
    throw error;
  }
}

export async function updateTax(id: string, values: TaxFormValues): Promise<Tax> {
  try {
    const resp = await apiFetch<ApiResponse<Tax>>(`/api/v1/taxes/${id}`, { method: 'PUT', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message, error.status, error.errors);
    throw error;
  }
}

export async function deleteTax(id: string): Promise<void> {
  await apiFetch<ApiResponse<unknown>>(`/api/v1/taxes/${id}`, { method: 'DELETE' });
}
