'use client';

import {
  useAgentQuery,
  useAgentRunsQuery,
  useAgentLogsQuery,
  useActivateAgentMutation,
  useApproveAgentActionMutation,
  useDeactivateAgentMutation,
  useExecuteAgentActionMutation,
  useRejectAgentActionMutation,
  useTestRunAgentMutation,
} from '@/hooks/use-agents';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { ApiError } from '@/lib/api';
import { useTranslations } from 'next-intl';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { useEffect, useState } from 'react';

export default function AgentDetailPage(): JSX.Element | null {
  const { id } = useParams<{ id: string }>();
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const hasPerm = (...perms: string[]) => perms.some((p) => (user?.permissions ?? []).includes(p));
  const [logsRefreshTick, setLogsRefreshTick] = useState(0);

  const { data: agent, error } = useAgentQuery(id, { enabled: status === 'authenticated' });
  const { data: runs, isLoading: loadingRuns, error: runsError } = useAgentRunsQuery(id, { enabled: status === 'authenticated' });
  const { data: logs, isLoading: loadingLogs, error: logsError } = useAgentLogsQuery(id, {
    enabled: status === 'authenticated',
    query: { refresh: String(logsRefreshTick) },
  });

  const activateAgent = useActivateAgentMutation();
  const deactivateAgent = useDeactivateAgentMutation();
  const approveAction = useApproveAgentActionMutation();
  const rejectAction = useRejectAgentActionMutation();
  const executeAction = useExecuteAgentActionMutation();
  const testRun = useTestRunAgentMutation();

  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);
  useEffect(() => { if (runsError) showToast({ variant: 'error', title: t('errors.generic'), description: runsError.message }); }, [runsError, showToast, t]);
  useEffect(() => { if (logsError) showToast({ variant: 'error', title: t('errors.generic'), description: logsError.message }); }, [logsError, showToast, t]);

  if (!initialised || status === 'loading') {
    return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  }
  if (status !== 'authenticated') return null;

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.agents', { default: 'Agents' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{agent?.name ?? t('loading.default')}</h1>
          <p className="text-sm text-slate-400">{agent?.role ?? t('agents.role', { default: 'Role' })}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Link href="/agents" className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('actions.back', { default: 'Back' })}</Link>
          {agent && hasPerm('agents.manage') ? (
            <button
              onClick={async () => {
                try {
                  if (agent.is_active) await deactivateAgent(agent.id);
                  else await activateAgent(agent.id);
                  showToast({ variant: 'success', title: t('actions.saved', { default: 'Saved' }) });
                } catch (err: unknown) {
                  const error = err as ApiError;
                  showToast({ variant: 'error', title: t('errors.generic'), description: error?.message });
                }
              }}
              className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500"
            >
              {agent.is_active ? t('actions.deactivate', { default: 'Deactivate' }) : t('actions.activate', { default: 'Activate' })}
            </button>
          ) : null}
          {agent && hasPerm('agents.manage') ? (
            <button
              onClick={async () => {
                try {
                  await testRun(agent.id, { trigger_type: 'manual' });
                  showToast({ variant: 'success', title: t('agents.testRunOk', { default: 'Test run created' }) });
                } catch (err: unknown) {
                  const error = err as ApiError;
                  showToast({ variant: 'error', title: t('errors.generic'), description: error?.message });
                }
              }}
              className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500"
            >
              {t('agents.testRun', { default: 'Test run' })}
            </button>
          ) : null}
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-500">{t('agents.runs', { default: 'Runs' })}</h2>
        <div className="mt-4 overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('tables.id', { default: 'ID' })}</th>
                <th className="px-3 py-2">{t('forms.status')}</th>
                <th className="px-3 py-2">{t('forms.score', { default: 'Score' })}</th>
                <th className="px-3 py-2">{t('agents.trigger', { default: 'Trigger' })}</th>
                <th className="px-3 py-2">{t('forms.createdAt', { default: 'Created' })}</th>
              </tr>
            </thead>
            <tbody>
              {runs.map((run) => (
                <tr key={run.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-200">{run.id}</td>
                  <td className="px-3 py-2 text-slate-300">{run.status}</td>
                  <td className="px-3 py-2 text-slate-300">{run.score_json?.score ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-300">{run.trigger_type ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-500">{run.created_at ?? '-'}</td>
                </tr>
              ))}
              {(!loadingRuns && runs.length === 0) ? (
                <tr><td colSpan={5} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-500">{t('agents.logs', { default: 'Actions' })}</h2>
        <div className="mt-4 overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('tables.id', { default: 'ID' })}</th>
                <th className="px-3 py-2">{t('agents.actionType', { default: 'Action' })}</th>
                <th className="px-3 py-2">{t('forms.status')}</th>
                <th className="px-3 py-2">{t('forms.score', { default: 'Score' })}</th>
                <th className="px-3 py-2">{t('forms.createdAt', { default: 'Created' })}</th>
                <th className="px-3 py-2">{t('tables.actions', { default: 'Actions' })}</th>
              </tr>
            </thead>
            <tbody>
              {logs.map((log) => (
                <tr key={log.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-200">{log.id}</td>
                  <td className="px-3 py-2 text-slate-300">{log.action_type}</td>
                  <td className="px-3 py-2 text-slate-300">{log.status}</td>
                  <td className="px-3 py-2 text-slate-300">{log.score_json?.score ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-500">{log.created_at ?? '-'}</td>
                  <td className="px-3 py-2">
                    <div className="flex flex-wrap items-center gap-2">
                      {hasPerm('agents.approve_actions') && log.status === 'proposed' ? (
                        <>
                          <button
                            type="button"
                            className="rounded-md border border-emerald-700 px-2 py-1 text-xs text-emerald-200 hover:border-emerald-500"
                            onClick={async () => {
                              try {
                                await approveAction(log.id);
                                if (hasPerm('agents.manage')) {
                                  await executeAction(log.id);
                                  showToast({ variant: 'success', title: t('agents.approvals.executedAfterApproval', { default: 'Approved and executed' }) });
                                } else {
                                  showToast({ variant: 'success', title: t('quotes.approved', { default: 'Approved' }) });
                                }
                                setLogsRefreshTick((v) => v + 1);
                              } catch (err: unknown) {
                                const error = err as ApiError;
                                showToast({ variant: 'error', title: t('errors.generic'), description: error?.message });
                              }
                            }}
                          >
                            {t('quotes.approve', { default: 'Approve' })}
                          </button>
                          <button
                            type="button"
                            className="rounded-md border border-orange-700 px-2 py-1 text-xs text-orange-200 hover:border-orange-500"
                            onClick={async () => {
                              try {
                                await rejectAction(log.id);
                                setLogsRefreshTick((v) => v + 1);
                                showToast({ variant: 'success', title: t('quotes.rejected', { default: 'Rejected' }) });
                              } catch (err: unknown) {
                                const error = err as ApiError;
                                showToast({ variant: 'error', title: t('errors.generic'), description: error?.message });
                              }
                            }}
                          >
                            {t('quotes.reject', { default: 'Reject' })}
                          </button>
                        </>
                      ) : null}

                      {hasPerm('agents.manage') && log.status === 'approved' ? (
                        <button
                          type="button"
                          className="rounded-md border border-sky-700 px-2 py-1 text-xs text-sky-200 hover:border-sky-500"
                          onClick={async () => {
                            try {
                              await executeAction(log.id);
                              setLogsRefreshTick((v) => v + 1);
                              showToast({ variant: 'success', title: t('workflows.retrySuccess', { default: 'Executed' }) });
                            } catch (err: unknown) {
                              const error = err as ApiError;
                              showToast({ variant: 'error', title: t('errors.generic'), description: error?.message });
                            }
                          }}
                        >
                          {t('workflows.runMode.execute', { default: 'Execute' })}
                        </button>
                      ) : null}
                    </div>
                  </td>
                </tr>
              ))}
              {(!loadingLogs && logs.length === 0) ? (
                <tr><td colSpan={6} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
