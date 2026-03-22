"use client";

import { useState } from 'react';
import { Dialog } from '@/components/dialog';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { useAddPaymentMutation } from '@/hooks/use-invoices';

type Props = {
  open: boolean;
  onClose: () => void;
  invoiceId: string;
  onSaved?: () => void;
};

export function PaymentModal({ open, onClose, invoiceId, onSaved }: Props): JSX.Element | null {
  const t = useTranslations();
  const { showToast } = useToast();

  const [amount, setAmount] = useState<number>(0);
  const [method, setMethod] = useState<'cash' | 'transfer' | 'card'>('cash');
  const [paidAt, setPaidAt] = useState<string>('');
  const [notes, setNotes] = useState<string>('');

  const [addPayment, { isLoading }] = useAddPaymentMutation();

  const submit = async () => {
    try {
      await addPayment(invoiceId, { amount: Number(amount || 0), method, paid_at: paidAt || null, notes: notes || null });
      showToast({ variant: 'success', title: t('actions.created', { default: 'Created' }), description: t('billing.paymentAdded', { default: 'Payment added' }) });
      onSaved?.();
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
      title={t('billing.addPayment', { default: 'Add payment' })}
      description={t('billing.addPaymentDesc', { default: 'Record a payment for this invoice' })}
      footer={
        <>
          <button type="button" onClick={onClose} disabled={isLoading} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200">{t('actions.cancel')}</button>
          <button type="button" onClick={submit} disabled={isLoading || Number(amount) <= 0} className="rounded-lg bg-gradient-to-r from-emerald-500 to-green-500 px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
            {isLoading ? t('loading.saving', { default: 'Saving…' }) : t('actions.save')}
          </button>
        </>
      }
    >
      <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.amount', { default: 'Amount' })}</label>
          <input type="number" value={amount} onChange={(e) => setAmount(Number(e.target.value || 0))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.method', { default: 'Method' })}</label>
          <select value={method} onChange={(e) => setMethod(e.target.value as any)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="cash">{t('billing.cash', { default: 'Cash' })}</option>
            <option value="transfer">{t('billing.transfer', { default: 'Bank transfer' })}</option>
            <option value="card">{t('billing.card', { default: 'Card' })}</option>
          </select>
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.date', { default: 'Paid at' })}</label>
          <input type="date" value={paidAt} onChange={(e) => setPaidAt(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div className="md:col-span-2">
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.notes', { default: 'Notes' })}</label>
          <textarea value={notes} onChange={(e) => setNotes(e.target.value)} rows={3} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
      </div>
    </Dialog>
  );
}

