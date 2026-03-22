'use client';

import { useEffect, useMemo, useState } from 'react';
import type { Lead, LeadSummary, Paginated } from '@/types/crm';
import { usePaginatedResource } from '@/hooks/use-paginated-resource';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';

export type LeadFormValues = {
  name: string;
  status?: 'new' | 'contacted' | 'qualified' | 'disqualified';
  source?: string | null;
  score?: number | null;
  amount?: number | null;
  currency?: string | null;
  expected_close_date?: string | null; // YYYY-MM-DD
  team_id?: string | null;
  owner_id?: number | null;
};

type LeadsQuery = {
  page?: number;
  perPage?: number;
  q?: string;
  sort?: string; // ex: "-created_at,name"
  owner_id?: number;
  team_id?: string;
  status?: string;
};

export function useLeadsList(perPage = 10, options?: { enabled?: boolean; query?: LeadsQuery }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(options?.query?.perPage ?? perPage));
  if (options?.query?.page) qp.set('page', String(options.query.page));
  if (options?.query?.q) qp.set('q', options.query.q);
  if (options?.query?.sort) qp.set('sort', options.query.sort);
  if (options?.query?.owner_id != null) qp.set('owner_id', String(options.query.owner_id));
  if (options?.query?.team_id) qp.set('team_id', options.query.team_id);
  if (options?.query?.status) qp.set('status', options.query.status);

  const path = `/api/v1/leads?${qp.toString()}`;
  const query = usePaginatedResource<LeadSummary>(path, options);

  const value = useMemo(() => {
    const paginated: Paginated<LeadSummary> | null = query.data;
    const items = paginated?.data ?? [];
    const total = paginated?.meta?.total ?? items.length;
    const meta = paginated?.meta ?? {};

    return {
      leads: items,
      total,
      loading: query.loading,
      error: query.error,
      refetch: query.refetch,
      meta,
    };
  }, [query]);

  return value;
}

export function useLead(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Lead | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (!id || options?.enabled === false) {
      setData(null);
      setLoading(false);
      setError(null);
      return;
    }

    let cancelled = false;
    const fetchOne = async () => {
      setLoading(true);
      setError(null);
      try {
        const response = await apiFetch<ApiResponse<Lead>>(`/api/v1/leads/${id}`);
        if (!cancelled) {
          setData(response.data);
          setLoading(false);
        }
      } catch (err) {
        if (!cancelled) {
          setError(err instanceof ApiError ? err : new ApiError('Unable to load lead', 500));
          setLoading(false);
        }
      }
    };

    void fetchOne();
    return () => {
      cancelled = true;
    };
  }, [id, options?.enabled]);

  return { data, loading, error };
}

export async function createLead(values: LeadFormValues): Promise<Lead> {
  try {
    const response = await apiFetch<ApiResponse<Lead>>('/api/v1/leads', {
      method: 'POST',
      body: JSON.stringify(values),
    });
    return response.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function updateLead(id: string, values: LeadFormValues): Promise<Lead> {
  try {
    const response = await apiFetch<ApiResponse<Lead>>(`/api/v1/leads/${id}`, {
      method: 'PUT',
      body: JSON.stringify(values),
    });
    return response.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function deleteLead(id: string): Promise<void> {
  await apiFetch(`/api/v1/leads/${id}`, { method: 'DELETE' });
}

export async function convertLead(id: string): Promise<{ deal_id?: string; contact_id?: string; company_id?: string }> {
  const resp = await apiFetch<ApiResponse<{ deal_id?: string; contact_id?: string; company_id?: string }>>(`/api/v1/leads/${id}/convert`, {
    method: 'POST',
  });
  return resp.data ?? {};
}
