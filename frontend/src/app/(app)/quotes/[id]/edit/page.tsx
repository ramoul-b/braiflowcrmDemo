'use client';

import { useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useTaxes } from '@/hooks/use-taxes';
import { QuoteFormValues, useQuote, updateQuote, useQuoteTotals } from '@/hooks/use-quotes';
import { useToast } from '@/hooks/use-toast';
import { ApiError, apiFetch, type ApiResponse, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';
import { QuoteLineItems } from '@/components/quote-line-items';
import type { CompanySummary, ContactSummary, Paginated, QuoteLine } from '@/types/crm';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { formatCurrency } from '@/lib/format';
import { searchDirectoryUsers } from '@/hooks/use-users';
import { useTeamsList } from '@/hooks/use-teams';

export default function EditQuotePage(): JSX.Element | null {
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const router = useRouter();
  const { status, initialised, user } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();
  const { taxes } = useTaxes({ enabled: status === 'authenticated' });
  const { data, loading } = useQuote(id, { enabled: status === 'authenticated' && !!id });

  const [companyInput, setCompanyInput] = useState('');
  const [contactInput, setContactInput] = useState('');
  const [ownerDisplay, setOwnerDisplay] = useState('');
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [formLines, setFormLines] = useState<QuoteLine[]>([]);
  const [currency, setCurrency] = useState('EUR');
  const [globalDiscount, setGlobalDiscount] = useState<number>(0);
  const [globalDiscountType, setGlobalDiscountType] = useState<'amount' | 'percent'>('amount');

  useEffect(() => {
    if (data) {
      // Map legacy 'name' to 'description' if present
      setFormLines((data.lines ?? []).map((l: any, i) => ({ ...l, description: (l.description ?? l.name ?? ''), position: i })) as any);
      setCurrency(data.currency || user?.account?.currency || 'EUR');
      setOwnerDisplay(data.owner?.name ?? '');
      const disc = (data as any).discount;
      if (disc && typeof disc === 'object') {
        setGlobalDiscountType((disc as any).type === 'percent' ? 'percent' : 'amount');
        setGlobalDiscount(Number((disc as any).value || 0));
      } else {
        setGlobalDiscount(0);
        setGlobalDiscountType('amount');
      }
    }
  }, [data, user?.account?.currency]);

  const totals = useQuoteTotals(formLines, taxes);

  const [formState, setFormState] = useState<QuoteFormValues>({
    currency: currency,
    issue_date: '',
    due_date: '',
    company_id: '',
    contact_id: '',
    notes: '',
    lines: formLines,
    owner_id: (user?.id != null && !Number.isNaN(Number(user.id))) ? Number(user.id) : null,
    team_id: user?.team?.id ?? null,
    account_id: String(user?.account?.id ?? ''),
  });
  useEffect(() => { setFormState((s) => ({ ...s, currency })); }, [currency]);
  useEffect(() => { setFormState((s) => ({ ...s, lines: formLines })); }, [formLines]);
  useEffect(() => {
    if (data) {
      setFormState((s) => ({
        ...s,
        issue_date: (data.issue_date ?? '') as any,
        due_date: (data.due_date ?? '') as any,
        company_id: (data.company?.id as any) ?? '',
        contact_id: (data.contact?.id as any) ?? '',
        notes: data.notes ?? '',
      }));
      setCompanyInput(data.company?.name ?? '');
      setContactInput(data.contact?.name ?? '');
    }
  }, [data]);

  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);

  const canSubmit = useMemo(() => formLines.length > 0, [formLines]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target;
    setFormState((s) => ({ ...s, [name]: value } as typeof s));
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
  };

  const fetchCompanyOptions = async (q: string): Promise<Option[]> => {
    const response = await apiFetch<ApiResponse<Paginated<CompanySummary>>>(`/api/v1/companies?per_page=5&q=${encodeURIComponent(q)}`);
    const items = response.data?.data ?? [];
    return items.map((c) => ({ id: String(c.id), label: c.name }));
  };
  const fetchContactOptions = async (q: string): Promise<Option[]> => {
    const qp = new URLSearchParams({ per_page: '5' });
    if (q) qp.set('q', q);
    if (formState.company_id) qp.set('company_id', String(formState.company_id));
    const response = await apiFetch<ApiResponse<Paginated<ContactSummary>>>(`/api/v1/contacts?${qp.toString()}`);
    const items = response.data?.data ?? [];
    return items.map((c) => ({ id: String(c.id), label: `${c.first_name} ${c.last_name}`, data: { company_id: c.company_id ?? undefined } } as any));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;
    setSubmitting(true); setFieldErrors({});
    try {
      const payload: QuoteFormValues = {
        ...formState,
        currency: (formState.currency || currency || 'EUR'),
        issue_date: formState.issue_date || null,
        due_date: formState.due_date || null,
        company_id: formState.company_id || null,
        contact_id: formState.contact_id || null,
        notes: formState.notes || null,
        lines: formLines.map((l, i) => ({ ...l, position: i })),
        custom_json: {
          discount: globalDiscount > 0 ? { type: globalDiscountType, value: globalDiscount } : undefined,
        },
      };
      await updateQuote(id, payload);
      showToast({ variant: 'success', title: t('toast.saved', { default: 'Saved' }) });
      router.replace(`/quotes/${id}`);
    } catch (error) {
      if (error instanceof ApiError) {
        if (error.status === 422) setFieldErrors(normalizeFieldErrors(error.errors));
        else showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error.message });
      } else {
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: t('toast.unexpected.desc') });
      }
    } finally { setSubmitting(false); }
  };

  if (!initialised || status === 'loading' || loading || !data) return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Sales</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('actions.edit')} {t('nav.quotes', { default: 'Quote' })} {data.number}</h1>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form className="space-y-6" onSubmit={handleSubmit} noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">Client (Société)</label>
              <Autocomplete value={companyInput} onChange={(v) => setCompanyInput(v)} onSelect={(opt) => { setFormState((s) => ({ ...s, company_id: opt.id })); setCompanyInput(opt.label); }} fetchOptions={fetchCompanyOptions} placeholder={t('companies.searchPlaceholder')} />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">Client (Contact)</label>
              <Autocomplete
                value={contactInput}
                onChange={(v) => setContactInput(v)}
                onSelect={async (opt) => {
                  setFormState((s) => ({ ...s, contact_id: opt.id }));
                  setContactInput(opt.label);
                  const companyId = (opt as any).data?.company_id as string | undefined;
                  if (companyId && companyId !== formState.company_id) {
                    try {
                      const resp = await apiFetch<ApiResponse<{ id: string; name: string }>>(`/api/v1/companies/${companyId}`);
                      setFormState((s) => ({ ...s, company_id: companyId }));
                      setCompanyInput((resp as any).data?.name ?? '');
                    } catch {}
                  }
                }}
                fetchOptions={fetchContactOptions}
                placeholder={t('contacts.searchPlaceholder',{ default:'Search contact' })}
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">Devise</label>
              <input name="currency" value={formState.currency} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder="EUR" />
            </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">Date</label>
              <input type="date" name="issue_date" value={formState.issue_date ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">Échéance</label>
              <input type="date" name="due_date" value={formState.due_date ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.owner_id', { default: 'Owner' })}</label>
              <Autocomplete
                value={ownerDisplay}
                onChange={(v) => setOwnerDisplay(v)}
                onSelect={(opt) => { setFormState((s) => ({ ...s, owner_id: Number(opt.id) || null })); setOwnerDisplay(opt.label); }}
                fetchOptions={async (q: string): Promise<Option[]> => {
                  const res = await searchDirectoryUsers(q || '', 8);
                  return res.items.map((u) => ({ id: String(u.id), label: `${u.name} <${u.email}>` }));
                }}
                placeholder={t('search.placeholder', { default: 'Search' }) as string}
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.team_id', { default: 'Team' })}</label>
              <select name="team_id" value={formState.team_id ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
                <option value="">—</option>
                {teams.map((tm) => (<option key={tm.id} value={tm.id}>{tm.name}</option>))}
              </select>
            </div>
          </div>
          </div>

          <div className="space-y-4">
            <h2 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('forms.items', { default: 'Items' })}</h2>
            <QuoteLineItems lines={formLines} onChange={setFormLines} taxes={taxes} />
          </div>

          <div className="grid gap-4 sm:grid-cols-3">
            <div className="sm:col-span-2">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.notes',{ default:'Notes' })}</label>
              <textarea name="notes" value={formState.notes ?? ''} onChange={handleChange} className="h-24 w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div className="rounded-xl border border-slate-800 bg-slate-900/30 p-4">
              {(() => {
                const subtotalBefore = totals.subtotal;
                const rawValue = Math.max(globalDiscount || 0, 0);
                let discountAmount = 0;
                if (globalDiscountType === 'percent') {
                  discountAmount = subtotalBefore * (rawValue / 100);
                } else {
                  discountAmount = rawValue;
                }
                discountAmount = Math.min(discountAmount, subtotalBefore || 0);
                const subtotalAfter = subtotalBefore - discountAmount;
                const taxAfter = subtotalBefore > 0 ? totals.tax_total * (subtotalAfter / subtotalBefore) : 0;
                const totalTtc = subtotalAfter + taxAfter;
                return (
                  <>
                    <div className="flex items-center justify-between text-sm">
                      <span className="text-slate-400">{t('quotes.subtotalBeforeDiscount', { default: 'Subtotal (before discount)' })}</span>
                      <span className="text-slate-100">{formatCurrency(subtotalBefore, formState.currency)}</span>
                    </div>
                    <div className="mt-1 flex items-center justify-between text-sm">
                      <span className="text-slate-400">{t('forms.discount', { default: 'Discount' })}</span>
                      <div className="flex items-center gap-2">
                        <select
                          value={globalDiscountType}
                          onChange={(e) => setGlobalDiscountType(e.target.value as 'amount' | 'percent')}
                          className="w-24 rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-xs text-slate-100"
                        >
                          <option value="amount">{t('tables.amount', { default: 'Amount' })}</option>
                          <option value="percent">%</option>
                        </select>
                        <input
                          type="number"
                          value={globalDiscount}
                          onChange={(e) => setGlobalDiscount(Number(e.target.value || 0))}
                          className="w-28 rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-xs text-slate-100 text-right"
                        />
                      </div>
                    </div>
                    <div className="mt-1 flex items-center justify-between text-sm">
                      <span className="text-slate-400">{t('quotes.subtotalAfterDiscount', { default: 'Subtotal after discount (HT)' })}</span>
                      <span className="text-slate-100">{formatCurrency(subtotalAfter, formState.currency)}</span>
                    </div>
                    <div className="mt-1 flex items-center justify-between text-sm">
                      <span className="text-slate-400">{t('forms.tax', { default: 'Tax' })}</span>
                      <span className="text-slate-100">{formatCurrency(taxAfter, formState.currency)}</span>
                    </div>
                    <div className="mt-2 border-t border-slate-800 pt-2 text-sm font-semibold text-slate-100">
                      <div className="flex items-center justify-between">
                        <span>{t('forms.total', { default: 'Total (TTC)' })}</span>
                        <span>{formatCurrency(totalTtc, formState.currency)}</span>
                      </div>
                    </div>
                  </>
                );
              })()}
            </div>
          </div>

          <div className="flex items-center justify-end gap-2 pt-2">
            <button type="button" onClick={() => router.back()} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50">{t('actions.cancel')}</button>
            <button type="submit" disabled={!canSubmit || submitting} className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-60">{submitting ? `${t('actions.save')}…` : t('actions.save')}</button>
          </div>
        </form>
      </section>
    </div>
  );
}
