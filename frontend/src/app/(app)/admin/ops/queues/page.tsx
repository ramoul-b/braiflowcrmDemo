'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { ApiError, apiFetch } from '@/lib/api';

type QueueDepthItem = { queue: string; total: number };
type LastFailed = {
  id: number | string | null;
  connection: string | null;
  queue: string | null;
  failed_at: string | null;
  exception: string | null;
} | null;
type Queues = {
  driver: string;
  jobs: number | null;
  failed: number | null;
  jobs_total?: number | null;
  failed_total?: number | null;
  failed_24h?: number | null;
  queue_depth?: QueueDepthItem[];
  oldest_pending_seconds?: number | null;
  last_failed: LastFailed;
  health?: { status: 'ok' | 'warning' | 'critical'; checks: string[] };
};

export default function OpsQueues(): JSX.Element {
  const t = useTranslations();
  const [data, setData] = useState<Queues | null>(null);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState<string | null>(null);
  const [error, setError] = useState<ApiError | null>(null);

  const load = async () => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<{ data: Queues }>(`/api/v1/admin/ops/queues`, { method: 'GET' });
      setData(resp.data);
    } catch (e) {
      setError(e as ApiError);
      setData(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); }, []);

  const retry = async () => {
    setMsg(null);
    await apiFetch(`/api/v1/admin/ops/queues/retry-last-failed`, { method: 'POST' });
    setMsg(t('admin.ops.queues.retryDispatched', { default: 'Retry dispatched' }));
    await load();
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.ops.queues.title', { default: 'Queues' })}</h1>
      {loading ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
      ) : error ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('admin.ops.queues.unavailable', { default: 'Queue metrics are not available.' })}</div>
      ) : data ? (
        <div className="space-y-4">
          {data.health?.status && data.health.status !== 'ok' ? (
            <div className={`rounded-md border p-3 text-sm ${
              data.health.status === 'critical'
                ? 'border-red-800/60 bg-red-900/20 text-red-100'
                : 'border-amber-800/60 bg-amber-900/20 text-amber-100'
            }`}>
              <div className="font-semibold">
                {data.health.status === 'critical'
                  ? t('admin.ops.queues.healthCritical', { default: 'Queue health is critical' })
                  : t('admin.ops.queues.healthWarning', { default: 'Queue health needs attention' })}
              </div>
              {Array.isArray(data.health.checks) && data.health.checks.length > 0 ? (
                <div className="mt-1 text-xs opacity-90">{data.health.checks.join(' · ')}</div>
              ) : null}
            </div>
          ) : null}
          {msg ? <div className="rounded-md border border-emerald-800/60 bg-emerald-900/20 p-3 text-sm text-emerald-100">{msg}</div> : null}
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <Card label={t('admin.ops.queues.driver', { default: 'Driver' })} value={data.driver} />
            <Card label={t('admin.ops.queues.jobs', { default: 'Jobs' })} value={String(data.jobs_total ?? data.jobs ?? '-')} />
            <Card label={t('admin.ops.queues.failed', { default: 'Failed' })} value={String(data.failed_total ?? data.failed ?? '-')} />
            <Card label={t('admin.ops.queues.failed24h', { default: 'Failed (24h)' })} value={String(data.failed_24h ?? '-')} />
            <Card label={t('admin.ops.queues.oldestPending', { default: 'Oldest pending (s)' })} value={String(data.oldest_pending_seconds ?? '-')} />
          </div>
          <div className="rounded-2xl border border-slate-800 p-4">
            <div className="mb-2 text-sm font-semibold text-slate-300">{t('admin.ops.queues.depthByQueue', { default: 'Queue depth by queue' })}</div>
            {Array.isArray(data.queue_depth) && data.queue_depth.length > 0 ? (
              <div className="space-y-2">
                {data.queue_depth.map((q) => (
                  <div key={q.queue} className="flex items-center justify-between rounded-md bg-slate-900/60 px-3 py-2 text-sm text-slate-200">
                    <span>{q.queue || 'default'}</span>
                    <span className="font-semibold">{q.total}</span>
                  </div>
                ))}
              </div>
            ) : (
              <div className="text-sm text-slate-400">{t('admin.ops.queues.none', { default: 'No queued jobs' })}</div>
            )}
          </div>
          <div className="rounded-2xl border border-slate-800 p-4">
            <div className="mb-2 text-sm font-semibold text-slate-300">{t('admin.ops.queues.lastFailed', { default: 'Last failed' })}</div>
            <pre className="overflow-auto rounded-md bg-slate-900/60 p-3 text-xs text-slate-200">{JSON.stringify(data.last_failed ?? {}, null, 2)}</pre>
            <div className="mt-3">
              <button onClick={retry} className="rounded-md border border-slate-700 px-3 py-2 text-sm text-slate-200 hover:border-slate-500">{t('admin.ops.queues.retryLastFailed', { default: 'Retry last failed' })}</button>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  );
}

function Card({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-2xl border border-slate-800 bg-slate-950/60 p-4">
      <div className="text-xs font-semibold uppercase tracking-widest text-slate-500">{label}</div>
      <div className="mt-2 text-2xl font-semibold text-slate-100">{value}</div>
    </div>
  );
}
