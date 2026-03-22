'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { Paginated, Product, Tax } from '@/types/crm';

export type ProductFormValues = {
  sku: string;
  name: string;
  unit_price: number;
  active: boolean;
  tax_id?: string | null;
};

type ProductsQuery = {
  q?: string;
  sort?: string; // e.g. 'price' or '-active'
  page?: number;
  perPage?: number;
};

export function useProductsList(perPage = 25, options?: { enabled?: boolean; query?: ProductsQuery }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(options?.query?.perPage ?? perPage));
  if (options?.query?.page) qp.set('page', String(options.query.page));
  if (options?.query?.q) qp.set('q', options.query.q);
  if (options?.query?.sort) qp.set('sort', options.query.sort);
  const path = `/api/v1/products?${qp.toString()}`;

  const [data, setData] = useState<Paginated<Product> | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [nonce, setNonce] = useState(0);

  const refetch = () => { setNonce((v) => v + 1); };

  useEffect(() => {
    let cancelled = false;
    if (options?.enabled === false) {
      setData(null);
      setLoading(false);
      setError(null);
      return;
    }
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const resp = await apiFetch<ApiResponse<Paginated<Product>>>(path);
        if (!cancelled) setData(resp.data);
      } catch (e) {
        // If API rejects unsupported q/sort, refetch without them silently
        const err = e as ApiError;
        if (!cancelled && err && (err.status === 400 || err.status === 422)) {
          try {
            const qp2 = new URLSearchParams();
            qp2.set('per_page', String(options?.query?.perPage ?? perPage));
            if (options?.query?.page) qp2.set('page', String(options.query.page));
            const resp2 = await apiFetch<ApiResponse<Paginated<Product>>>(`/api/v1/products?${qp2.toString()}`);
            if (!cancelled) {
              setData(resp2.data);
              setError(null);
            }
          } catch (e2) {
            if (!cancelled) setError(e2 as ApiError);
          }
        } else {
          if (!cancelled) setError(err);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [options?.enabled, options?.query?.page, options?.query?.perPage, options?.query?.q, options?.query?.sort, nonce]);

  return useMemo(() => ({
    products: data?.data ?? [],
    total: data?.meta?.total ?? (data?.data?.length ?? 0),
    loading,
    error,
    meta: data?.meta ?? {},
    refetch,
  }), [data, error, loading, refetch]);
}

export async function getProduct(id: string) {
  const resp = await apiFetch<ApiResponse<Product>>(`/api/v1/products/${id}`);
  return resp.data;
}

export async function createProduct(values: ProductFormValues & { account_id: string; team_id?: string | null; owner_id?: number | null }): Promise<Product> {
  try {
    const resp = await apiFetch<ApiResponse<Product>>('/api/v1/products', { method: 'POST', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message, error.status, error.errors);
    throw error;
  }
}

export async function updateProduct(id: string, values: ProductFormValues): Promise<Product> {
  try {
    const resp = await apiFetch<ApiResponse<Product>>(`/api/v1/products/${id}`, { method: 'PUT', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message, error.status, error.errors);
    throw error;
  }
}

export async function deleteProduct(id: string): Promise<void> {
  await apiFetch<ApiResponse<unknown>>(`/api/v1/products/${id}`, { method: 'DELETE' });
}

export async function searchProductOptions(q: string): Promise<Array<{ id: string; label: string; price: number; tax_id?: string | null }>> {
  const resp = await apiFetch<ApiResponse<Paginated<Product>>>(`/api/v1/products?per_page=10&q=${encodeURIComponent(q)}`);
  const items = resp.data?.data ?? [];
  return items.map((p) => ({ id: String(p.id), label: `${p.sku} — ${p.name}`, price: p.unit_price, tax_id: p.tax_id ?? null }));
}

export async function fetchTaxes(): Promise<Tax[]> {
  const resp = await apiFetch<ApiResponse<Paginated<Tax>>>(`/api/v1/taxes?active=1&per_page=1000`);
  return resp.data?.data ?? [];
}
