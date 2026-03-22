'use client';

import { useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { useAuth } from '@/hooks/use-auth';
import { useQuotesList } from '@/hooks/use-quotes';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { formatCurrency, formatDate } from '@/lib/format';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { searchDirectoryUsers } from '@/hooks/use-users';
import { useTeamsList } from '@/hooks/use-teams';

function badge(status: string): string {
  switch (status) {
    case 'draft': return 'bg-slate-700/40 text-slate-300';
    case 'sent': return 'bg-blue-600/20 text-blue-300';
    case 'accepted': return 'bg-green-600/20 text-green-300';
    case 'declined': return 'bg-rose-600/20 text-rose-300';
    default: return 'bg-slate-700/40 text-slate-300';
  }
}

export default function QuotesPage(): JSX.Element | null {
  const { status, initialised } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();

  const [q, setQ] = useState('');
  const [ownerId, setOwnerId] = useState('');
  const [ownerDisplay, setOwnerDisplay] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [teamId, setTeamId] = useState('');
  const [page, setPage] = useState(1);

  const query = useMemo(() => ({ q: q || undefined, owner_id: ownerId ? Number(ownerId) : undefined, team_id: teamId || undefined, status: statusFilter || undefined, page, perPage: 25 }), [ownerId, page, q, statusFilter, teamId]);
  const { quotes, total, loading, error, meta } = useQuotesList(25, { enabled: status === 'authenticated', query });
  // Sync filters to URL
  useEffect(() => {
    const sp = new URLSearchParams();
    if (q) sp.set('q', q);
    if (statusFilter) sp.set('status', statusFilter);
    if (ownerId) sp.set('owner_id', ownerId);
    if (teamId) sp.set('team_id', teamId);
    if (page && page !== 1) sp.set('page', String(page));
    const qs = sp.toString();
    const next = `/quotes${qs ? `?${qs}` : ''}`;
    if (typeof window !== 'undefined' && window.location.search !== `?${qs}`) {
      window.history.replaceState({}, '', next);
    }
  }, [q, statusFilter, ownerId, teamId, page]);

  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.sales', { default: 'Sales' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.quotes', { default: 'Quotes' })}</h1>
          <p className="text-sm text-slate-400">{total} {t('nav.quotes', { default: 'quotes' }).toLowerCase()}</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <input value={q} onChange={(e) => { setQ(e.target.value); setPage(1); }} placeholder={t('search.placeholder')} className="min-w-0 w-full rounded-md border border-slate-700 bg-slate-950/70 px-3 py-2 text-sm md:w-64" />
          <select value={statusFilter} onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm">
            <option value="">{t('filters.all')}</option>
            <option value="draft">{t('quotes.status.draft', { default: 'Draft' })}</option>
            <option value="sent">{t('quotes.status.sent', { default: 'Sent' })}</option>
            <option value="accepted">{t('quotes.status.accepted', { default: 'Accepted' })}</option>
            <option value="declined">{t('quotes.status.declined', { default: 'Declined' })}</option>
          </select>
          <select value={teamId} onChange={(e) => { setTeamId(e.target.value); setPage(1); }} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm">
            <option value="">{t('filters.all')}</option>
            {teams.map((tm) => (<option key={tm.id} value={tm.id}>{tm.name}</option>))}
          </select>
          <div className="w-64">
            <Autocomplete
              value={ownerDisplay}
              onChange={(v) => { setOwnerDisplay(v); if (v === '') { setOwnerId(''); setPage(1); } }}
              onSelect={(opt) => { setOwnerId(String(opt.id)); setOwnerDisplay(opt.label); setPage(1); }}
              fetchOptions={async (q: string): Promise<Option[]> => {
                const res = await searchDirectoryUsers(q || '', 8);
                return res.items.map((u) => ({ id: String(u.id), label: `${u.name} <${u.email}>` }));
              }}
              placeholder={t('forms.owner_id', { default: 'Owner' }) as string}
            />
          </div>
          <button type="button" onClick={() => { setQ(''); setStatusFilter(''); setOwnerId(''); setOwnerDisplay(''); setTeamId(''); setPage(1); }} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('common.clear', { default: 'Clear' })}</button>
          <Link href="/quotes/new" className="ml-2 inline-flex items-center btn-brand px-4 py-2 text-xs font-semibold">{t('actions.new', { default: 'New' })}</Link>
        </div>
      </header>

      <section className="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">#</th>
                <th className="px-3 py-2">{t('forms.status')}</th>
                <th className="px-3 py-2">{t('forms.name',{ default:'Customer' })}</th>
                <th className="px-3 py-2">{t('forms.date',{ default:'Date' })}</th>
                <th className="px-3 py-2">{t('forms.total',{ default:'Total' })}</th>
                <th className="px-3 py-2"></th>
              </tr>
            </thead>
            <tbody>
              {quotes.map((qte) => (
                <tr key={qte.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-300">{qte.number}</td>
                  <td className="px-3 py-2"><span className={`rounded px-2 py-0.5 text-xs ${badge(qte.status)}`}>{t(`quotes.status.${qte.status}`, { default: qte.status })}</span></td>
                  <td className="px-3 py-2 text-slate-100">
                    <div className="leading-tight">{qte.company?.name ?? qte.contact?.name ?? '-'}</div>
                    {qte.contact?.email ? (
                      <div className="text-xs text-slate-400 sm:hidden">{qte.contact.email}</div>
                    ) : null}
                  </td>
                  <td className="px-3 py-2 text-slate-300">{qte.issue_date ? formatDate(qte.issue_date) : '-'}</td>
                  <td className="px-3 py-2 text-slate-100">{formatCurrency(Number(qte.total || 0), qte.currency)}</td>
                  <td className="px-3 py-2 text-right">
                    <Link href={`/quotes/${qte.id}`} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.view')}</Link>
                  </td>
                </tr>
              ))}
              {(!loading && quotes.length === 0) ? (
                <tr><td colSpan={6} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
        <div className="mt-3 flex items-center justify-between px-1 text-xs text-slate-400">
          <span>{t('common.total',{ default:'Total' })}: {total}</span>
          <div className="flex items-center gap-2">
            <button type="button" disabled={(meta?.current_page ?? 1) <= 1} onClick={() => setPage((p) => Math.max(1, p - 1))} className="rounded-md border border-slate-700 px-2 py-1 disabled:opacity-50">{t('actions.prev',{ default:'Prev' })}</button>
            <span>{meta?.current_page ?? page} / {meta?.last_page ?? '?'}</span>
            <button type="button" disabled={(meta?.current_page ?? 1) >= (meta?.last_page ?? 1)} onClick={() => setPage((p) => (p + 1))} className="rounded-md border border-slate-700 px-2 py-1 disabled:opacity-50">{t('actions.next',{ default:'Next' })}</button>
          </div>
        </div>
      </section>
    </div>
  );
}
