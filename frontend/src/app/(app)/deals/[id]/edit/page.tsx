'use client';

import { useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { DealFormValues, updateDeal, useDeal, usePipelines } from '@/hooks/use-deals';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { useTeamsList } from '@/hooks/use-teams';
import { searchDirectoryUsers } from '@/hooks/use-users';
import { apiFetch, type ApiResponse } from '@/lib/api';
import type { Company, CompanySummary, Paginated } from '@/types/crm';
import { useToast } from '@/hooks/use-toast';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';
import { ActivitiesWidget } from '@/components/activities-widget';

export default function EditDealPage(): JSX.Element | null {
  const router = useRouter();
  const params = useParams<{ id: string }>();
  const id = params?.id;
  const { status, initialised } = useAuth();
  const { data, loading, error } = useDeal(id, { enabled: status === 'authenticated' });
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState<DealFormValues>({ name: '', pipeline_id: '', stage_id: '', amount: 0, currency: '' });
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const { pipelines } = usePipelines({ enabled: status === 'authenticated' });
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [ownerDisplay, setOwnerDisplay] = useState('');
  const [companyInput, setCompanyInput] = useState('');

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);

  useEffect(() => {
    if (data) {
      setFormState({
        name: data.name ?? '',
        pipeline_id: data.pipeline_id ?? '',
        stage_id: data.stage_id,
        amount: data.amount != null ? Number(data.amount) : 0,
        currency: data.currency ?? '',
        owner_id: data.owner ? (Number(data.owner.id) || null) : null,
      });
      setOwnerDisplay(data.owner?.name ?? '');
    }
  }, [data]);

  useEffect(() => {
    // If pipeline is set but its stage is not in the list, default to first stage
    if (formState.pipeline_id) {
      const p = pipelines.find((x) => x.id === formState.pipeline_id);
      if (p) {
        const hasStage = p.stages?.some((s) => s.id === formState.stage_id);
        if (!hasStage) {
          setFormState((s) => ({ ...s, stage_id: p.stages?.[0]?.id ?? '' }));
        }
      }
    }
  }, [formState.pipeline_id, formState.stage_id, pipelines]);

  const canSubmit = useMemo(() => !!formState.name.trim() && !!formState.stage_id.trim(), [formState.name, formState.stage_id]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target;
    setFormState((s) => {
      if (name === 'amount') return { ...s, amount: value === '' ? 0 : Number(value) };
      if (name === 'owner_id') return { ...s, owner_id: value ? Number(value) : null };
      if (name === 'pipeline_id') {
        const nextPipelineId = value;
        const p = pipelines.find((x) => x.id === nextPipelineId);
        const nextStageId = p?.stages?.[0]?.id ?? '';
        return { ...s, pipeline_id: nextPipelineId, stage_id: nextStageId } as typeof s;
      }
      return { ...s, [name]: value } as typeof s;
    });
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault(); if (!id || submitting) return;
    setSubmitting(true); setFieldErrors({});
    try {
      const payload: DealFormValues = {
        name: formState.name.trim(),
        pipeline_id: formState.pipeline_id || '',
        stage_id: formState.stage_id,
        amount: Number(formState.amount ?? 0),
        currency: formState.currency.trim(),
        owner_id: formState.owner_id ?? null,
        team_id: formState.team_id ? formState.team_id : null,
        company_id: formState.company_id ? formState.company_id : null,
        contact_id: formState.contact_id ? formState.contact_id : null,
      };
      await updateDeal(id, payload);
      showToast({ variant: 'success', title: t('deals.update.success.title'), description: t('deals.update.success.desc') });
      router.replace('/deals');
    } catch (error) {
      if (error instanceof ApiError) {
        if (error.status === 422) setFieldErrors(normalizeFieldErrors(error.errors));
        else showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error.message });
      } else {
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: t('toast.unexpected.desc') });
      }
    } finally { setSubmitting(false); }
  };

  if (!initialised || status === 'loading' || loading) {
    return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span></div>);
  }
  if (status !== 'authenticated') return null;
  if (error) {
    return (<div className="mx-auto max-w-3xl rounded-2xl border border-red-900/40 bg-red-900/10 p-6 text-red-200">{t('errors.generic')}: {error.message}</div>);
  }

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('deals.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('actions.edit')} {t('deals.singular')}</h1>
      </header>
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form className="space-y-6" onSubmit={handleSubmit} noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.name')}</label>
              <input name="name" value={formState.name} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${fieldErrors.name ? 'border-red-600' : 'border-slate-800'}`} required />
              {fieldErrors.name && <p className="mt-1 text-xs text-red-400">{fieldErrors.name}</p>}
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.stage')}</label>
              <select name="stage_id" value={formState.stage_id} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none ${fieldErrors.stage_id ? 'border-red-600' : 'border-slate-800'}`} required>
                <option value="" disabled>{t('placeholders.stageId')}</option>
                {(pipelines.find((p) => p.id === formState.pipeline_id)?.stages ?? []).map((s) => (
                  <option key={s.id} value={s.id}>{s.name}</option>
                ))}
              </select>
              {fieldErrors.stage_id && <p className="mt-1 text-xs text-red-400">{fieldErrors.stage_id}</p>}
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">Pipeline</label>
              <select name="pipeline_id" value={formState.pipeline_id} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none ${fieldErrors.pipeline_id ? 'border-red-600' : 'border-slate-800'}`}>
                <option value="" disabled>{t('placeholders.pipelineId', { default: 'Pipeline' })}</option>
                {pipelines.map((p) => (
                  <option key={p.id} value={p.id}>{p.name}</option>
                ))}
              </select>
            </div>
          </div>
          <div className="grid gap-4 sm:grid-cols-3">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.value')}</label>
              <input name="amount" value={formState.amount ?? 0} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none" placeholder="0" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.currency')}</label>
              <input name="currency" value={formState.currency ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none" placeholder="EUR" />
            </div>
          </div>
          <div className="grid gap-4 sm:grid-cols-3">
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
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.company')}</label>
              <Autocomplete
                value={companyInput}
                onChange={(val) => {
                  setCompanyInput(val);
                  if (val === '') setFormState((s) => ({ ...s, company_id: '' }));
                }}
                onSelect={(opt) => { setFormState((s) => ({ ...s, company_id: opt.id })); setCompanyInput(opt.label); }}
                fetchOptions={async (q: string): Promise<Option[]> => {
                  const resp = await apiFetch<ApiResponse<Paginated<CompanySummary>>>(`/api/v1/companies?per_page=5&q=${encodeURIComponent(q)}`);
                  const items = resp.data?.data ?? [];
                  return items.map((c) => ({ id: String(c.id), label: c.name }));
                }}
                placeholder={t('companies.searchPlaceholder') as string}
              />
            </div>
          </div>
          <div className="flex items-center justify-end gap-2">
            <button type="button" onClick={() => router.back()} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50">{t('actions.cancel')}</button>
            <button type="submit" disabled={!canSubmit || submitting} className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg:white disabled:cursor-not-allowed disabled:opacity-60">{submitting ? `${t('actions.save')}…` : t('actions.save')}</button>
          </div>
        </form>
      </section>
      <ActivitiesWidget subjectType="deal" subjectId={id as string} />
    </div>
  );
}
