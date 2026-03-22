'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { apiFetch } from '@/lib/api';

type AccountSettings = {
  name: string;
  locale: string;
  currency: string;
  timezone: string;
  country_code: string;
};

export default function AdminAccount(): JSX.Element {
  const t = useTranslations();
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);
  const [form, setForm] = useState<AccountSettings>({ name: '', locale: 'en', currency: 'EUR', timezone: 'Europe/Paris', country_code: 'FR' });

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const resp = await apiFetch<{ data: AccountSettings }>(`/api/v1/settings/account`, { method: 'GET' });
        if (!cancelled) setForm(resp.data);
      } catch (e) {
        if (!cancelled) setError(e instanceof Error ? e.message : String(e));
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => { cancelled = true; };
  }, []);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target;
    setForm((p) => ({ ...p, [name]: value }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (saving) return;
    setError(null);
    setMsg(null);
    try {
      setSaving(true);
      await apiFetch(`/api/v1/settings/account`, { method: 'PATCH', body: JSON.stringify(form) });
      setMsg(t('toast.saved', { default: 'Saved' }));
    } catch (e) {
      setError(e instanceof Error ? e.message : String(e));
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.account.title', { default: 'Account' })}</h1>
      {loading ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
      ) : (
        <form onSubmit={handleSubmit} className="grid max-w-2xl gap-4">
          {error ? <div className="rounded-md border border-red-800/60 bg-red-900/20 p-3 text-sm text-red-100">{error}</div> : null}
          {msg ? <div className="rounded-md border border-emerald-800/60 bg-emerald-900/20 p-3 text-sm text-emerald-100">{msg}</div> : null}

          <div>
            <label className="text-sm text-slate-300" htmlFor="name">{t('admin.account.company', { default: 'Company name' })}</label>
            <input id="name" name="name" value={form.name} onChange={handleChange} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="text-sm text-slate-300" htmlFor="locale">{t('admin.account.locale', { default: 'Locale' })}</label>
              <select id="locale" name="locale" value={form.locale} onChange={handleChange} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100">
                <option value="en">English</option>
                <option value="fr">Français</option>
                <option value="it">Italiano</option>
              </select>
            </div>
            <div>
              <label className="text-sm text-slate-300" htmlFor="currency">{t('admin.account.currency', { default: 'Currency' })}</label>
              <select id="currency" name="currency" value={form.currency} onChange={handleChange} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100">
                <option value="EUR">EUR</option>
                <option value="USD">USD</option>
                <option value="GBP">GBP</option>
              </select>
            </div>
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="text-sm text-slate-300" htmlFor="timezone">{t('admin.account.timezone', { default: 'Timezone' })}</label>
              <input id="timezone" name="timezone" value={form.timezone} onChange={handleChange} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="text-sm text-slate-300" htmlFor="country_code">{t('admin.account.country', { default: 'Country' })}</label>
              <select id="country_code" name="country_code" value={form.country_code} onChange={handleChange} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100">
                <option value="FR">France</option>
                <option value="IT">Italy</option>
              </select>
            </div>
          </div>
          <div>
            <button type="submit" disabled={saving} className="btn-brand rounded-md px-4 py-2 text-sm font-semibold">
              {saving ? t('loading.saving', { default: 'Saving…' }) : t('actions.save', { default: 'Save' })}
            </button>
          </div>
        </form>
      )}
    </div>
  );
}
