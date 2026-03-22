'use client';

import { apiFetch, getAuthToken, resolveApiUrl } from '@/lib/api';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { useTranslations } from 'next-intl';
import { useState } from 'react';

type SummaryResult = {
  summary?: string;
  tokens?: number;
  model?: string;
};

type DraftResult = {
  subject?: string;
  body?: string;
  tokens?: number;
  model?: string;
};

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
};

export default function AdminAiPage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const canUseAdmin = (user?.permissions ?? []).includes('roles.manage');
  const canUseAi = (user?.permissions ?? []).includes('agents.view');

  const [summaryInput, setSummaryInput] = useState('');
  const [summaryResult, setSummaryResult] = useState<SummaryResult | null>(null);
  const [summaryLoading, setSummaryLoading] = useState(false);

  const [draftPrompt, setDraftPrompt] = useState('');
  const [draftResult, setDraftResult] = useState<DraftResult | null>(null);
  const [draftLoading, setDraftLoading] = useState(false);

  const [usage, setUsage] = useState<UsageResponse | null>(null);
  const [usageDays, setUsageDays] = useState('30');
  const [usageLoading, setUsageLoading] = useState(false);

  if (!initialised || status === 'loading') {
    return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  }
  if (status !== 'authenticated') return null;

  if (!canUseAdmin) {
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
    } catch (err: any) {
      showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
    }
  };

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('admin.ai.title', { default: 'AI Playground' })}</h1>
        <p className="text-sm text-slate-400">{t('admin.ai.subtitle', { default: 'Quickly test summaries and drafting.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.usage.title', { default: 'Usage' })}</h2>
            <p className="text-xs text-slate-500">{t('admin.ai.usage.subtitle', { default: 'Last N days (account scope).' })}</p>
          </div>
          <div className="flex items-center gap-2">
            <a
              href="/admin/ai/usage"
              className="rounded-md border border-slate-700 px-3 py-1 text-xs text-slate-200 hover:border-slate-500"
            >
              {t('admin.ai.usage.fullLink', { default: 'Open analytics' })}
            </a>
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
                } catch (err: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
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

      <section className="grid gap-6 lg:grid-cols-2">
        <div className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
          <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.summary.title', { default: 'Summary' })}</h2>
          <textarea
            value={summaryInput}
            onChange={(e) => setSummaryInput(e.target.value)}
            rows={8}
            className="mt-4 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100"
            placeholder={t('admin.ai.summary.placeholder', { default: 'Paste text to summarize...' })}
          />
          <div className="mt-3 flex items-center gap-2">
            <button
              type="button"
              disabled={!canUseAi || summaryLoading || summaryInput.trim() === ''}
              onClick={async () => {
                try {
                  setSummaryLoading(true);
                  const resp = await apiFetch('/api/v1/ai/summaries', {
                    method: 'POST',
                    body: JSON.stringify({ input: summaryInput }),
                  });
                  setSummaryResult(resp.data ?? {});
                } catch (err: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                } finally {
                  setSummaryLoading(false);
                }
              }}
              className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-60"
            >
              {summaryLoading ? t('loading.saving', { default: 'Saving…' }) : t('admin.ai.summary.generate', { default: 'Generate summary' })}
            </button>
            {summaryResult?.model ? (
              <span className="text-xs text-slate-500">{summaryResult.model} · {summaryResult.tokens ?? 0} tokens</span>
            ) : null}
          </div>
          {summaryResult?.summary ? (
            <div className="mt-4 rounded-xl border border-slate-800 bg-slate-950/40 p-4 text-sm text-slate-200 whitespace-pre-wrap">
              {summaryResult.summary}
            </div>
          ) : null}
        </div>

        <div className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
          <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-500">{t('admin.ai.draft.title', { default: 'Draft email' })}</h2>
          <textarea
            value={draftPrompt}
            onChange={(e) => setDraftPrompt(e.target.value)}
            rows={8}
            className="mt-4 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100"
            placeholder={t('admin.ai.draft.placeholder', { default: 'Describe the email you want...' })}
          />
          <div className="mt-3 flex items-center gap-2">
            <button
              type="button"
              disabled={!canUseAi || draftLoading || draftPrompt.trim() === ''}
              onClick={async () => {
                try {
                  setDraftLoading(true);
                  const resp = await apiFetch('/api/v1/ai/draft-email', {
                    method: 'POST',
                    body: JSON.stringify({ prompt: draftPrompt }),
                  });
                  setDraftResult(resp.data ?? {});
                } catch (err: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                } finally {
                  setDraftLoading(false);
                }
              }}
              className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-60"
            >
              {draftLoading ? t('loading.saving', { default: 'Saving…' }) : t('admin.ai.draft.generate', { default: 'Generate draft' })}
            </button>
            {draftResult?.model ? (
              <span className="text-xs text-slate-500">{draftResult.model} · {draftResult.tokens ?? 0} tokens</span>
            ) : null}
          </div>
          {draftResult?.subject || draftResult?.body ? (
            <div className="mt-4 rounded-xl border border-slate-800 bg-slate-950/40 p-4 text-sm text-slate-200">
              <p className="text-xs uppercase tracking-widest text-slate-500">{t('admin.ai.draft.subject', { default: 'Subject' })}</p>
              <p className="mt-1 text-sm text-slate-100">{draftResult.subject ?? '-'}</p>
              <p className="mt-4 text-xs uppercase tracking-widest text-slate-500">{t('admin.ai.draft.body', { default: 'Body' })}</p>
              <p className="mt-1 whitespace-pre-wrap text-sm text-slate-200">{draftResult.body ?? '-'}</p>
            </div>
          ) : null}
        </div>
      </section>
    </div>
  );
}
