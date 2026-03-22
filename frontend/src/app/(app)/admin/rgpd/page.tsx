'use client';

import { useEffect, useMemo, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { apiFetch, type ApiResponse } from '@/lib/api';

type GdprItem = { id: string; contact_id: string; contact_name?: string | null; contact_email?: string | null; type: string; status: string; created_at: string };

export default function AdminRgpdPage(): JSX.Element | null {
  const { user, status, initialised } = useAuth();
  const router = useRouter();
  const t = useTranslations();
  const { showToast } = useToast();
  const [items, setItems] = useState<GdprItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [statusFilter, setStatusFilter] = useState<string>('');

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);
  useEffect(() => {
    if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return;
    (async () => {
      try {
        setLoading(true);
        const qs = new URLSearchParams();
        if (statusFilter) qs.set('status', statusFilter);
        const path = `/api/v1/admin/rgpd/requests${qs.toString() ? `?${qs.toString()}` : ''}`;
        const resp = await apiFetch<ApiResponse<GdprItem[]>>(path, { method: 'GET' });
        setItems(resp.data);
      }
      catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title') }); }
      finally { setLoading(false); }
    })();
  }, [showToast, status, t, user?.permissions, statusFilter]);

  const filtered = useMemo(() => items, [items]);

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('admin.rgpd.title', { default: 'RGPD Requests' })}</h1>
        <p className="text-sm text-slate-400">{t('admin.rgpd.subtitle', { default: 'Export, rectification, deletion requests.' })}</p>
      </header>
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="mb-4 flex items-end gap-3">
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.status', { default: 'Status' })}</label>
            <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
              <option value="">{t('common.all', { default: 'All' })}</option>
              <option value="pending">{t('admin.rgpd.status.pending', { default: 'Pending' })}</option>
              <option value="completed">{t('admin.rgpd.status.completed', { default: 'Completed' })}</option>
              <option value="rejected">{t('admin.rgpd.status.rejected', { default: 'Rejected' })}</option>
            </select>
          </div>
        </div>
        {loading ? <div className="text-sm text-slate-400">{t('loading.default')}</div> : (
          <table className="min-w-full divide-y divide-slate-800 text-left text-sm text-slate-200">
            <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
              <tr>
                <th className="px-4 py-2">ID</th>
                <th className="px-4 py-2">{t('contacts.singular', { default: 'Contact' })}</th>
                <th className="px-4 py-2">Email</th>
                <th className="px-4 py-2">{t('tables.type', { default: 'Type' })}</th>
                <th className="px-4 py-2">{t('forms.status', { default: 'Status' })}</th>
                <th className="px-4 py-2 text-right">{t('tables.actions', { default: 'Actions' })}</th>
              </tr>
            </thead>
            <tbody>
              {filtered.map((r) => (
                <tr key={r.id} className="border-b border-slate-800/60">
                  <td className="px-4 py-2">{r.id}</td>
                  <td className="px-4 py-2">{r.contact_name || r.contact_id}</td>
                  <td className="px-4 py-2">{r.contact_email || ''}</td>
                  <td className="px-4 py-2">{r.type}</td>
                  <td className="px-4 py-2">{r.status}</td>
                  <td className="px-4 py-2 text-right space-x-2">
                    <button disabled={r.status !== 'pending'} className="btn-brand px-2 py-1 text-xs font-semibold" onClick={async () => { try { await apiFetch(`/api/v1/admin/rgpd/requests/${r.id}/accept`, { method: 'POST' }); setItems((prev) => prev.map((x) => x.id === r.id ? { ...x, status: 'completed' } : x)); } catch {} }}>{t('actions.accept', { default: 'Accept' })}</button>
                    <button disabled={r.status !== 'pending'} className="btn-brand px-2 py-1 text-xs font-semibold" onClick={async () => { try { await apiFetch(`/api/v1/admin/rgpd/requests/${r.id}/reject`, { method: 'POST' }); setItems((prev) => prev.map((x) => x.id === r.id ? { ...x, status: 'rejected' } : x)); } catch {} }}>{t('actions.reject', { default: 'Reject' })}</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </section>
    </div>
  );
}
