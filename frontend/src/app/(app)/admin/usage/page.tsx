'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { ApiError, apiFetch } from '@/lib/api';

type Usage = { counts: Record<string, number>; storage: { pdf_bytes: number } };

export default function AdminUsage(): JSX.Element {
  const t = useTranslations();
  const [data, setData] = useState<Usage | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    (async () => {
      try {
        const resp = await apiFetch<{ data: Usage }>(`/api/v1/admin/usage`, { method: 'GET' });
        setData(resp.data);
      } catch (e) {
        setError(e as ApiError);
        setData(null);
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const fmt = (n: number) => new Intl.NumberFormat().format(n);
  const fmtBytes = (n: number) => {
    if (n >= 1024*1024*1024) return (n/(1024*1024*1024)).toFixed(2)+' GB';
    if (n >= 1024*1024) return (n/(1024*1024)).toFixed(2)+' MB';
    if (n >= 1024) return (n/1024).toFixed(2)+' KB';
    return n+' B';
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.usage.title', { default: 'Usage' })}</h1>
      {loading ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
      ) : error ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('admin.usage.unavailable', { default: 'Usage metrics are not available.' })}</div>
      ) : data ? (
        <div className="space-y-6">
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card label={t('admin.usage.contacts30', { default: 'Contacts (30d)' })} value={fmt(data.counts.contacts_30d)} />
            <Card label={t('admin.usage.contacts90', { default: 'Contacts (90d)' })} value={fmt(data.counts.contacts_90d)} />
            <Card label={t('admin.usage.companies30', { default: 'Companies (30d)' })} value={fmt(data.counts.companies_30d)} />
            <Card label={t('admin.usage.companies90', { default: 'Companies (90d)' })} value={fmt(data.counts.companies_90d)} />
            <Card label={t('admin.usage.quotes30', { default: 'Quotes (30d)' })} value={fmt(data.counts.quotes_30d)} />
            <Card label={t('admin.usage.quotes90', { default: 'Quotes (90d)' })} value={fmt(data.counts.quotes_90d)} />
            <Card label={t('admin.usage.invoices30', { default: 'Invoices (30d)' })} value={fmt(data.counts.invoices_30d)} />
            <Card label={t('admin.usage.invoices90', { default: 'Invoices (90d)' })} value={fmt(data.counts.invoices_90d)} />
            <Card label={t('admin.usage.payments30', { default: 'Payments (30d)' })} value={fmt(data.counts.payments_30d)} />
            <Card label={t('admin.usage.payments90', { default: 'Payments (90d)' })} value={fmt(data.counts.payments_90d)} />
          </div>
          <div className="rounded-2xl border border-slate-800 bg-slate-950/60 p-4">
            <div className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('admin.usage.storage', { default: 'Storage' })}</div>
            <div className="mt-2 text-2xl font-semibold text-slate-100">{t('admin.usage.pdf', { default: 'PDF' })}: {fmtBytes(data.storage.pdf_bytes)}</div>
          </div>
        </div>
      ) : null}
    </div>
  );
}

function Card({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-2xl border border-slate-800 bg-slate-950/60 p-4">
      <div className="text-xs font-semibold uppercase tracking-widest text-slate-500">{label}</div>
      <div className="mt-2 text-2xl font-semibold text-slate-100">{value}</div>
    </div>
  );
}
