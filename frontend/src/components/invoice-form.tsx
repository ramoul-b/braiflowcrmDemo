"use client";

import { useEffect, useMemo, useState } from 'react';
import { Dialog } from '@/components/dialog';
import { useTranslations } from 'next-intl';
import { useTaxes } from '@/hooks/use-taxes';
import { QuoteLineItems } from '@/components/quote-line-items';
import { useToast } from '@/hooks/use-toast';
import { useCreateInvoiceMutation, useUpdateInvoiceMutation, useInvoice, type InvoiceFormValues } from '@/hooks/use-invoices';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { apiFetch, type ApiResponse } from '@/lib/api';
import type { CompanySummary, ContactSummary, Paginated } from '@/types/crm';
import type { InvoiceLine } from '@/types/crm';
import { formatCurrency } from '@/lib/format';

type Props = {
  open: boolean;
  onClose: () => void;
  invoiceId?: string | null;
  onSaved?: (id: string) => void;
};

export function InvoiceForm({ open, onClose, invoiceId, onSaved }: Props): JSX.Element | null {
  const t = useTranslations();
  const { showToast } = useToast();
  const { taxes } = useTaxes({ enabled: open });
  const { data: existing, loading: loadingExisting } = useInvoice(invoiceId ?? undefined, { enabled: !!invoiceId && open });

  const [values, setValues] = useState<InvoiceFormValues>({
    currency: 'EUR',
    issue_date: undefined,
    due_date: undefined,
    company_id: undefined,
    contact_id: undefined,
    notes: '',
    lines: [],
  });
  const [companyInput, setCompanyInput] = useState('');
  const [contactInput, setContactInput] = useState('');

  useEffect(() => {
    if (existing) {
      setValues({
        currency: existing.currency,
        issue_date: existing.issue_date ?? undefined,
        due_date: existing.due_date ?? undefined,
        company_id: existing.company?.id ? String(existing.company.id) : undefined,
        contact_id: existing.contact?.id ? String(existing.contact.id) : undefined,
        notes: existing.notes ?? '',
        lines: (existing.lines as unknown as InvoiceLine[]) ?? [],
      });
      setCompanyInput(existing.company?.name ?? '');
      setContactInput(existing.contact?.name ?? '');
    } else if (!invoiceId) {
      // Prefill issue date = today and due date = +30 days for better UX
      const today = new Date();
      const plus30 = new Date(today.getTime());
      plus30.setDate(plus30.getDate() + 30);
      const fmt = (d: Date) => d.toISOString().slice(0, 10);
      setValues({ currency: 'EUR', issue_date: fmt(today), due_date: fmt(plus30), company_id: undefined, contact_id: undefined, notes: '', lines: [] });
    }
  }, [existing, invoiceId]);

  const [createInvoice, { isLoading: creating }] = useCreateInvoiceMutation();
  const [updateInvoice, { isLoading: updating }] = useUpdateInvoiceMutation();

  const canSubmit = useMemo(() => values.currency && values.lines.length > 0, [values.currency, values.lines.length]);

  const onSubmit = async () => {
    try {
      // Map UI values to API payload shape
      const payload: any = {
        currency: values.currency,
        issue_date: values.issue_date || undefined,
        due_date: values.due_date || undefined,
        company_id: values.company_id || null,
        contact_id: values.contact_id || null,
        notes: values.notes || null,
        lines: (values.lines ?? []).map((l, i) => ({
          product_id: (l as any).product_id || undefined,
          description: l.description,
          qty: (l as any).quantity ?? (l as any).qty ?? 1,
          unit_price: l.unit_price,
          tax_rate: taxes.find((tx) => String(tx.id) === String((l as any).tax_id || ''))?.rate ?? undefined,
          position: l.position ?? i,
        })),
      };

      if (invoiceId) {
        const inv = await updateInvoice(invoiceId, payload);
        showToast({ variant: 'success', title: t('actions.saved', { default: 'Saved' }) });
        onSaved?.(String(inv.id));
      } else {
        const inv = await createInvoice(payload);
        showToast({ variant: 'success', title: t('actions.created', { default: 'Created' }) });
        onSaved?.(String(inv.id));
      }
      onClose();
    } catch (e) {
      const err = e as Error;
      showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
    }
  };

  return (
    <Dialog
      open={open}
      onClose={() => { if (!creating && !updating) onClose(); }}
      size="full"
      title={invoiceId ? t('forms.editInvoice', { default: 'Edit Invoice' }) : t('forms.newInvoice', { default: 'New Invoice' })}
      description={t('forms.invoiceDescription', { default: 'Create or update an invoice' })}
      footer={
        <>
          <button type="button" onClick={onClose} disabled={creating || updating} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 disabled:opacity-60">{t('actions.cancel')}</button>
          <button type="button" onClick={onSubmit} disabled={!canSubmit || creating || updating} className="rounded-lg bg-gradient-to-r from-indigo-500 to-blue-500 px-4 py-2 text-xs font-semibold text-white shadow-lg disabled:opacity-60">
            {(creating || updating) ? t('loading.saving', { default: 'Saving…' }) : t('actions.save')}
          </button>
        </>
      }
    >
      <div className="space-y-6 max-h-[72vh] overflow-y-auto pr-1">
        {loadingExisting ? (
          <div className="text-sm text-slate-400">{t('loading.default')}</div>
        ) : null}
        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-400">Client (Société)</label>
            <Autocomplete
              value={companyInput}
              onChange={setCompanyInput}
              onSelect={(opt) => { setValues((v) => ({ ...v, company_id: opt.id })); setCompanyInput(opt.label); }}
              fetchOptions={async (q: string): Promise<Option[]> => {
                const res = await apiFetch<ApiResponse<Paginated<CompanySummary>>>(`/api/v1/companies?per_page=5&q=${encodeURIComponent(q)}`);
                return (res.data?.data ?? []).map((c) => ({ id: String(c.id), label: c.name }));
              }}
              placeholder={t('companies.searchPlaceholder') as string}
            />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-400">Client (Contact)</label>
            <Autocomplete
              value={contactInput}
              onChange={setContactInput}
              onSelect={async (opt) => {
                setValues((v) => ({ ...v, contact_id: opt.id }));
                setContactInput(opt.label);
                const companyId = (opt as any).data?.company_id as string | undefined;
                if (companyId && companyId !== values.company_id) {
                  try {
                    const resp = await apiFetch<ApiResponse<{ id: string; name: string }>>(`/api/v1/companies/${companyId}`);
                    setValues((v) => ({ ...v, company_id: companyId }));
                    setCompanyInput((resp as any).data?.name ?? '');
                  } catch {}
                }
              }}
              fetchOptions={async (q: string): Promise<Option[]> => {
                const qp = new URLSearchParams({ per_page: '5' });
                if (q) qp.set('q', q);
                if (values.company_id) qp.set('company_id', String(values.company_id));
                const res = await apiFetch<ApiResponse<Paginated<ContactSummary>>>(`/api/v1/contacts?${qp.toString()}`);
                return (res.data?.data ?? []).map((c) => ({ id: String(c.id), label: `${c.first_name} ${c.last_name}`, data: { company_id: c.company_id ?? undefined } } as any));
              }}
              placeholder={t('contacts.searchPlaceholder', { default: 'Search contact' }) as string}
            />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.currency', { default: 'Currency' })}</label>
            <input value={values.currency} onChange={(e) => setValues((v) => ({ ...v, currency: e.target.value }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.issueDate', { default: 'Issue date' })}</label>
            <input
              type="date"
              value={values.issue_date ?? ''}
              onChange={(e) => {
                const nextIssue = e.target.value || null;
                // If due_date is empty or before issue_date, set +30 days default
                let nextDue = values.due_date ?? '';
                try {
                  if (nextIssue) {
                    const idate = new Date(nextIssue);
                    if (!nextDue) {
                      const d = new Date(idate.getTime());
                      d.setDate(d.getDate() + 30);
                      nextDue = d.toISOString().slice(0, 10);
                    } else if (new Date(nextDue) < idate) {
                      const d = new Date(idate.getTime());
                      d.setDate(d.getDate() + 30);
                      nextDue = d.toISOString().slice(0, 10);
                    }
                  }
                } catch {}
                setValues((v) => ({ ...v, issue_date: nextIssue, due_date: nextDue }));
              }}
              className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
            />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.dueDate', { default: 'Due date' })}</label>
            <input type="date" value={values.due_date ?? ''} onChange={(e) => setValues((v) => ({ ...v, due_date: e.target.value || null }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
          </div>
          <div className="md:col-span-2">
            <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.notes', { default: 'Notes' })}</label>
            <textarea value={values.notes ?? ''} onChange={(e) => setValues((v) => ({ ...v, notes: e.target.value }))} rows={3} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
          </div>
        </div>

        <div>
          <label className="mb-2 block text-xs font-medium text-slate-400">{t('forms.items', { default: 'Items' })}</label>
          {/* Reuse quote line items for invoices; types are compatible */}
          <QuoteLineItems lines={values.lines as unknown as any[]} taxes={taxes} onChange={(next) => setValues((v) => ({ ...v, lines: next as unknown as InvoiceLine[] }))} />
        </div>

        <Totals lines={values.lines} currency={values.currency} />

        <div className="rounded-xl border border-slate-800 bg-slate-900/30 p-4">
          <h3 className="mb-3 text-sm font-semibold uppercase tracking-widest text-slate-400">{t('forms.billingAddress', { default: 'Billing address' })}</h3>
          <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.address1', { default: 'Address line 1' })}</label>
              <input value={(values.billing_json as any)?.address_line1 ?? ''} onChange={(e) => setValues((v) => ({ ...v, billing_json: { ...(v.billing_json ?? {}), address_line1: e.target.value } }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.address2', { default: 'Address line 2' })}</label>
              <input value={(values.billing_json as any)?.address_line2 ?? ''} onChange={(e) => setValues((v) => ({ ...v, billing_json: { ...(v.billing_json ?? {}), address_line2: e.target.value } }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.city', { default: 'City' })}</label>
              <input value={(values.billing_json as any)?.city ?? ''} onChange={(e) => setValues((v) => ({ ...v, billing_json: { ...(v.billing_json ?? {}), city: e.target.value } }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.postalCode', { default: 'Postal code' })}</label>
              <input value={(values.billing_json as any)?.postal_code ?? ''} onChange={(e) => setValues((v) => ({ ...v, billing_json: { ...(v.billing_json ?? {}), postal_code: e.target.value } }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.region', { default: 'Region/State' })}</label>
              <input value={(values.billing_json as any)?.region ?? ''} onChange={(e) => setValues((v) => ({ ...v, billing_json: { ...(v.billing_json ?? {}), region: e.target.value } }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.country', { default: 'Country (ISO)' })}</label>
              <input value={(values.billing_json as any)?.country ?? ''} onChange={(e) => setValues((v) => ({ ...v, billing_json: { ...(v.billing_json ?? {}), country: e.target.value } }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
          </div>
        </div>
      </div>
    </Dialog>
  );
}

function Totals({ lines, currency }: { lines: InvoiceLine[]; currency: string }) {
  // Lightweight totals computation mirroring hook, avoids reimport to keep bundle tidy
  const totals = useMemo(() => {
    let subtotal = 0;
    let tax_total = 0;
    for (const l of lines) {
      const qty = Number(l.quantity || 0);
      const price = Number(l.unit_price || 0);
      const base = qty * price;
      let discount = 0;
      if (l.discount_type === 'amount') discount = Number(l.discount_value || 0);
      else if (l.discount_type === 'percent') discount = base * (Number(l.discount_value || 0) / 100);
      const lineSubtotal = Math.max(0, base - discount);
      subtotal += lineSubtotal;
      // Tax display only; actual tax may be recomputed server-side with rates
    }
    const grand_total = subtotal + tax_total;
    return { subtotal, tax_total, grand_total };
  }, [lines]);

  return (
    <div className="flex justify-end">
      <div className="w-full max-w-sm rounded-xl border border-slate-800 bg-slate-900/40 p-3 text-sm text-slate-200">
        <div className="flex items-center justify-between py-1"><span className="text-slate-400">Subtotal</span><span>{formatCurrency(totals.subtotal, currency)}</span></div>
        <div className="flex items-center justify-between py-1"><span className="text-slate-400">Tax</span><span>{formatCurrency(totals.tax_total, currency)}</span></div>
        <div className="mt-1 border-t border-slate-800 pt-2 text-base font-semibold text-slate-100 flex items-center justify-between">
          <span>Total</span>
          <span>{formatCurrency(totals.grand_total, currency)}</span>
        </div>
      </div>
    </div>
  );
}
