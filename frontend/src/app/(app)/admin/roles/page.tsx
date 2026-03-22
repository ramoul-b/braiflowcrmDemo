'use client';

import { useEffect, useMemo, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { createRole, deleteRole, duplicateRole, fetchRoles } from '@/hooks/use-rbac';
import { useTeamsList } from '@/hooks/use-teams';

export default function RolesAdminPage(): JSX.Element | null {
  const { user, status, initialised } = useAuth();
  const router = useRouter();
  const t = useTranslations();
  const { showToast } = useToast();
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [loading, setLoading] = useState(true);
  const [teamFilter, setTeamFilter] = useState('');
  const [roles, setRoles] = useState<{ id: number; name: string; team_id: string | null; permissions?: string[] }[]>([]);
  const [newRoleName, setNewRoleName] = useState('');
  const [newRoleTeam, setNewRoleTeam] = useState('');
  const [dupName, setDupName] = useState('');
  const [dupFrom, setDupFrom] = useState('');
  const [dupFromTeam, setDupFromTeam] = useState('');

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);

  useEffect(() => {
    if (status !== 'authenticated') return;
    if (!(user?.permissions ?? []).includes('roles.manage')) return;
    let cancelled = false;
    (async () => {
      try {
        setLoading(true);
        const rs = await fetchRoles({ include_permissions: true, team_id: teamFilter || undefined });
        if (!cancelled) setRoles(rs);
      } catch (e) {
        // Gracefully handle 403 (no permission) or other API errors to avoid noisy runtime errors
        console.warn('Unable to fetch roles', e);
      } finally { if (!cancelled) setLoading(false); }
    })();
    return () => { cancelled = true; };
  }, [status, teamFilter, user?.permissions]);

  if (!initialised || status === 'loading') return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
    </div>
  );
  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('roles.title', { default: 'Roles' })}</h1>
        <p className="text-sm text-slate-400">{t('roles.subtitle', { default: 'Create, duplicate and delete roles.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="mb-4 flex items-end gap-3">
          <div className="flex-1">
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('rbac.team', { default: 'Team' })}</label>
            <select value={teamFilter} onChange={(e) => setTeamFilter(e.target.value)} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
              <option value="">{t('filters.all', { default: 'All' })}</option>
              {teams.map((t) => (<option key={t.id} value={t.id}>{t.name}</option>))}
            </select>
          </div>
        </div>

        {loading ? (
        <p className="text-sm text-slate-400">{t('loading.default', { default: 'Loading…' })}</p>
        ) : (
          <div className="divide-y divide-slate-800 overflow-hidden rounded-md border border-slate-800">
            {roles.map((r) => (
              <div key={r.id} className="flex items-center justify-between px-4 py-3 text-sm text-slate-200">
                <div className="flex items-center gap-3">
                  <div className="font-medium text-slate-100">{r.name}</div>
                  <div className="text-xs text-slate-400">team: {r.team_id ?? '—'}</div>
                </div>
                <button className="rounded-md border border-red-700/60 bg-red-950/30 px-2 py-1 text-xs font-semibold text-red-200 hover:border-red-500"
                  onClick={async () => { try { await deleteRole(r.name, r.team_id ?? undefined); setRoles(await fetchRoles({ include_permissions: true, team_id: teamFilter || undefined })); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : undefined }); } }}
                >{t('actions.delete')}</button>
              </div>
            ))}
            {roles.length === 0 && (
              <div className="px-4 py-3 text-sm text-slate-400">{t('empty.default')}</div>
            )}
          </div>
        )}
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-3 text-base font-semibold text-slate-200">{t('roles.create', { default: 'Create role' })}</h2>
        <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
          <input value={newRoleName} onChange={(e) => setNewRoleName(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('roles.name', { default: 'Role name' }) as string} />
          <select value={newRoleTeam} onChange={(e) => setNewRoleTeam(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="">{t('rbac.global_current', { default: 'Global / current' })}</option>
            {teams.map((t) => (<option key={`crt-${t.id}`} value={t.id}>{t.name}</option>))}
          </select>
          <button className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
            disabled={!newRoleName.trim()}
            onClick={async () => { try { await createRole(newRoleName.trim(), newRoleTeam || undefined); setNewRoleName(''); setNewRoleTeam(''); setRoles(await fetchRoles({ include_permissions: true, team_id: teamFilter || undefined })); showToast({ variant: 'success', title: t('common.created', { default: 'Created' }) }); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : undefined }); } }}
          >{t('actions.create')}</button>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-3 text-base font-semibold text-slate-200">{t('roles.duplicate', { default: 'Duplicate role' })}</h2>
        <div className="grid grid-cols-1 gap-3 md:grid-cols-4">
          <select value={dupFrom} onChange={(e) => setDupFrom(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="">{t('roles.select_source', { default: 'Select source role…' })}</option>
            {roles.map((r) => (<option key={`src-${r.id}`} value={r.name}>{r.name}</option>))}
          </select>
          <select value={dupFromTeam} onChange={(e) => setDupFromTeam(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="">{t('rbac.global_current', { default: 'Global / current' })}</option>
            {teams.map((t) => (<option key={`src-team-${t.id}`} value={t.id}>{t.name}</option>))}
          </select>
          <input value={dupName} onChange={(e) => setDupName(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('roles.name', { default: 'Role name' }) as string} />
          <select value={newRoleTeam} onChange={(e) => setNewRoleTeam(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="">{t('rbac.global_current', { default: 'Global / current' })}</option>
            {teams.map((t) => (<option key={`dst-team-${t.id}`} value={t.id}>{t.name}</option>))}
          </select>
        </div>
        <div className="mt-3 flex items-center justify-end">
          <button className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
            disabled={!dupFrom || !dupName}
            onClick={async () => {
              try {
                await duplicateRole({ from_role: dupFrom, from_team_id: dupFromTeam || undefined, name: dupName, team_id: newRoleTeam || undefined });
                setDupFrom(''); setDupFromTeam(''); setDupName(''); setNewRoleTeam('');
                setRoles(await fetchRoles({ include_permissions: true, team_id: teamFilter || undefined }));
                showToast({ variant: 'success', title: t('common.created', { default: 'Created' }) });
              } catch (e) {
                showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : undefined });
              }
            }}
          >{t('roles.duplicate_btn', { default: 'Duplicate' })}</button>
        </div>
      </section>
    </div>
  );
}
