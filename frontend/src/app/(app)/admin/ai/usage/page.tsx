'use client';

import { apiFetch, getAuthToken, resolveApiUrl } from '@/lib/api';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { useTranslations } from 'next-intl';
import { useCallback, useEffect, useState } from 'react';

type UsageResponse = {
  totals?: {
    requests?: number;
    tokens?: number;
    cost_usd?: number;
    avg_duration_ms?: number;
  };
  by_action?: Array<{ action: string; requests: number }>;
  recent?: Array<{
    id: number;
    action: string;
    model?: string | null;
    tokens?: number | null;
    cost_usd?: number | null;
    status: string;
    duration_ms?: number | null;
    created_at?: string | null;
  }>;
  daily?: Array<{
    day: string;
    requests: number;
    tokens: number;
    cost_usd: number;
  }>;
  agents?: {
    runs?: number;
    success_runs?: number;
    success_rate?: number;
    approvals_pending?: number;
    approvals_decided?: number;
    cost_tokens?: number;
    top_agents?: Array<{
      agent_id: string;
      name: string;
      runs: number;
      success_runs: number;
      success_rate: number;
      cost_tokens: number;
    }>;
  };
};

export default function AdminAiUsagePage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const canUse = (user?.permissions ?? []).includes('roles.manage');

  const [usage, setUsage] = useState<UsageResponse | null>(null);
  const [usageDays, setUsageDays] = useState('30');
  const [usageLoading, setUsageLoading] = useState(false);
  const getErrorMessage = useCallback((err: unknown): string => {
    if (err instanceof Error && err.message) return err.message;
    return t('errors.generic', { default: 'Something went wrong' });
  }, [t]);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!canUse) return;
      try {
        setUsageLoading(true);
        const resp = await apiFetch(`/api/v1/admin/ai/usage?days=${encodeURIComponent(usageDays || '30')}`);
        if (!cancelled) setUsage(resp.data ?? {});
      } catch (err: unknown) {
        if (!cancelled) {
          showToast({ variant: 'error', title: t('errors.generic'), description: getErrorMessage(err) });
        }
      } finally {
        if (!cancelled) setUsageLoading(false);
      }
    })();
    return () => { cancelled = true; };
  }, [canUse, getErrorMessage, showToast, t, usageDays]);

  if (!initialised || status === 'loading') {
    return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  }
  if (status !== 'authenticated') return null;

  if (!canUse) {
    return (
      <div className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-sm text-slate-300">
        {t('errors.forbidden', { default: 'You do not have access.' })}
      </div>
    );
  }

  const handleExportCsv = async () => {
    try {
      const qs = encodeURIComponent(usageDays || '30');
      const url = resolveApiUrl(`/api/v1/admin/ai/usage/export?days=${qs}`);
      const token = getAuthToken();
      const resp = await fetch(url, {
        method: 'GET',
        headers: {
          Accept: 'application/json',
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        credentials: 'include',
      });

      if (!resp.ok) {
        throw new Error(`Export failed (${resp.status})`);
      }

      const blob = await resp.blob();
      const disposition = resp.headers.get('content-disposition') ?? '';
      const match = disposition.match(/filename="([^"]+)"/i);
      const filename = match?.[1] ?? 'ai-usage.csv';
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = filename;
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(link.href);
    } catch (err: unknown) {
      showToast({ variant: 'error', title: t('errors.generic'), description: getErrorMessage(err) });
    }
  };

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
            <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('admin.ai.usage.pageTitle', { default: 'AI Usage' })}</h1>
            <p className="text-sm text-slate-400">{t('admin.ai.usage.pageSubtitle', { default: 'Account-wide analytics and spend.' })}</p>
          </div>
          <a
            href="/admin/ai"
            className="rounded-md border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-slate-200 hover:border-slate-500"
          >
            {t('admin.ai.usage.backToPlayground', { default: 'AI Playground' })}
          </a>
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.title', { default: 'Usage' })}</h2>
            <p className="text-xs text-slate-500">{t('admin.ai.usage.subtitle', { default: 'Last N days (account scope).' })}</p>
          </div>
          <div className="flex items-center gap-2">
            <input
              value={usageDays}
              onChange={(e) => setUsageDays(e.target.value)}
              className="w-20 rounded-md border border-slate-800 bg-slate-950/60 px-2 py-1 text-sm text-slate-100"
            />
            <button
              type="button"
              onClick={async () => {
                try {
                  setUsageLoading(true);
                  const resp = await apiFetch(`/api/v1/admin/ai/usage?days=${encodeURIComponent(usageDays || '30')}`);
                  setUsage(resp.data ?? {});
                } catch (err: unknown) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: getErrorMessage(err) });
                } finally {
                  setUsageLoading(false);
                }
              }}
              className="rounded-md border border-slate-700 px-3 py-1 text-xs text-slate-200 hover:border-slate-500"
            >
              {usageLoading ? t('loading.saving', { default: 'Saving…' }) : t('admin.ai.usage.refresh', { default: 'Refresh' })}
            </button>
            <button
              type="button"
              onClick={handleExportCsv}
              className="rounded-md border border-slate-700 px-3 py-1 text-xs text-slate-200 hover:border-slate-500"
            >
              {t('admin.ai.usage.export', { default: 'Export CSV' })}
            </button>
          </div>
        </div>

        <div className="mt-4 grid gap-4 md:grid-cols-4">
          {[
            { label: t('admin.ai.usage.requests', { default: 'Requests' }), value: usage?.totals?.requests ?? 0 },
            { label: t('admin.ai.usage.tokens', { default: 'Tokens' }), value: usage?.totals?.tokens ?? 0 },
            { label: t('admin.ai.usage.cost', { default: 'Cost (USD)' }), value: (usage?.totals?.cost_usd ?? 0).toFixed(4) },
            { label: t('admin.ai.usage.latency', { default: 'Avg latency (ms)' }), value: usage?.totals?.avg_duration_ms ?? 0 },
          ].map((card) => (
            <div key={card.label} className="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
              <p className="text-[11px] uppercase tracking-widest text-slate-500">{card.label}</p>
              <p className="mt-2 text-2xl font-semibold text-slate-100">{card.value}</p>
            </div>
          ))}
        </div>

        <div className="mt-6 grid gap-6 lg:grid-cols-2">
          <div>
            <h3 className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.byAction', { default: 'By action' })}</h3>
            <div className="mt-3 space-y-2">
              {(usage?.by_action ?? []).map((row) => {
                const total = usage?.totals?.requests ?? 0;
                const pct = total > 0 ? Math.round((row.requests / total) * 100) : 0;
                return (
                  <div key={row.action} className="rounded-xl border border-slate-800 bg-slate-950/40 px-3 py-2 text-sm">
                    <div className="flex items-center justify-between text-slate-300">
                      <span>{row.action}</span>
                      <span className="text-slate-100">{row.requests}</span>
                    </div>
                    <div className="mt-2 h-1.5 w-full rounded-full bg-slate-800">
                      <div className="h-1.5 rounded-full bg-indigo-400" style={{ width: `${pct}%` }} />
                    </div>
                  </div>
                );
              })}
              {(usage?.by_action ?? []).length === 0 ? (
                <div className="text-sm text-slate-500">{t('search.noResults')}</div>
              ) : null}
            </div>
          </div>
          <div>
            <h3 className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.timeline', { default: 'Timeline' })}</h3>
            <div className="mt-3 space-y-2">
              {(usage?.daily ?? []).map((row) => {
                const max = Math.max(...(usage?.daily ?? []).map((d) => d.tokens ?? 0), 1);
                const pct = max > 0 ? Math.round((row.tokens / max) * 100) : 0;
                return (
                  <div key={row.day} className="rounded-xl border border-slate-800 bg-slate-950/40 px-3 py-2 text-xs text-slate-300">
                    <div className="flex items-center justify-between">
                      <span className="text-slate-400">{row.day}</span>
                      <span className="text-slate-100">{row.tokens} {t('admin.ai.usage.tokens', { default: 'Tokens' })}</span>
                    </div>
                    <div className="mt-2 h-1.5 w-full rounded-full bg-slate-800">
                      <div className="h-1.5 rounded-full bg-emerald-400" style={{ width: `${pct}%` }} />
                    </div>
                    <div className="mt-1 text-[11px] text-slate-500">{row.requests} {t('admin.ai.usage.requests', { default: 'Requests' })}</div>
                  </div>
                );
              })}
              {(usage?.daily ?? []).length === 0 ? (
                <div className="text-sm text-slate-500">{t('search.noResults')}</div>
              ) : null}
            </div>
          </div>
          <div>
            <h3 className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.recent', { default: 'Recent requests' })}</h3>
            <div className="mt-3 max-h-[320px] space-y-2 overflow-y-auto">
              {(usage?.recent ?? []).map((row) => (
                <div key={row.id} className="rounded-xl border border-slate-800 bg-slate-950/40 px-3 py-2 text-xs text-slate-300">
                  <div className="flex items-center justify-between">
                    <span className="text-slate-100">{row.action}</span>
                    <span className="text-slate-500">{row.status}</span>
                  </div>
                  <div className="mt-1 flex flex-wrap gap-2 text-[11px] text-slate-500">
                    <span>{row.model ?? '-'}</span>
                    <span>{row.tokens ?? 0} tokens</span>
                    <span>{row.cost_usd?.toFixed(4) ?? '0.0000'} USD</span>
                    <span>{row.duration_ms ?? 0} ms</span>
                  </div>
                </div>
              ))}
              {(usage?.recent ?? []).length === 0 ? (
                <div className="text-sm text-slate-500">{t('search.noResults')}</div>
              ) : null}
            </div>
          </div>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.agents.title', { default: 'Agents KPI' })}</h2>
            <p className="text-xs text-slate-500">{t('admin.ai.usage.agents.subtitle', { default: 'Runs, approvals and token cost.' })}</p>
          </div>
        </div>

        <div className="mt-4 grid gap-4 md:grid-cols-5">
          {[
            { label: t('admin.ai.usage.agents.runs', { default: 'Runs' }), value: usage?.agents?.runs ?? 0 },
            { label: t('admin.ai.usage.agents.successRate', { default: 'Success rate (%)' }), value: (usage?.agents?.success_rate ?? 0).toFixed(2) },
            { label: t('admin.ai.usage.agents.approvalsPending', { default: 'Approvals pending' }), value: usage?.agents?.approvals_pending ?? 0 },
            { label: t('admin.ai.usage.agents.approvalsDecided', { default: 'Approvals decided' }), value: usage?.agents?.approvals_decided ?? 0 },
            { label: t('admin.ai.usage.agents.costTokens', { default: 'Token cost' }), value: usage?.agents?.cost_tokens ?? 0 },
          ].map((card) => (
            <div key={card.label} className="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
              <p className="text-[11px] uppercase tracking-widest text-slate-500">{card.label}</p>
              <p className="mt-2 text-2xl font-semibold text-slate-100">{card.value}</p>
            </div>
          ))}
        </div>

        <div className="mt-6">
          <h3 className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.agents.top', { default: 'Top agents' })}</h3>
          <div className="mt-3 overflow-x-auto">
            <table className="min-w-full text-sm">
              <thead>
                <tr className="border-b border-slate-800 text-left text-slate-400">
                  <th className="px-3 py-2">{t('forms.name', { default: 'Name' })}</th>
                  <th className="px-3 py-2">{t('admin.ai.usage.agents.runs', { default: 'Runs' })}</th>
                  <th className="px-3 py-2">{t('admin.ai.usage.agents.successRate', { default: 'Success rate (%)' })}</th>
                  <th className="px-3 py-2">{t('admin.ai.usage.agents.costTokens', { default: 'Token cost' })}</th>
                </tr>
              </thead>
              <tbody>
                {(usage?.agents?.top_agents ?? []).map((row) => (
                  <tr key={row.agent_id} className="border-b border-slate-900/60">
                    <td className="px-3 py-2 text-slate-200">{row.name}</td>
                    <td className="px-3 py-2 text-slate-300">{row.runs}</td>
                    <td className="px-3 py-2 text-slate-300">{row.success_rate.toFixed(2)}</td>
                    <td className="px-3 py-2 text-slate-300">{row.cost_tokens}</td>
                  </tr>
                ))}
                {(usage?.agents?.top_agents ?? []).length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td>
                  </tr>
                ) : null}
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
  );
}
