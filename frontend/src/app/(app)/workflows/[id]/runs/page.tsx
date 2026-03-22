'use client';

import { useParams } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useWorkflowRunDetail, useWorkflowRuns, useRetryWorkflowRunItemMutation } from '@/hooks/use-workflows';
import { useMemo, useState } from 'react';
import { useTranslations } from 'next-intl';
import { getApiBaseUrl, getAuthToken } from '@/lib/api';
import { useToast } from '@/hooks/use-toast';

export default function WorkflowRunsPage(): JSX.Element | null {
  const { status, initialised } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const params = useParams();
  const workflowId = typeof params?.id === 'string' ? params.id : Array.isArray(params?.id) ? params?.id[0] : undefined;
  const [selectedRunId, setSelectedRunId] = useState<string | null>(null);
  const [statusFilter, setStatusFilter] = useState('');
  const [modeFilter, setModeFilter] = useState('');
  const [search, setSearch] = useState('');
  const [retryRunItem, { isLoading: retrying }] = useRetryWorkflowRunItemMutation();

  const { data: runs, isLoading } = useWorkflowRuns(workflowId, {
    enabled: status === 'authenticated',
    perPage: 20,
    status: statusFilter || undefined,
    mode: modeFilter || undefined,
    q: search || undefined,
  });
  const { data: runDetail, isLoading: loadingDetail } = useWorkflowRunDetail(workflowId, selectedRunId, { enabled: !!selectedRunId });

  const hasFailedActions = useMemo(() => {
    if (!runDetail?.items) return [];
    return runDetail.items.filter((item) => {
      const actions = Array.isArray(item.actions_json) ? item.actions_json : [];
      return actions.some((action: any) => action?.status === 'error');
    });
  }, [runDetail]);

  const downloadExport = async (url: string, filename: string) => {
    try {
      const headers: Record<string, string> = {};
      const token = getAuthToken();
      if (token) headers['Authorization'] = `Bearer ${token}`;
      const res = await fetch(url, { credentials: 'include', headers });
      if (!res.ok) throw new Error('Export failed');
      const blob = await res.blob();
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

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }
  if (status !== 'authenticated') return null;

  return (
    <div className="grid gap-4 lg:grid-cols-[1.2fr_1fr]">
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h1 className="text-lg font-semibold text-slate-100">{t('workflows.runs', { default: 'Runs' })}</h1>
          {workflowId ? (
            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={() => downloadExport(`${getApiBaseUrl()}/api/v1/workflows/${workflowId}/runs/export?format=json`, `workflow-runs-${workflowId}.json`)}
                className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500"
              >
                {t('workflows.exportJson', { default: 'Export JSON' })}
              </button>
              <button
                type="button"
                onClick={() => downloadExport(`${getApiBaseUrl()}/api/v1/workflows/${workflowId}/runs/export?format=csv`, `workflow-runs-${workflowId}.csv`)}
                className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500"
              >
                {t('workflows.exportCsv', { default: 'Export CSV' })}
              </button>
            </div>
          ) : null}
        </div>
        <div className="mt-3 flex flex-wrap gap-2">
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={t('workflows.search', { default: 'Search runs…' })}
            className="w-48 rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-xs text-slate-100"
          />
          <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-xs text-slate-100">
            <option value="">{t('filters.all')}</option>
            <option value="success">{t('forms.status')}=success</option>
            <option value="partial">{t('forms.status')}=partial</option>
            <option value="failed">{t('forms.status')}=failed</option>
          </select>
          <select value={modeFilter} onChange={(e) => setModeFilter(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-xs text-slate-100">
            <option value="">{t('filters.all')}</option>
            <option value="simulate">simulate</option>
            <option value="execute">execute</option>
          </select>
        </div>
        {isLoading ? (
          <div className="mt-3 text-sm text-slate-400">{t('loading.default')}</div>
        ) : runs.length === 0 ? (
          <div className="mt-3 text-sm text-slate-400">No runs yet.</div>
        ) : (
          <div className="mt-4 overflow-x-auto text-sm">
            <table className="min-w-full">
              <thead>
                <tr className="border-b border-slate-800 text-left text-slate-400">
                  <th className="px-3 py-2">ID</th>
                  <th className="px-3 py-2">Mode</th>
                  <th className="px-3 py-2">Status</th>
                  <th className="px-3 py-2">Matched</th>
                  <th className="px-3 py-2">Errors</th>
                </tr>
              </thead>
              <tbody>
                {runs.map((run) => (
                  <tr key={String(run.id)} className="border-b border-slate-900/60">
                    <td className="px-3 py-2 text-slate-200">
                      <button className="underline-offset-4 hover:underline" onClick={() => setSelectedRunId(String(run.id))}>
                        {String(run.id).slice(0, 8)}…
                      </button>
                    </td>
                    <td className="px-3 py-2 text-slate-300">{run.mode}</td>
                    <td className="px-3 py-2 text-slate-300">{run.status}</td>
                    <td className="px-3 py-2 text-slate-300">{run.matched_count ?? 0}</td>
                    <td className="px-3 py-2 text-slate-300">{run.errors_count ?? 0}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4">
        <h2 className="text-sm font-semibold text-slate-200">{t('workflows.runDetail', { default: 'Run detail' })}</h2>
        {!selectedRunId ? (
          <div className="mt-3 text-sm text-slate-400">Select a run to view details.</div>
        ) : loadingDetail ? (
          <div className="mt-3 text-sm text-slate-400">{t('loading.default')}</div>
        ) : runDetail ? (
          <div className="mt-3 space-y-3 text-xs text-slate-300">
            <div className="flex flex-wrap items-center gap-2">
              <button
                type="button"
                onClick={() => downloadExport(`${getApiBaseUrl()}/api/v1/workflows/${workflowId}/runs/${runDetail.run.id}/export?format=json`, `workflow-run-${runDetail.run.id}.json`)}
                className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500"
              >
                {t('workflows.exportJson', { default: 'Export JSON' })}
              </button>
              <button
                type="button"
                onClick={() => downloadExport(`${getApiBaseUrl()}/api/v1/workflows/${workflowId}/runs/${runDetail.run.id}/export?format=csv`, `workflow-run-${runDetail.run.id}.csv`)}
                className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500"
              >
                {t('workflows.exportCsv', { default: 'Export CSV' })}
              </button>
              {hasFailedActions.length > 0 ? (
                <span className="text-[11px] text-amber-300">{t('workflows.retryHint', { default: 'Retry failed actions below.' })}</span>
              ) : null}
            </div>
            <div className="rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2">
              {t('workflows.metrics.candidates', { default: 'Candidates' })}: {runDetail.run.candidates_count ?? 0} ·
              {t('workflows.metrics.matched', { default: 'Matched' })}: {runDetail.run.matched_count ?? 0} ·
              {t('workflows.metrics.actions', { default: 'Actions' })}: {runDetail.run.actions_count ?? 0} ·
              {t('workflows.metrics.errors', { default: 'Errors' })}: {runDetail.run.errors_count ?? 0}
            </div>
            <div className="overflow-x-auto">
              <table className="min-w-full">
                <thead>
                  <tr className="border-b border-slate-800 text-left text-slate-400">
                  <th className="px-3 py-2">Entity</th>
                  <th className="px-3 py-2">Matched</th>
                  <th className="px-3 py-2">Actions</th>
                  <th className="px-3 py-2">{t('workflows.retry', { default: 'Retry' })}</th>
                </tr>
              </thead>
                <tbody>
                  {(runDetail.items ?? []).map((item) => (
                    <tr key={String(item.id)} className="border-b border-slate-900/60">
                      <td className="px-3 py-2 text-slate-200">{item.entity_type}:{item.entity_id}</td>
                      <td className="px-3 py-2 text-slate-300">{item.matched ? '✔' : '—'}</td>
                      <td className="px-3 py-2 text-slate-300">
                        {(Array.isArray(item.actions_json) ? item.actions_json : []).map((a: any, idx: number) => (
                          <span key={idx} className="mr-2 inline-flex items-center rounded bg-slate-800 px-2 py-0.5 text-[10px] text-slate-200">
                            {a?.type ?? 'action'}:{a?.status ?? 'unknown'}
                          </span>
                        ))}
                      </td>
                      <td className="px-3 py-2 text-slate-300">
                        {(Array.isArray(item.actions_json) ? item.actions_json : []).some((a: any) => a?.status === 'error') ? (
                          <button
                            type="button"
                            disabled={retrying}
                            onClick={async () => {
                              if (!workflowId || !runDetail?.run?.id) return;
                              try {
                                await retryRunItem(workflowId, runDetail.run.id, String(item.id));
                                showToast({ variant: 'success', title: t('workflows.retrySuccess', { default: 'Retry executed' }) });
                              } catch (err: any) {
                                showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                              }
                            }}
                            className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-60"
                          >
                            {t('workflows.retry', { default: 'Retry' })}
                          </button>
                        ) : (
                          <span className="text-[11px] text-slate-500">—</span>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <div className="rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-3">
              <h3 className="mb-2 text-xs font-semibold uppercase tracking-widest text-slate-500">{t('workflows.timeline', { default: 'Timeline' })}</h3>
              <div className="space-y-1 text-[11px] text-slate-300">
                {(runDetail.items ?? []).flatMap((item) => {
                  const actions = Array.isArray(item.actions_json) ? item.actions_json : [];
                  if (actions.length === 0) {
                    return [{
                      label: `${item.entity_type}:${item.entity_id} · ${t('workflows.timelineNoActions', { default: 'no actions' })}`,
                    }];
                  }
                  return actions.map((action: any) => ({
                    label: `${item.entity_type}:${item.entity_id} · ${action?.type ?? 'action'} · ${action?.status ?? 'unknown'}`,
                  }));
                }).map((entry, idx) => (
                  <div key={idx} className="flex items-center gap-2">
                    <span className="h-1.5 w-1.5 rounded-full bg-slate-500" />
                    <span>{entry.label}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        ) : (
          <div className="mt-3 text-sm text-slate-400">Run not found.</div>
        )}
      </section>
    </div>
  );
}
