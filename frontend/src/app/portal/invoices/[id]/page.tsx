'use client';

import { useEffect, useRef, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { usePortalAuth } from '@/hooks/use-portal-auth';
import { portalFetch, type PortalResponse } from '@/lib/portal-api';
import { useToast } from '@/hooks/use-toast';

type InvoiceItem = { id: string; number: string; status: string; currency: string; total: number; created_at: string };

export default function PortalInvoiceDetailPage(): JSX.Element | null {
  const { id } = useParams<{ id: string }>();
  const { status } = usePortalAuth();
  const router = useRouter();
  const { showToast } = useToast();
  const t = useTranslations();

  const [invoice, setInvoice] = useState<InvoiceItem | null>(null);
  const [loading, setLoading] = useState(true);
  const [stripeClientSecret, setStripeClientSecret] = useState<string | null>(null);
  const [stripeReady, setStripeReady] = useState(false);
  const stripeRef = useRef<any>(null);
  const elementsRef = useRef<any>(null);

  // Load invoice from list and pick the one by id (no dedicated detail endpoint yet)
  useEffect(() => {
    if (status === 'authenticated') {
      (async () => {
        try {
          setLoading(true);
          const resp = await portalFetch<PortalResponse<InvoiceItem[]>>('/api/v1/portal/invoices', { method: 'GET' });
          const item = (resp.data || []).find((x) => String(x.id) === String(id)) || null;
          setInvoice(item);
        } catch (e) {
          setInvoice(null);
        } finally {
          setLoading(false);
        }
      })();
    } else if (status !== 'loading') {
      router.replace('/portal/login');
    }
  }, [id, router, status]);

  // Load Stripe.js and mount Payment Element when client secret is set
  useEffect(() => {
    const mount = async () => {
      if (!stripeClientSecret) return;
      const pk = process.env.NEXT_PUBLIC_STRIPE_PK || '';
      if (!pk) {
        showToast({ variant: 'error', title: 'Stripe not configured', description: 'NEXT_PUBLIC_STRIPE_PK is missing' });
        return;
      }
      if (!(window as any).Stripe) {
        await new Promise<void>((resolve, reject) => {
          const s = document.createElement('script');
          s.src = 'https://js.stripe.com/v3';
          s.async = true;
          s.onload = () => resolve();
          s.onerror = () => reject(new Error('Failed to load Stripe.js'));
          document.body.appendChild(s);
        });
      }
      const StripeCtor = (window as any).Stripe;
      if (!StripeCtor) return;
      stripeRef.current = StripeCtor(pk);
      elementsRef.current = stripeRef.current.elements({ clientSecret: stripeClientSecret });
      const el = elementsRef.current.create('payment');
      el.mount('#portal-invoice-payment-element');
      setStripeReady(true);
    };
    void mount();
    return () => {
      try { const el = document.getElementById('portal-invoice-payment-element'); if (el) el.innerHTML = ''; } catch {}
      setStripeReady(false);
    };
  }, [stripeClientSecret, showToast]);

  const onDownloadPdf = async () => {
    try {
      const resp = await fetch(`/api/v1/portal/invoices/${id}/pdf`, { method: 'GET', headers: { 'X-Portal-Token': localStorage.getItem('portal_token') || '' } });
      if (resp.ok && (resp.headers.get('content-type') || '').includes('application/pdf')) {
        const blob = await resp.blob();
        const blobUrl = URL.createObjectURL(blob);
        window.open(blobUrl, '_blank', 'noopener,noreferrer');
      } else {
        showToast({ variant: 'error', title: 'Unable to download PDF' });
      }
    } catch (e) {
      showToast({ variant: 'error', title: (e as Error).message });
    }
  };

  const onPayNow = async () => {
    try {
      const resp = await fetch(`/api/v1/portal/invoices/${id}/pay-intent`, { method: 'POST', headers: { 'X-Portal-Token': localStorage.getItem('portal_token') || '' } });
      if (!resp.ok) throw new Error(await resp.text());
      const data = (await resp.json()) as any;
      if (data?.data?.provider === 'stripe' && data?.data?.client_secret) {
        setStripeClientSecret(data.data.client_secret);
      } else {
        showToast({ variant: 'success', title: 'Payment intent', description: `${data?.data?.amount} ${data?.data?.currency} (${data?.data?.provider ?? 'stub'})` });
      }
    } catch (e) {
      showToast({ variant: 'error', title: 'Payment error', description: (e as Error).message });
    }
  };

  const onConfirmStripe = async () => {
    if (!stripeRef.current || !elementsRef.current) return;
    const result = await stripeRef.current.confirmPayment({ elements: elementsRef.current, redirect: 'if_required' });
    if (result.error) {
      showToast({ variant: 'error', title: 'Payment failed', description: result.error.message });
      return;
    }
    const status: string = result?.paymentIntent?.status || '';
    if (status === 'succeeded') {
      showToast({ variant: 'success', title: 'Payment succeeded' });
    } else {
      showToast({ variant: 'info', title: 'Payment processing', description: 'If required, follow any additional steps.' });
    }
    setStripeClientSecret(null);
  };

  if (status === 'loading') return (<div className="min-h-[60vh] flex items-center justify-center text-slate-400">{t('loading.default', { default: 'Loading…' })}</div>);
  if (status !== 'authenticated') return null;

  return (
    <div className="mx-auto max-w-3xl space-y-6 p-4">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/60 px-6 py-5">
        <div className="flex items-center justify-between">
          <div>
            <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('forms.invoice', { default: 'Invoice' })}</p>
            <h1 className="mt-1 text-2xl font-semibold text-slate-100">{invoice?.number ?? `#${id}`}</h1>
            <p className="text-sm text-slate-400">{invoice?.created_at ?? ''}</p>
          </div>
          <div className="flex items-center gap-2">
            <button onClick={() => void onDownloadPdf()} className="rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('portal.invoices.pdf', { default: 'PDF' })}</button>
            {!stripeClientSecret ? (
              <button onClick={() => void onPayNow()} className="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60">{t('portal.invoices.pay', { default: 'Pay' })}</button>
            ) : null}
          </div>
        </div>
      </header>

      {loading ? (
        <div className="text-slate-400">{t('loading.default', { default: 'Loading…' })}</div>
      ) : (
        <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4">
          <h2 className="mb-2 text-sm font-semibold text-slate-200">{t('portal.invoices.summary', { default: 'Summary' })}</h2>
          <div className="grid grid-cols-2 gap-3 text-sm text-slate-200">
            <div><div className="text-slate-400">{t('forms.total', { default: 'Total' })}</div><div className="font-semibold">{(invoice?.total ?? 0).toFixed(2)} {invoice?.currency ?? ''}</div></div>
            <div><div className="text-slate-400">{t('forms.status', { default: 'Status' })}</div><div className="font-semibold">{invoice?.status ?? '-'}</div></div>
          </div>
        </section>
      )}

      {stripeClientSecret ? (
        <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4">
          <h2 className="mb-2 text-sm font-semibold text-slate-200">{t('portal.invoices.paySecurely', { default: 'Pay securely' })}</h2>
          <div id="portal-invoice-payment-element" className="rounded-md border border-slate-800 bg-slate-900/50 p-3" />
          <div className="mt-3 flex justify-end">
            <button onClick={() => void onConfirmStripe()} disabled={!stripeReady} className="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60">{t('portal.invoices.completePayment', { default: 'Complete payment' })}</button>
          </div>
        </section>
      ) : null}
    </div>
  );
}
