'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { apiFetch } from '@/lib/api';

type AuditLog = {
  id: string;
  created_at: string;
  module: string;
  action: string;
  actor_id: string;
  team_id?: string | null;
  target_id?: string | null;
  ip?: string | null;
  ua?: string | null;
};

type AuditResponse = { data: { data: AuditLog[]; meta: { current_page: number; per_page: number; total: number } } };

export default function AdminAudit(): JSX.Element {
  const t = useTranslations();
  const [q, setQ] = useState('');
  const [module, setModule] = useState('');
  const [userId, setUserId] = useState('');
  const [from, setFrom] = useState('');
  const [to, setTo] = useState('');
  const [loading, setLoading] = useState(true);
  const [rows, setRows] = useState<AuditLog[]>([]);
  const [error, setError] = useState<string | null>(null);

  const load = async () => {
    setLoading(true);
    setError(null);
    try {
      const params = new URLSearchParams();
      if (q) params.set('q', q);
      if (module) params.set('module', module);
      if (userId) params.set('user_id', userId);
      if (from) params.set('from', from);
      if (to) params.set('to', to);
      const resp = await apiFetch<AuditResponse>(`/api/v1/admin/audit${params.toString() ? `?${params.toString()}` : ''}`, { method: 'GET' });
      setRows(resp.data.data);
    } catch (e) {
      setError(e instanceof Error ? e.message : String(e));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); /* eslint-disable-next-line react-hooks/exhaustive-deps */ }, []);

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.audit.title', { default: 'Audit logs' })}</h1>

      <div className="mb-4 flex flex-wrap items-center gap-2">
        <input value={q} onChange={(e) => setQ(e.target.value)} placeholder={t('search.placeholder', { default: 'Search…' })} className="w-64 rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        <input value={module} onChange={(e) => setModule(e.target.value)} placeholder={t('admin.audit.module', { default: 'Module (rbac/account/...)' }) as string} className="w-48 rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        <input value={userId} onChange={(e) => setUserId(e.target.value)} placeholder={t('admin.audit.actor_id', { default: 'Actor user_id' }) as string} className="w-48 rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        <input type="date" value={from} onChange={(e) => setFrom(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        <input type="date" value={to} onChange={(e) => setTo(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        <button onClick={load} className="rounded-md border border-slate-700 px-3 py-2 text-sm text-slate-200 hover:border-slate-500">{t('actions.refresh', { default: 'Refresh' })}</button>
        <a href={`/api/v1/admin/audit/export?${new URLSearchParams(Object.fromEntries(Object.entries({ q, module, user_id: userId, from, to }).filter(([,v]) => v))).toString()}`} className="rounded-md border border-slate-700 px-3 py-2 text-sm text-slate-200 hover:border-slate-500">{t('actions.export', { default: 'Export' })}</a>
      </div>

      {loading ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
      ) : error ? (
        <div className="rounded-xl border border-red-800/60 bg-red-900/20 p-4 text-sm text-red-100">{error}</div>
      ) : (
        <div className="overflow-hidden rounded-2xl border border-slate-800">
          <table className="w-full table-auto text-left text-sm">
            <thead className="bg-slate-900/60 text-slate-400">
              <tr>
                <th className="px-3 py-2">{t('common.date', { default: 'Date' })}</th>
                <th className="px-3 py-2">{t('tables.module', { default: 'Module' })}</th>
                <th className="px-3 py-2">{t('tables.action', { default: 'Action' })}</th>
                <th className="px-3 py-2">{t('tables.actor', { default: 'Actor' })}</th>
                <th className="px-3 py-2">{t('tables.team', { default: 'Team' })}</th>
                <th className="px-3 py-2">{t('tables.target', { default: 'Target' })}</th>
                <th className="px-3 py-2">{t('tables.ip', { default: 'IP' })}</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800">
              {rows.map((r) => (
                <tr key={r.id} className="hover:bg-slate-900/40">
                  <td className="px-3 py-2 text-slate-300">{new Date(r.created_at).toLocaleString()}</td>
                  <td className="px-3 py-2 text-slate-200">{r.module}</td>
                  <td className="px-3 py-2 text-slate-200">{r.action}</td>
                  <td className="px-3 py-2 text-slate-400">{r.actor_id}</td>
                  <td className="px-3 py-2 text-slate-400">{r.team_id ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-400">{r.target_id ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-400">{r.ip ?? '-'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
