'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { LanguageSwitcher } from '@/components/language-switcher';
import { fetchMyTeams, switchMyTeam, type TeamLite } from '@/hooks/use-account';
import { useTranslations } from 'next-intl';
import { fetchLicense, type LicenseStatus } from '@/hooks/use-license';
import { WORKSPACE_NAV, type NavItem, type NavGroup, type WorkspaceMode } from '@/config/navigation';
import { WorkspaceSwitcher } from '@/components/workspace-switcher';
import { useCan } from '@/hooks/use-can';

function BrandMark(): JSX.Element {
  return (
    <div className="flex items-center gap-2">
      <span className="flex h-10 w-10 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-500 text-base font-semibold text-white shadow-lg shadow-sky-500/40">
        BF
      </span>
      <div>
        <p className="text-[10px] uppercase tracking-[0.35em] text-slate-500">BraiFlow</p>
        <p className="text-sm font-semibold text-slate-100">CRM Platform</p>
      </div>
    </div>
  );
}

export function AppShell({ children }: { children: React.ReactNode }): JSX.Element {
  const pathname = usePathname();
  const router = useRouter();
  const { user, status, refresh, logout } = useAuth();
  const { hasAny } = useCan();
  const { showToast } = useToast();
  const [refreshing, setRefreshing] = useState(false);
  const t = useTranslations();
  const [signingOut, setSigningOut] = useState(false);
  const [teams, setTeams] = useState<TeamLite[]>([]);
  const [switchingTeam, setSwitchingTeam] = useState(false);
  const [license, setLicense] = useState<LicenseStatus | null>(null);
  const [workspaceMode, setWorkspaceMode] = useState<WorkspaceMode>('sales');
  const docsHref = '/portal/docs';

  const hasAnyPermission = useCallback((required?: string[]): boolean => {
    if (!required || required.length === 0) return true;
    return hasAny(required);
  }, [hasAny]);

  const hasFeatureForNavItem = useCallback((item: NavItem): boolean => {
    const flags = user?.account?.feature_flags ?? {};
    if (item.key === 'workflows') return flags.automations !== false;
    if (item.key === 'agents' || item.key === 'agent-approvals') return flags.agents_ai !== false;
    return true;
  }, [user]);

  const navGroups = useMemo(() => {
    const groups = (workspaceMode === 'admin' ? WORKSPACE_NAV.admin.groups : WORKSPACE_NAV.sales.groups);
    return groups
      .map((group: NavGroup) => ({
        ...group,
        items: group.items.filter((item) => hasAnyPermission(item.requiredPermissions) && hasFeatureForNavItem(item)),
      }))
      .filter((group) => group.items.length > 0);
  }, [workspaceMode, hasAnyPermission, hasFeatureForNavItem]);

  const settingsItem = useMemo<NavItem | null>(() => {
    return hasAnyPermission(WORKSPACE_NAV.settingsItem.requiredPermissions) ? WORKSPACE_NAV.settingsItem : null;
  }, [hasAnyPermission]);

  const canAccessAdmin = useMemo(() => {
    return WORKSPACE_NAV.admin.groups.some((group) =>
      group.items.some((item) => hasAnyPermission(item.requiredPermissions)),
    );
  }, [hasAnyPermission]);

  const handleRefresh = async () => {
    if (refreshing) return;

    try {
      setRefreshing(true);
      const ok = await refresh();
      if (ok) {
        showToast({
          variant: 'success',
          title: t('workspace.updated.title'),
          description: t('workspace.updated.desc'),
        });
      } else {
        showToast({
          variant: 'warning',
          title: t('workspace.refresh_failed.title'),
          description: t('workspace.refresh_failed.desc'),
        });
      }
    } catch (error) {
      console.error('Unable to refresh session', error);
      showToast({
        variant: 'error',
        title: t('toast.unexpected.title'),
        description: (error instanceof Error) ? error.message : String(error),
      });
    } finally {
      setRefreshing(false);
    }
  };

  // Load teams for selector when authenticated
  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (status !== 'authenticated') return;
      try { const ts = await fetchMyTeams(); if (!cancelled) setTeams(ts); } catch {}
    })();
    return () => { cancelled = true; };
  }, [status]);

  // Fetch license status to display a banner if required and inactive
  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (status !== 'authenticated') return;
      try { const ls = await fetchLicense(); if (!cancelled) setLicense(ls); } catch {}
    })();
    return () => { cancelled = true; };
  }, [status]);

  useEffect(() => {
    if (status !== 'authenticated' || !user) return;
    const key = `workspaceMode:${user.account.id}:${user.id}`;
    try {
      const stored = window.localStorage.getItem(key) as WorkspaceMode | null;
      if (stored === 'admin' || stored === 'sales') {
        setWorkspaceMode(stored === 'admin' && !canAccessAdmin ? 'sales' : stored);
      } else {
        setWorkspaceMode('sales');
      }
    } catch {
      setWorkspaceMode('sales');
    }
  }, [status, user, canAccessAdmin]);

  useEffect(() => {
    if (workspaceMode === 'admin' && !canAccessAdmin) {
      setWorkspaceMode('sales');
    }
  }, [workspaceMode, canAccessAdmin]);

  useEffect(() => {
    if (status !== 'authenticated' || !user) return;
    const key = `workspaceMode:${user.account.id}:${user.id}`;
    try {
      window.localStorage.setItem(key, workspaceMode);
    } catch {}
  }, [status, user, workspaceMode]);

  const handleTeamSwitch = async (teamId: string) => {
    if (switchingTeam || !teamId) return;
    try {
      setSwitchingTeam(true);
      await switchMyTeam(teamId);
      await handleRefresh();
      showToast({ variant: 'success', title: t('workspace.updated.title'), description: t('workspace.updated.desc') });
    } catch (error) {
      showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error instanceof Error ? error.message : t('toast.unexpected.desc') });
    } finally {
      setSwitchingTeam(false);
    }
  };

  const handleLogout = async () => {
    if (signingOut) return;

    try {
      setSigningOut(true);
      await logout();
      router.replace('/login');
    } catch (error) {
      console.error('Unable to logout', error);
      showToast({
        variant: 'error',
        title: t('workspace.logout_failed'),
        description: (error instanceof Error) ? error.message : t('toast.unexpected.desc'),
      });
    } finally {
      setSigningOut(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#050816] text-slate-50">
      <div className="mx-auto flex min-h-screen w-full max-w-[1440px] bg-slate-950/70 shadow-[0_0_120px_-40px_rgba(15,23,42,0.7)]">
        <aside className="hidden w-64 shrink-0 border-r border-slate-900/80 bg-gradient-to-b from-slate-950 via-slate-950 to-slate-900/70 px-6 py-6 lg:flex lg:flex-col lg:gap-10">
          <BrandMark />
          <WorkspaceSwitcher
            mode={workspaceMode}
            onChange={(mode) => setWorkspaceMode(mode)}
            adminEnabled={canAccessAdmin}
          />

          <nav className="space-y-6">
            {navGroups.map((group) => (
              <div key={group.key} className="space-y-2">
                {group.labelKey ? (
                  <p className="text-[10px] font-semibold uppercase tracking-[0.3em] text-slate-500">
                    {t(group.labelKey, { default: group.key })}
                  </p>
                ) : null}
                <div className="mt-3 space-y-1">
                  {group.items.map((item) => {
                    const active = item.match ? item.match(pathname ?? '') : pathname?.startsWith(item.href);
                    return (
                      <Link
                        key={item.key}
                        href={item.href}
                        className={`group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition-colors ${
                          active ? 'bg-slate-100 shadow-sm' : 'hover:bg-slate-900/70'
                        }`}
                      >
                        <span
                          className={`flex h-9 w-9 items-center justify-center rounded-lg transition-colors ${
                            active ? 'bg-slate-900/10 text-slate-900' : 'bg-slate-900/60 text-slate-400 group-hover:text-white'
                          }`}
                        >
                          {item.icon()}
                        </span>
                        <span className={active ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-50'}>
                          {t(item.labelKey, { default: item.label })}
                        </span>
                      </Link>
                    );
                  })}
                </div>
              </div>
            ))}
          </nav>

          {settingsItem ? (
            <div className="mt-4 space-y-2">
              <div className="mt-2 space-y-1">
                <Link
                  href={settingsItem.href}
                  className={`group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition-colors ${
                    pathname?.startsWith(settingsItem.href) ? 'bg-slate-100 shadow-sm' : 'hover:bg-slate-900/70'
                  }`}
                >
                  <span
                    className={`flex h-9 w-9 items-center justify-center rounded-lg transition-colors ${
                      pathname?.startsWith(settingsItem.href) ? 'bg-slate-900/10 text-slate-900' : 'bg-slate-900/60 text-slate-400 group-hover:text-white'
                    }`}
                  >
                    {settingsItem.icon()}
                  </span>
                  <span className={pathname?.startsWith(settingsItem.href) ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-50'}>
                    {t(settingsItem.labelKey, { default: settingsItem.label })}
                  </span>
                </Link>
              </div>
            </div>
          ) : null}

          <div className="mt-auto space-y-3 rounded-2xl border border-slate-900 bg-slate-900/50 px-4 py-5">
            <p className="text-sm font-semibold text-slate-100">{t('common.help', { default: 'Need a hand?' })}</p>
            <p className="text-xs text-slate-400">{t('common.docsHint')}</p>
            <a
              href={docsHref}
              target="_blank"
              rel="noreferrer"
              className="mx-auto inline-flex items-center justify-center rounded-lg border border-white/20 bg-white px-3 py-2 text-xs font-semibold !text-slate-900 transition hover:bg-slate-100"
            >
              {t('nav.docs', { default: 'Docs' })}
            </a>
          </div>
        </aside>

        <div className="flex w-full flex-1 flex-col">
          {status === 'authenticated' && license?.required && !license.status.active ? (
            <div className="border-b border-amber-800 bg-amber-900/30 px-6 py-2 text-xs text-amber-200">
              <div className="mx-auto flex max-w-screen-xl items-center justify-between">
                <span>{t('license.inactiveBanner', { default: 'License is required and currently inactive. Some API routes will be restricted.' })}</span>
                {(user?.permissions ?? []).includes('roles.manage') ? (
                  <Link href="/admin/license" className="rounded bg-amber-200 px-2 py-1 font-semibold text-amber-900 hover:bg-amber-100">{t('nav.license', { default: 'License' })}</Link>
                ) : null}
              </div>
            </div>
          ) : null}
          <header className="flex flex-col border-b border-slate-900/80 bg-slate-950/50 backdrop-blur">
            <div className="flex flex-col gap-4 px-6 py-6 lg:flex-row lg:items-center lg:justify-between">
              <div className="flex flex-col gap-1.5">
                <p className="text-[10px] uppercase tracking-[0.4em] text-slate-500">BraiFlow CRM</p>
                <h1 className="text-2xl font-semibold text-slate-100">
                  {status === 'authenticated' && user ? t('workspace.welcome', { name: user.name }) : t('workspace.title')}
                </h1>
                {status === 'authenticated' && user ? (
                  <div className="flex items-center gap-2 text-xs text-slate-500">
                    <span>
                      {t('workspace.tenant', { default: 'Tenant' })} <span className="text-slate-300">{user.account.name}</span>
                    </span>
                    <span>·</span>
                    <label className="text-slate-500">{t('tables.team', { default: 'Team' })}</label>
                    <select
                      className="rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-xs text-slate-200"
                      value={user.team?.id ?? ''}
                      onChange={(e) => handleTeamSwitch(e.target.value)}
                    >
                      <option value="" disabled>{t('common.unassigned')}</option>
                      {teams.map((t) => (
                        <option key={t.id} value={t.id}>{t.name}</option>
                      ))}
                    </select>
                  </div>
                ) : (
                  <p className="text-xs text-slate-500">{t('workspace.signin_required')}</p>
                )}
              </div>

              <div className="flex w-full flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                <div className="relative w-full sm:max-w-xs">
                  <svg
                    className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.5"
                  >
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3-3" strokeLinecap="round" />
                  </svg>
                  <input
                    type="search"
                    placeholder={t('search.placeholder')}
                    className="w-full rounded-xl border border-slate-800 bg-slate-950/85 py-2.5 pl-9 pr-3 text-sm text-slate-200 shadow-inner shadow-black/10 placeholder:text-slate-500 focus:border-slate-600 focus:outline-none"
                  />
                </div>

                <div className="flex items-center gap-3">
                  <LanguageSwitcher />
                  <button
                    type="button"
                    onClick={handleRefresh}
                    disabled={refreshing || status !== 'authenticated'}
                    className="inline-flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-600 hover:text-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                  >
                    <svg className="h-4 w-4" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.5" fill="none">
                      <path d="M4 4v6h6" strokeLinecap="round" strokeLinejoin="round" />
                      <path d="M20 20v-6h-6" strokeLinecap="round" strokeLinejoin="round" />
                      <path d="M5.63 18.37A9 9 0 0 0 18.37 5.63l1.25 1.25" strokeLinecap="round" />
                      <path d="M18.37 18.37A9 9 0 0 1 5.63 5.63L4.38 4.38" strokeLinecap="round" />
                    </svg>
                    {refreshing ? t('common.refreshing') : t('actions.refresh')}
                  </button>
                  <button
                    type="button"
                    onClick={handleLogout}
                    disabled={signingOut}
                    className="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-red-500 to-rose-500 px-4 py-2 text-xs font-semibold text-white shadow-lg shadow-rose-500/30 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-60"
                  >
                    <svg className="h-4 w-4" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.5" fill="none">
                      <path d="M9 6h-2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" strokeLinecap="round" />
                      <path d="M13 12h8" strokeLinecap="round" />
                      <path d="m16 9 5 3-5 3" strokeLinecap="round" strokeLinejoin="round" />
                    </svg>
                    {signingOut ? t('workspace.signing_out') : t('actions.logout')}
                  </button>
                </div>
              </div>
            </div>
          </header>

          <main className="flex-1 bg-slate-950/30 px-4 py-8 sm:px-6 lg:px-8">{children}</main>
        </div>
      </div>
    </div>
  );
}
