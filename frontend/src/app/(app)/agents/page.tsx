'use client';

import { useAgentsQuery, useActivateAgentMutation, useDeactivateAgentMutation } from '@/hooks/use-agents';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { useTranslations } from 'next-intl';
import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useEffect, useState } from 'react';

function StatusBadge({ active }: { active: boolean }) {
  const t = useTranslations();
  return active ? (
    <span className="inline-flex items-center rounded px-2 py-0.5 text-xs bg-green-600/20 text-green-300">{t('agents.status.active', { default: 'Active' })}</span>
  ) : (
    <span className="inline-flex items-center rounded px-2 py-0.5 text-xs bg-slate-700/40 text-slate-300">{t('agents.status.inactive', { default: 'Inactive' })}</span>
  );
}

export default function AgentsPage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const router = useRouter();
  const params = useSearchParams();
  const hasPerm = (...perms: string[]) => perms.some((p) => (user?.permissions ?? []).includes(p));

  const [activeFilter, setActiveFilter] = useState(params.get('status') || '');
  const [sort, setSort] = useState(params.get('sort') || '');

  const { data: agents, meta, isLoading, error } = useAgentsQuery({
    enabled: status === 'authenticated',
    query: {
      status: activeFilter || undefined,
      sort: sort || undefined,
    },
  });

  const activateAgent = useActivateAgentMutation();
  const deactivateAgent = useDeactivateAgentMutation();

  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  useEffect(() => {
    setActiveFilter(params.get('status') || '');
    setSort(params.get('sort') || '');
  }, [params]);

  useEffect(() => {
    const sp = new URLSearchParams();
    if (activeFilter) sp.set('status', activeFilter);
    if (sort) sp.set('sort', sort);
    const qs = sp.toString();
    router.replace(`/agents${qs ? `?${qs}` : ''}`);
  }, [activeFilter, router, sort]);

  if (!initialised || status === 'loading') {
    return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  }
  if (status !== 'authenticated') return null;

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.automations', { default: 'Automations' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.agents', { default: 'Agents' })}</h1>
          <p className="text-sm text-slate-400">{meta.total ?? agents.length} {t('nav.agents', { default: 'agents' }).toLowerCase()}</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <select value={activeFilter} onChange={(e) => setActiveFilter(e.target.value)} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm">
            <option value="">{t('filters.all')}</option>
            <option value="active">{t('agents.status.active', { default: 'Active' })}</option>
            <option value="inactive">{t('agents.status.inactive', { default: 'Inactive' })}</option>
          </select>
          <button type="button" onClick={() => setSort((s) => (s === 'name' ? '-name' : s === '-name' ? '' : 'name'))} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('forms.name')} {sort === 'name' ? '↑' : sort === '-name' ? '↓' : ''}</button>
        </div>
      </header>

      <section className="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('forms.name')}</th>
                <th className="px-3 py-2">{t('agents.role', { default: 'Role' })}</th>
                <th className="px-3 py-2">{t('forms.status')}</th>
                <th className="px-3 py-2">{t('tables.actions', { default: 'Actions' })}</th>
              </tr>
            </thead>
            <tbody>
              {agents.map((agent) => (
                <tr key={agent.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-100">{agent.name}</td>
                  <td className="px-3 py-2 text-slate-300">{agent.role ?? '-'}</td>
                  <td className="px-3 py-2"><StatusBadge active={!!agent.is_active} /></td>
                  <td className="px-3 py-2">
                    <div className="flex flex-wrap items-center gap-2">
                      <Link href={`/agents/${agent.id}`} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.view', { default: 'View' })}</Link>
                      {hasPerm('agents.manage') ? (
                        <button
                          onClick={async () => {
                            try {
                              if (agent.is_active) {
                                await deactivateAgent(agent.id);
                              } else {
                                await activateAgent(agent.id);
                              }
                              showToast({ variant: 'success', title: t('actions.saved', { default: 'Saved' }) });
                            } catch (err: any) {
                              showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                            }
                          }}
                          className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500"
                        >
                          {agent.is_active ? t('actions.deactivate', { default: 'Deactivate' }) : t('actions.activate', { default: 'Activate' })}
                        </button>
                      ) : null}
                    </div>
                  </td>
                </tr>
              ))}
              {(!isLoading && agents.length === 0) ? (
                <tr><td colSpan={4} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
