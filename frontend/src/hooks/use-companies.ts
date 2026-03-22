'use client';

import { useEffect, useMemo, useState } from 'react';
import type { Company, CompanySummary, Paginated } from '@/types/crm';
import { usePaginatedResource } from '@/hooks/use-paginated-resource';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { components } from '@/api/types.gen';

type CompaniesQuery = {
  page?: number;
  perPage?: number;
  q?: string;
  sort?: string; // ex: "-created_at,name"
};

export function useCompaniesList(perPage = 10, options?: { enabled?: boolean; query?: CompaniesQuery }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(options?.query?.perPage ?? perPage));
  if (options?.query?.page) qp.set('page', String(options.query.page));
  if (options?.query?.q) qp.set('q', options.query.q);
  if (options?.query?.sort) qp.set('sort', options.query.sort);

  const path = `/api/v1/companies?${qp.toString()}`;
  const query = usePaginatedResource<CompanySummary>(path, options);

  const value = useMemo(() => {
    const paginated: Paginated<CompanySummary> | null = query.data;
    const items = paginated?.data ?? [];
    const total = paginated?.meta?.total ?? items.length;
    const meta = paginated?.meta ?? {};

    return {
      companies: items,
      total,
      loading: query.loading,
      error: query.error,
      refetch: query.refetch,
      meta,
    };
  }, [query]);

  return value;
}

export function useCompany(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Company | null>(null);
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
        const response = await apiFetch<ApiResponse<Company>>(`/api/v1/companies/${id}`);
        if (!cancelled) {
          setData(response.data);
          setLoading(false);
        }
      } catch (err) {
        if (!cancelled) {
          setError(err instanceof ApiError ? err : new ApiError('Unable to load company', 500));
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

export async function createCompany(values: components['schemas']['StoreCompanyRequest']): Promise<Company> {
  try {
    const response = await apiFetch<ApiResponse<Company>>('/api/v1/companies', {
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

export async function updateCompany(id: string, values: components['schemas']['UpdateCompanyRequest']): Promise<Company> {
  try {
    const response = await apiFetch<ApiResponse<Company>>(`/api/v1/companies/${id}`, {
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

export async function deleteCompany(id: string): Promise<void> {
  await apiFetch(`/api/v1/companies/${id}`, { method: 'DELETE' });
}

export async function linkContactToCompany(companyId: string, contactId: string): Promise<void> {
  await apiFetch(`/api/v1/companies/${companyId}/contacts/${contactId}`, { method: 'POST' });
}

export async function unlinkContactFromCompany(companyId: string, contactId: string): Promise<void> {
  await apiFetch(`/api/v1/companies/${companyId}/contacts/${contactId}`, { method: 'DELETE' });
}
