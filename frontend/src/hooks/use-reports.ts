'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch } from '@/lib/api';

export type ArAgingBuckets = {
  current: number;
  d1_30: number;
  d31_60: number;
  d61_90: number;
  d90_plus: number;
};

export function useArAging(options?: { allTeams?: boolean; enabled?: boolean }) {
  const [data, setData] = useState<{ buckets: ArAgingBuckets; total: number } | null>(null);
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
        const url = `/api/v1/reports/ar-aging${options?.allTeams ? '?all_teams=1' : ''}`;
        const res = await apiFetch<ApiResponse<{ buckets: ArAgingBuckets; total: number }>>(url);
        if (!cancelled) setData(res.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [options?.allTeams, options?.enabled]);

  return useMemo(() => ({ data, loading, error }), [data, loading, error]);
}

export type RevenuePoint = { period: string; amount: number };

export function useRevenue(options?: { range?: 'day'|'week'|'month'; limit?: number; allTeams?: boolean; enabled?: boolean }) {
  const range = options?.range ?? 'month';
  const limit = Math.max(1, Math.min(options?.limit ?? 6, 24));
  const qs = new URLSearchParams({ range, limit: String(limit) });
  if (options?.allTeams) qs.set('all_teams', '1');
  const url = `/api/v1/reports/revenue?${qs.toString()}`;

  const [data, setData] = useState<{ range: string; currency: string; series: RevenuePoint[]; total: number } | null>(null);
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
        const res = await apiFetch<ApiResponse<{ range: string; currency: string; series: RevenuePoint[]; total: number }>>(url);
        if (!cancelled) setData(res.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [url, options?.enabled]);

  return useMemo(() => ({ data, loading, error }), [data, loading, error]);
}

export type RevenueBreakdownSeries = {
  id: string;
  label: string;
  values: number[];
  total: number;
};

export function useRevenueBreakdown(options?: {
  by?: 'owner' | 'team';
  range?: 'day' | 'week' | 'month';
  limit?: number;
  allTeams?: boolean;
  enabled?: boolean;
}) {
  const by = options?.by ?? 'owner';
  const range = options?.range ?? 'month';
  const limit = Math.max(1, Math.min(options?.limit ?? 6, 24));
  const qs = new URLSearchParams({ by, range, limit: String(limit) });
  if (options?.allTeams) qs.set('all_teams', '1');
  const url = `/api/v1/reports/revenue-breakdown?${qs.toString()}`;

  const [data, setData] = useState<{
    by: 'owner' | 'team';
    range: string;
    currency: string;
    labels: string[];
    series: RevenueBreakdownSeries[];
    totals: number[];
    total: number;
  } | null>(null);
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
        const res = await apiFetch<ApiResponse<{
          by: 'owner' | 'team';
          range: string;
          currency: string;
          labels: string[];
          series: RevenueBreakdownSeries[];
          totals: number[];
          total: number;
        }>>(url);
        if (!cancelled) setData(res.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [url, options?.enabled]);

  return useMemo(() => ({ data, loading, error }), [data, loading, error]);
}

export function useRevenueDrilldown(options: {
  by: 'owner' | 'team';
  period: string; // YYYY-MM (for now)
  allTeams?: boolean;
  enabled?: boolean;
}) {
  const by = options.by;
  const period = options.period;
  const qs = new URLSearchParams({ by, period });
  if (options?.allTeams) qs.set('all_teams', '1');
  const url = `/api/v1/reports/revenue-drilldown?${qs.toString()}`;

  const [data, setData] = useState<{
    by: 'owner' | 'team';
    period: string;
    currency: string;
    items: Array<{ id: string; amount: number; paid_at: string; invoice_id: string; series: { id: string; label: string } }>;
    totals: Record<string, number>;
    total: number;
  } | null>(null);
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
        const res = await apiFetch<ApiResponse<{
          by: 'owner' | 'team';
          period: string;
          currency: string;
          items: Array<{ id: string; amount: number; paid_at: string; invoice_id: string; series: { id: string; label: string } }>;
          totals: Record<string, number>;
          total: number;
        }>>(url);
        if (!cancelled) setData(res.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [url, options?.enabled]);

  return useMemo(() => ({ data, loading, error }), [data, loading, error]);
}
