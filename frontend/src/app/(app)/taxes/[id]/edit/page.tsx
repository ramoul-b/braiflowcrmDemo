'use client';

import { useEffect, useMemo, useState } from 'react';
import { useRouter, useParams } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { TaxFormValues, getTax, updateTax } from '@/hooks/use-taxes';
import { useToast } from '@/hooks/use-toast';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';

export default function EditTaxPage(): JSX.Element | null {
  const router = useRouter();
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const { status, initialised } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState<TaxFormValues>({ name: '', code: '', rate: 0, active: true });
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const [loading, setLoading] = useState(true);

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);

  useEffect(() => {
    let cancel = false;
    const run = async () => {
      try {
        const tx = await getTax(id);
        if (cancel) return;
        setFormState({ name: tx.name, code: tx.code, rate: Number(tx.rate||0), active: !!tx.active });
      } finally { if (!cancel) setLoading(false); }
    };
    if (status === 'authenticated' && id) void run();
    return () => { cancel = true; };
  }, [id, status]);

  const canSubmit = useMemo(() => !!formState.name.trim() && !!formState.code.trim(), [formState.name, formState.code]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value, type, checked } = e.target as HTMLInputElement;
    setFormState((s) => {
      if (name === 'rate') return { ...s, rate: value === '' ? 0 : Number(value) };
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
      const payload: TaxFormValues = { name: formState.name.trim(), code: formState.code.trim(), rate: Number(formState.rate||0), active: !!formState.active };
      await updateTax(id, payload);
      showToast({ variant: 'success', title: t('toast.saved', { default: 'Saved' }) });
      router.replace('/taxes');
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
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('actions.edit')} {t('forms.tax', { default: 'Tax' })}</h1>
      </header>
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form className="space-y-6" onSubmit={handleSubmit} noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.name')}</label>
              <input name="name" value={formState.name} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none ${fieldErrors.name ? 'border-red-600' : 'border-slate-800'}`} required />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.code', { default: 'Code' })}</label>
              <input name="code" value={formState.code} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none ${fieldErrors.code ? 'border-red-600' : 'border-slate-800'}`} required />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.rate', { default: 'Rate' })} %</label>
              <input name="rate" value={formState.rate ?? 0} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none" placeholder="0" />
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
