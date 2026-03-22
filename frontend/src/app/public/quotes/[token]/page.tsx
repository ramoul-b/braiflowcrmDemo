'use client';

import { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { formatCurrency } from '@/lib/format';
import { ApiError, ApiResponse, getApiBaseUrl } from '@/lib/api';
import type { Quote } from '@/types/crm';

export default function PublicQuotePage(): JSX.Element | null {
  const { token } = useParams<{ token: string }>();
  const t = useTranslations();

  const [data, setData] = useState<Quote | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const base = getApiBaseUrl();
        const url = new URL(`/api/v1/public/quotes/${token}`, base).toString();
        const response = await fetch(url, {
          method: 'GET',
          headers: {
            Accept: 'application/json',
          },
          // Public endpoint: no cookies / no auth headers -> évite le preflight CORS
          credentials: 'omit',
        });
        if (!response.ok) {
          const payload = await response.json().catch(() => ({}));
          const message = (payload as any)?.message ?? response.statusText;
          throw new ApiError(message, response.status);
        }
        const json = await response.json() as ApiResponse<Quote>;
        if (!cancelled) setData(json.data);
      } catch (e) {
        if (!cancelled) setError((e as ApiError)?.message ?? 'Unable to load quote');
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    if (token) void run();
    return () => { cancelled = true; };
  }, [token]);

  if (loading) return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (error) return (<div className="mx-auto max-w-3xl rounded-xl border border-slate-800 bg-slate-900/40 p-6 text-center text-sm text-slate-300">{error}</div>);
  if (!data) return null;

  // Compute discount summary for totals (similar logic as backend)
  let discountTotal = 0;
  let baseSubtotal = 0;
  for (const l of data.lines as any[]) {
    const qty = Number((l.quantity ?? l.qty) || 0);
    const unit = Number(l.unit_price || 0);
    const base = qty * unit;
    let discount = 0;
    if (l.discount_type === 'amount') discount = Number(l.discount_value || 0);
    else if (l.discount_type === 'percent') discount = base * (Number(l.discount_value || 0) / 100);
    discount = Math.min(Math.max(discount, 0), base);
    baseSubtotal += base;
    discountTotal += discount;
  }
  const subtotalNet = Number((data as any).subtotal ?? data.totals?.subtotal ?? 0);
  const taxTotal = Number((data as any).tax_total ?? data.totals?.tax_total ?? 0);
  // If backend subtotal already net, ensure baseSubtotal is consistent
  if (!baseSubtotal) baseSubtotal = subtotalNet + discountTotal;

  return (
    <div className="mx-auto max-w-5xl space-y-6 p-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20">
        <div className="flex items-center justify-between">
          <div>
            <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('quotes.publicLink', { default: 'Public link' })}</p>
            <h1 className="mt-2 text-3xl font-semibold text-slate-100">{data.number}</h1>
            <p className="text-sm text-slate-400">{data.company?.name ?? data.contact?.name ?? ''}</p>
          </div>
          <div className="text-right">
            <div className="text-xs text-slate-400">{t('forms.total',{ default:'Total' })}</div>
            <div className="text-xl font-semibold text-slate-100">{formatCurrency(Number((data as any).total ?? data.totals?.grand_total ?? 0), data.currency)}</div>
          </div>
        </div>
      </header>

      <section className="space-y-4 rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('forms.name', { default: 'Item' })}</th>
                <th className="px-3 py-2">{t('forms.quantity', { default: 'Qty' })}</th>
                <th className="px-3 py-2">{t('forms.unit_price', { default: 'Unit price' })}</th>
                <th className="px-3 py-2">{t('forms.tax', { default: 'Tax' })}</th>
              </tr>
            </thead>
            <tbody>
              {data.lines.map((l: any, i: number) => (
                <tr key={i} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-100">
                    {l.name ? <div className="font-medium">{l.name}</div> : null}
                    {l.description ? (
                      <div className={`whitespace-pre-line text-xs text-slate-300${l.name ? ' mt-0.5' : ''}`}>
                        {l.description}
                      </div>
                    ) : null}
                  </td>
                  <td className="px-3 py-2 text-slate-100">{(l.quantity ?? l.qty) ?? ''}</td>
                  <td className="px-3 py-2 text-slate-100">{formatCurrency(Number(l.unit_price || 0), data.currency)}</td>
                  <td className="px-3 py-2 text-slate-300">{l.tax_id || '-'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div className="rounded-xl border border-slate-800 bg-slate-900/30 p-4">
          <div className="flex items-center justify-between text-sm">
            <span className="text-slate-400">{t('forms.subtotal', { default: 'Subtotal' })}</span>
            <span className="text-slate-100">{formatCurrency(baseSubtotal, data.currency)}</span>
          </div>
          {discountTotal > 0 ? (
            <div className="mt-1 flex items-center justify-between text-sm">
              <span className="text-slate-400">{t('forms.discount', { default: 'Discount' })}</span>
              <span className="text-slate-100">-{formatCurrency(discountTotal, data.currency)}</span>
            </div>
          ) : null}
          <div className="mt-1 flex items-center justify-between text-sm">
            <span className="text-slate-400">{t('forms.tax', { default: 'Tax' })}</span>
            <span className="text-slate-100">{formatCurrency(taxTotal, data.currency)}</span>
          </div>
          <div className="mt-2 border-t border-slate-800 pt-2 text-sm font-semibold text-slate-100">
            <div className="flex items-center justify-between">
              <span>{t('forms.total', { default: 'Total' })}</span>
              <span>{formatCurrency(Number((data as any).total ?? data.totals?.grand_total ?? 0), data.currency)}</span>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
