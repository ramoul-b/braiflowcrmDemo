'use client';

import { useEffect } from 'react';
import Link from 'next/link';
import { useParams, useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useCan } from '@/hooks/use-can';
import { useQuote, downloadQuotePdf, sendQuote, acceptQuote, declineQuote, submitQuoteForApproval, approveQuote, rejectQuote, getQuotePublicLink } from '@/hooks/use-quotes';
import { convertQuoteToInvoice } from '@/hooks/use-invoices';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { formatCurrency } from '@/lib/format';

export default function QuoteShowPage(): JSX.Element | null {
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const { status, initialised, user } = useAuth();
  const { data, loading, error } = useQuote(id, { enabled: status === 'authenticated' && !!id });
  const { showToast } = useToast();
  const t = useTranslations();
  const tSafe = (key: string, fallback: string) => {
    const value = t(key);
    return value === key ? fallback : value;
  };
  const router = useRouter();
  const { can } = useCan();

  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  if (!initialised || status === 'loading' || loading) return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;
  if (!data) return null;

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.sales', { default: 'Sales' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.quotes', { default: 'Quote' })} {data.number}</h1>
          <p className="text-sm text-slate-400">{data.company?.name ?? data.contact?.name ?? ''}</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          {data.status === 'accepted' && can('invoices.create') ? (
            <button
              type="button"
              onClick={async () => {
                try {
                  const inv = await convertQuoteToInvoice(id);
                  showToast({ variant: 'success', title: t('actions.created', { default: 'Created' }) });
                  router.replace(`/invoices/${inv.id}`);
                } catch (e: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: e?.message ?? String(e) });
                }
              }}
              className="rounded-md border border-indigo-700 px-3 py-2 text-xs text-indigo-200 hover:border-indigo-500"
            >
              {t('quotes.convertToInvoice', { default: 'Convert to invoice' })}
            </button>
          ) : null}
          <button type="button" onClick={async () => {
            try {
              await submitQuoteForApproval(id);
              showToast({ variant: 'success', title: t('actions.submitted',{ default:'Submitted' }) });
              router.refresh();
            } catch (e: any) {
              showToast({ variant: 'error', title: t('errors.generic'), description: e?.message ?? String(e) });
            }
          }} className="rounded-md border border-amber-700 px-3 py-2 text-xs text-amber-200 hover:border-amber-500">{t('quotes.submitForApproval',{ default:'Submit for approval' })}</button>
          {can('approve_discount') ? (
            <>
              <button type="button" onClick={async () => {
                try {
                  await approveQuote(id);
                  showToast({ variant: 'success', title: t('quotes.approved',{ default:'Approved' }) });
                  router.refresh();
                } catch (e: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: e?.message ?? String(e) });
                }
              }} className="rounded-md border border-emerald-700 px-3 py-2 text-xs text-emerald-200 hover:border-emerald-500">{t('quotes.approve',{ default:'Approve' })}</button>
              <button type="button" onClick={async () => {
                try {
                  await rejectQuote(id);
                  showToast({ variant: 'success', title: t('quotes.rejected',{ default:'Rejected' }) });
                  router.refresh();
                } catch (e: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: e?.message ?? String(e) });
                }
              }} className="rounded-md border border-orange-700 px-3 py-2 text-xs text-orange-200 hover:border-orange-500">{t('quotes.reject',{ default:'Reject' })}</button>
            </>
          ) : null}
          <button type="button" onClick={async () => {
            try {
              const link = await getQuotePublicLink(id);
              const origin = typeof window !== 'undefined' ? window.location.origin : '';
              const url = `${origin}/public/quotes/${link.token}`;
              window.open(url, '_blank', 'noopener,noreferrer');
            } catch (e: any) {
              showToast({ variant: 'error', title: t('errors.generic'), description: e?.message ?? String(e) });
            }
          }} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('quotes.preview', { default: 'Preview' })}</button>
          <button type="button" onClick={async () => {
            try {
              await downloadQuotePdf(id);
            } catch (e: any) {
              showToast({ variant: 'error', title: t('errors.generic'), description: e?.message ?? String(e) });
            }
          }} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('quotes.download', { default: 'Download PDF' })}</button>
          {can('quotes.send') && (
          <button type="button" disabled={!!(data.approval && data.approval.required && data.approval.status !== 'approved')} onClick={async () => {
            const to = window.prompt(t('forms.to', { default: 'Recipient email' }));
            if (!to) return;
            const subject = window.prompt(t('forms.subject', { default: 'Subject' }), t('quotes.defaultSubject', { default: 'Your quote' }));
            if (subject == null) return;
            const body = window.prompt(t('forms.body', { default: 'Message' }), t('quotes.defaultBody', { default: 'Please find your quote attached.' }));
            if (body == null) return;
            const cc = window.prompt(t('forms.cc', { default: 'Cc (optional)' })) || undefined;
            await sendQuote(id, { to, subject, body, cc });
            showToast({ variant: 'success', title: t('quotes.sent', { default: 'Sent' }) });
          }} className="btn-brand px-3 py-2 text-xs font-semibold disabled:opacity-50">{t('quotes.send',{ default:'Send' })}</button>
          )}
          <button type="button" onClick={async () => {
            try {
              const link = await getQuotePublicLink(id);
              const origin = typeof window !== 'undefined' ? window.location.origin : '';
              const url = `${origin}/public/quotes/${link.token}`;
              try {
                await navigator.clipboard.writeText(url);
                showToast({ variant: 'success', title: t('actions.copied', { default: 'Copied' }), description: url });
              } catch {
                window.prompt(t('quotes.publicLink',{ default:'Public link' })+' (copy):', url);
              }
            } catch (e: any) {
              showToast({ variant: 'error', title: t('errors.generic'), description: e?.message ?? String(e) });
            }
          }} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">{t('quotes.publicLink',{ default:'Public link' })}</button>
          <button type="button" onClick={async () => { await acceptQuote(id); showToast({ variant: 'success', title: t('quotes.accepted', { default: 'Accepted' }) }); router.refresh(); }} className="rounded-md border border-green-700 px-3 py-2 text-xs text-green-200 hover:border-green-500">{tSafe('quotes.accept', 'Accept')}</button>
          <button type="button" onClick={async () => { await declineQuote(id); showToast({ variant: 'success', title: t('quotes.rejected', { default: 'Rejected' }) }); router.refresh(); }} className="rounded-md border border-rose-700 px-3 py-2 text-xs text-rose-200 hover:border-rose-500">{tSafe('quotes.decline', 'Decline')}</button>
          <Link href={`/quotes/${id}/edit`} className="ml-2 inline-flex items-center rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-400">{t('actions.edit')}</Link>
        </div>
      </header>

      <section className="space-y-4 rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-2 text-sm font-semibold uppercase tracking-widest text-slate-400">{t('forms.items', { default: 'Items' })}</h2>
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('forms.name', { default: 'Item' })}</th>
                <th className="px-3 py-2">{t('forms.quantity', { default: 'Qty' })}</th>
                <th className="px-3 py-2">{t('forms.unit_price', { default: 'Unit price' })}</th>
                <th className="px-3 py-2">{t('forms.discount', { default: 'Discount' })}</th>
                <th className="px-3 py-2">{t('forms.tax', { default: 'Tax' })}</th>
                <th className="px-3 py-2 text-right">{t('forms.total', { default: 'Line total' })}</th>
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
                  <td className="px-3 py-2 text-slate-100">{l.quantity}</td>
                  <td className="px-3 py-2 text-slate-100">{formatCurrency(Number(l.unit_price || 0), data.currency)}</td>
                  <td className="px-3 py-2 text-slate-300">{l.discount_type ? `${l.discount_type === 'percent' ? l.discount_value + '%' : l.discount_value}` : '-'}</td>
                  <td className="px-3 py-2 text-slate-300">
                    {typeof l.tax_rate_cache === 'number' ? `${l.tax_rate_cache}%` : '-'}
                  </td>
                  <td className="px-3 py-2 text-right text-slate-100">
                    {formatCurrency(Number(l.line_total || 0), data.currency)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {(() => {
          const subtotalBefore = Number((data as any).subtotal ?? data.totals?.subtotal ?? 0) || 0;
          const taxTotal = Number((data as any).tax_total ?? data.totals?.tax_total ?? 0) || 0;
          const discount = (data as any).discount as { type?: string; value?: number } | null;

          const rawValue = Math.max(Number(discount?.value ?? 0) || 0, 0);
          let discountAmount = 0;
          if (subtotalBefore > 0 && rawValue > 0) {
            if (discount?.type === 'percent') {
              discountAmount = subtotalBefore * (rawValue / 100);
            } else {
              discountAmount = rawValue;
            }
            if (discountAmount > subtotalBefore) {
              discountAmount = subtotalBefore;
            }
          }

          const subtotalAfter = subtotalBefore - discountAmount;
          const taxAfter = subtotalBefore > 0 ? taxTotal * (subtotalAfter / subtotalBefore) : taxTotal;
          const totalTtc = subtotalAfter + taxAfter;

          return (
            <div className="mt-6 flex flex-col items-end gap-3">
              <div className="w-full max-w-sm rounded-xl border border-slate-800 bg-slate-900/30 p-4">
                <div className="flex items-center justify-between text-sm">
                  <span className="text-slate-400">
                    {t('quotes.subtotalBeforeDiscount', { default: 'Subtotal (before discount)' })}
                  </span>
                  <span className="text-slate-100">
                    {formatCurrency(subtotalBefore, data.currency)}
                  </span>
                </div>
                {discountAmount > 0 ? (
                  <div className="mt-1 flex items-center justify-between text-sm">
                    <span className="text-slate-400">
                      {t('forms.discount', { default: 'Discount' })}
                    </span>
                    <span className="text-slate-100">
                      -{formatCurrency(discountAmount, data.currency)}
                      {discount?.type === 'percent' ? ` (${rawValue}%)` : ''}
                    </span>
                  </div>
                ) : null}
                <div className="mt-1 flex items-center justify-between text-sm">
                  <span className="text-slate-400">
                    {t('quotes.subtotalAfterDiscount', { default: 'Subtotal after discount (HT)' })}
                  </span>
                  <span className="text-slate-100">
                    {formatCurrency(subtotalAfter, data.currency)}
                  </span>
                </div>
                <div className="mt-1 flex items-center justify-between text-sm">
                  <span className="text-slate-400">
                    {t('forms.tax', { default: 'Tax' })}
                  </span>
                  <span className="text-slate-100">
                    {formatCurrency(taxAfter, data.currency)}
                  </span>
                </div>
                <div className="mt-2 border-t border-slate-800 pt-2 text-sm font-semibold text-slate-100">
                  <div className="flex items-center justify-between">
                    <span>{t('forms.total', { default: 'Total (TTC)' })}</span>
                    <span>{formatCurrency(totalTtc, data.currency)}</span>
                  </div>
                </div>
              </div>
            </div>
          );
        })()}
      </section>
    </div>
  );
}
