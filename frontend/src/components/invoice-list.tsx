"use client";

import { useEffect, useMemo, useState } from 'react';
import { TableVirtuoso } from 'react-virtuoso';
import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { formatCurrency, formatDate } from '@/lib/format';
import { InvoiceForm } from '@/components/invoice-form';
import { ConfirmDialog } from '@/components/dialog';
import { useGetInvoicesQuery, useSendInvoiceMutation, generateInvoicePdf } from '@/hooks/use-invoices';
import { apiFetch, type ApiResponse } from '@/lib/api';
import type { InvoiceSummary } from '@/types/crm';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { searchDirectoryUsers } from '@/hooks/use-users';
import { useTeamsList } from '@/hooks/use-teams';

function badge(status: string): string {
  switch (status) {
    case 'draft': return 'bg-slate-700/40 text-slate-300';
    case 'sent': return 'bg-blue-600/20 text-blue-300';
    case 'paid': return 'bg-green-600/20 text-green-300';
    case 'overdue': return 'bg-amber-600/20 text-amber-300';
    default: return 'bg-slate-700/40 text-slate-300';
  }
}

export function InvoiceList(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const router = useRouter();
  const params = useSearchParams();

  const [q, setQ] = useState(params.get('q') || '');
  const [statusFilter, setStatusFilter] = useState(params.get('status') || '');
  const [page, setPage] = useState(Number(params.get('page') || '1'));
  const [ownerId, setOwnerId] = useState(params.get('owner_id') || '');
  const [ownerDisplay, setOwnerDisplay] = useState('');
  const [sort, setSort] = useState(params.get('sort') || '');
  const [teamId, setTeamId] = useState(params.get('team_id') || '');
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });

  useEffect(() => {
    const sp = new URLSearchParams();
    if (q) sp.set('q', q);
    if (statusFilter) sp.set('status', statusFilter);
    if (ownerId) sp.set('owner_id', ownerId);
    if (sort) sp.set('sort', sort);
    if (teamId) sp.set('team_id', teamId);
    if (page && page !== 1) sp.set('page', String(page));
    const qs = sp.toString();
    router.replace(`/invoices${qs ? `?${qs}` : ''}`);
  }, [ownerId, page, q, router, sort, statusFilter]);
  const [openForm, setOpenForm] = useState(false);
  const [editId, setEditId] = useState<string | null>(null);

  const query = useMemo(
    () => ({
      q: q || undefined,
      status: statusFilter || undefined,
      owner_id: ownerId ? Number(ownerId) : undefined,
      team_id: teamId || undefined,
      sort: sort || undefined,
      page,
      perPage: 50,
    }),
    [ownerId, page, q, sort, statusFilter, teamId]
  );
  const { data: invoices, meta, isLoading, error, total } = useGetInvoicesQuery({ enabled: status === 'authenticated', query });

  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  const [sendInvoice, { isLoading: sending }] = useSendInvoiceMutation();
  const [confirm, setConfirm] = useState<{ id?: string } | null>(null);
  const [selected, setSelected] = useState<Record<string, boolean>>({});
  const selectedIds = useMemo(() => Object.entries(selected).filter(([, v]) => v).map(([k]) => k), [selected]);

  const toggleAllVisible = (checked: boolean) => {
    const next: Record<string, boolean> = { ...selected };
    for (const it of invoices) next[String(it.id)] = checked;
    setSelected(next);
  };
  const bulkSend = async () => {
    if (selectedIds.length === 0) return;
    try {
      for (const id of selectedIds) {
        // eslint-disable-next-line no-await-in-loop
        await sendInvoice(id);
      }
      showToast({ variant: 'success', title: t('actions.queued', { default: 'Queued' }), description: `${selectedIds.length} ${t('nav.invoices', { default: 'invoices' }).toLowerCase()} ${t('actions.send', { default: 'send' })}` });
      setSelected({});
    } catch (e) {
      showToast({ variant: 'error', title: t('errors.generic'), description: e instanceof Error ? e.message : undefined });
    }
  };

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  const onPreviewPdf = async (id: string) => {
    const base = (typeof window !== 'undefined' ? window.location.origin : '').replace(/\/$/, '');
    const url = `${base}/api/v1/invoices/${id}/pdf`;
    try {
      const token = (typeof window !== 'undefined') ? window.localStorage.getItem('auth_token') : null;
      const headers: HeadersInit = { Accept: 'application/pdf', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(url, { method: 'GET', credentials: 'include', headers });
      if (resp.ok && (resp.headers.get('content-type') || '').includes('application/pdf')) {
        const blob = await resp.blob();
        const blobUrl = URL.createObjectURL(blob);
        window.open(blobUrl, '_blank', 'noopener,noreferrer');
        return;
      }
    } catch {}
    try {
      await generateInvoicePdf(id);
      showToast({ variant: 'success', title: t('actions.queued', { default: 'PDF generation queued' }) });
    } catch (e) {
      const err = e as Error;
      showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
    }
  };

  const onSendConfirmed = async () => {
    if (!confirm?.id) return;
    try {
      await sendInvoice(confirm.id);
      showToast({ variant: 'success', title: t('actions.sent', { default: 'Sent' }) });
    } catch (e) {
      const err = e as Error;
      showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
    } finally {
      setConfirm(null);
    }
  };

  const onRetrySdi = async (id: string) => {
    try {
      const resp = await apiFetch<ApiResponse<{ status: string }>>(`/api/v1/it/fpa/invoices/${id}/send?retry=1`, { method: 'POST' });
      showToast({ variant: 'success', title: t('invoices.sdiRetryQueued', { default: 'SDI retry queued' }), description: `${t('forms.status')}: ${resp.data?.status ?? 'sent'}` });
    } catch (e) {
      const err = e as Error;
      showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
    }
  };

  const RowCells = (index: number, item: InvoiceSummary) => (
    <>
      <td className="sticky left-0 z-10 bg-slate-900/70 px-3 py-2">
        <input type="checkbox" checked={!!selected[String(item.id)]} onChange={(e) => setSelected((prev) => ({ ...prev, [String(item.id)]: e.currentTarget.checked }))} />
      </td>
      <td className="px-3 py-2 text-slate-300">{item.number ?? (item as any).sequence_number ?? '-'}</td>
      <td className="px-3 py-2"><span className={`rounded px-2 py-0.5 text-xs ${badge(item.status)}`}>{item.status}</span></td>
      <td className="px-3 py-2 text-slate-100">
        <div className="leading-tight">{item.company?.name ?? item.contact?.name ?? '-'}</div>
        {item.contact?.email ? (
          <div className="text-xs text-slate-400 sm:hidden">{item.contact.email}</div>
        ) : null}
      </td>
      <td className="px-3 py-2 text-slate-300">{item.issue_date ? formatDate(item.issue_date) : '-'}</td>
      <td className="px-3 py-2 text-slate-300">{item.due_date ? formatDate(item.due_date) : '-'}</td>
      <td className="px-3 py-2 text-slate-100">{formatCurrency(Number(((item as any).total ?? item.total ?? (item as any).total_ttc ?? 0)), item.currency)}</td>
      <td className="px-3 py-2 flex items-center gap-1"><FpaCell id={String(item.id)} /> <SdiCell id={String(item.id)} /></td>
      <td className="px-3 py-2 text-right">
        <div className="flex items-center justify-end gap-2">
          {((user?.permissions ?? []).includes('invoices.export')) ? (
            <button type="button" onClick={() => void onPreviewPdf(String(item.id))} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">PDF</button>
          ) : null}
          {((user?.permissions ?? []).includes('invoices.send')) ? (
            <button type="button" onClick={() => setConfirm({ id: String(item.id) })} disabled={sending} className="btn-brand px-2 py-1 text-xs font-semibold disabled:opacity-60">{t('actions.send')}</button>
          ) : null}
          {((user?.permissions ?? []).includes('invoices.update')) ? (
            <button type="button" onClick={() => void onRetrySdi(String(item.id))} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('invoices.sdiRetry', { default: 'Retry' })}</button>
          ) : null}
          <button type="button" onClick={() => { setEditId(String(item.id)); setOpenForm(true); }} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.edit')}</button>
          <Link href={`/invoices/${item.id}`} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.view')}</Link>
        </div>
      </td>
    </>
  );

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.billing', { default: 'Billing' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.invoices', { default: 'Invoices' })}</h1>
          <p className="text-sm text-slate-400">{total} {t('nav.invoices', { default: 'invoices' }).toLowerCase()}</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <input value={q} onChange={(e) => { setQ(e.target.value); setPage(1); }} placeholder={t('search.placeholder')} className="min-w-0 w-full rounded-md border border-slate-700 bg-slate-950/70 px-3 py-2 text-sm md:w-64" />
          <select value={statusFilter} onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm">
            <option value="">{t('filters.all')}</option>
            <option value="draft">{t('invoices.status.draft', { default: 'Draft' })}</option>
            <option value="sent">{t('invoices.status.sent', { default: 'Sent' })}</option>
            <option value="paid">{t('invoices.status.paid', { default: 'Paid' })}</option>
            <option value="overdue">{t('invoices.status.overdue', { default: 'Overdue' })}</option>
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
          <SortControls sort={sort} setSort={setSort} t={t} />
          {((user?.permissions ?? []).includes('invoices.create')) ? (
            <button onClick={() => { setEditId(null); setOpenForm(true); }} className="ml-2 inline-flex items-center rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-400">{t('actions.new', { default: 'New' })}</button>
          ) : null}
        </div>
      </header>

      {selectedIds.length > 0 ? (
        <div className="mb-2 flex items-center justify-between rounded-xl border border-slate-800 bg-slate-900/60 px-4 py-2 text-xs text-slate-300">
          <span>{selectedIds.length} {t('common.selected', { default: 'selected' })}</span>
          <div className="flex items-center gap-2">
            {((user?.permissions ?? []).includes('invoices.send')) ? (
              <button onClick={() => void bulkSend()} className="rounded-md bg-indigo-500 px-3 py-1 font-semibold text-white">{t('actions.send', { default: 'Send' })}</button>
            ) : null}
            <button onClick={() => setSelected({})} className="rounded-md border border-slate-700 px-3 py-1">{t('actions.clear', { default: 'Clear' })}</button>
          </div>
        </div>
      ) : null}
      <section className="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/40 shadow-lg shadow-slate-950/10">
        <TableVirtuoso
          data={invoices}
          style={{ height: '60vh' }}
          fixedHeaderContent={() => (
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="sticky left-0 z-10 bg-slate-900/80 backdrop-blur px-3 py-2">
                  <input type="checkbox" aria-label="Select all"
                    onChange={(e) => toggleAllVisible(e.currentTarget.checked)}
                    checked={invoices.length > 0 && invoices.every((it) => selected[String(it.id)])} />
                </th>
                <th className="px-3 py-2">#</th>
                <th className="px-3 py-2">{t('forms.status')}</th>
                <th className="px-3 py-2">{t('forms.name', { default: 'Customer' })}</th>
                <th className="px-3 py-2">{t('forms.date', { default: 'Issue' })}</th>
                <th className="px-3 py-2">{t('forms.dueDate', { default: 'Due' })}</th>
                <th className="px-3 py-2">{t('forms.total', { default: 'Total' })}</th>
                <th className="px-3 py-2">{t('invoices.fpaSdi', { default: 'FPA / SDI' })}</th>
                <th className="px-3 py-2"></th>
              </tr>
            )}
          itemContent={(index) => RowCells(index, invoices[index])}
          components={{
            Table: (props: any) => <table {...props} className="min-w-full text-sm" />,
            TableRow: (props: any) => <tr {...props} className={`border-b border-slate-900/60 ${props.className ?? ''}`} />,
          }}
        />
        {(!isLoading && invoices.length === 0) ? (
          <div className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</div>
        ) : null}
      </section>

      <div className="mt-3 flex items-center justify-between px-4 pb-3 text-xs text-slate-400">
        <span>{t('common.total',{ default:'Total' })}: {total}</span>
        <div className="flex items-center gap-2">
          <button type="button" disabled={(meta?.current_page ?? 1) <= 1} onClick={() => setPage((p) => Math.max(1, p - 1))} className="rounded-md border border-slate-700 px-2 py-1 disabled:opacity-50">{t('actions.prev',{ default:'Prev' })}</button>
          <span>{meta?.current_page ?? page} / {meta?.last_page ?? '?'}</span>
          <button type="button" disabled={(meta?.current_page ?? 1) >= (meta?.last_page ?? 1)} onClick={() => setPage((p) => (p + 1))} className="rounded-md border border-slate-700 px-2 py-1 disabled:opacity-50">{t('actions.next',{ default:'Next' })}</button>
        </div>
      </div>

      <InvoiceForm open={openForm} invoiceId={editId} onClose={() => setOpenForm(false)} />
      <ConfirmDialog open={!!confirm} onClose={() => setConfirm(null)} onConfirm={() => void onSendConfirmed()} confirming={sending} title={t('actions.send', { default: 'Send invoice' })} description={t('actions.sendConfirm', { default: 'Send this invoice to the customer?' })} />
    </div>
  );
}

function toggleSortToken(current: string, field: string): string {
  const token = current.trim();
  if (!token) return field; // set asc
  const name = token.replace(/^-/,'');
  if (name !== field) return field; // switch field asc
  return token.startsWith('-') ? '' : '-' + field; // toggle desc → none, asc → desc
}

function sortDir(current: string, field: string): 'asc' | 'desc' | undefined {
  const name = current.replace(/^-/,'');
  if (!name || name !== field) return undefined;
  return current.startsWith('-') ? 'desc' : 'asc';
}

function SortControls({ sort, setSort, t }: { sort: string; setSort: (s: string) => void; t: ReturnType<typeof useTranslations> }) {
  const Btn = ({ field, label }: { field: 'created_at'|'sequence_number'|'total_ttc'; label: string }) => (
    <button
      type="button"
      onClick={() => setSort(toggleSortToken(sort, field))}
      className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500"
    >
      {label} {sortDir(sort, field) === 'asc' ? '↑' : sortDir(sort, field) === 'desc' ? '↓' : ''}
    </button>
  );
  return (
    <div className="flex items-center gap-1">
      <Btn field="created_at" label={t('forms.date', { default: 'Created' })} />
      <Btn field="sequence_number" label="#" />
      <Btn field="total_ttc" label={t('forms.total', { default: 'Total' })} />
    </div>
  );
}
function FpaCell({ id }: { id: string }) {
  const [state, setState] = useState<{ status?: string; ok?: boolean; loading?: boolean }>({ loading: true });
  useEffect(() => {
    let cancelled = false;
    const run = async () => {
      try {
        const resp = await apiFetch<ApiResponse<{ status: string; validation?: { ok?: boolean } }>>(`/api/v1/it/fpa/invoices/${id}/xml/status`);
        if (!cancelled) setState({ status: resp.data.status, ok: !!resp.data.validation?.ok, loading: false });
      } catch {
        if (!cancelled) setState({ status: 'missing', ok: false, loading: false });
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [id]);
  if (state.loading) return (<span className="text-xs text-slate-500">…</span>);
  const badge = state.ok ? 'bg-green-600/20 text-green-300' : 'bg-amber-600/20 text-amber-300';
  return (
    <span className={`rounded px-2 py-0.5 text-xs ${badge}`} title={`FPA: ${state.status ?? '—'}`}>{state.ok ? 'OK' : (state.status ?? '—')}</span>
  );
}

function SdiCell({ id }: { id: string }) {
  const [state, setState] = useState<{ status?: string; loading?: boolean; tip?: string }>({ loading: true });
  useEffect(() => {
    let cancelled = false;
    const run = async () => {
      try {
        const resp = await apiFetch<ApiResponse<{ status: string; messages?: Array<{ status: string; description?: string }> }>>(`/api/v1/it/fpa/invoices/${id}/status`);
        const st = String(resp.data?.status ?? 'none');
        const tip = String(resp.data?.messages?.[0]?.description ?? '');
        if (!cancelled) setState({ status: st, tip, loading: false });
      } catch {
        if (!cancelled) setState({ status: 'none', tip: '', loading: false });
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [id]);
  if (state.loading) return (<span className="text-xs text-slate-500">…</span>);
  const st = state.status ?? 'none';
  const badge = st === 'ack' || st === 'sent' ? 'bg-green-600/20 text-green-300' : (st === 'nack' || st === 'rejected') ? 'bg-red-600/20 text-red-300' : 'bg-amber-600/20 text-amber-300';
  const label = st;
  return (
    <span className={`rounded px-2 py-0.5 text-xs ${badge}`} title={state.tip || `SDI: ${label}`}>{label}</span>
  );
}
