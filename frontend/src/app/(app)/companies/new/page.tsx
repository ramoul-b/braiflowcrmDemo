'use client';

import { useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { createCompany } from '@/hooks/use-companies';
import { useSectors } from '@/hooks/use-sectors';
import { useToast } from '@/hooks/use-toast';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';
import { isDomain, isUrl } from '@/lib/validators';
import type { components } from '@/api/types.gen';

type FormState = components['schemas']['StoreCompanyRequest'] & {
  it_vat_number?: string;
  it_tax_code?: string;
  it_pec_email?: string;
  it_sdi_code?: string;
  it_regime?: string;
  it_split_payment?: boolean;
  it_reverse_charge?: boolean;
  it_bollo_auto?: boolean;
};

const INITIAL_STATE: FormState = {
  name: '',
  // merged field for UX only
  website_or_domain: '',
  domain: '',
  website: '',
  sector: '',
  notes: '',
  it_vat_number: '',
  it_tax_code: '',
  it_pec_email: '',
  it_sdi_code: '',
  it_regime: '',
  it_split_payment: false,
  it_reverse_charge: false,
  it_bollo_auto: false,
};

export default function NewCompanyPage(): JSX.Element | null {
  const router = useRouter();
  const { status, initialised, user } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState<FormState>(INITIAL_STATE);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [formError, setFormError] = useState<string>('');
  const [submitting, setSubmitting] = useState(false);
  const { sectors } = useSectors({ enabled: status === 'authenticated' });

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  const canSubmit = useMemo(() => {
    // UX: allow clicking as soon as a name is provided; domain/website are validated on submit
    return !!(formState.name && formState.name.trim());
  }, [formState.name]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target;
    setFormState((s) => ({ ...s, [name]: value }));
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
    setFormError('');
  };
  const handleToggle = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, checked } = e.target;
    setFormState((s) => ({ ...s, [name]: checked }));
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
    setFormError('');
  };

  const errorFor = (name: string): string => {
    if (fieldErrors[name]) return fieldErrors[name];
    if (name === 'website_or_domain') return fieldErrors.domain || fieldErrors.website || '';
    return '';
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;

    setSubmitting(true);
    setFieldErrors({});
    setFormError('');

    // Derive domain/website from single field if needed
    const derive = (input: string): { domain?: string; website?: string } => {
      const raw = input.trim();
      if (!raw) return {};
      let url = raw;
      if (/^https?:\/\//i.test(url)) {
        try {
          const u = new URL(url);
          return { domain: u.hostname.toLowerCase(), website: url };
        } catch {
          // fallthrough to domain case
        }
      }
      // treat as domain
      const domain = raw.replace(/^https?:\/\//i, '').replace(/\/$/, '').toLowerCase();
      return { domain, website: `https://${domain}` };
    };

    const fromMerged = derive(formState.website_or_domain || formState.website || formState.domain || '');

    const payload: components['schemas']['StoreCompanyRequest'] & { sector?: string } = {
      name: formState.name.trim(),
      domain: (formState.domain || fromMerged.domain) ? String(formState.domain || fromMerged.domain).trim() : undefined,
      website: (formState.website || fromMerged.website) ? String(formState.website || fromMerged.website).trim() : undefined,
      sector: formState.sector ? formState.sector.trim() : undefined,
      notes: formState.notes ? formState.notes.trim() : undefined,
    };

    try {
      if (payload.domain && !isDomain(payload.domain)) {
        setFieldErrors((errs) => ({ ...errs, domain: t('validation.domain_invalid') }));
        setSubmitting(false);
        return;
      }
      if (payload.website && !isUrl(payload.website)) {
        setFieldErrors((errs) => ({ ...errs, website: t('validation.url_invalid') }));
        setSubmitting(false);
        return;
      }
      const p: any = { ...payload };
      if (user?.account?.tax_pack === 'france') {
        p.fr_vat_number = (formState as any).fr_vat_number || undefined;
        p.siren = (formState as any).siren || undefined;
        p.siret = (formState as any).siret || undefined;
        p.rcs_city = (formState as any).rcs_city || undefined;
        p.ape = (formState as any).ape || undefined;
      }
      p.it_vat_number = formState.it_vat_number || undefined;
      p.it_tax_code = formState.it_tax_code || undefined;
      p.it_pec_email = formState.it_pec_email || undefined;
      p.it_sdi_code = formState.it_sdi_code || undefined;
      p.it_regime = formState.it_regime || undefined;
      p.it_split_payment = !!formState.it_split_payment;
      p.it_reverse_charge = !!formState.it_reverse_charge;
      p.it_bollo_auto = !!formState.it_bollo_auto;
      const created = await createCompany(p);
      showToast({ variant: 'success', title: t('companiesToasts.create.success.title'), description: t('companiesToasts.create.success.desc') });
      // Redirect to create a primary contact linked to this company
      router.replace(`/contacts/new?company_id=${created.id}`);
    } catch (error) {
      if (error instanceof ApiError) {
        if (error.status === 409) {
          setFieldErrors((errs) => ({ ...errs, domain: error.message || 'Domain already exists' }));
          setFormError(error.message || t('errors.duplicate'));
          showToast({ variant: 'error', title: t('errors.duplicate'), description: error.message });
        } else if (error.status === 422) {
          const normalized = normalizeFieldErrors(error.errors);
          setFieldErrors(normalized);
          const firstError = Object.values(normalized)[0];
          setFormError(firstError ?? (error.message || t('errors.generic')));
          showToast({ variant: 'error', title: t('errors.generic'), description: firstError ?? error.message });
        } else {
          setFormError(error.message || t('toast.unexpected.desc'));
          showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error.message });
        }
      } else {
        setFormError(t('toast.unexpected.desc'));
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
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('companies.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('companies.new')}</h1>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form className="space-y-6" onSubmit={handleSubmit} noValidate>
          {formError ? (
            <div className="rounded-lg border border-red-700/60 bg-red-950/40 px-3 py-2 text-sm text-red-200">
              {formError}
            </div>
          ) : null}
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="sm:col-span-2">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.name')}</label>
              <input
                name="name"
                value={formState.name}
                onChange={handleChange}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  errorFor('name') ? 'border-red-600' : 'border-slate-800'
                }`}
                required
              />
              {errorFor('name') && <p className="mt-1 text-xs text-red-400">{errorFor('name')}</p>}
            </div>
            <div className="sm:col-span-2">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{`${t('forms.website', { default: 'Website' })} / ${t('forms.domain', { default: 'Domain' })}`}</label>
              <input
                name="website_or_domain"
                value={formState.website_or_domain ?? ''}
                onChange={handleChange}
                className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${
                  errorFor('website_or_domain') ? 'border-red-600' : 'border-slate-800'
                }`}
                placeholder={t('placeholders.urlExample')}
              />
              {errorFor('website_or_domain') && <p className="mt-1 text-xs text-red-400">{errorFor('website_or_domain')}</p>}
            </div>
            <div className="sm:col-span-2">
              {(() => { const lbl = t('forms.sector', { default: 'Sector' }) as string; return (
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{lbl === 'forms.sector' ? 'Sector' : lbl}</label>
              ); })()}
              {sectors.length > 0 ? (
                <select name="sector" value={(formState as any).sector ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('sector') ? 'border-red-600' : 'border-slate-800'}`}>
                  <option value="">—</option>
                  {sectors.map((s) => (<option key={s.id} value={s.name}>{s.name}</option>))}
                </select>
              ) : (
                <input name="sector" value={(formState as any).sector ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('sector') ? 'border-red-600' : 'border-slate-800'}`} placeholder={(t('forms.sector', { default: 'Sector' }) as string) || 'Sector'} />
              )}
              {errorFor('sector') && <p className="mt-1 text-xs text-red-400">{errorFor('sector')}</p>}
            </div>
          <div className="sm:col-span-2">
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.notes')}</label>
            <textarea
              name="notes"
              value={formState.notes ?? ''}
              onChange={handleChange}
              rows={4}
              className={`w-full resize-none rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${errorFor('notes') ? 'border-red-600' : 'border-slate-800'}`}
              placeholder={t('placeholders.companyNotes')}
            />
            {errorFor('notes') && <p className="mt-1 text-xs text-red-400">{errorFor('notes')}</p>}
          </div>
          {user?.account?.tax_pack === 'france' ? (
          <div className="sm:col-span-2">
            <h3 className="mb-2 text-sm font-semibold text-slate-300">{t('companies.france.header')}</h3>
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.fr_vat_number')}</label>
                <input name="fr_vat_number" value={(formState as any).fr_vat_number ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('fr_vat_number') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.fr_vat_number')} />
                {errorFor('fr_vat_number') && <p className="mt-1 text-xs text-red-400">{errorFor('fr_vat_number')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.siren')}</label>
                <input name="siren" value={(formState as any).siren ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('siren') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.siren')} />
                {errorFor('siren') && <p className="mt-1 text-xs text-red-400">{errorFor('siren')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.siret')}</label>
                <input name="siret" value={(formState as any).siret ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('siret') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.siret')} />
                {errorFor('siret') && <p className="mt-1 text-xs text-red-400">{errorFor('siret')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.rcs_city')}</label>
                <input name="rcs_city" value={(formState as any).rcs_city ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('rcs_city') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.rcs_city')} />
                {errorFor('rcs_city') && <p className="mt-1 text-xs text-red-400">{errorFor('rcs_city')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.ape')}</label>
                <input name="ape" value={(formState as any).ape ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('ape') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.ape')} />
                {errorFor('ape') && <p className="mt-1 text-xs text-red-400">{errorFor('ape')}</p>}
              </div>
            </div>
          </div>
          ) : null}
          {user?.account?.tax_pack === 'italy' ? (
            <div className="sm:col-span-2">
            <h3 className="mb-2 text-sm font-semibold text-slate-300">{t('companies.italy.header')}</h3>
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_vat_number')}</label>
                <input name="it_vat_number" value={formState.it_vat_number ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('it_vat_number') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.it_vat_number')} />
                {errorFor('it_vat_number') && <p className="mt-1 text-xs text-red-400">{errorFor('it_vat_number')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_tax_code')}</label>
                <input name="it_tax_code" value={formState.it_tax_code ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('it_tax_code') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.it_tax_code')} />
                {errorFor('it_tax_code') && <p className="mt-1 text-xs text-red-400">{errorFor('it_tax_code')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_pec')}</label>
                <input name="it_pec_email" type="email" value={formState.it_pec_email ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('it_pec_email') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.it_pec')} />
                {errorFor('it_pec_email') && <p className="mt-1 text-xs text-red-400">{errorFor('it_pec_email')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_sdi')}</label>
                <input name="it_sdi_code" value={formState.it_sdi_code ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('it_sdi_code') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.it_sdi')} />
                {errorFor('it_sdi_code') && <p className="mt-1 text-xs text-red-400">{errorFor('it_sdi_code')}</p>}
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_regime')}</label>
                <input name="it_regime" value={formState.it_regime ?? ''} onChange={handleChange} className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 ${errorFor('it_regime') ? 'border-red-600' : 'border-slate-800'}`} placeholder={t('placeholders.it_regime')} />
                {errorFor('it_regime') && <p className="mt-1 text-xs text-red-400">{errorFor('it_regime')}</p>}
              </div>
              <div className="flex items-center gap-3">
                <label className="flex items-center gap-2 text-sm text-slate-200"><input type="checkbox" name="it_split_payment" checked={!!formState.it_split_payment} onChange={handleToggle} /> {t('forms.it_split_payment')}</label>
                <label className="flex items-center gap-2 text-sm text-slate-200"><input type="checkbox" name="it_reverse_charge" checked={!!formState.it_reverse_charge} onChange={handleToggle} /> {t('forms.it_reverse_charge')}</label>
                <label className="flex items-center gap-2 text-sm text-slate-200"><input type="checkbox" name="it_bollo_auto" checked={!!formState.it_bollo_auto} onChange={handleToggle} /> {t('forms.it_bollo_auto')}</label>
              </div>
            </div>
          </div>) : null}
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
