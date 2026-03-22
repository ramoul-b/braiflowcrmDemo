'use client';

import { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { apiFetch } from '@/lib/api';

type Session = { id: string; ip?: string | null; ua?: string | null; last_activity?: number };

export default function UserSessions(): JSX.Element {
  const { id } = useParams<{ id: string }>();
  const t = useTranslations();
  const [rows, setRows] = useState<Session[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const load = async () => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<{ data: { data: Session[] } }>(`/api/v1/admin/users/${id}/sessions`, { method: 'GET' });
      setRows(resp.data.data);
    } catch (e) {
      setError(e instanceof Error ? e.message : String(e));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); /* eslint-disable-next-line react-hooks/exhaustive-deps */ }, [id]);

  const revoke = async (sid: string) => {
    try {
      await apiFetch(`/api/v1/admin/users/${id}/sessions/${encodeURIComponent(sid)}`, { method: 'DELETE' });
      await load();
    } catch (e) {
      // ignore
    }
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.users.sessions', { default: 'User sessions' })}</h1>
      {loading ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
      ) : error ? (
        <div className="rounded-xl border border-red-800/60 bg-red-900/20 p-4 text-sm text-red-100">{error}</div>
      ) : (
        <div className="overflow-hidden rounded-2xl border border-slate-800">
          <table className="w-full table-auto text-left text-sm">
            <thead className="bg-slate-900/60 text-slate-400">
              <tr>
                <th className="px-3 py-2">ID</th>
                <th className="px-3 py-2">IP</th>
                <th className="px-3 py-2">Agent</th>
                <th className="px-3 py-2">Last activity</th>
                <th className="px-3 py-2">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800">
              {rows.map((s) => (
                <tr key={s.id} className="hover:bg-slate-900/40">
                  <td className="px-3 py-2 text-slate-300">{s.id}</td>
                  <td className="px-3 py-2 text-slate-300">{s.ip ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-400">{s.ua?.slice(0, 60) ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-400">{s.last_activity ? new Date(s.last_activity * 1000).toLocaleString() : '-'}</td>
                  <td className="px-3 py-2 text-slate-200"><button onClick={() => revoke(s.id)} className="rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500">{t('actions.remove', { default: 'Remove' })}</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}

