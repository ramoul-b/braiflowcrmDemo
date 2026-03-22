'use client';

import { useEffect, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useRouter, useSearchParams } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { apiFetch, type ApiResponse } from '@/lib/api';

type VatItem = { rate: number; base: number; tax: number; count: number };
type VatReport = { period: string; currency: string; items: VatItem[]; totals: { base: number; tax: number; ttc: number } };

export default function FranceVatPage(): JSX.Element | null {
  const { user, status, initialised } = useAuth();
  const router = useRouter();
  const params = useSearchParams();
  const t = useTranslations();
  const { showToast } = useToast();
  const [loading, setLoading] = useState(false);
  const [report, setReport] = useState<VatReport | null>(null);
  const canAccess = status === 'authenticated' && (user?.permissions ?? []).includes('reports.view') && (user?.account?.tax_pack ?? '') === 'france';
  const [period, setPeriod] = useState<string>(params.get('period') ?? new Date().toISOString().slice(0,7));

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);

  useEffect(() => {
    if (!canAccess) return;
    const sp = new URLSearchParams(); if (period) sp.set('period', period);
    const url = `/api/v1/fr/reports/tva?${sp.toString()}`;
    (async () => {
      try { setLoading(true); const resp = await apiFetch<ApiResponse<VatReport>>(url, { method: 'GET' }); setReport(resp.data); }
      catch (e) { showToast({ variant: 'error', title: t('errors.generic'), description: e instanceof Error ? e.message : undefined }); }
      finally { setLoading(false); }
    })();
  }, [canAccess, period, showToast, t]);

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span></div>);
  if (!canAccess) return null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('france.tva.title', { default: 'France VAT' })}</h1>
        <p className="text-sm text-slate-400">{t('france.tva.subtitle', { default: 'Summary by VAT rate for the period.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="mb-4 flex items-end gap-3">
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('france.tva.period_label', { default: 'Period (YYYY-MM)' })}</label>
            <input value={period} onChange={(e) => setPeriod(e.target.value)} className="w-40 rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
          </div>
          <div className="flex-1" />
          <div>
            <button
              type="button"
              onClick={async () => {
                try {
                  const sp = new URLSearchParams(); if (period) sp.set('period', period);
                  const res = await apiFetch<string>(`/api/v1/fr/reports/tva/export?${sp.toString()}`, { method: 'GET', headers: { Accept: 'text/csv' } });
                  const blob = new Blob([res], { type: 'text/csv;charset=utf-8;' });
                  const link = document.createElement('a');
                  link.href = URL.createObjectURL(blob);
                  link.download = `tva_fr_${period}.csv`;
                  document.body.appendChild(link);
                  link.click();
                  document.body.removeChild(link);
                  URL.revokeObjectURL(link.href);
                } catch (e) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: e instanceof Error ? e.message : undefined });
                }
              }}
              className="btn-brand px-4 py-2 text-xs font-semibold"
            >
              {t('france.tva.export', { default: 'Export CSV' })}
            </button>
          </div>
        </div>
        {loading ? (
          <div className="text-sm text-slate-400">{t('loading.default', { default: 'Loading…' })}</div>
        ) : report ? (
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-slate-800 text-left text-sm text-slate-200">
              <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
                <tr>
                  <th className="px-6 py-3">{t('france.tva.rate', { default: 'Rate' })}</th>
                  <th className="px-6 py-3">{t('france.tva.base', { default: 'Base' })}</th>
                  <th className="px-6 py-3">{t('france.tva.tax', { default: 'Tax' })}</th>
                  <th className="px-6 py-3">{t('france.tva.lines', { default: 'Lines' })}</th>
                </tr>
              </thead>
              <tbody>
                {report.items.map((it) => (
                  <tr key={`rate-${it.rate}`} className="border-b border-slate-800/60 last:border-b-0">
                    <td className="px-6 py-4">{it.rate.toFixed(2)}%</td>
                    <td className="px-6 py-4">{it.base.toFixed(2)} {report.currency}</td>
                    <td className="px-6 py-4">{it.tax.toFixed(2)} {report.currency}</td>
                    <td className="px-6 py-4">{it.count}</td>
                  </tr>
                ))}
                <tr className="bg-slate-900/40 font-semibold">
                  <td className="px-6 py-3">{t('common.total', { default: 'Total' })}</td>
                  <td className="px-6 py-3">{report.totals.base.toFixed(2)} {report.currency}</td>
                  <td className="px-6 py-3">{report.totals.tax.toFixed(2)} {report.currency}</td>
                  <td className="px-6 py-3" />
                </tr>
              </tbody>
            </table>
            <div className="mt-3 text-xs text-slate-400">{t('france.tva.period', { default: 'Period' })}: {report.period}</div>
          </div>
        ) : (
          <div className="text-sm text-slate-400">{t('empty.default', { default: 'Nothing here yet.' })}</div>
        )}
      </section>
    </div>
  );
}
