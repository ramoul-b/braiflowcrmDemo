'use client';

import {
  useAgentActionsInboxQuery,
  useApproveAgentActionMutation,
  useExecuteAgentActionMutation,
  useRejectAgentActionMutation,
} from '@/hooks/use-agents';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { ApiError } from '@/lib/api';
import { useTranslations } from 'next-intl';
import { useRouter, useSearchParams } from 'next/navigation';
import { useEffect, useMemo, useState } from 'react';

export default function AgentApprovalsPage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const searchParams = useSearchParams();
  const router = useRouter();
  const [refreshTick, setRefreshTick] = useState(0);
  const hasPerm = (...perms: string[]) => perms.some((p) => (user?.permissions ?? []).includes(p));

  const currentStatus = searchParams.get('status') || 'proposed';
  const currentQuery = searchParams.get('q') || '';
  const currentType = searchParams.get('action_type') || '';

  const query = useMemo(
    () => ({
      status: currentStatus,
      q: currentQuery || undefined,
      action_type: currentType || undefined,
      refresh: String(refreshTick),
    }),
    [currentQuery, currentStatus, currentType, refreshTick]
  );

  const { data: actions, meta, isLoading, error } = useAgentActionsInboxQuery({
    enabled: status === 'authenticated',
    query,
  });

  const approveAction = useApproveAgentActionMutation();
  const executeAction = useExecuteAgentActionMutation();
  const rejectAction = useRejectAgentActionMutation();

  useEffect(() => {
    if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message });
  }, [error, showToast, t]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }
  if (status !== 'authenticated') return null;

  const updateFilter = (next: { status?: string; q?: string; action_type?: string }) => {
    const qp = new URLSearchParams(searchParams.toString());
    const setOrDelete = (key: string, value?: string) => {
      if (!value) qp.delete(key);
      else qp.set(key, value);
    };
    setOrDelete('status', next.status ?? currentStatus);
    setOrDelete('q', next.q ?? currentQuery);
    setOrDelete('action_type', next.action_type ?? currentType);
    const qs = qp.toString();
    router.replace(`/agents/approvals${qs ? `?${qs}` : ''}`);
  };

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.agents', { default: 'Agents' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('agents.approvals.title', { default: 'Approvals inbox' })}</h1>
        <p className="text-sm text-slate-400">{meta.total ?? actions.length} {t('agents.approvals.pendingLabel', { default: 'actions' })}</p>

        <div className="mt-4 flex flex-wrap gap-2">
          <select
            value={currentStatus}
            onChange={(e) => updateFilter({ status: e.target.value })}
            className="rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-slate-200"
          >
            <option value="proposed">{t('agents.approvals.statusProposed', { default: 'Proposed' })}</option>
            <option value="approved">{t('agents.approvals.statusApproved', { default: 'Approved' })}</option>
            <option value="rejected">{t('agents.approvals.statusRejected', { default: 'Rejected' })}</option>
            <option value="executed">{t('agents.approvals.statusExecuted', { default: 'Executed' })}</option>
          </select>
          <input
            value={currentType}
            onChange={(e) => updateFilter({ action_type: e.target.value })}
            placeholder={t('agents.approvals.filterActionType', { default: 'Action type' })}
            className="rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-slate-200"
          />
          <input
            value={currentQuery}
            onChange={(e) => updateFilter({ q: e.target.value })}
            placeholder={t('agents.approvals.searchPlaceholder', { default: 'Search by id, type, agent...' })}
            className="w-[260px] rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-slate-200"
          />
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('tables.id', { default: 'ID' })}</th>
                <th className="px-3 py-2">{t('nav.agents', { default: 'Agent' })}</th>
                <th className="px-3 py-2">{t('agents.actionType', { default: 'Action' })}</th>
                <th className="px-3 py-2">{t('forms.status')}</th>
                <th className="px-3 py-2">{t('forms.score', { default: 'Score' })}</th>
                <th className="px-3 py-2">{t('forms.createdAt', { default: 'Created' })}</th>
                <th className="px-3 py-2">{t('tables.actions', { default: 'Actions' })}</th>
              </tr>
            </thead>
            <tbody>
              {actions.map((action) => (
                <tr key={action.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-200">{action.id}</td>
                  <td className="px-3 py-2 text-slate-300">{action.agent?.name ?? action.agent_id}</td>
                  <td className="px-3 py-2 text-slate-300">{action.action_type}</td>
                  <td className="px-3 py-2 text-slate-300">{action.status}</td>
                  <td className="px-3 py-2 text-slate-300">{action.score_json?.score ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-500">{action.created_at ?? '-'}</td>
                  <td className="px-3 py-2">
                    <div className="flex flex-wrap items-center gap-2">
                      {action.status === 'proposed' ? (
                        <>
                          <button
                            type="button"
                            className="rounded-md border border-emerald-700 px-2 py-1 text-xs text-emerald-200 hover:border-emerald-500"
                            onClick={async () => {
                              try {
                                await approveAction(action.id);
                                if (hasPerm('agents.manage')) {
                                  await executeAction(action.id);
                                  showToast({ variant: 'success', title: t('agents.approvals.executedAfterApproval', { default: 'Approved and executed' }) });
                                } else {
                                  showToast({ variant: 'success', title: t('quotes.approved', { default: 'Approved' }) });
                                }
                                setRefreshTick((v) => v + 1);
                              } catch (err: unknown) {
                                const apiError = err as ApiError;
                                showToast({ variant: 'error', title: t('errors.generic'), description: apiError?.message });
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
                                await rejectAction(action.id);
                                setRefreshTick((v) => v + 1);
                                showToast({ variant: 'success', title: t('quotes.rejected', { default: 'Rejected' }) });
                              } catch (err: unknown) {
                                const apiError = err as ApiError;
                                showToast({ variant: 'error', title: t('errors.generic'), description: apiError?.message });
                              }
                            }}
                          >
                            {t('quotes.reject', { default: 'Reject' })}
                          </button>
                        </>
                      ) : (
                        <span className="text-xs text-slate-500">-</span>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
              {!isLoading && actions.length === 0 ? (
                <tr>
                  <td colSpan={7} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td>
                </tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
