'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { apiFetch } from '@/lib/api';

type UserLite = { id: number | string; name: string; email: string; team_id?: string | null };
type ListResponse = { data: { data: UserLite[]; meta: { current_page: number; per_page: number; total: number } } };

export default function AdminUsers(): JSX.Element {
  const t = useTranslations();
  const [q, setQ] = useState('');
  const [loading, setLoading] = useState(true);
  const [users, setUsers] = useState<UserLite[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [inviting, setInviting] = useState(false);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');

  const load = async () => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ListResponse>(`/api/v1/users${q ? `?q=${encodeURIComponent(q)}` : ''}`, { method: 'GET' });
      setUsers(resp.data.data);
    } catch (e) {
      setError(e instanceof Error ? e.message : String(e));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const invite = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!name || !email) return;
    setInviting(true);
    setError(null);
    try {
      await apiFetch('/api/v1/users', { method: 'POST', body: JSON.stringify({ name, email }) });
      setName('');
      setEmail('');
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : String(e));
    } finally {
      setInviting(false);
    }
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.users.title', { default: 'Users' })}</h1>

      <form onSubmit={invite} className="mb-6 grid max-w-xl grid-cols-1 gap-3 sm:grid-cols-3">
        <input className="rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" placeholder={t('admin.users.name', { default: 'Name' })} value={name} onChange={(e) => setName(e.target.value)} />
        <input className="rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.emailExample', { default: 'email@example.com' }) as string} value={email} onChange={(e) => setEmail(e.target.value)} />
        <button type="submit" disabled={inviting} className="btn-brand rounded-md px-4 py-2 text-sm font-semibold">
          {inviting ? t('loading.saving', { default: 'Saving…' }) : t('actions.add', { default: 'Add' })}
        </button>
      </form>

      <div className="mb-4 flex items-center gap-2">
        <input value={q} onChange={(e) => setQ(e.target.value)} placeholder={t('search.placeholder', { default: 'Search…' })} className="w-64 rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        <button onClick={load} className="rounded-md border border-slate-700 px-3 py-2 text-sm text-slate-200 hover:border-slate-500">{t('actions.refresh', { default: 'Refresh' })}</button>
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
                <th className="px-3 py-2">{t('common.name', { default: 'Name' })}</th>
                <th className="px-3 py-2">{t('tables.email', { default: 'Email' })}</th>
                <th className="px-3 py-2">{t('tables.team', { default: 'Team' })}</th>
                <th className="px-3 py-2">{t('tables.actions', { default: 'Actions' })}</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800">
              {users.map((u) => (
                <tr key={u.id} className="hover:bg-slate-900/40">
                  <td className="px-3 py-2 text-slate-200">{u.name}</td>
                  <td className="px-3 py-2 text-slate-300">{u.email}</td>
                  <td className="px-3 py-2 text-slate-400">{u.team_id ?? '-'}</td>
                  <td className="px-3 py-2 text-slate-200"><a className="rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500" href={`/admin/users/${u.id}/sessions`}>{t('admin.users.sessions', { default: 'Sessions' })}</a></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
