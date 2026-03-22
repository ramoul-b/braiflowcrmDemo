'use client';

import { useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useAuth } from '@/hooks/use-auth';
import { useCan } from '@/hooks/use-can';
import { useToast } from '@/hooks/use-toast';
import { formatCurrency, formatDate } from '@/lib/format';
import { ConfirmDialog } from '@/components/dialog';
import { PaymentModal } from '@/components/payment-modal';
import { CreditNoteModal } from '@/components/credit-note-modal';
import { useInvoice, useDeletePaymentMutation, generateInvoicePdf } from '@/hooks/use-invoices';
import { InvoiceSendModal } from '@/components/invoice-send-modal';
import { InvoiceForm } from '@/components/invoice-form';
import { getApiBaseUrl, getAuthToken } from '@/lib/api';

export default function InvoiceDetailsPage(): JSX.Element | null {
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const router = useRouter();

  const { data: invoice, loading, error, refetch } = useInvoice(id, { enabled: !!id && status === 'authenticated' });
  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  const [openPay, setOpenPay] = useState(false);
  const [openCredit, setOpenCredit] = useState(false);
  const [openSend, setOpenSend] = useState(false);
  const [openEdit, setOpenEdit] = useState(false);
  const [toDelete, setToDelete] = useState<string | null>(null);
  const [deletePayment, { isLoading: deleting }] = useDeletePaymentMutation();
  // SDI status must be declared before any conditional returns to keep hooks order stable
  const [sdiStatus, setSdiStatus] = useState<string | null>(null);
  const [sdiId, setSdiId] = useState<string | null>(null);
  const [sdiMessages, setSdiMessages] = useState<Array<{ id: string; status: string; description?: string; received_at?: string; created_at?: string; attempts?: number; last_attempt_at?: string }>>([]);
  const [fpaValidation, setFpaValidation] = useState<{ ok?: boolean; status?: string; errors?: string[] } | null>(null);

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  // Permissions gating
  const { can } = useCan();
  const canSend = can('invoices.send');
  const canCreatePayment = can('payments.create');
  const canDeletePayment = can('payments.delete');
  const canCreateCreditNote = can('credit_notes.create');
  const canExport = can('invoices.export');
  const canUpdateInvoice = can('invoices.update');

  // Italy e-invoicing (FatturaPA / SDI)
  const generateFpaXml = async () => {
    try {
      const base = getApiBaseUrl().replace(/\/$/, '');
      const token = getAuthToken();
      const headers: HeadersInit = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(`${base}/api/v1/it/fpa/invoices/${id}/xml`, { method: 'POST', credentials: 'include', headers });
      if (!resp.ok) throw new Error(await resp.text());
      const data = await resp.json() as any;
      setFpaValidation({ ok: !!data?.data?.validation?.ok, status: data?.data?.status, errors: data?.data?.validation?.errors ?? [] });
      showToast({ variant: 'success', title: 'FatturaPA XML generated' });
    } catch (e) {
      showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
    }
  };
  const downloadFpaXml = async () => {
    try {
      const base = getApiBaseUrl().replace(/\/$/, '');
      const token = getAuthToken();
      const headers: HeadersInit = { Accept: 'application/xml', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(`${base}/api/v1/it/fpa/invoices/${id}/xml`, { method: 'GET', credentials: 'include', headers });
      if (!resp.ok) throw new Error(await resp.text());
      const blob = await resp.blob();
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `FPA-${id}.xml`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    } catch (e) {
      showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
    }
  };
  const sendToSdi = async () => {
    try {
      const base = getApiBaseUrl().replace(/\/$/, '');
      const token = getAuthToken();
      const headers: HeadersInit = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(`${base}/api/v1/it/fpa/invoices/${id}/send`, { method: 'POST', credentials: 'include', headers });
      if (!resp.ok) throw new Error(await resp.text());
      const data = await resp.json();
      const st = data?.data?.status ?? 'inviato';
      setSdiStatus(String(st));
      showToast({ variant: 'success', title: t('invoices.sdiSubmissionCreated', { default: 'SDI submission created' }), description: `${t('forms.status')}: ${st}` });
    } catch (e) {
      showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
    }
  };
  const retrySdi = async () => {
    try {
      const base = getApiBaseUrl().replace(/\/$/, '');
      const token = getAuthToken();
      const headers: HeadersInit = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(`${base}/api/v1/it/fpa/invoices/${id}/send?retry=1`, { method: 'POST', credentials: 'include', headers });
      if (!resp.ok) throw new Error(await resp.text());
      const data = await resp.json();
      const st = data?.data?.status ?? 'inviato';
      setSdiStatus(String(st));
      showToast({ variant: 'success', title: t('invoices.sdiRetryQueued', { default: 'SDI retry queued' }), description: `${t('forms.status')}: ${st}` });
    } catch (e) {
      showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
    }
  };
  const refreshSdiStatus = async () => {
    try {
      const base = getApiBaseUrl().replace(/\/$/, '');
      const token = getAuthToken();
      const headers: HeadersInit = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(`${base}/api/v1/it/fpa/invoices/${id}/status`, { method: 'GET', credentials: 'include', headers });
      if (!resp.ok) throw new Error(await resp.text());
      const data = await resp.json();
      const st = data?.data?.status ?? 'none';
      setSdiStatus(String(st));
      setSdiId(data?.data?.identificativo_sdi ? String(data.data.identificativo_sdi) : null);
      const msgs = (data?.data?.messages as any[]) || [];
      setSdiMessages(msgs);
    } catch (e) {
      showToast({ variant: 'error', title: t('errors.generic'), description: (e as Error).message });
    }
  };

  const refreshFpaStatus = async () => {
    try {
      const base = getApiBaseUrl().replace(/\/$/, '');
      const token = getAuthToken();
      const headers: HeadersInit = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(`${base}/api/v1/it/fpa/invoices/${id}/xml/status`, { method: 'GET', credentials: 'include', headers });
      if (!resp.ok) throw new Error(await resp.text());
      const data = await resp.json() as any;
      const ok = !!data?.data?.validation?.ok;
      const status = data?.data?.status as string | undefined;
      const errors = (data?.data?.validation?.errors as string[] | undefined) ?? [];
      setFpaValidation({ ok, status, errors });
    } catch (e) {
      setFpaValidation({ ok: false, status: 'missing', errors: [(e as Error).message] });
    }
  };

  const downloadPdfWithFallback = async () => {
    const base = getApiBaseUrl().replace(/\/$/, '');
    const url = `${base}/api/v1/invoices/${id}/pdf`;
    try {
      const token = getAuthToken();
      const headers: HeadersInit = {
        Accept: 'application/pdf',
        'X-Requested-With': 'XMLHttpRequest',
      };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(url, { method: 'GET', credentials: 'include', headers });
      if (resp.ok && (resp.headers.get('content-type') || '').includes('application/pdf')) {
        const blob = await resp.blob();
        const blobUrl = URL.createObjectURL(blob);
        window.open(blobUrl, '_blank', 'noopener,noreferrer');
        return;
      }
    } catch {}
    // queue then naive polling
    try {
      await generateInvoicePdf(id);
      for (let i = 0; i < 5; i++) {
        await new Promise((r) => setTimeout(r, 2000));
        try {
          const token = getAuthToken();
          const headers: HeadersInit = { Accept: 'application/pdf', 'X-Requested-With': 'XMLHttpRequest' };
          if (token) (headers as any).Authorization = `Bearer ${token}`;
          const resp2 = await fetch(url, { method: 'GET', credentials: 'include', headers });
          if (resp2.ok && (resp2.headers.get('content-type') || '').includes('application/pdf')) {
            const blob = await resp2.blob();
            const blobUrl = URL.createObjectURL(blob);
            window.open(blobUrl, '_blank', 'noopener,noreferrer');
            return;
          }
        } catch {}
      }
      showToast({ variant: 'success', title: t('actions.queued', { default: 'PDF generation queued' }) });
    } catch {
      showToast({ variant: 'error', title: t('errors.generic') });
    }
  };

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.billing', { default: 'Billing' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{invoice?.number ?? '#' + id}</h1>
          <p className="text-sm text-slate-400">{invoice?.issue_date ? formatDate(invoice.issue_date) : ''}</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          {((user?.permissions ?? []).includes('invoices.update')) ? (
            <button onClick={() => setOpenEdit(true)} className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('actions.edit', { default: 'Edit' })}</button>
          ) : null}
          {canSend ? (
            <button onClick={() => setOpenSend(true)} className="btn-brand inline-flex items-center px-4 py-2 text-xs font-semibold">{t('quotes.send', { default: 'Send' })}</button>
          ) : null}
          {canExport ? (
            <button onClick={() => void downloadPdfWithFallback()} className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('quotes.download', { default: 'Download PDF' })}</button>
          ) : null}
            {canExport ? (
              <>
                <button onClick={() => void generateFpaXml()} className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('invoices.fpaGenerate', { default: 'Generate XML' })}</button>
                <button onClick={() => void downloadFpaXml()} className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('invoices.fpaDownload', { default: 'Download XML' })}</button>
                <button onClick={() => void refreshFpaStatus()} className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('invoices.fpaValidate', { default: 'Validate' })}</button>
              </>
            ) : null}
          {canCreatePayment ? (
            <button onClick={() => setOpenPay(true)} className="btn-brand inline-flex items-center px-4 py-2 text-xs font-semibold">{t('billing.addPayment', { default: 'Add payment' })}</button>
          ) : null}
          {canCreateCreditNote ? (
            <button onClick={() => setOpenCredit(true)} className="btn-brand inline-flex items-center px-4 py-2 text-xs font-semibold">{t('billing.createCreditNote', { default: 'Create credit note' })}</button>
          ) : null}
          {(canExport || canUpdateInvoice) ? (
            <>
              <button onClick={() => void sendToSdi()} className="inline-flex items-center rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-400">{t('invoices.sdiSend', { default: 'Send' })}</button>
              <button onClick={() => void refreshSdiStatus()} className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('invoices.sdiStatus', { default: 'SDI status' })}</button>
              <button onClick={() => void retrySdi()} className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('invoices.sdiRetry', { default: 'Retry' })}</button>
            </>
          ) : null}
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4 shadow-lg shadow-slate-950/10">
        <h2 className="mb-3 text-sm font-semibold text-slate-200">{t('billing.customer', { default: 'Customer' })}</h2>
        <div className="grid grid-cols-1 gap-4 md:grid-cols-3 text-sm text-slate-200">
          <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-3">
            <div className="text-slate-400">{t('forms.company', { default: 'Company' })}</div>
            <div className="font-semibold">{invoice?.company?.name ?? invoice?.contact?.name ?? '-'}</div>
          </div>
          <AddressCard title={t('billing.billingAddress', { default: 'Billing address' })} data={invoice?.billing_json as any} />
          <AddressCard title={t('billing.shippingAddress', { default: 'Shipping address' })} data={invoice?.shipping_json as any} />
        </div>
      </section>

      {/* Italy e-invoicing (FatturaPA / SDI) */}
      {user?.account?.tax_pack === 'italy' ? (
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4 shadow-lg shadow-slate-950/10">
        <h2 className="mb-3 text-sm font-semibold text-slate-200">{t('invoices.eInvoicingItaly', { default: 'E-invoicing (Italy)' })}</h2>
        <div className="text-sm text-slate-300">
          <div className="mb-1 text-slate-400">{t('invoices.sdiStatus', { default: 'SDI status' })}</div>
          <div className="flex items-center gap-2">
            <span className={`rounded px-2 py-0.5 text-xs ${sdiStatus === 'ack' ? 'bg-green-600/20 text-green-300' : sdiStatus === 'nack' ? 'bg-rose-600/20 text-rose-300' : 'bg-sky-600/20 text-sky-300'}`}>{sdiStatus ?? '—'}</span>
            {sdiId ? (<span className="ml-1 rounded border border-slate-700 px-2 py-0.5 text-[10px] text-slate-400" title={t('invoices.sdiId', { default: 'SDI ID' })}>{sdiId}</span>) : null}
            <button onClick={() => void sendToSdi()} className="inline-flex items-center rounded-lg bg-indigo-500 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-400">{t('invoices.sdiSend', { default: 'Send' })}</button>
            <button onClick={() => void refreshSdiStatus()} className="inline-flex items-center rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('common.refresh', { default: 'Refresh' })}</button>
            <button onClick={() => void retrySdi()} className="inline-flex items-center rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-slate-500" title={t('invoices.sdiRetryTip', { default: 'Queue a manual retry' })}>{t('invoices.sdiRetry', { default: 'Retry' })}</button>
          </div>
          {sdiMessages.length > 0 ? (
            <div className="mt-3 space-y-2 text-xs text-slate-300">
              {sdiMessages.map((m) => (
                <div key={String(m.id)} className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-900/40 px-3 py-2">
                  <div className="flex items-center gap-2">
                    <span className={`rounded px-2 py-0.5 ${m.status === 'ack' ? 'bg-green-600/20 text-green-300' : (m.status === 'nack' ? 'bg-rose-600/20 text-rose-300' : 'bg-sky-600/20 text-sky-300')}`} title={t('invoices.sdiStatusTip', { default: 'SDI esito status' })}>{m.status}</span>
                    <span className="text-slate-400" title={m.description ?? ''}>{m.description ?? ''}</span>
                  </div>
                  <div className="text-right text-slate-400">
                    <div title={t('invoices.receivedAt', { default: 'Received at' })}>{m.received_at ? new Date(m.received_at).toLocaleString() : (m.created_at ? new Date(m.created_at).toLocaleString() : '')}</div>
                    {typeof m.attempts === 'number' ? (<div className="mt-0.5" title={t('invoices.attempts', { default: 'Attempts' })}>{t('invoices.attempts', { default: 'Attempts' })}: {m.attempts}</div>) : null}
                  </div>
                </div>
              ))}
            </div>
          ) : null}
          <div className="mt-3 grid gap-1">
            <div className="text-slate-400">{t('invoices.fpaValidation', { default: 'FPA Validation' })}</div>
            <div className="rounded-md border border-slate-800 bg-slate-900/60 px-3 py-2">
              {fpaValidation ? (
                <div className="flex items-center justify-between">
                  <span className="text-slate-200">{t('forms.status')}: {fpaValidation.status ?? '—'}</span>
                  <span className={`rounded px-2 py-0.5 text-xs ${fpaValidation.ok ? 'bg-green-600/20 text-green-300' : 'bg-amber-600/20 text-amber-300'}`}>{fpaValidation.ok ? t('common.ok', { default: 'OK' }) : t('common.check', { default: 'Check' })}</span>
                </div>
              ) : '—'}
              {fpaValidation && fpaValidation.errors && fpaValidation.errors.length > 0 ? (
                <ul className="mt-2 list-disc space-y-1 pl-5 text-xs text-slate-400">
                  {fpaValidation.errors.map((e, i) => (<li key={i}>{String(e)}</li>))}
                </ul>
              ) : null}
            </div>
          </div>
        </div>
      </section>
      ) : null}

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4 shadow-lg shadow-slate-950/10">
        <h2 className="mb-3 text-sm font-semibold text-slate-200">{t('billing.summary', { default: 'Summary' })}</h2>
        <div className="grid grid-cols-2 gap-3 md:grid-cols-5 text-sm text-slate-200">
          <div><div className="text-slate-400">{t('forms.total', { default: 'Total' })}</div><div className="font-semibold">{invoice ? formatCurrency(Number(invoice.total || 0), invoice.currency) : '-'}</div></div>
          <div><div className="text-slate-400">{t('forms.status')}</div><div className="font-semibold">{invoice?.status ?? '-'}</div></div>
          <div><div className="text-slate-400">{t('forms.date',{ default:'Issue' })}</div><div className="font-semibold">{invoice?.issue_date ? formatDate(invoice.issue_date) : '-'}</div></div>
          <div><div className="text-slate-400">{t('forms.dueDate',{ default:'Due' })}</div><div className="font-semibold">{invoice?.due_date ? formatDate(invoice.due_date) : '-'}</div></div>
          <div><div className="text-slate-400">{t('billing.balance', { default: 'Balance' })}</div><div className="font-semibold">{invoice ? formatCurrency(Number((invoice as any).balance_due ?? invoice.balance ?? 0), invoice.currency) : '-'}</div></div>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4 shadow-lg shadow-slate-950/10">
        <h2 className="mb-3 text-sm font-semibold text-slate-200">{t('billing.payments', { default: 'Payments' })}</h2>
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('forms.date', { default: 'Date' })}</th>
                <th className="px-3 py-2">{t('forms.method', { default: 'Method' })}</th>
                <th className="px-3 py-2">{t('forms.amount', { default: 'Amount' })}</th>
                <th className="px-3 py-2">{t('forms.notes', { default: 'Notes' })}</th>
                <th className="px-3 py-2"></th>
              </tr>
            </thead>
            <tbody>
              {invoice?.payments?.map((p) => (
                <tr key={String(p.id)} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-300">{p.paid_at ? formatDate(p.paid_at) : '-'}</td>
                  <td className="px-3 py-2 text-slate-300">{String(p.method)}</td>
                  <td className="px-3 py-2 text-slate-100">{formatCurrency(Number(p.amount || 0), invoice?.currency || 'EUR')}</td>
                  <td className="px-3 py-2 text-slate-300">{p.notes ?? ''}</td>
                  <td className="px-3 py-2 text-right">
                    {canDeletePayment ? (
                      <button onClick={() => setToDelete(String(p.id))} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.delete')}</button>
                    ) : null}
                  </td>
                </tr>
              ))}
              {(!invoice?.payments || invoice.payments.length === 0) ? (
                <tr><td colSpan={5} className="px-3 py-6 text-center text-sm text-slate-400">{t('billing.noPayments', { default: 'No payments yet' })}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4 shadow-lg shadow-slate-950/10">
        <h2 className="mb-3 text-sm font-semibold text-slate-200">{t('billing.creditNotes', { default: 'Credit notes' })}</h2>
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">#</th>
                <th className="px-3 py-2">{t('forms.total', { default: 'Total' })}</th>
                <th className="px-3 py-2">{t('forms.reason', { default: 'Reason' })}</th>
              </tr>
            </thead>
            <tbody>
              {invoice?.credit_notes?.map((c) => (
                <tr key={String(c.id)} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-300">{c.number ?? c.id}</td>
                  <td className="px-3 py-2 text-slate-100">{formatCurrency(Number(c.total || 0), c.currency || invoice?.currency || 'EUR')}</td>
                  <td className="px-3 py-2 text-slate-300">{c.reason ?? ''}</td>
                </tr>
              ))}
              {(!invoice?.credit_notes || invoice.credit_notes.length === 0) ? (
                <tr><td colSpan={3} className="px-3 py-6 text-center text-sm text-slate-400">{t('billing.noCreditNotes', { default: 'No credit notes' })}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>

      <PaymentModal open={openPay} onClose={() => setOpenPay(false)} invoiceId={id} onSaved={() => refetch()} />
      <InvoiceSendModal open={openSend} onClose={() => setOpenSend(false)} invoiceId={id} />
      <InvoiceForm open={openEdit} onClose={() => setOpenEdit(false)} invoiceId={id} onSaved={() => refetch()} />
      <CreditNoteModal open={openCredit} onClose={() => setOpenCredit(false)} invoiceId={id} currency={invoice?.currency} onCreated={() => refetch()} />

      <ConfirmDialog
        open={!!toDelete}
        onClose={() => setToDelete(null)}
        confirming={deleting}
        title={t('billing.deletePayment', { default: 'Delete payment' })}
        description={t('billing.deletePaymentConfirm', { default: 'Are you sure you want to delete this payment?' })}
        onConfirm={async () => {
          if (!toDelete) return;
          try {
            await deletePayment(toDelete);
            showToast({ variant: 'success', title: t('actions.deleted', { default: 'Deleted' }) });
            setToDelete(null);
            refetch();
          } catch (e) {
            const err = e as Error;
            showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
          }
        }}
      />
    </div>
  );
}

function AddressCard({ title, data }: { title: string; data?: Record<string, any> | null }) {
  return (
    <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-3">
      <div className="text-slate-400">{title}</div>
      {data ? (
        <div className="mt-1 text-slate-200">
          <div>{[data.line1, data.line2].filter(Boolean).join(' ')}</div>
          <div>{[data.postal_code, data.city].filter(Boolean).join(' ')}</div>
          <div>{data.country}</div>
        </div>
      ) : (
        <div className="mt-1 text-slate-500">—</div>
      )}
    </div>
  );
}
