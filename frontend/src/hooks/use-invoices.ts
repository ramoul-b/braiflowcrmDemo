'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { Paginated } from '@/types/crm';
import type { Invoice, InvoiceLine, InvoiceSummary, Payment, CreditNoteSummary } from '@/types/crm';

export type InvoiceFormValues = {
  currency: string;
  issue_date?: string | null;
  due_date?: string | null;
  company_id?: string | null;
  contact_id?: string | null;
  notes?: string | null;
  lines: InvoiceLine[];
  owner_id?: number | null;
  team_id?: string | null;
  account_id?: string;
};

export type InvoicesQuery = {
  q?: string;
  status?: string;
  owner_id?: number;
  team_id?: string;
  page?: number;
  perPage?: number;
  sort?: string;
};

// RTK-Query-like signature to align with requested names
export function useGetInvoicesQuery(options?: { query?: InvoicesQuery; enabled?: boolean }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(options?.query?.perPage ?? 25));
  if (options?.query?.page) qp.set('page', String(options.query.page));
  if (options?.query?.q) qp.set('q', options.query.q);
  if (options?.query?.status) qp.set('status', options.query.status);
  if (options?.query?.owner_id != null) qp.set('owner_id', String(options.query.owner_id));
  if (options?.query?.team_id) qp.set('team_id', options.query.team_id);
  if (options?.query?.sort) qp.set('sort', options.query.sort);
  const path = `/api/v1/invoices?${qp.toString()}`;

  const [data, setData] = useState<Paginated<InvoiceSummary> | null>(null);
  const [isLoading, setLoading] = useState(false);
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
        const resp = await apiFetch<ApiResponse<Paginated<InvoiceSummary>>>(path);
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
    data: data?.data ?? [],
    meta: data?.meta ?? {},
    isLoading,
    isError: !!error,
    error,
    total: data?.meta?.total ?? (data?.data?.length ?? 0),
  }), [data, error, isLoading]);
}

export function useInvoice(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Invoice | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [nonce, setNonce] = useState(0);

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
        const resp = await apiFetch<ApiResponse<Invoice>>(`/api/v1/invoices/${id}`);
        if (!cancelled) setData(resp.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [id, options?.enabled, nonce]);

  const refetch = () => setNonce((n) => n + 1);
  return { data, loading, error, refetch };
}

export function useCreateInvoiceMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (values: unknown): Promise<Invoice> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Invoice>>('/api/v1/invoices', { method: 'POST', body: JSON.stringify(values) });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      if (err instanceof ApiError && err.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(err.errors))[0] ?? err.message, err.status, err.errors);
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useUpdateInvoiceMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string, values: unknown): Promise<Invoice> => {
    setLoading(true);
    setError(null);
    try {
      // Backend expects PATCH semantics
      const resp = await apiFetch<ApiResponse<Invoice>>(`/api/v1/invoices/${id}`, { method: 'PATCH', body: JSON.stringify(values) });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      if (err instanceof ApiError && err.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(err.errors))[0] ?? err.message, err.status, err.errors);
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useSendInvoiceMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string, payload?: { to?: string | string[]; cc?: string | string[]; subject?: string; body?: string }): Promise<void> => {
    setLoading(true);
    setError(null);
    try {
      await apiFetch<ApiResponse<unknown>>(`/api/v1/invoices/${id}/send`, { method: 'POST', body: JSON.stringify(payload ?? {}) });
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export async function generateInvoicePdf(id: string): Promise<void> {
  // Backend queues PDF generation and returns an ack; no URL provided here
  await apiFetch<ApiResponse<{ invoice_id: string }>>(`/api/v1/invoices/${id}/pdf`, { method: 'POST' });
}

// Payments
export function useAddPaymentMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (invoiceId: string, data: { amount: number; method: 'cash'|'transfer'|'card'|string; paid_at?: string | null; notes?: string | null }): Promise<Payment> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Payment>>(`/api/v1/invoices/${invoiceId}/payments`, { method: 'POST', body: JSON.stringify(data) });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      if (err instanceof ApiError && err.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(err.errors))[0] ?? err.message, err.status, err.errors);
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useDeletePaymentMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (paymentId: string): Promise<void> => {
    setLoading(true);
    setError(null);
    try {
      await apiFetch<ApiResponse<unknown>>(`/api/v1/payments/${paymentId}`, { method: 'DELETE' });
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

// Credit notes
export function useCreateCreditNoteMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (invoiceId: string, data: { reason?: string | null; total: number }): Promise<CreditNoteSummary> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<CreditNoteSummary>>(`/api/v1/invoices/${invoiceId}/credit-notes`, { method: 'POST', body: JSON.stringify(data) });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      if (err instanceof ApiError && err.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(err.errors))[0] ?? err.message, err.status, err.errors);
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export async function generateCreditNotePdf(id: string): Promise<void> {
  // Queue credit note PDF generation if backend works like invoices
  await apiFetch<ApiResponse<{ credit_note_id: string }>>(`/api/v1/credit-notes/${id}/pdf`, { method: 'POST' });
}

export async function convertQuoteToInvoice(quoteId: string): Promise<Invoice> {
  const resp = await apiFetch<ApiResponse<Invoice>>(`/api/v1/quotes/${quoteId}/convert-to-invoice`, { method: 'POST' });
  return resp.data;
}

export function useInvoiceTotals(lines: InvoiceLine[], taxes: Array<{ id: string; rate: number }>) {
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
