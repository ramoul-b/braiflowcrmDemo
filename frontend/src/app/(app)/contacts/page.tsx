'use client';

import { useEffect, useMemo, useRef, useState } from 'react';
import { apiFetch, type ApiResponse } from '@/lib/api';
import Link from 'next/link';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useTranslations } from 'next-intl';
import { useContactsList, deleteContact } from '@/hooks/use-contacts';
import { useToast } from '@/hooks/use-toast';
import { ConfirmDialog } from '@/components/dialog';
import { ContactImportModal } from '@/components/contact-import-modal';
import { useTeamsList } from '@/hooks/use-teams';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { searchDirectoryUsers } from '@/hooks/use-users';

export default function ContactsPage(): JSX.Element | null {
  const router = useRouter();
  const searchParams = useSearchParams();
  const pathname = usePathname();
  const { user, status, initialised } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [targetId, setTargetId] = useState<string | null>(null);
  const [deleting, setDeleting] = useState(false);

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  const [q, setQ] = useState<string>(searchParams.get('q') ?? '');
  const [ownerId, setOwnerId] = useState<string>(searchParams.get('owner_id') ?? '');
  const [ownerDisplay, setOwnerDisplay] = useState<string>('');
  const [teamId, setTeamId] = useState<string>(searchParams.get('team_id') ?? '');
  const [sort, setSort] = useState<string>(searchParams.get('sort') ?? '');
  const [page, setPage] = useState<number>(Number(searchParams.get('page') ?? '1') || 1);
  const [scope, setScope] = useState<string>(searchParams.get('scope') ?? 'team');
  const perPage = 25;
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [openImport, setOpenImport] = useState(false);
  const [importing, setImporting] = useState(false);
  const [importSummary, setImportSummary] = useState<{ created: number; skipped: number } | null>(null);

  function toggleSort(current: string, field: string, add: boolean): string {
    const parts = current.split(',').map((s) => s.trim()).filter(Boolean);
    const without = parts.filter((p) => p.replace(/^-/,'') !== field);
    const existing = parts.find((p) => p.replace(/^-/,'') === field) || '';
    let nextToken = field;
    if (existing === field) nextToken = '-' + field; // asc -> desc
    else if (existing === '-' + field) nextToken = ''; // desc -> remove
    // if we remove field and add=false, just using without[0] if existing removed?
    const next = [] as string[];
    if (add) {
      // keep other fields in order, then push nextToken if any
      next.push(...without);
      if (nextToken) next.push(nextToken);
    } else {
      // single-field mode: only nextToken
      if (nextToken) next.push(nextToken);
    }
    return next.join(',');
  }

  function sortDir(current: string, field: string): 'asc' | 'desc' | undefined {
    const parts = current.split(',').map((s) => s.trim()).filter(Boolean);
    const token = parts.find((p) => p.replace(/^-/,'') === field);
    if (!token) return undefined;
    return token.startsWith('-') ? 'desc' : 'asc';
  }

  const query = useMemo(() => ({
    q: q || undefined,
    owner_id: ownerId ? Number(ownerId) : undefined,
    team_id: teamId || undefined,
    sort: sort || undefined,
    page,
    perPage,
  }), [ownerId, page, perPage, q, sort, teamId]);

  const { contacts, total, loading, error, refetch, meta } = useContactsList(perPage, { enabled: status === 'authenticated', query });
  const lastErrorRef = useRef<string | null>(null);
  const hasLoadedRef = useRef(false);

  // Sync state → URL
  useEffect(() => {
    const sp = new URLSearchParams(searchParams.toString());
    const set = (k: string, v?: string | number) => {
      if (v === undefined || v === '' || v === null) sp.delete(k); else sp.set(k, String(v));
    };
    set('q', q || undefined);
    set('owner_id', ownerId || undefined);
    set('team_id', teamId || undefined);
    set('sort', sort || undefined);
    set('page', page > 1 ? page : undefined);
    set('scope', scope !== 'team' ? scope : undefined);
    const next = `${pathname}?${sp.toString()}`;
    const current = `${pathname}?${searchParams.toString()}`;
    if (next !== current) router.replace(next);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [q, ownerId, teamId, sort, page, scope]);

  // Default team scope
  useEffect(() => {
    if (scope === 'team' && !teamId && user?.team?.id) {
      setTeamId(user.team.id);
    }
  }, [scope, teamId, user?.team?.id]);

  useEffect(() => {
    if (error?.message && lastErrorRef.current !== error.message) {
      lastErrorRef.current = error.message;
      showToast({ variant: 'error', title: t('contacts.unavailable.title'), description: error.message });
    }

    if (!error) {
      lastErrorRef.current = null;
    }
  }, [error, showToast]);

  useEffect(() => {
    if (loading || error) {
      return;
    }

    if (hasLoadedRef.current) {
      showToast({ variant: 'success', title: t('contacts.refreshed.title') });
    } else {
      hasLoadedRef.current = true;
    }
  }, [error, loading, showToast]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.contacts')}</span>
      </div>
    );
  }

  if (status !== 'authenticated') {
    return null;
  }

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.directory')}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('contacts.header')}</h1>
          <p className="text-sm text-slate-400">{t('contacts.summary', { count: total })}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={refetch}
            disabled={loading}
            className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {loading ? t('common.refreshing') : t('contacts.reload')}
          </button>
          <button
            type="button"
            onClick={() => router.push('/contacts/new')}
            className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg-white"
          >
            {t('contacts.new')}
          </button>
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 shadow-lg shadow-slate-950/10">
        <div className="flex flex-col gap-3 border-b border-slate-800/60 p-4 sm:flex-row sm:items-end sm:justify-between">
          <div className="flex flex-1 flex-col gap-2 sm:flex-row">
            <div className="flex-1">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('common.searchLabel')}</label>
              <input
                value={q}
                onChange={(e) => { setQ(e.target.value); setPage(1); }}
                placeholder={t('contacts.search')}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('filters.scope')}</label>
              <select
                value={scope}
                onChange={(e) => {
                  const next = e.target.value;
                  setScope(next);
                  if (next === 'team') {
                    const currentTeam = user?.team?.id ?? '';
                    setTeamId(currentTeam);
                  } else {
                    setTeamId('');
                  }
                  setPage(1);
                }}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none"
              >
                <option value="team">{t('filters.myTeam')}</option>
                {((user?.permissions ?? []).some((p) => ['view_all_teams','teams:view:all','scope:all'].includes(p))) ? (
                  <option value="all">{t('filters.all')}</option>
                ) : null}
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.owner_id', { default: 'Owner' })}</label>
              <Autocomplete
                value={ownerDisplay}
                onChange={(v) => { setOwnerDisplay(v); if (v === '') { setOwnerId(''); setPage(1); } }}
                onSelect={(opt) => { setOwnerId(String(opt.id)); setOwnerDisplay(opt.label); setPage(1); }}
                fetchOptions={async (q: string): Promise<Option[]> => {
                  const res = await searchDirectoryUsers(q || '', 8);
                  return res.items.map((u) => ({ id: String(u.id), label: `${u.name} <${u.email}>` }));
                }}
                placeholder={t('search.placeholder', { default: 'Search' }) as string}
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.team_id', { default: 'Team' })}</label>
              <select
                value={teamId}
                onChange={(e) => { setTeamId(e.target.value); setPage(1); }}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
              >
                <option value="">—</option>
                {teams.map((tm) => (<option key={tm.id} value={tm.id}>{tm.name}</option>))}
              </select>
            </div>
          </div>
          <div className="flex items-end gap-2">
            <button
              type="button"
              onClick={() => { setQ(''); setOwnerId(''); setTeamId(''); setSort(''); setPage(1); }}
              className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50"
            >
              {t('common.clear')}
            </button>
            {(user?.permissions ?? []).includes('contacts.create') && (
              <button
                type="button"
                onClick={() => setOpenImport((v) => !v)}
                className="btn-brand px-4 py-2 text-xs font-semibold"
              >{t('contacts.importCsv', { default: 'Import CSV' })}</button>
            )}
            <button
              type="button"
              onClick={async () => {
                try {
                  const params = new URLSearchParams();
                  if (q) params.set('q', q);
                  if (ownerId) params.set('owner_id', ownerId);
                  if (teamId) params.set('team_id', teamId);
                  if (sort) params.set('sort', sort);
                  if (scope === 'all') params.set('all_teams', '1');
                  const csv = await apiFetch<string>(`/api/v1/contacts/export?${params.toString()}`, { method: 'GET', headers: { Accept: 'text/csv' } });
                  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                  const link = document.createElement('a');
                  link.href = URL.createObjectURL(blob);
                  link.download = 'contacts.csv';
                  document.body.appendChild(link);
                  link.click();
                  document.body.removeChild(link);
                  URL.revokeObjectURL(link.href);
                } catch (e) {
                  showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : undefined });
                }
              }}
              className="btn-brand px-4 py-2 text-xs font-semibold"
            >{t('contacts.exportCsv', { default: 'Export CSV' })}</button>
            {(user?.permissions ?? []).includes('contacts.create') && (
              <Link href="/contacts/new" className="btn-brand px-4 py-2 text-xs font-semibold">{t('contacts.new')}</Link>
            )}
          </div>
        </div>
        <ContactImportModal open={openImport} onClose={() => setOpenImport(false)} onImported={() => void refetch()} />
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-800 text-left text-sm text-slate-200">
            <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
              <tr>
                <th className="px-6 py-3">
                  <button
                    type="button"
                    className="inline-flex items-center gap-1 hover:underline"
                    onClick={(e) => {
                      const shift = (e as React.MouseEvent).shiftKey;
                      setSort((current) => toggleSort(current, 'last_name', shift));
                      setPage(1);
                    }}
                  >
                    {t('tables.name')}
                    {sortDir(sort, 'last_name') === 'asc' ? (
                      <span aria-hidden className="text-xs">▲</span>
                    ) : sortDir(sort, 'last_name') === 'desc' ? (
                      <span aria-hidden className="text-xs">▼</span>
                    ) : null}
                  </button>
                </th>
                <th className="px-6 py-3">
                  <button
                    type="button"
                    className="inline-flex items-center gap-1 hover:underline"
                    onClick={(e) => {
                      const shift = (e as React.MouseEvent).shiftKey;
                      setSort((current) => toggleSort(current, 'email', shift));
                      setPage(1);
                    }}
                  >
                    {t('tables.email')}
                    {sortDir(sort, 'email') === 'asc' ? (
                      <span aria-hidden className="text-xs">▲</span>
                    ) : sortDir(sort, 'email') === 'desc' ? (
                      <span aria-hidden className="text-xs">▼</span>
                    ) : null}
                  </button>
                </th>
                <th className="px-6 py-3">
                  <button
                    type="button"
                    className="inline-flex items-center gap-1 hover:underline"
                    onClick={(e) => {
                      const shift = (e as React.MouseEvent).shiftKey;
                      setSort((current) => toggleSort(current, 'owner_id', shift));
                      setPage(1);
                    }}
                  >
                    {t('tables.owner')}
                    {sortDir(sort, 'owner_id') === 'asc' ? (
                      <span aria-hidden className="text-xs">▲</span>
                    ) : sortDir(sort, 'owner_id') === 'desc' ? (
                      <span aria-hidden className="text-xs">▼</span>
                    ) : null}
                  </button>
                </th>
                <th className="px-6 py-3">
                  <button
                    type="button"
                    className="inline-flex items-center gap-1 hover:underline"
                    onClick={(e) => {
                      const shift = (e as React.MouseEvent).shiftKey;
                      setSort((current) => toggleSort(current, 'team_id', shift));
                      setPage(1);
                    }}
                  >
                    {t('tables.team')}
                    {sortDir(sort, 'team_id') === 'asc' ? (
                      <span aria-hidden className="text-xs">▲</span>
                    ) : sortDir(sort, 'team_id') === 'desc' ? (
                      <span aria-hidden className="text-xs">▼</span>
                    ) : null}
                  </button>
                </th>
                <th className="px-6 py-3 text-right">{t('tables.actions')}</th>
              </tr>
            </thead>
            <tbody>
              {loading ? (
                Array.from({ length: 5 }).map((_, index) => (
                  <tr key={`contact-skeleton-${index}`} className="border-b border-slate-800/60 last:border-b-0">
                    <td className="px-6 py-4">
                      <div className="h-4 w-32 animate-pulse rounded bg-slate-800/80" />
                    </td>
                    <td className="px-6 py-4">
                      <div className="h-4 w-48 animate-pulse rounded bg-slate-800/60" />
                    </td>
                    <td className="px-6 py-4">
                      <div className="h-4 w-28 animate-pulse rounded bg-slate-800/60" />
                    </td>
                    <td className="px-6 py-4">
                      <div className="h-4 w-20 animate-pulse rounded bg-slate-800/60" />
                    </td>
                    <td className="px-6 py-4" />
                  </tr>
                ))
              ) : error ? (
                <tr>
                  <td colSpan={5} className="px-6 py-6 text-center text-red-300">{t('errors.generic')}: {error.message}</td>
                </tr>
              ) : contacts.length > 0 ? (
                contacts.map((contact) => (
                  <tr key={contact.id} className="border-b border-slate-800/60 last:border-b-0">
                    <td className="px-6 py-4 font-medium text-slate-100">
                      <div className="leading-tight">{contact.first_name} {contact.last_name}</div>
                      {contact.email ? (
                        <div className="text-xs font-normal text-slate-400 sm:hidden">{contact.email}</div>
                      ) : null}
                    </td>
                    <td className="hidden px-6 py-4 text-slate-300 sm:table-cell">
                      {contact.email ?? <span className="text-slate-500">{t('tables.no_email')}</span>}
                    </td>
                    <td className="px-6 py-4 text-slate-300">
                      {contact.owner?.name ?? <span className="text-slate-500">{t('tables.unassigned')}</span>}
                    </td>
                    <td className="px-6 py-4 text-slate-300">
                      {contact.team?.name ?? <span className="text-slate-500">—</span>}
                    </td>
                    <td className="px-6 py-4 text-right">
                      <div className="flex items-center justify-end gap-2">
                        <Link
                          href={`/contacts/${contact.id}/edit`}
                          className="rounded-md border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50"
                        >
                          {t('actions.edit')}
                        </Link>
                        <button
                          type="button"
                          onClick={() => {
                            setTargetId(contact.id);
                            setConfirmOpen(true);
                          }}
                          className="rounded-md border border-red-700/60 bg-red-950/30 px-3 py-1.5 text-xs font-semibold text-red-200 transition hover:border-red-500 hover:text-red-50"
                        >
                          {t('actions.delete')}
                        </button>
                      </div>
                    </td>
                  </tr>
                ))
              ) : (
                <tr>
                  <td colSpan={5} className="px-6 py-6 text-center text-slate-500">
                    {t('empty.contacts')}
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <div className="flex items-center justify-between border-t border-slate-800/60 px-4 py-3 text-xs text-slate-400">
          <div>
            {t('pagination.pageOf', { current: meta?.current_page ?? 1, last: meta?.last_page ?? 1 })}
          </div>
          <div className="flex items-center gap-2">
            <button
              type="button"
              disabled={loading || (meta?.current_page ?? 1) <= 1}
              onClick={() => setPage((p) => Math.max(1, (meta?.current_page ?? p) - 1))}
              className="rounded-md border border-slate-700 px-3 py-1.5 disabled:opacity-50"
            >
              {t('pagination.previous')}
            </button>
            <button
              type="button"
              disabled={loading || (meta?.current_page ?? 1) >= (meta?.last_page ?? 1)}
              onClick={() => setPage((p) => Math.min((meta?.last_page ?? p + 1), (meta?.current_page ?? p) + 1))}
              className="rounded-md border border-slate-700 px-3 py-1.5 disabled:opacity-50"
            >
              {t('pagination.next')}
            </button>
          </div>
        </div>
      </section>

      
      <ConfirmDialog
        open={confirmOpen}
        onClose={() => setConfirmOpen(false)}
        confirming={deleting}
        onConfirm={async () => {
          if (!targetId || deleting) return;
          try {
            setDeleting(true);
            await deleteContact(targetId);
            showToast({ variant: 'success', title: t('contacts.delete.success.title') });
            setConfirmOpen(false);
            setTargetId(null);
            refetch();
          } catch (error) {
            console.error('Delete failed', error);
            showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error instanceof Error ? error.message : t('toast.unexpected.desc') });
          } finally {
            setDeleting(false);
          }
        }}
        title={t('contacts.delete.confirm.title')}
        description={t('contacts.delete.confirm.description')}
        confirmText={t('actions.delete')}
      />
    </div>
  );
}
