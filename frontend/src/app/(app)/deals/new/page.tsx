'use client';

import { useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { DealFormValues, createDeal, usePipelines } from '@/hooks/use-deals';
import { useToast } from '@/hooks/use-toast';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { searchDirectoryUsers } from '@/hooks/use-users';
import { useTeamsList } from '@/hooks/use-teams';
import { ApiResponse, apiFetch } from '@/lib/api';
import type { Paginated } from '@/types/crm';

export default function NewDealPage(): JSX.Element | null {
  const router = useRouter();
  const { status, initialised } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState<DealFormValues>({ name: '', pipeline_id: '', stage_id: '', amount: 0, currency: '' });
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const { pipelines } = usePipelines({ enabled: status === 'authenticated' });
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [ownerDisplay, setOwnerDisplay] = useState('');
  const [companyInput, setCompanyInput] = useState('');

  useEffect(() => {
    if (!formState.pipeline_id && pipelines.length > 0) {
      const first = pipelines[0];
      setFormState((s) => ({ ...s, pipeline_id: first.id, stage_id: first.stages?.[0]?.id ?? '' }));
    }
  }, [formState.pipeline_id, pipelines]);

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);

  const canSubmit = useMemo(() => !!formState.name.trim() && !!formState.stage_id.trim() && !!formState.pipeline_id.trim(), [formState.name, formState.pipeline_id, formState.stage_id]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target;
    setFormState((s) => {
      if (name === 'amount') return { ...s, amount: value === '' ? 0 : Number(value) };
      if (name === 'owner_id') return { ...s, owner_id: value ? Number(value) : null };
      if (name === 'pipeline_id') {
        const nextPipelineId = value;
        const nextPipeline = pipelines.find((p) => p.id === nextPipelineId);
        const nextStageId = nextPipeline?.stages?.[0]?.id ?? '';
        return { ...s, pipeline_id: nextPipelineId, stage_id: nextStageId } as typeof s;
      }
      return { ...s, [name]: value } as typeof s;
    });
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;
    setSubmitting(true); setFieldErrors({});
    try {
      const payload: DealFormValues = {
        name: formState.name.trim(),
        pipeline_id: formState.pipeline_id,
        stage_id: formState.stage_id,
        amount: Number(formState.amount ?? 0),
        currency: formState.currency.trim(),
        owner_id: formState.owner_id ?? null,
        team_id: formState.team_id ? formState.team_id : null,
        company_id: formState.company_id ? formState.company_id : null,
        contact_id: formState.contact_id ? formState.contact_id : null,
      };
      await createDeal(payload);
      showToast({ variant: 'success', title: t('deals.create.success.title'), description: t('deals.create.success.desc') });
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

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span></div>
    );
  }
  if (status !== 'authenticated') return null;

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('deals.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('deals.new')}</h1>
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
              <select name="pipeline_id" value={formState.pipeline_id} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none ${fieldErrors.pipeline_id ? 'border-red-600' : 'border-slate-800'}`} required>
                <option value="" disabled>{t('placeholders.pipelineId', { default: 'Pipeline' })}</option>
                {pipelines.map((p) => (
                  <option key={p.id} value={p.id}>{p.name}</option>
                ))}
              </select>
              {fieldErrors.pipeline_id && <p className="mt-1 text-xs text-red-400">{fieldErrors.pipeline_id}</p>}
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
                placeholder={t('forms.owner_id', { default: 'Owner' }) as string}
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
                  const resp = await apiFetch<ApiResponse<Paginated<any>>>(`/api/v1/companies?per_page=5&q=${encodeURIComponent(q)}`);
                  const items = (resp.data?.data ?? []) as Array<{ id: string; name: string }>;
                  return items.map((c) => ({ id: String(c.id), label: c.name }));
                }}
                placeholder={t('companies.searchPlaceholder', { default: 'Search company' }) as string}
              />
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
