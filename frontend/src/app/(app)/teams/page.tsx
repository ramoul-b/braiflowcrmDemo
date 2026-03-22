'use client';

import { useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useTeamsList, deleteTeam } from '@/hooks/use-teams';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';

export default function TeamsPage(): JSX.Element | null {
  const router = useRouter();
  const { status, initialised, user } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();
  const [page, setPage] = useState(1);
  const { teams, total, loading, error, refetch, meta } = useTeamsList(20, { enabled: status === 'authenticated', page });

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.teams')}</span>
      </div>
    );
  }

  if (status !== 'authenticated') {
    return null;
  }

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <div className="flex items-center justify-between gap-3">
          <div>
            <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.workspace')}</p>
            <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('teams.header')}</h1>
            <p className="text-sm text-slate-400">{t('teams.summary', { count: total })}</p>
          </div>
          {(user?.permissions ?? []).includes('teams.manage') ? (
            <button onClick={() => router.push('/teams/new')} className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg-white">{t('teams.new')}</button>
          ) : null}
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-800 text-left text-sm text-slate-200">
            <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
              <tr>
                <th className="px-6 py-3">{t('tables.name')}</th>
                <th className="px-6 py-3">{t('tables.default')}</th>
                <th className="px-6 py-3">{t('tables.members')}</th>
                <th className="px-6 py-3 text-right">{t('tables.actions')}</th>
              </tr>
            </thead>
            <tbody>
              {loading ? (
                Array.from({ length: 5 }).map((_, i) => (
                  <tr key={`team-skeleton-${i}`} className="border-b border-slate-800/60 last:border-b-0">
                    <td className="px-6 py-4"><div className="h-4 w-40 animate-pulse rounded bg-slate-800/80" /></td>
                    <td className="px-6 py-4"><div className="h-4 w-12 animate-pulse rounded bg-slate-800/60" /></td>
                    <td className="px-6 py-4"><div className="h-4 w-16 animate-pulse rounded bg-slate-800/60" /></td>
                    <td className="px-6 py-4" />
                  </tr>
                ))
              ) : error ? (
                <tr><td colSpan={4} className="px-6 py-6 text-center text-red-300">{t('errors.generic')}: {error.message}</td></tr>
              ) : teams.length > 0 ? (
                teams.map((team) => (
                  <tr key={team.id} className="border-b border-slate-800/60 last:border-b-0">
                    <td className="px-6 py-4 font-medium text-slate-100">{team.name}</td>
                    <td className="px-6 py-4">{team.is_default ? t('common.yes') : t('common.no')}</td>
                    <td className="px-6 py-4">{team.users_count ?? '—'}</td>
                    <td className="px-6 py-4 text-right">
                      <div className="flex items-center justify-end gap-2">
                        <button onClick={() => router.push(`/teams/${team.id}/edit`)} className="rounded-md border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('actions.edit')}</button>
                        {(user?.permissions ?? []).includes('teams.manage') ? (
                          !team.is_default && (
                            <button
                              onClick={async () => { try { await updateTeam(team.id, { is_default: true }); showToast({ variant: 'success', title: t('teams.set_default_success', { default: 'Default team set' }) }); refetch(); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : t('toast.unexpected.desc') }); } }}
                              className="rounded-md border border-amber-600/60 bg-amber-950/30 px-3 py-1.5 text-xs font-semibold text-amber-200 hover:border-amber-500"
                            >{t('teams.set_default', { default: 'Set default' })}</button>
                          )
                        ) : null}
                        {(user?.permissions ?? []).includes('teams.manage') ? (
                          <button
                            onClick={async () => { try { await deleteTeam(team.id); showToast({ variant: 'success', title: t('teams.delete.success.title') }); refetch(); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : t('toast.unexpected.desc') }); } }}
                            className="rounded-md border border-red-700/60 bg-red-950/30 px-3 py-1.5 text-xs font-semibold text-red-200 hover:border-red-500"
                          >{t('actions.delete')}</button>
                        ) : null}
                      </div>
                    </td>
                  </tr>
                ))
              ) : (
                <tr><td colSpan={4} className="px-6 py-6 text-center text-slate-500">{t('empty.teams')}</td></tr>
              )}
            </tbody>
          </table>
        </div>
        <div className="mt-3 flex items-center justify-between border-t border-slate-800/60 px-4 py-3 text-xs text-slate-400">
          <div>{t('pagination.pageOf', { current: meta?.current_page ?? 1, last: meta?.last_page ?? 1 })}</div>
          <div className="flex items-center gap-2">
            <button disabled={loading || (meta?.current_page ?? 1) <= 1} onClick={() => setPage((p) => Math.max(1, (meta?.current_page ?? p) - 1))} className="rounded-md border border-slate-700 px-3 py-1.5 disabled:opacity-50">{t('pagination.previous')}</button>
            <button disabled={loading || (meta?.current_page ?? 1) >= (meta?.last_page ?? 1)} onClick={() => setPage((p) => Math.min((meta?.last_page ?? p + 1), (meta?.current_page ?? p) + 1))} className="rounded-md border border-slate-700 px-3 py-1.5 disabled:opacity-50">{t('pagination.next')}</button>
          </div>
        </div>
      </section>
    </div>
  );
}
