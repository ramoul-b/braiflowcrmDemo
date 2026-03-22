'use client';

import { useEffect, useRef, useState } from 'react';
import { useParams } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { ApiError, ApiResponse, getApiBaseUrl } from '@/lib/api';
import type { Invoice } from '@/types/crm';
import { formatCurrency, formatDate } from '@/lib/format';

type PublicInvoiceResponse = Invoice;

export default function PublicInvoicePage(): JSX.Element | null {
  const { token } = useParams<{ token: string }>();
  const t = useTranslations();
  const { showToast } = useToast();

  const [invoice, setInvoice] = useState<PublicInvoiceResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [creatingIntent, setCreatingIntent] = useState(false);
  const [stripeClientSecret, setStripeClientSecret] = useState<string | null>(null);
  const [stripeReady, setStripeReady] = useState(false);
  const stripeRef = useRef<any>(null);
  const elementsRef = useRef<any>(null);
  const [paymentStatus, setPaymentStatus] = useState<'idle'|'processing'|'succeeded'|'failed'>('idle');
  const [paymentMessage, setPaymentMessage] = useState<string>('');

  useEffect(() => {
    let cancelled = false;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const base = getApiBaseUrl().replace(/\/$/, '');
        const resp = await fetch(`${base}/api/v1/public/invoices/${token}`, {
          method: 'GET',
          headers: { Accept: 'application/json' },
          credentials: 'include',
        });
        if (!resp.ok) throw new ApiError((await resp.text()) || 'Not found', resp.status);
        const data = (await resp.json()) as ApiResponse<PublicInvoiceResponse>;
        if (!cancelled) setInvoice(data.data);
      } catch (e) {
        if (!cancelled) setError((e as Error).message);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    if (token) void run();
    return () => { cancelled = true; };
  }, [token]);

  const onDownloadPdf = async () => {
    try {
      const base = getApiBaseUrl().replace(/\/$/, '');
      const url = `${base}/api/v1/public/invoices/${token}/pdf`;
      const headers: HeadersInit = { Accept: 'application/pdf', 'X-Requested-With': 'XMLHttpRequest' };
      const resp = await fetch(url, { method: 'GET', headers, credentials: 'include' });
      if (resp.ok && (resp.headers.get('content-type') || '').includes('application/pdf')) {
        const blob = await resp.blob();
        const blobUrl = URL.createObjectURL(blob);
        window.open(blobUrl, '_blank', 'noopener,noreferrer');
      } else {
        showToast({ variant: 'error', title: t('errors.generic'), description: t('portal.invoices.pdf_error', { default: 'Unable to download PDF.' }) });
      }
    } catch (e) {
      showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
    }
  };

  const onPayNow = async () => {
    try {
      setCreatingIntent(true);
      setPaymentStatus('processing');
      setPaymentMessage('');
      const base = getApiBaseUrl().replace(/\/$/, '');
      const resp = await fetch(`${base}/api/v1/public/invoices/${token}/pay-intent`, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'include',
      });
      if (!resp.ok) throw new ApiError((await resp.text()) || t('portal.invoices.payment_error', { default: 'Payment error' }), resp.status);
      const data = (await resp.json()) as ApiResponse<{ client_secret: string; provider: string; amount: number; currency: string }>;
      if (data.data.provider === 'stripe') {
        setStripeClientSecret(data.data.client_secret);
        setPaymentMessage(t('portal.invoices.intentCreated', { default: 'Intent created' }) + `: ${data.data.amount} ${data.data.currency}`);
      } else {
        setPaymentStatus('succeeded');
        setPaymentMessage(`${data.data.amount} ${data.data.currency} (${data.data.provider})`);
        showToast({ variant: 'success', title: t('portal.invoices.intentCreated', { default: 'Payment intent created' }), description: `${data.data.amount} ${data.data.currency} (${data.data.provider})` });
      }
    } catch (e) {
      setPaymentStatus('failed');
      setPaymentMessage((e as Error).message);
      showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
    } finally {
      setCreatingIntent(false);
    }
  };

  // Load Stripe.js and mount Payment Element when client secret is set
  useEffect(() => {
    const mount = async () => {
      if (!stripeClientSecret) return;
      const pk = process.env.NEXT_PUBLIC_STRIPE_PK || '';
      if (!pk) {
        showToast({ variant: 'error', title: t('portal.invoices.stripe_missing', { default: 'Stripe not configured' }), description: 'NEXT_PUBLIC_STRIPE_PK is missing' });
        return;
      }
      // load script if not already
      if (!(window as any).Stripe) {
        await new Promise<void>((resolve, reject) => {
          const s = document.createElement('script');
          s.src = 'https://js.stripe.com/v3';
          s.async = true;
          s.onload = () => resolve();
          s.onerror = () => reject(new Error('Failed to load Stripe.js'));
          document.head.appendChild(s);
        });
      }
      const StripeCtor = (window as any).Stripe;
      if (!StripeCtor) return;
      stripeRef.current = StripeCtor(pk);
      elementsRef.current = stripeRef.current.elements({ clientSecret: stripeClientSecret });
      const el = elementsRef.current.create('payment');
      el.mount('#payment-element');
      setStripeReady(true);
      setPaymentMessage('Enter your payment details');
    };
    void mount();
  }, [stripeClientSecret, showToast]);

  const onConfirmStripe = async () => {
    if (!stripeRef.current || !elementsRef.current) return;
    setPaymentStatus('processing');
    const result = await stripeRef.current.confirmPayment({ elements: elementsRef.current, redirect: 'if_required' });
    const err = (result as any).error as undefined | { message?: string };
    const intent = (result as any).paymentIntent as undefined | { status?: string };
    if (err) {
      setPaymentStatus('failed');
      setPaymentMessage(err.message || 'Payment failed');
      showToast({ variant: 'error', title: 'Payment failed', description: err.message });
      return;
    }
    const status = intent?.status || 'processing';
    if (status === 'succeeded') {
      setPaymentStatus('succeeded');
      setPaymentMessage('Payment succeeded');
      showToast({ variant: 'success', title: 'Payment succeeded' });
      // Refresh invoice to reflect payment
      try {
        const base = getApiBaseUrl().replace(/\/$/, '');
        const resp = await fetch(`${base}/api/v1/public/invoices/${token}`, { method: 'GET', headers: { Accept: 'application/json' }, credentials: 'include' });
        if (resp.ok) {
          const data = (await resp.json()) as ApiResponse<PublicInvoiceResponse>;
          setInvoice(data.data);
        }
      } catch {}
    } else {
      setPaymentStatus('processing');
      setPaymentMessage('Payment processing…');
      showToast({ variant: 'success', title: 'Payment processing', description: 'If required, follow any additional steps.' });
    }
  };

  if (loading) return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (error || !invoice) return (<div className="mx-auto max-w-3xl p-6 text-center text-slate-400">{error || 'Invoice not found'}</div>);

  const balanceDue = Number(((invoice as any).balance_due ?? (invoice as any).balance ?? 0));
  const isPaid = String(invoice.status).toLowerCase() === 'paid' || balanceDue <= 0;

  return (
    <div className="mx-auto max-w-3xl space-y-6 p-4">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/60 px-6 py-5">
        <div className="flex items-center justify-between">
          <div>
            <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Invoice</p>
            <h1 className="mt-1 text-2xl font-semibold text-slate-100">{invoice.number ?? `#${invoice.id}`}</h1>
            <p className="text-sm text-slate-400">{invoice.issue_date ? formatDate(invoice.issue_date) : ''}</p>
          </div>
          <div className="flex items-center gap-2">
            <button onClick={() => void onDownloadPdf()} className="rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('quotes.download', { default: 'Download PDF' })}</button>
            {isPaid ? (
              <span className="rounded-md bg-green-600/20 px-2 py-1 text-xs font-semibold text-green-300">{t('invoices.status.paid', { default: 'Paid' })}</span>
            ) : (!stripeClientSecret ? (
              <button onClick={() => void onPayNow()} disabled={creatingIntent} className="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60">{creatingIntent ? t('loading.saving', { default: 'Processing…' }) : t('portal.invoices.pay', { default: 'Pay' })}</button>
            ) : null)}
            {!isPaid && !stripeClientSecret ? (
              <button onClick={async () => {
                try {
                  const base = getApiBaseUrl().replace(/\/$/, '');
                  const cleanUrl = window.location.origin + `/public/invoices/${token}`;
                  const resp = await fetch(`${base}/api/v1/public/invoices/${token}/checkout-session`, { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ return_url: cleanUrl }) });
                  if (!resp.ok) throw new ApiError(await resp.text(), resp.status);
                  const data = (await resp.json()) as ApiResponse<{ url: string }>;
                  if (data.data?.url) window.location.assign(data.data.url);
                } catch (e) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
                }
              }} className="rounded-lg bg-indigo-500 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60">{t('portal.invoices.checkout', { default: 'Checkout' })}</button>
            ) : null}
          </div>
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4">
        <h2 className="mb-2 text-sm font-semibold text-slate-200">{t('billing.summary', { default: 'Summary' })}</h2>
        <div className="grid grid-cols-2 gap-3 text-sm text-slate-200">
          <div><div className="text-slate-400">{t('forms.total', { default: 'Total' })}</div><div className="font-semibold">{formatCurrency(Number(((invoice as any).total ?? invoice.total ?? 0)), invoice.currency)}</div></div>
          <div><div className="text-slate-400">{t('forms.status', { default: 'Status' })}</div><div className="font-semibold">{invoice.status}</div></div>
          <div><div className="text-slate-400">{t('forms.date', { default: 'Issue' })}</div><div className="font-semibold">{invoice.issue_date ? formatDate(invoice.issue_date) : '-'}</div></div>
          <div><div className="text-slate-400">{t('forms.dueDate', { default: 'Due' })}</div><div className="font-semibold">{invoice.due_date ? formatDate(invoice.due_date) : '-'}</div></div>
          <div><div className="text-slate-400">{t('billing.balance', { default: 'Balance' })}</div><div className="font-semibold">{formatCurrency(Math.max(0, balanceDue), invoice.currency)}</div></div>
        </div>
      </section>

      {!isPaid && stripeClientSecret ? (
        <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4">
          <h2 className="mb-2 text-sm font-semibold text-slate-200">{t('portal.invoices.paySecurely', { default: 'Pay securely' })}</h2>
          <div id="payment-element" className="rounded-md border border-slate-800 bg-slate-900/50 p-3" />
          {paymentMessage ? (<p className="mt-2 text-xs text-slate-400">{paymentMessage}</p>) : null}
          <div className="mt-3 flex justify-end">
            <button onClick={() => void onConfirmStripe()} disabled={!stripeReady} className="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60">{t('portal.invoices.completePayment', { default: 'Complete payment' })}</button>
          </div>
        </section>
      ) : null}
    </div>
  );
}
