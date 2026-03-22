'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { apiFetch } from '@/lib/api';

const KEYS = ['quotes.send','invoices.send','portal.magic_link'] as const;

type Template = { key: string; locale: string; subject: string; body: string };

export default function AdminTemplates(): JSX.Element {
  const t = useTranslations();
  const [selectedKey, setSelectedKey] = useState('quotes.send');
  const [locale, setLocale] = useState<'en'|'fr'|'it'>('en');
  const [form, setForm] = useState<Template>({ key: 'quotes.send', locale: 'en', subject: '', body: '' });
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [msg, setMsg] = useState<string | null>(null);

  const load = async () => {
    setLoading(true);
    const resp = await apiFetch<{ data: Template }>(`/api/v1/admin/templates/${encodeURIComponent(selectedKey)}?locale=${locale}`, { method: 'GET' });
    setForm(resp.data);
    setLoading(false);
  };

  useEffect(() => { load(); /* eslint-disable-next-line react-hooks/exhaustive-deps */ }, [selectedKey, locale]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target;
    setForm((p) => ({ ...p, [name]: value }));
  };

  const save = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    setMsg(null);
    await apiFetch(`/api/v1/admin/templates/${encodeURIComponent(selectedKey)}`, { method: 'PUT', body: JSON.stringify({ locale, subject: form.subject, body: form.body }) });
    setSaving(false);
    setMsg(t('toast.saved', { default: 'Saved' }));
  };

  const testSend = async () => {
    const to = window.prompt(t('admin.templates.sendTestPrompt', { default: 'Send test to (email)' }) as string);
    if (!to) return;
    await apiFetch(`/api/v1/admin/templates/${encodeURIComponent(selectedKey)}/test`, { method: 'POST', body: JSON.stringify({ to, locale }) });
    setMsg(t('admin.templates.testSent', { default: 'Test sent' }));
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.templates.title', { default: 'Email Templates' })}</h1>
      <form onSubmit={save} className="max-w-3xl space-y-4">
        {msg ? <div className="rounded-md border border-emerald-800/60 bg-emerald-900/20 p-3 text-sm text-emerald-100">{msg}</div> : null}
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <label className="text-sm text-slate-300">{t('admin.templates.template', { default: 'Template' })}</label>
            <select value={selectedKey} onChange={(e) => setSelectedKey(e.target.value)} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100">
              {KEYS.map((k) => <option key={k} value={k}>{t(`admin.templates.keys.${k.replace('.', '_')}`, { default: k })}</option>)}
            </select>
          </div>
          <div>
            <label className="text-sm text-slate-300">{t('admin.account.locale', { default: 'Locale' })}</label>
            <select value={locale} onChange={(e) => setLocale(e.target.value as any)} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100">
              <option value="en">English</option>
              <option value="fr">Français</option>
              <option value="it">Italiano</option>
            </select>
          </div>
        </div>
        {loading ? (
          <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
        ) : (
          <>
            <div>
              <label className="text-sm text-slate-300" htmlFor="subject">{t('admin.templates.subject', { default: 'Subject' })}</label>
              <input id="subject" name="subject" value={form.subject} onChange={handleChange} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="text-sm text-slate-300" htmlFor="body">{t('admin.templates.body', { default: 'Body' })}</label>
              <textarea id="body" name="body" value={form.body} onChange={handleChange} rows={10} className="mt-1 w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div className="flex gap-2">
              <button type="submit" disabled={saving} className="btn-brand rounded-md px-4 py-2 text-sm font-semibold">{saving ? t('loading.saving', { default: 'Saving…' }) : t('actions.save', { default: 'Save' })}</button>
              <button type="button" onClick={testSend} className="rounded-md border border-slate-700 px-3 py-2 text-sm text-slate-200 hover:border-slate-500">{t('admin.templates.test', { default: 'Send test' })}</button>
            </div>
          </>
        )}
      </form>
      <div className="mt-6 text-xs text-slate-400">
        <p>{t('admin.templates.vars', { default: 'Available variables: {{company.name}}, {{contact.name}}, {{quote.number}}, {{invoice.number}}, {{portal.link}}' })}</p>
      </div>
    </div>
  );
}
