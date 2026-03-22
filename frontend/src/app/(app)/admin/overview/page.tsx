'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { apiFetch } from '@/lib/api';
import { useAuth } from '@/hooks/use-auth';

type Metrics = {
  users: number;
  teams: number;
  quotes_30d: number;
  invoices_30d: number;
  revenue_30d: number;
  overdue_invoices: number;
  license: { required: boolean; status: Record<string, unknown> };
  currency: string;
};

type AiUsage = {
  totals?: {
    requests?: number;
    tokens?: number;
    cost_usd?: number;
    avg_duration_ms?: number;
  };
};

export default function AdminOverview(): JSX.Element {
  const t = useTranslations();
  const { user } = useAuth();
  const [loading, setLoading] = useState(true);
  const [metrics, setMetrics] = useState<Metrics | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [aiUsage, setAiUsage] = useState<AiUsage | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const resp = await apiFetch<{ message: string; data: Metrics }>('/api/v1/admin/metrics', { method: 'GET' });
        if (!cancelled) setMetrics(resp.data);
      } catch (e) {
        if (!cancelled) setError(e instanceof Error ? e.message : String(e));
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => { cancelled = true; };
  }, []);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!(user?.permissions ?? []).includes('roles.manage')) return;
      try {
        const resp = await apiFetch<{ message: string; data: AiUsage }>('/api/v1/admin/ai/usage?days=7', { method: 'GET' });
        if (!cancelled) setAiUsage(resp.data);
      } catch {
        if (!cancelled) setAiUsage(null);
      }
    })();
    return () => { cancelled = true; };
  }, [user]);

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.overview.title', { default: 'Admin Overview' })}</h1>

      {loading ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
      ) : error ? (
        <div className="rounded-xl border border-red-800/60 bg-red-900/20 p-4 text-sm text-red-100">{error}</div>
      ) : metrics ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <MetricCard label={t('admin.metrics.users', { default: 'Users' })} value={metrics.users} />
          <MetricCard label={t('admin.metrics.teams', { default: 'Teams' })} value={metrics.teams} />
          <MetricCard label={t('admin.metrics.quotes30', { default: 'Quotes (30d)' })} value={metrics.quotes_30d} />
          <MetricCard label={t('admin.metrics.invoices30', { default: 'Invoices (30d)' })} value={metrics.invoices_30d} />
          <MetricCard label={t('admin.metrics.revenue30', { default: 'Revenue (30d)' })} value={`${metrics.revenue_30d.toFixed(2)} ${metrics.currency}`} />
          <MetricCard label={t('admin.metrics.overdue', { default: 'Overdue invoices' })} value={metrics.overdue_invoices} />
        </div>
      ) : null}

      <div className="mt-6 rounded-2xl border border-slate-800 bg-slate-950/60 p-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.widget.title', { default: 'AI usage (7d)' })}</p>
            <p className="text-xs text-slate-500">{t('admin.ai.usage.widget.subtitle', { default: 'Requests, tokens, cost, latency.' })}</p>
          </div>
          <a className="text-xs font-semibold text-indigo-300 hover:text-indigo-200" href="/admin/ai/usage">
            {t('admin.ai.usage.widget.link', { default: 'Open AI usage' })}
          </a>
        </div>
        <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <MiniMetric label={t('admin.ai.usage.requests', { default: 'Requests' })} value={aiUsage?.totals?.requests ?? 0} />
          <MiniMetric label={t('admin.ai.usage.tokens', { default: 'Tokens' })} value={aiUsage?.totals?.tokens ?? 0} />
          <MiniMetric label={t('admin.ai.usage.cost', { default: 'Cost (USD)' })} value={(aiUsage?.totals?.cost_usd ?? 0).toFixed(4)} />
          <MiniMetric label={t('admin.ai.usage.latency', { default: 'Avg latency (ms)' })} value={aiUsage?.totals?.avg_duration_ms ?? 0} />
        </div>
      </div>
    </div>
  );
}

function MetricCard({ label, value }: { label: string; value: number | string }): JSX.Element {
  return (
    <div className="rounded-2xl border border-slate-800 bg-slate-950/60 p-4">
      <div className="text-xs font-semibold uppercase tracking-widest text-slate-500">{label}</div>
      <div className="mt-2 text-2xl font-semibold text-slate-100">{value}</div>
    </div>
  );
}

function MiniMetric({ label, value }: { label: string; value: number | string }): JSX.Element {
  return (
    <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-3">
      <div className="text-[11px] uppercase tracking-widest text-slate-500">{label}</div>
      <div className="mt-1 text-lg font-semibold text-slate-100">{value}</div>
    </div>
  );
}
