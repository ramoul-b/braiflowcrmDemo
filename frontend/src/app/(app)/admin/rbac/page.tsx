'use client';

import { useEffect, useMemo, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { assignUserRole, fetchPermissions, fetchRoles, getUserRoles, revokeUserRole, updateRolePermissions, createRole, duplicateRole, deleteRole } from '@/hooks/use-rbac';
import { apiFetch } from '@/lib/api';
import { searchUsers, type UserLite } from '@/hooks/use-users';
import { useTeamsList } from '@/hooks/use-teams';

export default function RbacAdminPage(): JSX.Element | null {
  const { user, status, initialised } = useAuth();
  const router = useRouter();
  const t = useTranslations();
  const { showToast } = useToast();
  const [loading, setLoading] = useState(true);
  const [permissions, setPermissions] = useState<{ id: number; name: string }[]>([]);
  const [roles, setRoles] = useState<{ id: number; name: string; team_id: string | null; permissions?: string[] }[]>([]);
  const [teamIdFilter, setTeamIdFilter] = useState('');
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [currentRole, setCurrentRole] = useState<{ id: number; name: string; team_id: string | null; permissions?: string[] } | null>(null);
  const [permFilter, setPermFilter] = useState('');
  // Role management UI state
  const [createName, setCreateName] = useState('');
  const [createTeamId, setCreateTeamId] = useState('');
  const [dupFromRole, setDupFromRole] = useState('');
  const [dupFromTeamId, setDupFromTeamId] = useState('');
  const [dupToTeamId, setDupToTeamId] = useState('');
  const [dupName, setDupName] = useState('');
  const sourceRoles = useMemo(() => roles.filter(r => !dupFromTeamId || r.team_id === dupFromTeamId), [roles, dupFromTeamId]);

  // Assign / Inspect UI state
  const [assignUserId, setAssignUserId] = useState('');
  const [assignRoleName, setAssignRoleName] = useState('');
  const [assignTeamId, setAssignTeamId] = useState('');
  const [userQuery, setUserQuery] = useState('');
  const [userSuggestions, setUserSuggestions] = useState<UserLite[]>([]);
  const [inspectUserId, setInspectUserId] = useState('');
  const [inspectTeamId, setInspectTeamId] = useState('');
  const [inspectRoles, setInspectRoles] = useState<string[]>([]);
  const [reindexing, setReindexing] = useState(false);

  useEffect(() => {
    if (initialised && status === 'unauthenticated') router.replace('/login');
  }, [initialised, router, status]);

  useEffect(() => {
    if (status !== 'authenticated') return;
    if (!(user?.permissions ?? []).includes('roles.manage')) return;
    let cancelled = false;
    (async () => {
      try {
        setLoading(true);
        const [perms, rs] = await Promise.all([
          fetchPermissions(),
          fetchRoles({ include_permissions: true }),
        ]);
        if (!cancelled) {
          setPermissions(perms);
          setRoles(rs);
        }
      } catch (e) {
        console.error(e);
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: t('toast.unexpected.desc') });
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => { cancelled = true; };
  }, [showToast, status, t, user?.permissions]);

  useEffect(() => {
    if (!teamIdFilter) return;
    (async () => {
      try { setRoles(await fetchRoles({ team_id: teamIdFilter, include_permissions: true })); } catch {}
    })();
  }, [teamIdFilter]);

  useEffect(() => {
    let cancelled = false;
    const q = userQuery.trim();
    if (q.length < 2) { setUserSuggestions([]); return; }
    (async () => {
      try { const res = await searchUsers(q, 8); if (!cancelled) setUserSuggestions(res.items); } catch {}
    })();
    return () => { cancelled = true; };
  }, [userQuery]);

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
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('rbac.title', { default: 'RBAC' })}</h1>
        <p className="text-sm text-slate-400">{t('rbac.subtitle', { default: 'Manage roles and permissions per team.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="mb-4 flex flex-col gap-4 md:flex-row md:items-end md:gap-6">
          <div className="flex-1">
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('rbac.team', { default: 'Team' })}</label>
            <select
              value={teamIdFilter}
              onChange={(e) => setTeamIdFilter(e.target.value)}
              className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
            >
              <option value="">{t('rbac.all_teams', { default: 'All teams' })}</option>
              {teams.map((t) => (
                <option key={t.id} value={t.id}>{t.name}</option>
              ))}
            </select>
          </div>
          <div className="flex-1">
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('rbac.create_role', { default: 'Create role' })}</label>
            <div className="flex items-center gap-2">
              <input value={createName} onChange={(e) => setCreateName(e.target.value)} className="w-40 flex-1 rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('rbac.role_name', { default: 'Role name' }) as string} />
              <select value={createTeamId} onChange={(e) => setCreateTeamId(e.target.value)} className="w-36 rounded-lg border border-slate-800 bg-slate-950/70 px-2 py-2 text-sm text-slate-100">
                <option value="">{t('rbac.global', { default: 'Global' })}</option>
                {teams.map((t) => (<option key={t.id} value={t.id}>{t.name}</option>))}
              </select>
              <button
                className="rounded-lg bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
                disabled={!createName.trim()}
                onClick={async () => {
                  try {
                    await createRole(createName.trim(), createTeamId || undefined);
                    setCreateName('');
                    setCreateTeamId('');
                    setRoles(await fetchRoles({ team_id: teamIdFilter || undefined, include_permissions: true }));
                    showToast({ variant: 'success', title: t('rbac.created', { default: 'Role created' }) });
                  } catch (e) {
                    showToast({ variant: 'error', title: t('rbac.create_failed', { default: 'Create failed' }), description: e instanceof Error ? e.message : undefined });
                  }
                }}
              >{t('actions.create', { default: 'Create' })}</button>
            </div>
          </div>
          <div className="flex-1">
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('rbac.duplicate_role', { default: 'Duplicate role' })}</label>
            <div className="flex items-center gap-2">
              <input value={dupName} onChange={(e) => setDupName(e.target.value)} className="w-40 flex-1 rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('rbac.new_role_name', { default: 'New role name' }) as string} />
              <select value={dupFromRole || (currentRole?.name ?? '')} onChange={(e) => setDupFromRole(e.target.value)} className="w-44 rounded-lg border border-slate-800 bg-slate-950/70 px-2 py-2 text-sm text-slate-100">
                <option value="">{t('rbac.from_role', { default: 'From role' })}</option>
                {sourceRoles.map((r) => (
                  <option key={r.id} value={r.name}>{r.name}</option>
                ))}
              </select>
              <select value={dupFromTeamId} onChange={(e) => setDupFromTeamId(e.target.value)} className="w-28 rounded-lg border border-slate-800 bg-slate-950/70 px-2 py-2 text-sm text-slate-100">
                <option value="">{t('rbac.from_global', { default: 'From global' })}</option>
                {teams.map((t) => (<option key={t.id} value={t.id}>{t.name}</option>))}
              </select>
              <select value={dupToTeamId} onChange={(e) => setDupToTeamId(e.target.value)} className="w-28 rounded-lg border border-slate-800 bg-slate-950/70 px-2 py-2 text-sm text-slate-100">
                <option value="">{t('rbac.to_global', { default: 'To global' })}</option>
                {teams.map((t) => (<option key={t.id} value={t.id}>{t.name}</option>))}
              </select>
              <button
                className="rounded-lg bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
                disabled={!dupName.trim() || !(dupFromRole || currentRole?.name)}
                onClick={async () => {
                  try {
                    await duplicateRole({ from_role: (dupFromRole || currentRole?.name || '').trim(), name: dupName.trim(), from_team_id: dupFromTeamId || undefined, team_id: dupToTeamId || undefined });
                    setDupName('');
                    setDupFromRole('');
                    setDupFromTeamId('');
                    setDupToTeamId('');
                    setRoles(await fetchRoles({ team_id: teamIdFilter || undefined, include_permissions: true }));
                    showToast({ variant: 'success', title: t('rbac.duplicated', { default: 'Role duplicated' }) });
                  } catch (e) {
                    showToast({ variant: 'error', title: t('rbac.duplicate_failed', { default: 'Duplicate failed' }), description: e instanceof Error ? e.message : undefined });
                  }
                }}
              >{t('actions.duplicate', { default: 'Duplicate' })}</button>
            </div>
          </div>
          {currentRole && (
            <div className="flex items-end">
              <button
                className="btn-brand px-3 py-2 text-xs font-semibold"
                onClick={async () => {
                  if (!currentRole) return;
                  const yes = window.confirm(t('rbac.confirm_delete_role', { default: 'Delete this role?' }) as string);
                  if (!yes) return;
                  try {
                    await deleteRole(currentRole.name, currentRole.team_id || undefined);
                    setCurrentRole(null);
                    setRoles(await fetchRoles({ team_id: teamIdFilter || undefined, include_permissions: true }));
                    showToast({ variant: 'success', title: t('rbac.deleted', { default: 'Role deleted' }) });
                  } catch (e) {
                    showToast({ variant: 'error', title: t('rbac.delete_failed', { default: 'Delete failed' }), description: e instanceof Error ? e.message : undefined });
                  }
                }}
              >{t('actions.delete', { default: 'Delete' })}</button>
            </div>
          )}
        </div>

        {loading ? (
          <p className="text-sm text-slate-400">{t('loading.default', { default: 'Loading…' })}</p>
        ) : (
          <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
              <h2 className="mb-2 text-base font-semibold text-slate-200">{t('rbac.roles', { default: 'Roles' })}</h2>
              <div className="space-y-2">
                {roles.map((r) => (
                  <button key={r.id} className={`w-full rounded-md border p-3 text-left ${currentRole?.id === r.id ? 'border-slate-600 bg-slate-900' : 'border-slate-800 bg-slate-900/50'}`}
                    onClick={() => setCurrentRole(r)}
                  >
                    <div className="flex items-center justify-between">
                      <div className="font-medium text-slate-100">{r.name}</div>
                      <div className="text-xs text-slate-400">team: {r.team_id ?? '—'}</div>
                    </div>
                    <div className="mt-2 text-xs text-slate-400">{(r.permissions ?? []).length} permissions</div>
                  </button>
                ))}
              </div>
            </div>
            <div>
              <h2 className="mb-2 text-base font-semibold text-slate-200">{t('rbac.permissions', { default: 'Permissions' })}</h2>
              {currentRole ? (
                <div>
                  <input value={permFilter} onChange={(e) => setPermFilter(e.target.value)} className="mb-2 w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('search.placeholder', { default: 'Search' }) as string} />
                  <div className="max-h-72 space-y-1 overflow-auto rounded-md border border-slate-800 bg-slate-900/50 p-3">
                    {permissions
                      .filter((p) => p.name.toLowerCase().includes(permFilter.toLowerCase()))
                      .map((p) => {
                        const checked = (currentRole.permissions ?? []).includes(p.name);
                        return (
                          <label key={p.id} className="flex cursor-pointer items-center gap-2 text-xs text-slate-300">
                            <input
                              type="checkbox"
                              checked={checked}
                              onChange={(e) => {
                                setCurrentRole((prev) => prev ? {
                                  ...prev,
                                  permissions: e.target.checked
                                    ? [...(prev.permissions ?? []), p.name]
                                    : (prev.permissions ?? []).filter((x) => x !== p.name),
                                } : prev);
                              }}
                            />
                            {p.name}
                          </label>
                        );
                      })}
                  </div>
                  <div className="mt-3 flex items-center justify-end">
                    <button
                      className="btn-brand px-4 py-2 text-xs font-semibold"
                      onClick={async () => {
                        if (!currentRole) return;
                        try {
                          const updated = await updateRolePermissions(currentRole.name, currentRole.permissions ?? [], currentRole.team_id ?? undefined);
                          setCurrentRole({ ...currentRole, permissions: updated });
                          setRoles(await fetchRoles({ team_id: teamIdFilter || undefined, include_permissions: true }));
                          showToast({ variant: 'success', title: t('rbac.permissions_saved', { default: 'Permissions saved' }) });
                        } catch (e) {
                          showToast({ variant: 'error', title: t('rbac.update_failed', { default: 'Update failed' }), description: e instanceof Error ? e.message : undefined });
                        }
                      }}
                    >{t('actions.save', { default: 'Save' })}</button>
                  </div>
                </div>
              ) : (
                <div className="rounded-md border border-slate-800 bg-slate-900/50 p-3 text-sm text-slate-400">{t('rbac.select_role_to_edit', { default: 'Select a role to edit its permissions.' })}</div>
              )}
            </div>
          </div>
        )}
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-4 text-base font-semibold text-slate-200">{t('search.index', { default: 'Search index' })}</h2>
        <p className="mb-3 text-sm text-slate-400">{t('search.index_desc', { default: 'Rebuild Meilisearch indexes (contacts, leads, companies, deals).' })}</p>
        <div className="flex items-center justify-end">
          <button
            disabled={reindexing}
            onClick={async () => {
              try {
                setReindexing(true);
                await apiFetch('/api/v1/admin/search/reindex', { method: 'POST', body: JSON.stringify({}) });
                showToast({ variant: 'success', title: t('search.reindexed', { default: 'Reindex started' }) as string });
              } catch (e) {
                showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string });
              } finally { setReindexing(false); }
            }}
            className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
          >{t('search.reindex', { default: 'Rebuild search index' })}</button>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-4 text-base font-semibold text-slate-200">{t('rbac.assign', { default: 'Assign role' })}</h2>
        <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
          <div>
            <input value={assignUserId} onChange={(e) => setAssignUserId(e.target.value)} className="mb-2 w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('rbac.user_id', { default: 'User ID' })} />
            <input value={userQuery} onChange={(e) => setUserQuery(e.target.value)} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('teams.search_user', { default: 'Search user' }) as string} />
            {userSuggestions.length > 0 && (
              <div className="mt-2 divide-y divide-slate-800 overflow-hidden rounded-md border border-slate-800 bg-slate-950/70">
                {userSuggestions.map((u) => (
                  <button key={u.id} type="button" onClick={() => { setAssignUserId(String(u.id)); setUserQuery(''); setUserSuggestions([]); }} className="flex w-full items-center justify-between px-3 py-2 text-left text-sm text-slate-200 hover:bg-slate-900/60">
                    <span>{u.name}</span>
                    <span className="text-xs text-slate-400">{u.email}</span>
                  </button>
                ))}
              </div>
            )}
          </div>
          <select value={assignRoleName} onChange={(e) => setAssignRoleName(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="">{t('rbac.select_role', { default: 'Select role…' })}</option>
            {roles.map((r) => (<option key={`${r.name}-${r.team_id ?? 'global'}`} value={r.name}>{r.name}{r.team_id ? ` (team)` : ''}</option>))}
          </select>
          <select value={assignTeamId} onChange={(e) => setAssignTeamId(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="">{t('rbac.global_current', { default: 'Global / current' })}</option>
            {teams.map((t) => (<option key={`assign-${t.id}`} value={t.id}>{t.name}</option>))}
          </select>
        </div>
        <div className="mt-3 flex items-center justify-end">
          <button
            className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
            disabled={!assignUserId || !assignRoleName}
            onClick={async () => {
              try {
                await assignUserRole(assignUserId, assignRoleName, assignTeamId || undefined);
                showToast({ variant: 'success', title: t('rbac.assigned', { default: 'Role assigned' }) });
              } catch (e) {
                showToast({ variant: 'error', title: t('rbac.assign_failed', { default: 'Assign failed' }), description: e instanceof Error ? e.message : undefined });
              }
            }}
          >{t('rbac.assign_btn', { default: 'Assign' })}</button>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-4 text-base font-semibold text-slate-200">{t('rbac.user_roles', { default: 'User roles' })}</h2>
        <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
          <input value={inspectUserId} onChange={(e) => setInspectUserId(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('rbac.user_id', { default: 'User ID' })} />
          <input value={inspectTeamId} onChange={(e) => setInspectTeamId(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder="Team ID (optional)" />
          <button
            className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
            disabled={!inspectUserId}
            onClick={async () => {
              try { setInspectRoles(await getUserRoles(inspectUserId, inspectTeamId || undefined)); } catch {}
            }}
          >{t('rbac.load', { default: 'Load' })}</button>
        </div>
        {inspectRoles.length > 0 && (
          <div className="mt-3 flex flex-wrap gap-2">
            {inspectRoles.map((r) => (
              <span key={r} className="inline-flex items-center gap-2 rounded-md border border-slate-700 bg-slate-900/60 px-2 py-1 text-xs text-slate-200">
                {r}
                <button
                  className="rounded bg-red-900/40 px-1 text-red-200 hover:bg-red-800/60"
                  onClick={async () => {
                    try {
                      await revokeUserRole(inspectUserId, r, inspectTeamId || undefined);
                      setInspectRoles((prev) => prev.filter((x) => x !== r));
                    } catch (e) {
                      showToast({ variant: 'error', title: t('rbac.revoke_failed', { default: 'Revoke failed' }), description: e instanceof Error ? e.message : undefined });
                    }
                  }}
                >×</button>
              </span>
            ))}
          </div>
        )}
      </section>
    </div>
  );
}
