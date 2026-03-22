'use client';

import { useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { ContactFormValues, updateContact, useContact, deleteContact } from '@/hooks/use-contacts';
import { useToast } from '@/hooks/use-toast';
import { ApiError, apiFetch, normalizeFieldErrors, type ApiResponse } from '@/lib/api';
import { useTranslations } from 'next-intl';
import { isE164Phone } from '@/lib/validators';
import { ConfirmDialog } from '@/components/dialog';
import { ActivitiesWidget } from '@/components/activities-widget';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { useTeamsList } from '@/hooks/use-teams';
import { searchDirectoryUsers } from '@/hooks/use-users';
import type { Company, CompanySummary, Paginated } from '@/types/crm';

type FormState = ContactFormValues;

export default function EditContactPage(): JSX.Element | null {
  const router = useRouter();
  const params = useParams<{ id: string }>();
  const id = params?.id;
  const { status, initialised } = useAuth();
  const { data, loading, error } = useContact(id, { enabled: status === 'authenticated' });
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState<FormState>({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    job_title: '',
    team_id: '',
    owner_id: null,
    company_id: '',
  });
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [companyInput, setCompanyInput] = useState('');
  const [ownerDisplay, setOwnerDisplay] = useState('');
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  useEffect(() => {
    if (data) {
      setFormState({
        first_name: data.first_name ?? '',
        last_name: data.last_name ?? '',
        email: data.email ?? '',
        phone: data.phone ?? '',
        job_title: data.job_title ?? '',
        team_id: data.team?.id ?? '',
        owner_id: data.owner ? (Number(data.owner.id) || null) : null,
        company_id: data.company_id ?? '',
      });
      setOwnerDisplay(data.owner?.name ?? '');
      const cid = data.company_id ?? undefined;
      if (cid) {
        // Try fetching company name to display in autocomplete
        (async () => {
          try {
            const resp = await apiFetch<ApiResponse<Company>>(`/api/v1/companies/${cid}`);
            setCompanyInput(resp.data?.name ?? '');
          } catch {
            setCompanyInput(cid);
          }
        })();
      } else {
        setCompanyInput('');
      }
    }
  }, [data]);

  const canSubmit = useMemo(() => {
    if (!formState.first_name.trim() || !formState.last_name.trim()) return false;
    if (formState.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formState.email)) return false;
    if (formState.phone && !isE164Phone(formState.phone)) return false;
    return true;
  }, [formState.email, formState.first_name, formState.last_name, formState.phone]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setFormState((s) => ({ ...s, [name]: name === 'owner_id' ? (value ? Number(value) : null) : value }));
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
  };

  const fetchCompanyOptions = async (q: string): Promise<Option[]> => {
    const response = await apiFetch<ApiResponse<Paginated<CompanySummary>>>(`/api/v1/companies?per_page=5&q=${encodeURIComponent(q)}`);
    const items = response.data?.data ?? [];
    return items.map((c) => ({ id: String(c.id), label: c.name }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!id || submitting) return;

    setSubmitting(true);
    setFieldErrors({});

    const payload: ContactFormValues = {
      first_name: formState.first_name.trim(),
      last_name: formState.last_name.trim(),
      email: formState.email ? formState.email.trim() : null,
      phone: formState.phone ? formState.phone.trim() : null,
      job_title: formState.job_title ? formState.job_title.trim() : null,
      team_id: formState.team_id ? formState.team_id : null,
      owner_id: formState.owner_id ?? null,
      company_id: formState.company_id ? formState.company_id : null,
    };

    try {
      if (payload.phone && !isE164Phone(payload.phone)) {
        setFieldErrors((errs) => ({ ...errs, phone: t('validation.phone_e164') }));
        setSubmitting(false);
        return;
      }
      await updateContact(id, payload);
      showToast({ variant: 'success', title: t('contacts.update.success.title'), description: t('contacts.update.success.desc') });
      router.replace('/contacts');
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

  const confirmDelete = async () => {
    if (!id || deleting) return;
    try {
      setDeleting(true);
      await deleteContact(id);
      showToast({ variant: 'success', title: t('contacts.delete.success.title') });
      router.replace('/contacts');
    } catch (error) {
      if (error instanceof ApiError) {
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error.message });
      } else {
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: t('toast.unexpected.desc') });
      }
    } finally {
      setDeleting(false);
      setConfirmOpen(false);
    }
  };

  if (!initialised || status === 'loading' || loading) {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }

  if (status !== 'authenticated') {
    return null;
  }

  if (error) {
    return (
      <div className="mx-auto max-w-3xl rounded-2xl border border-red-900/40 bg-red-900/10 p-6 text-red-200">
        {t('errors.generic')}: {error.message}
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('contacts.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('actions.edit')} {t('contacts.singular')}</h1>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form className="space-y-6" onSubmit={handleSubmit} noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.first_name')}</label>
              <input
                name="first_name"
                value={formState.first_name}
                onChange={handleChange}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  fieldErrors.first_name ? 'border-red-600' : 'border-slate-800'
                }`}
                required
              />
              {fieldErrors.first_name && <p className="mt-1 text-xs text-red-400">{fieldErrors.first_name}</p>}
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.last_name')}</label>
              <input
                name="last_name"
                value={formState.last_name}
                onChange={handleChange}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  fieldErrors.last_name ? 'border-red-600' : 'border-slate-800'
                }`}
                required
              />
              {fieldErrors.last_name && <p className="mt-1 text-xs text-red-400">{fieldErrors.last_name}</p>}
            </div>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.email')}</label>
              <input
                type="email"
                name="email"
                value={formState.email ?? ''}
                onChange={handleChange}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  fieldErrors.email ? 'border-red-600' : 'border-slate-800'
                }`}
                placeholder={t('placeholders.emailExample')}
              />
              {fieldErrors.email && <p className="mt-1 text-xs text-red-400">{fieldErrors.email}</p>}
            </div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.phone')}</label>
              <input
                name="phone"
                value={formState.phone ?? ''}
                onChange={(e) => handleChange({ target: { name: 'phone', value: e.target.value.replace(/[^+0-9]/g, '') } } as any)}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  fieldErrors.phone ? 'border-red-600' : 'border-slate-800'
                }`}
                placeholder={t('placeholders.phoneExample')}
              />
              {fieldErrors.phone && <p className="mt-1 text-xs text-red-400">{fieldErrors.phone}</p>}
            </div>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.job_title')}</label>
              <input
                name="job_title"
                value={formState.job_title ?? ''}
                onChange={handleChange}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                placeholder={t('placeholders.jobTitle')}
              />
            </div>
            {(useAuth().user?.account?.tax_pack === 'italy') ? (
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_tax_code')}</label>
                <input name="it_tax_code" value={(formState as any).it_tax_code ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_tax_code')} />
              </div>
            ) : null}
          <div className="grid grid-cols-2 gap-4">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.team_id', { default: 'Team' })}</label>
                <select
                  name="team_id"
                  value={formState.team_id ?? ''}
                  onChange={(e) => setFormState((s) => ({ ...s, team_id: e.target.value }))}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                >
                  <option value="">—</option>
                  {teams.map((tm) => (<option key={tm.id} value={tm.id}>{tm.name}</option>))}
                </select>
              </div>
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
              {(useAuth().user?.account?.tax_pack === 'italy') ? (
                <>
                  <div>
                    <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_pec')}</label>
                    <input name="it_pec_email" type="email" value={(formState as any).it_pec_email ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_pec')} />
                  </div>
                  <div>
                    <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_sdi')}</label>
                    <input name="it_sdi_code" value={(formState as any).it_sdi_code ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_sdi')} />
                  </div>
                </>
              ) : null}
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.company')}</label>
                <Autocomplete
                  value={companyInput}
                  onChange={(val) => {
                    setCompanyInput(val);
                    if (val === '') setFormState((s) => ({ ...s, company_id: '' }));
                  }}
                  onSelect={(opt) => {
                    setFormState((s) => ({ ...s, company_id: opt.id }));
                    setCompanyInput(opt.label);
                  }}
                  fetchOptions={fetchCompanyOptions}
                  placeholder={t('companies.searchPlaceholder')}
                />
              </div>
            </div>
          </div>

          <div className="flex items-center justify-between gap-2 pt-2">
            <button
              type="button"
              onClick={() => setConfirmOpen(true)}
              className="rounded-lg border border-red-700/60 bg-red-950/40 px-4 py-2 text-xs font-semibold text-red-200 transition hover:border-red-500 hover:text-red-50"
            >
              {t('actions.delete')}
            </button>
            <div className="flex items-center gap-2">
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
                {submitting ? `${t('actions.save')}…` : t('actions.save')}
              </button>
            </div>
          </div>
        </form>
      </section>
      <ActivitiesWidget subjectType="contact" subjectId={id as string} />

      <ConfirmDialog
        open={confirmOpen}
        onClose={() => setConfirmOpen(false)}
        onConfirm={confirmDelete}
        confirming={deleting}
        title={t('contacts.delete.confirm.title')}
        description={t('contacts.delete.confirm.description')}
        confirmText={t('actions.delete')}
      />
    </div>
  );
}
