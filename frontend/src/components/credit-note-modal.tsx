"use client";

import { useState } from 'react';
import { Dialog } from '@/components/dialog';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { useCreateCreditNoteMutation, generateCreditNotePdf } from '@/hooks/use-invoices';
import { getApiBaseUrl, getAuthToken } from '@/lib/api';

type Props = {
  open: boolean;
  onClose: () => void;
  invoiceId: string;
  currency?: string;
  onCreated?: (creditNoteId: string) => void;
};

export function CreditNoteModal({ open, onClose, invoiceId, currency, onCreated }: Props): JSX.Element | null {
  const t = useTranslations();
  const { showToast } = useToast();

  const [reason, setReason] = useState('');
  const [total, setTotal] = useState<number>(0);

  const [createCreditNote, { isLoading }] = useCreateCreditNoteMutation();

  const submit = async () => {
    try {
      if (!reason.trim() || Number(total) <= 0) return;
      const cn = await createCreditNote(invoiceId, { reason: reason.trim(), total: Number(total || 0) });
      showToast({ variant: 'success', title: t('actions.created', { default: 'Created' }), description: t('billing.creditNoteCreated', { default: 'Credit note created' }) });
      // Try to download PDF (binary) with fallback to queue + polling
      try {
        const base = getApiBaseUrl().replace(/\/$/, '');
        const url = `${base}/api/v1/credit-notes/${cn.id}/pdf`;
        const token = getAuthToken();
        const headers: HeadersInit = { Accept: 'application/pdf', 'X-Requested-With': 'XMLHttpRequest' };
        if (token) (headers as any).Authorization = `Bearer ${token}`;
        const resp = await fetch(url, { method: 'GET', credentials: 'include', headers });
        if (resp.ok && (resp.headers.get('content-type') || '').includes('application/pdf')) {
          const blob = await resp.blob();
          const blobUrl = URL.createObjectURL(blob);
          window.open(blobUrl, '_blank', 'noopener,noreferrer');
        } else {
          // Queue generation then poll a few times
          await generateCreditNotePdf(String(cn.id));
          for (let i = 0; i < 5; i++) {
            await new Promise((r) => setTimeout(r, 1500));
            const resp2 = await fetch(url, { method: 'GET', credentials: 'include', headers });
            if (resp2.ok && (resp2.headers.get('content-type') || '').includes('application/pdf')) {
              const blob = await resp2.blob();
              const blobUrl = URL.createObjectURL(blob);
              window.open(blobUrl, '_blank', 'noopener,noreferrer');
              break;
            }
          }
        }
      } catch {}
      onCreated?.(String(cn.id));
      onClose();
    } catch (e) {
      const err = e as Error;
      showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
    }
  };

  return (
    <Dialog
      open={open}
      onClose={() => { if (!isLoading) onClose(); }}
      title={t('billing.createCreditNote', { default: 'Create credit note' })}
      description={t('billing.createCreditNoteDesc', { default: 'Generate a credit note for this invoice' })}
      footer={
        <>
          <button type="button" onClick={onClose} disabled={isLoading} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200">{t('actions.cancel')}</button>
          <button type="button" onClick={submit} disabled={isLoading || Number(total) <= 0 || !reason.trim()} className="rounded-lg bg-gradient-to-r from-amber-500 to-yellow-500 px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
            {isLoading ? t('loading.saving', { default: 'Saving…' }) : t('actions.save')}
          </button>
        </>
      }
    >
      <div className="space-y-3">
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.reason', { default: 'Reason' })}</label>
          <input value={reason} onChange={(e) => setReason(e.target.value)} placeholder={t('forms.reason', { default: 'Reason' })} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.total', { default: 'Total' })}</label>
          <div className="flex items-center gap-2">
            <input type="number" value={total} onChange={(e) => setTotal(Number(e.target.value || 0))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            {currency ? <span className="text-xs text-slate-400">{currency}</span> : null}
          </div>
        </div>
      </div>
    </Dialog>
  );
}
