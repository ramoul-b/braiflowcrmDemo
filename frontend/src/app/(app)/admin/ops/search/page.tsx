'use client';

import { useState } from 'react';
import { useTranslations } from 'next-intl';
import { ApiError, apiFetch } from '@/lib/api';

const TYPES = ['contacts','leads','companies','deals'] as const;

export default function OpsSearch(): JSX.Element {
  const t = useTranslations();
  const [types, setTypes] = useState<string[]>([]);
  const [host, setHost] = useState('');
  const [msg, setMsg] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const toggle = (name: string) => setTypes((arr) => arr.includes(name) ? arr.filter((x) => x !== name) : [...arr, name]);

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setMsg(null);
    setError(null);
    try {
      await apiFetch('/api/v1/admin/search/reindex', { method: 'POST', body: JSON.stringify({ types, host: host || undefined }) });
      setMsg(t('admin.ops.search.reindex_ok', { default: 'Reindex started' }));
    } catch (e) {
      setError(t('admin.ops.search.failed', { default: 'Reindex failed' }));
    }
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.ops.search.title', { default: 'Search' })}</h1>
      {msg ? <div className="mb-4 rounded-md border border-emerald-800/60 bg-emerald-900/20 p-3 text-sm text-emerald-100">{msg}</div> : null}
      {error ? <div className="mb-4 rounded-md border border-rose-800/60 bg-rose-900/20 p-3 text-sm text-rose-100">{error}</div> : null}
      <form onSubmit={submit} className="max-w-xl space-y-4">
        <div>
          <div className="text-sm text-slate-300">{t('admin.ops.search.types', { default: 'Types' })}</div>
          <div className="mt-2 flex flex-wrap gap-2">
            {TYPES.map((name) => (
              <label key={name} className="inline-flex items-center gap-2 text-sm text-slate-300">
                <input type="checkbox" checked={types.includes(name)} onChange={() => toggle(name)} /> {t(`search.sections.${name}`, { default: name })}
              </label>
            ))}
          </div>
        </div>
        <div>
          <label className="text-sm text-slate-300">{t('admin.ops.search.hostOptional', { default: 'Host (optional)' })}</label>
          <input value={host} onChange={(e) => setHost(e.target.value)} placeholder="http://localhost:7700" className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div>
          <button type="submit" className="btn-brand rounded-md px-4 py-2 text-sm font-semibold">{t('admin.ops.search.reindex', { default: 'Reindex' })}</button>
        </div>
      </form>
    </div>
  );
}
