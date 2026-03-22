'use client';

import { useEffect, useRef, useState } from 'react';
import { useTranslations } from 'next-intl';
import { usePortalAuth } from '@/hooks/use-portal-auth';
import { portalFetch, type PortalResponse } from '@/lib/portal-api';
import { useRouter } from 'next/navigation';
import { useToast } from '@/hooks/use-toast';

type InvoiceItem = { id: string; number: string; status: string; currency: string; total: number; created_at: string };

export default function PortalInvoicesPage(): JSX.Element | null {
  const { status } = usePortalAuth();
  const router = useRouter();
  const { showToast } = useToast();
  const t = useTranslations();
  const [items, setItems] = useState<InvoiceItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [selectedInvoiceId, setSelectedInvoiceId] = useState<string | null>(null);
  const [stripeClientSecret, setStripeClientSecret] = useState<string | null>(null);
  const [stripeReady, setStripeReady] = useState(false);
  const stripeRef = useRef<any>(null);
  const elementsRef = useRef<any>(null);
  useEffect(() => {
    if (status === 'authenticated') {
      (async () => {
        try { setLoading(true); const resp = await portalFetch<PortalResponse<InvoiceItem[]>>('/api/v1/portal/invoices', { method: 'GET' }); setItems(resp.data); }
        catch { /* noop */ }
        finally { setLoading(false); }
      })();
    } else if (status !== 'loading') {
      router.replace('/portal/login');
    }
  }, [router, status]);
  if (status === 'loading') return (<div className="min-h-[60vh] flex items-center justify-center text-slate-400">{t('loading.default', { default: 'Loading…' })}</div>);
  if (status !== 'authenticated') return null;
  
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
      el.mount('#portal-payment-element');
      setStripeReady(true);
    };
    void mount();
    return () => {
      try { const el = document.getElementById('portal-payment-element'); if (el) el.innerHTML = ''; } catch {}
      setStripeReady(false);
    };
  }, [stripeClientSecret, showToast]);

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
    // Refresh invoices list after confirmation
    try { const resp = await portalFetch<PortalResponse<InvoiceItem[]>>('/api/v1/portal/invoices', { method: 'GET' }); setItems(resp.data); } catch {}
    setSelectedInvoiceId(null);
    setStripeClientSecret(null);
  };
  return (
    <div className="mx-auto max-w-3xl px-4 py-8">
      <h1 className="mb-4 text-2xl font-semibold text-slate-100">{t('portal.invoices.title', { default: 'Invoices' })}</h1>
      {loading ? (<div className="text-slate-400">{t('loading.default', { default: 'Loading…' })}</div>) : (
        <table className="min-w-full divide-y divide-slate-800 text-left text-sm text-slate-200">
          <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
            <tr>
              <th className="px-4 py-2">{t('portal.invoices.headers.number', { default: '#' })}</th>
              <th className="px-4 py-2">{t('forms.status', { default: 'Status' })}</th>
              <th className="px-4 py-2">{t('forms.total', { default: 'Total' })}</th>
              <th className="px-4 py-2">{t('forms.date', { default: 'Date' })}</th>
              <th className="px-4 py-2 text-right">{t('portal.invoices.headers.actions', { default: 'Actions' })}</th>
            </tr>
          </thead>
          <tbody>
            {items.map((i) => (
              <tr key={i.id} className="border-b border-slate-800/60">
                <td className="px-4 py-2"><a href={`/portal/invoices/${i.id}`} className="text-sky-400 hover:text-sky-300 underline-offset-2 hover:underline">{i.number}</a></td>
                <td className="px-4 py-2">{i.status}</td>
                <td className="px-4 py-2">{i.total.toFixed(2)} {i.currency}</td>
                <td className="px-4 py-2">{i.created_at}</td>
                <td className="px-4 py-2 text-right space-x-2">
                  <button onClick={async () => { try { const resp = await fetch(`/api/v1/portal/invoices/${i.id}/pdf`, { headers: { 'X-Portal-Token': localStorage.getItem('portal_token') || '' } }); if (resp.ok) { const blob = await resp.blob(); const url = URL.createObjectURL(blob); window.open(url, '_blank', 'noopener,noreferrer'); } } catch {} }} className="btn-brand px-2 py-1 text-xs font-semibold">{t('portal.invoices.pdf', { default: 'PDF' })}</button>
                  <button onClick={async () => { try { const resp = await fetch(`/api/v1/portal/invoices/${i.id}/pay-intent`, { method: 'POST', headers: { 'X-Portal-Token': localStorage.getItem('portal_token') || '' } }); if (resp.ok) { const data = await resp.json() as any; if (data?.data?.provider === 'stripe' && data?.data?.client_secret) { setSelectedInvoiceId(i.id); setStripeClientSecret(data.data.client_secret); } else { showToast({ variant: 'success', title: t('portal.invoices.processing', { default: 'Payment processing' }), description: `${data?.data?.amount} ${data?.data?.currency} (${data?.data?.provider ?? 'stub'})` }); } } } catch (e) { showToast({ variant: 'error', title: t('errors.generic'), description: e instanceof Error ? e.message : undefined }); } }} className="btn-brand px-2 py-1 text-xs font-semibold">{t('portal.invoices.pay', { default: 'Pay' })}</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
      {stripeClientSecret ? (
        <div className="mt-6 rounded-2xl border border-slate-800 bg-slate-900/50 p-4">
          <div className="mb-2 flex items-center justify-between">
            <h2 className="text-sm font-semibold text-slate-200">{t('portal.invoices.paySecurely', { default: 'Pay securely' })} {selectedInvoiceId ? `#${selectedInvoiceId}` : ''}</h2>
            <button onClick={() => { setStripeClientSecret(null); setSelectedInvoiceId(null); }} className="rounded-md px-2 py-1 text-xs text-slate-400 hover:text-slate-200">{t('actions.close', { default: 'Close' })}</button>
          </div>
          <div id="portal-payment-element" className="rounded-md border border-slate-800 bg-slate-900/60 p-3" />
          <div className="mt-3 flex items-center justify-end">
            <button onClick={() => void onConfirmStripe()} disabled={!stripeReady} className="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white disabled:opacity-60">{t('portal.invoices.completePayment', { default: 'Complete payment' })}</button>
          </div>
        </div>
      ) : null}
    </div>
  );
}
