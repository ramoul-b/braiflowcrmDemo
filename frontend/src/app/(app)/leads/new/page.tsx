'use client';

import { useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { LeadFormValues, createLead } from '@/hooks/use-leads';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { ApiError, normalizeFieldErrors } from '@/lib/api';

const STATUSES = ['new', 'contacted', 'qualified', 'disqualified'] as const;

const INITIAL_STATE: LeadFormValues = {
  name: '',
  status: 'new',
  source: '',
  score: null,
  amount: null,
  currency: '',
  expected_close_date: '',
  team_id: '',
  owner_id: null,
};

export default function NewLeadPage(): JSX.Element | null {
  const router = useRouter();
  const { status, initialised } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState(INITIAL_STATE);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  const canSubmit = useMemo(() => {
    if (!formState.name.trim()) return false;
    if (formState.score != null && (formState.score < 0 || formState.score > 100)) return false;
    return true;
  }, [formState.name, formState.score]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target;
    setFormState((s) => {
      if (name === 'score') {
        return { ...s, score: value === '' ? null : Number(value) };
      }
      if (name === 'amount') {
        return { ...s, amount: value === '' ? null : Number(value) };
      }
      if (name === 'owner_id') {
        return { ...s, owner_id: value ? Number(value) : null };
      }
      return { ...s, [name]: value } as typeof s;
    });
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;

    setSubmitting(true);
    setFieldErrors({});

    const payload: LeadFormValues = {
      name: formState.name.trim(),
      status: formState.status,
      source: formState.source ? formState.source.trim() : null,
      score: formState.score ?? null,
      amount: formState.amount ?? null,
      currency: formState.currency ? formState.currency.trim() : null,
      expected_close_date: formState.expected_close_date ? formState.expected_close_date : null,
      team_id: formState.team_id ? formState.team_id : null,
      owner_id: formState.owner_id ?? null,
    };

    try {
      await createLead(payload);
      showToast({ variant: 'success', title: t('leads.create.success.title', { default: 'Lead created' }), description: t('leads.create.success.desc', { default: 'The lead has been added.' }) });
      router.replace('/leads');
    } catch (error) {
      if (error instanceof ApiError) {
        if (error.status === 422) {
          setFieldErrors(normalizeFieldErrors(error.errors));
        } else {
          showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error.message });
        }
      } else {
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: t('toast.unexpected.desc') });
      }
    } finally {
      setSubmitting(false);
    }
  };

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }

  if (status !== 'authenticated') {
    return null;
  }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('leads.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('leads.new')}</h1>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form className="space-y-6" onSubmit={handleSubmit} noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="sm:col-span-2">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.name')}</label>
              <input
                name="name"
                value={formState.name}
                onChange={handleChange}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  fieldErrors.name ? 'border-red-600' : 'border-slate-800'
                }`}
                required
              />
              {fieldErrors.name && <p className="mt-1 text-xs text-red-400">{fieldErrors.name}</p>}
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.status')}</label>
              <select
                name="status"
                value={formState.status ?? 'new'}
                onChange={handleChange}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none"
              >
                {STATUSES.map((s) => (
                  <option key={s} value={s} className="capitalize">
                    {t(`leads.status.${s}`)}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.source')}</label>
              <input
                name="source"
                value={formState.source ?? ''}
                onChange={handleChange}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                placeholder={t('placeholders.leadSource')}
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.score')}</label>
              <input
                name="score"
                type="number"
                min={0}
                max={100}
                value={formState.score ?? ''}
                onChange={handleChange}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  fieldErrors.score ? 'border-red-600' : 'border-slate-800'
                }`}
                placeholder="80"
              />
              {fieldErrors.score && <p className="mt-1 text-xs text-red-400">{fieldErrors.score}</p>}
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('tables.amount')}</label>
              <input
                name="amount"
                type="number"
                value={formState.amount ?? ''}
                onChange={handleChange}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                placeholder="12000"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.currency')}</label>
              <input
                name="currency"
                value={formState.currency ?? ''}
                onChange={handleChange}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                placeholder="EUR"
              />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.expected_close_date')}</label>
              <input
                name="expected_close_date"
                type="date"
                value={formState.expected_close_date ?? ''}
                onChange={handleChange}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none"
              />
            </div>
            <div className="grid grid-cols-2 gap-4 sm:col-span-2">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.team_id')}</label>
                <input
                  name="team_id"
                  value={formState.team_id ?? ''}
                  onChange={handleChange}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                  placeholder={t('placeholders.teamId')}
                />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.owner_id')}</label>
                <input
                  name="owner_id"
                  value={formState.owner_id ?? ''}
                  onChange={handleChange}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                  placeholder={t('placeholders.ownerId')}
                />
              </div>
            </div>

          </div>

          <div className="flex items-center justify-end gap-2 pt-2">
            <button
              type="button"
              onClick={() => router.back()}
              className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50"
            >
              {t('actions.cancel')}
            </button>
            <button
              type="submit"
              disabled={!canSubmit || submitting}
              className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-60"
            >
              {submitting ? `${t('actions.create')}…` : t('actions.create')}
            </button>
          </div>
        </form>
      </section>
    </div>
  );
}
