'use client';

import { useEffect, useMemo, useState } from 'react';
import { useRouter, useParams } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { ProductFormValues, getProduct, updateProduct } from '@/hooks/use-products';
import { useTaxes } from '@/hooks/use-taxes';
import { useToast } from '@/hooks/use-toast';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';

export default function EditProductPage(): JSX.Element | null {
  const router = useRouter();
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const { status, initialised } = useAuth();
  const { taxes } = useTaxes({ enabled: status === 'authenticated' });
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState<ProductFormValues>({ sku: '', name: '', unit_price: 0, active: true, tax_id: '' });
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const [loading, setLoading] = useState(true);

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);

  useEffect(() => {
    let cancel = false;
    const run = async () => {
      try {
        const p = await getProduct(id);
        if (cancel) return;
        setFormState({ sku: p.sku, name: p.name, unit_price: Number(p.unit_price||0), active: !!p.active, tax_id: p.tax_id ?? '' });
      } finally { if (!cancel) setLoading(false); }
    };
    if (status === 'authenticated' && id) void run();
    return () => { cancel = true; };
  }, [id, status]);

  const canSubmit = useMemo(() => !!formState.sku.trim() && !!formState.name.trim(), [formState.name, formState.sku]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value, type, checked } = e.target as HTMLInputElement;
    setFormState((s) => {
      if (name === 'unit_price') return { ...s, unit_price: value === '' ? 0 : Number(value) };
      if (type === 'checkbox') return { ...s, [name]: checked } as typeof s;
      return { ...s, [name]: value } as typeof s;
    });
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;
    setSubmitting(true); setFieldErrors({});
    try {
      const payload: ProductFormValues = {
        sku: formState.sku.trim(),
        name: formState.name.trim(),
        unit_price: Number(formState.unit_price || 0),
        active: !!formState.active,
        tax_id: formState.tax_id ? formState.tax_id : null,
      };
      await updateProduct(id, payload);
      showToast({ variant: 'success', title: t('toast.saved', { default: 'Saved' }) });
      router.replace('/products');
    } catch (error) {
      if (error instanceof ApiError) {
        if (error.status === 422) setFieldErrors(normalizeFieldErrors(error.errors));
        else showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error.message });
      } else {
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: t('toast.unexpected.desc') });
      }
    } finally { setSubmitting(false); }
  };

  if (!initialised || status === 'loading' || loading) return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.catalog', { default: 'Catalog' })}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('actions.edit')} {t('nav.products', { default: 'Product' })}</h1>
      </header>
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form className="space-y-6" onSubmit={handleSubmit} noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">SKU</label>
              <input name="sku" value={formState.sku} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none ${fieldErrors.sku ? 'border-red-600' : 'border-slate-800'}`} required />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.name')}</label>
              <input name="name" value={formState.name} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none ${fieldErrors.name ? 'border-red-600' : 'border-slate-800'}`} required />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.price',{ default:'Price' })}</label>
              <input name="unit_price" value={formState.unit_price ?? 0} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none" placeholder="0" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.tax', { default: 'Tax' })}</label>
              <select name="tax_id" value={formState.tax_id ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none">
                <option value="">{t('filters.none', { default:'None' })}</option>
                {taxes.map((tx) => (<option key={tx.id} value={tx.id}>{tx.name} ({tx.rate}%)</option>))}
              </select>
            </div>
            <div className="flex items-center gap-2">
              <input id="active" name="active" type="checkbox" checked={!!formState.active} onChange={handleChange} className="h-4 w-4" />
              <label htmlFor="active" className="text-sm text-slate-200">{t('forms.active',{ default:'Active' })}</label>
            </div>
          </div>
          <div className="flex items-center justify-end gap-2">
            <button type="button" onClick={() => router.back()} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50">{t('actions.cancel')}</button>
            <button type="submit" disabled={!canSubmit || submitting} className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-60">{submitting ? `${t('actions.save')}…` : t('actions.save')}</button>
          </div>
        </form>
      </section>
    </div>
  );
}
