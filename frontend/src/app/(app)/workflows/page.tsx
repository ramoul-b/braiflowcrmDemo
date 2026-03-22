'use client';

import { useAuth } from '@/hooks/use-auth';
import { useDisableWorkflowMutation, useDuplicateWorkflowMutation, useEnableWorkflowMutation, useGetWorkflowsQuery, useDeleteWorkflowMutation, useRunTestWorkflowMutation } from '@/hooks/use-workflows';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/dialog';

function Badge({ status, active }: { status?: string; active: boolean }) {
  const t = useTranslations();
  const normalized = status || (active ? 'active' : 'disabled');
  if (normalized === 'draft') {
    return (
      <span className="inline-flex items-center rounded px-2 py-0.5 text-xs bg-amber-500/20 text-amber-200">{t('workflows.status.draft', { default: 'Draft' })}</span>
    );
  }
  if (normalized === 'disabled') {
    return (
      <span className="inline-flex items-center rounded px-2 py-0.5 text-xs bg-slate-700/40 text-slate-300">{t('workflows.status.disabled', { default: 'Disabled' })}</span>
    );
  }
  return (
    <span className="inline-flex items-center rounded px-2 py-0.5 text-xs bg-green-600/20 text-green-300">{t('workflows.status.active', { default: 'Active' })}</span>
  );
}

function IconClock() {
  return (
    <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5"><circle cx="12" cy="12" r="9"/><path d="M12 7v6l4 2" strokeLinecap="round"/></svg>
  );
}

function IconZap() {
  return (
    <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5"><path d="M13 3L4 14h7l-1 7 9-11h-7l1-7z" strokeLinecap="round" strokeLinejoin="round"/></svg>
  );
}

export default function WorkflowsPage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const router = useRouter();
  const params = useSearchParams();
  const hasPerm = (...perms: string[]) => perms.some((p) => (user?.permissions ?? []).includes(p));

  const [activeFilter, setActiveFilter] = useState(params.get('active') || '');
  const [typeFilter, setTypeFilter] = useState(params.get('type') || '');
  const [sort, setSort] = useState(params.get('sort') || '');

  const { data: workflows, meta, isLoading, error } = useGetWorkflowsQuery({
    enabled: status === 'authenticated',
    query: {
      active: activeFilter || undefined,
      type: typeFilter || undefined,
      sort: sort || undefined,
    },
  });
  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  const [removeWorkflow, { isLoading: deleting }] = useDeleteWorkflowMutation();
  const [runTest, { isLoading: running }] = useRunTestWorkflowMutation();
  const [enableWorkflow] = useEnableWorkflowMutation();
  const [disableWorkflow] = useDisableWorkflowMutation();
  const [duplicateWorkflow, { isLoading: duplicating }] = useDuplicateWorkflowMutation();
  const [confirm, setConfirm] = useState<string | null>(null);

  useEffect(() => {
    setActiveFilter(params.get('active') || '');
    setTypeFilter(params.get('type') || '');
    setSort(params.get('sort') || '');
  }, [params]);

  useEffect(() => {
    const sp = new URLSearchParams();
    if (activeFilter) sp.set('active', activeFilter);
    if (typeFilter) sp.set('type', typeFilter);
    if (sort) sp.set('sort', sort);
    const qs = sp.toString();
    router.replace(`/workflows${qs ? `?${qs}` : ''}`);
  }, [activeFilter, router, sort, typeFilter]);

  const list = workflows;

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.automations', { default: 'Automations' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.workflows', { default: 'Workflows' })}</h1>
          <p className="text-sm text-slate-400">{meta.total ?? list.length} {t('nav.workflows', { default: 'workflows' }).toLowerCase()}</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <select value={activeFilter} onChange={(e) => setActiveFilter(e.target.value)} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm">
            <option value="">{t('filters.all')}</option>
            <option value="active">{t('forms.active', { default: 'Active' })}</option>
            <option value="inactive">{t('forms.inactive', { default: 'Inactive' })}</option>
          </select>
          <select value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm">
            <option value="">{t('filters.all')}</option>
            <option value="invoice_due_reminders">{t('workflows.triggers.invoice_due_reminders', { default: 'Invoice due reminders' })}</option>
            <option value="manual">{t('workflows.triggers.manual', { default: 'Manual' })}</option>
          </select>
          <div className="flex items-center gap-1">
            <button type="button" onClick={() => setSort((s) => (s === 'name' ? '-name' : s === '-name' ? '' : 'name'))} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('forms.name')} {sort === 'name' ? '↑' : sort === '-name' ? '↓' : ''}</button>
            <button type="button" onClick={() => setSort((s) => (s === 'type' ? '-type' : s === '-type' ? '' : 'type'))} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('workflows.type', { default: 'Type' })} {sort === 'type' ? '↑' : sort === '-type' ? '↓' : ''}</button>
          </div>
          {hasPerm('workflow.edit', 'workflows.create') ? (
            <Link href="/workflows/new" className="ml-2 inline-flex items-center rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-400">{t('actions.new', { default: 'New' })}</Link>
          ) : null}
        </div>
      </header>

      <section className="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('forms.name')}</th>
                <th className="px-3 py-2">{t('workflows.trigger', { default: 'Trigger' })}</th>
                <th className="px-3 py-2">{t('forms.status')}</th>
                <th className="px-3 py-2">{t('tables.actions', { default: 'Actions' })}</th>
              </tr>
            </thead>
            <tbody>
              {list.map((w) => (
                <tr key={w.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-100 flex items-center gap-2">{(w.type ?? w.trigger_type) === 'invoice_due_reminders' ? <IconClock /> : <IconZap />}{w.name}</td>
                  <td className="px-3 py-2 text-slate-300">{t(`workflows.triggers.${w.type ?? w.trigger_type}`, { default: w.type ?? w.trigger_type ?? '' })}</td>
                  <td className="px-3 py-2"><Badge status={w.status} active={!!w.active} /></td>
                  <td className="px-3 py-2">
                    <div className="flex flex-wrap items-center gap-2">
                      {hasPerm('workflow.edit', 'workflows.update') ? (
                        <label className="flex items-center gap-1 text-xs text-slate-300"><input type="checkbox" checked={(w.status ?? '') === 'active' || !!w.active} onChange={async (e) => {
                          try {
                            if (e.target.checked) {
                              await enableWorkflow(String(w.id));
                            } else {
                              await disableWorkflow(String(w.id));
                            }
                            showToast({ variant: 'success', title: t('actions.saved', { default: 'Saved' }) });
                          } catch (err: any) {
                            showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                          }
                        }} /> {t('workflows.status.active', { default: 'Active' })}</label>
                      ) : null}
                      {hasPerm('workflow.edit', 'workflows.update') ? (
                        <Link href={`/workflows/${w.id}/edit`} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.edit')}</Link>
                      ) : null}
                      {hasPerm('workflow.edit', 'workflows.update') ? (
                        <button onClick={async () => {
                          try {
                            const dup = await duplicateWorkflow(String(w.id));
                            showToast({ variant: 'success', title: t('actions.created', { default: 'Created' }) });
                            router.push(`/workflows/${dup.id}/edit`);
                          } catch (err: any) {
                            showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                          }
                        }} disabled={duplicating} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-60">{t('actions.duplicate', { default: 'Duplicate' })}</button>
                      ) : null}
                      {hasPerm('workflow.run_simulate', 'workflow.run_execute', 'workflows.run') ? (
                        <button onClick={async () => {
                          try {
                            const result = await runTest(String(w.id));
                            const metrics = result?.metrics;
                            const cand = metrics?.candidates ?? 0;
                            const matched = metrics?.matched ?? 0;
                            const errors = metrics?.errors ?? 0;
                            showToast({ variant: 'success', title: t('workflows.runTestOk', { default: 'Run Test OK' }), description: `candidates=${cand} matched=${matched} errors=${errors}` });
                            // Navigue vers l'onglet logs pour visualiser immédiatement
                            router.push(`/workflows/${w.id}/edit#logs`);
                          } catch (err: any) {
                            showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                          }
                        }} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('workflows.runTest', { default: 'Run Test' })}</button>
                      ) : null}
                      {hasPerm('workflow.runs.view', 'workflow.view', 'workflows.view') ? (
                        <Link href={`/workflows/${w.id}/runs`} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('workflows.logs', { default: 'Logs' })}</Link>
                      ) : null}
                      {hasPerm('workflow.edit', 'workflows.delete') ? (
                        <button onClick={() => setConfirm(String(w.id))} className="rounded-md border border-rose-700 px-2 py-1 text-xs text-rose-200 hover:border-rose-500">{t('actions.delete')}</button>
                      ) : null}
                    </div>
                  </td>
                </tr>
              ))}
              {(!isLoading && workflows.length === 0) ? (
                <tr><td colSpan={4} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>

      <ConfirmDialog open={!!confirm} onClose={() => setConfirm(null)} confirming={deleting} title={t('actions.delete', { default: 'Delete' })} description={t('dialog.confirm.description', { default: 'Are you sure?' })} onConfirm={async () => {
        if (!confirm) return;
        try { await removeWorkflow(confirm); showToast({ variant: 'success', title: t('actions.deleted', { default: 'Deleted' }) }); setConfirm(null); window.location.reload(); } catch (err: any) { showToast({ variant: 'error', title: t('errors.generic'), description: err?.message }); }
      }} />
    </div>
  );
}
