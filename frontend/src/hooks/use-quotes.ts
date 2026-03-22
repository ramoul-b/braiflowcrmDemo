'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors, getAuthToken } from '@/lib/api';
import type { Paginated, Quote, QuoteLine, QuoteSummary, Tax } from '@/types/crm';

export type QuoteFormValues = {
  currency: string;
  issue_date?: string | null;
  due_date?: string | null;
  company_id?: string | null;
  contact_id?: string | null;
  notes?: string | null;
  lines: QuoteLine[];
  owner_id?: number | null;
  team_id?: string | null;
  account_id?: string;
   custom_json?: Record<string, unknown> | null;
};

type QuotesQuery = {
  q?: string;
  status?: string;
  owner_id?: number;
  team_id?: string;
  page?: number;
  perPage?: number;
  sort?: string;
};

export function useQuotesList(perPage = 25, options?: { enabled?: boolean; query?: QuotesQuery }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(options?.query?.perPage ?? perPage));
  if (options?.query?.page) qp.set('page', String(options.query.page));
  if (options?.query?.q) qp.set('q', options.query.q);
  if (options?.query?.status) qp.set('status', options.query.status);
  if (options?.query?.owner_id != null) qp.set('owner_id', String(options.query.owner_id));
  if (options?.query?.team_id) qp.set('team_id', options.query.team_id);
  if (options?.query?.sort) qp.set('sort', options.query.sort);
  const path = `/api/v1/quotes?${qp.toString()}`;

  const [data, setData] = useState<Paginated<QuoteSummary> | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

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
        const resp = await apiFetch<ApiResponse<Paginated<QuoteSummary>>>(path);
        if (!cancelled) setData(resp.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [options?.enabled, options?.query?.page, options?.query?.perPage, options?.query?.q, options?.query?.status, options?.query?.owner_id, options?.query?.team_id, options?.query?.sort]);

  return useMemo(() => ({
    quotes: data?.data ?? [],
    total: data?.meta?.total ?? (data?.data?.length ?? 0),
    loading,
    error,
    meta: data?.meta ?? {},
  }), [data, error, loading]);
}

export function useQuote(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Quote | null>(null);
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
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const resp = await apiFetch<ApiResponse<Quote>>(`/api/v1/quotes/${id}`);
        if (!cancelled) setData(resp.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [id, options?.enabled]);

  return { data, loading, error };
}

export async function createQuote(values: QuoteFormValues): Promise<Quote> {
  try {
    const resp = await apiFetch<ApiResponse<Quote>>('/api/v1/quotes', { method: 'POST', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message, error.status, error.errors);
    throw error;
  }
}

export async function updateQuote(id: string, values: QuoteFormValues): Promise<Quote> {
  try {
    const resp = await apiFetch<ApiResponse<Quote>>(`/api/v1/quotes/${id}`, { method: 'PUT', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message, error.status, error.errors);
    throw error;
  }
}

export async function sendQuote(id: string, payload: { to: string; subject: string; body: string; cc?: string }): Promise<void> {
  await apiFetch<ApiResponse<unknown>>(`/api/v1/quotes/${id}/send`, { method: 'POST', body: JSON.stringify(payload) });
}

export async function acceptQuote(id: string): Promise<void> {
  await apiFetch<ApiResponse<unknown>>(`/api/v1/quotes/${id}/accept`, { method: 'POST' });
}

export async function declineQuote(id: string): Promise<void> {
  await apiFetch<ApiResponse<unknown>>(`/api/v1/quotes/${id}/decline`, { method: 'POST' });
}

export async function generateQuotePdf(id: string): Promise<{ url: string; preview_url?: string }> {
  // Use a same-origin proxy (Next route) to avoid CORS issues towards the API domain.
  // We bypass apiFetch here so the browser calls the frontend domain, not the API_BASE_URL.
  const headers: HeadersInit = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
  const token = getAuthToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  const resp = await fetch(`/api/quote-pdf/${id}`, {
    method: 'POST',
    headers,
    credentials: 'include',
  });

  const text = await resp.text();
  let payload: ApiResponse<{ url: string; preview_url?: string }> | string;
  try {
    payload = JSON.parse(text) as ApiResponse<{ url: string; preview_url?: string }>;
  } catch {
    payload = text;
  }

  if (!resp.ok) {
    const message = typeof payload === 'string' ? payload || 'Unable to generate quote PDF' : payload.message || 'Unable to generate quote PDF';
    throw new ApiError(message, resp.status);
  }

  if (typeof payload === 'string') {
    throw new ApiError('Unexpected response from quote PDF endpoint', resp.status);
  }

  return payload.data;
}

export async function downloadQuotePdf(id: string): Promise<void> {
  const headers: HeadersInit = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/pdf' };
  const token = getAuthToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  const resp = await fetch(`/api/quote-pdf/${id}/download`, {
    method: 'GET',
    headers,
    credentials: 'include',
  });

  if (!resp.ok) {
    const text = await resp.text();
    let message = text || 'Unable to download quote PDF';
    try {
      const parsed = JSON.parse(text) as { message?: string };
      if (parsed?.message) message = parsed.message;
    } catch {
      // Keep raw text fallback
    }
    throw new ApiError(message, resp.status);
  }

  const blob = await resp.blob();
  const cd = resp.headers.get('content-disposition') || '';
  const match = cd.match(/filename=\"?([^\";]+)\"?/i);
  const filename = match?.[1] || `quote-${id}.pdf`;

  const blobUrl = URL.createObjectURL(blob);
  try {
    const a = document.createElement('a');
    a.href = blobUrl;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
  } finally {
    URL.revokeObjectURL(blobUrl);
  }
}

export async function submitQuoteForApproval(id: string): Promise<Quote> {
  const resp = await apiFetch<ApiResponse<Quote>>(`/api/v1/quotes/${id}/submit_for_approval`, { method: 'POST' });
  return resp.data;
}

export async function approveQuote(id: string): Promise<Quote> {
  const resp = await apiFetch<ApiResponse<Quote>>(`/api/v1/quotes/${id}/approve`, { method: 'POST' });
  return resp.data;
}

export async function rejectQuote(id: string): Promise<Quote> {
  const resp = await apiFetch<ApiResponse<Quote>>(`/api/v1/quotes/${id}/reject`, { method: 'POST' });
  return resp.data;
}

export async function getQuotePublicLink(id: string): Promise<{ token: string; url: string; expires_at: string }> {
  const resp = await apiFetch<ApiResponse<{ token: string; url: string; expires_at: string }>>(`/api/v1/quotes/${id}/public-link`);
  return resp.data;
}

export function useQuoteTotals(lines: QuoteLine[], taxes: Tax[]) {
  return useMemo(() => {
    let subtotal = 0;
    let tax_total = 0;
    for (const l of lines) {
      const qty = Number(l.quantity || 0);
      const price = Number(l.unit_price || 0);
      const base = qty * price;
      let discount = 0;
      if (l.discount_type === 'amount') discount = Number(l.discount_value || 0);
      else if (l.discount_type === 'percent') discount = base * (Number(l.discount_value || 0) / 100);
      const lineSubtotal = Math.max(0, base - discount);
      subtotal += lineSubtotal;
      const rate = taxes.find((t) => t.id === (l.tax_id || ''))?.rate ?? 0;
      tax_total += lineSubtotal * (rate / 100);
    }
    const grand_total = subtotal + tax_total;
    return { subtotal, tax_total, grand_total };
  }, [lines, taxes]);
}
