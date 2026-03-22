'use client';

import { useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { deleteCompany, updateCompany, useCompany, linkContactToCompany, unlinkContactFromCompany } from '@/hooks/use-companies';
import { updateContact } from '@/hooks/use-contacts';
import { useContactsList } from '@/hooks/use-contacts';
import { useToast } from '@/hooks/use-toast';
import { ApiError, apiFetch, normalizeFieldErrors, type ApiResponse } from '@/lib/api';
import { useTranslations } from 'next-intl';
import { isDomain, isUrl } from '@/lib/validators';
import type { components } from '@/api/types.gen';
import { ConfirmDialog } from '@/components/dialog';
import { Autocomplete, type Option } from '@/components/autocomplete';
import type { Company, ContactSummary, Paginated } from '@/types/crm';
import { useSectors } from '@/hooks/use-sectors';

type FormState = components['schemas']['UpdateCompanyRequest'] & {
  name: string;
  website_or_domain?: string;
  sector?: string;
  // Italy pack fields
  it_vat_number?: string;
  it_tax_code?: string;
  it_pec_email?: string;
  it_sdi_code?: string;
  it_regime?: string;
  it_split_payment?: boolean;
  it_reverse_charge?: boolean;
  it_bollo_auto?: boolean;
};

export default function EditCompanyPage(): JSX.Element | null {
  const router = useRouter();
  const params = useParams<{ id: string }>();
  const id = params?.id;
  const { status, initialised, user } = useAuth();
  const { data, loading, error } = useCompany(id, { enabled: status === 'authenticated' });
  const linked = useContactsList(10, { enabled: status === 'authenticated' && !!id, query: { perPage: 10, company_id: id as string } });
  const { showToast } = useToast();
  const t = useTranslations();

  const [formState, setFormState] = useState<FormState>({ name: '', website_or_domain: '', domain: '', website: '', sector: '', notes: '', it_split_payment: false, it_reverse_charge: false, it_bollo_auto: false });
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const [deleting, setDeleting] = useState(false);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [contactToLink, setContactToLink] = useState('');
  const [contactToUnlink, setContactToUnlink] = useState('');
  const [contactLinkInput, setContactLinkInput] = useState('');
  const [contactUnlinkInput, setContactUnlinkInput] = useState('');
  const [linking, setLinking] = useState(false);
  const [unlinking, setUnlinking] = useState(false);
  const { sectors } = useSectors({ enabled: status === 'authenticated' });

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  useEffect(() => {
    if (data) {
      setFormState({
        name: data.name ?? '',
        website_or_domain: (data.website || data.domain) ?? '',
        domain: data.domain ?? '',
        website: data.website ?? '',
        sector: (data as any).sector ?? '',
        notes: (data as Company).notes ?? '',
        it_vat_number: (data as any).it_vat_number ?? '',
        it_tax_code: (data as any).it_tax_code ?? '',
        it_pec_email: (data as any).it_pec_email ?? '',
        it_sdi_code: (data as any).it_sdi_code ?? '',
        it_regime: (data as any).it_regime ?? '',
        it_split_payment: Boolean((data as any).it_split_payment ?? false),
        it_reverse_charge: Boolean((data as any).it_reverse_charge ?? false),
        it_bollo_auto: Boolean((data as any).it_bollo_auto ?? false),
      });
    }
  }, [data]);

  const canSubmit = useMemo(() => {
    return !!(formState.name && formState.name.trim());
  }, [formState.name]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target;
    setFormState((s) => ({ ...s, [name]: value }));
    setFieldErrors((errs) => ({ ...errs, [name]: '' }));
  };
  const handleToggle = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, checked } = e.target;
    setFormState((s) => ({ ...s, [name]: checked }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!id || submitting) return;

    setSubmitting(true);
    setFieldErrors({});

    const derive = (input: string): { domain?: string; website?: string } => {
      const raw = input.trim();
      if (!raw) return {};
      let url = raw;
      if (/^https?:\/\//i.test(url)) {
        try {
          const u = new URL(url);
          return { domain: u.hostname.toLowerCase(), website: url };
        } catch {
          // fallback
        }
      }
      const domain = raw.replace(/^https?:\/\//i, '').replace(/\/$/, '').toLowerCase();
      return { domain, website: `https://${domain}` };
    };

    const fromMerged = derive(formState.website_or_domain || formState.website || formState.domain || '');

    const payload: components['schemas']['UpdateCompanyRequest'] & { sector?: string } = {
      name: formState.name.trim(),
      domain: (formState.domain || fromMerged.domain) ? String(formState.domain || fromMerged.domain).trim() : undefined,
      website: (formState.website || fromMerged.website) ? String(formState.website || fromMerged.website).trim() : undefined,
      sector: formState.sector ? formState.sector.trim() : undefined,
      notes: formState.notes ? formState.notes.trim() : undefined,
    };

    try {
      // Optional: we can validate but allow submission; server will normalize/validate too
      const p: any = { ...payload };
      if (user?.account?.tax_pack === 'france') {
        p.fr_vat_number = (formState as any).fr_vat_number || undefined;
        p.siren = (formState as any).siren || undefined;
        p.siret = (formState as any).siret || undefined;
        p.rcs_city = (formState as any).rcs_city || undefined;
        p.ape = (formState as any).ape || undefined;
      }
      // Include Italy fields
      p.it_vat_number = formState.it_vat_number || undefined;
      p.it_tax_code = formState.it_tax_code || undefined;
      p.it_pec_email = formState.it_pec_email || undefined;
      p.it_sdi_code = formState.it_sdi_code || undefined;
      p.it_regime = formState.it_regime || undefined;
      p.it_split_payment = !!formState.it_split_payment;
      p.it_reverse_charge = !!formState.it_reverse_charge;
      p.it_bollo_auto = !!formState.it_bollo_auto;
      await updateCompany(id, p);
      showToast({ variant: 'success', title: t('companiesToasts.update.success.title'), description: t('companiesToasts.update.success.desc') });
      router.replace('/companies');
    } catch (error) {
      if (error instanceof ApiError) {
        if (error.status === 409) {
          setFieldErrors((errs) => ({ ...errs, domain: error.message || 'Domain already exists' }));
          showToast({ variant: 'error', title: t('errors.duplicate'), description: error.message });
        } else if (error.status === 422) {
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

  const fetchContactOptions = async (q: string): Promise<Option[]> => {
    const response = await apiFetch<ApiResponse<Paginated<ContactSummary>>>(`/api/v1/contacts?per_page=5&q=${encodeURIComponent(q)}`);
    const items = response.data?.data ?? [];
    return items.map((c) => ({ id: String(c.id), label: `${c.first_name} ${c.last_name}${c.email ? ` · ${c.email}` : ''}` }));
  };

  const confirmDelete = async () => {
    if (!id || deleting) return;
    try {
      setDeleting(true);
      await deleteCompany(id);
      showToast({ variant: 'success', title: t('companies.delete.success.title') });
      router.replace('/companies');
    } catch (error) {
      if (error instanceof ApiError) {
        showToast({ variant: 'error', title: t('companies.delete.failed.title'), description: error.message });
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
    <div className="mx-auto max-w-3xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('companies.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('actions.edit')} {t('forms.company')}</h1>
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
            <div className="sm:col-span-2">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{`${t('forms.website', { default: 'Website' })} / ${t('forms.domain', { default: 'Domain' })}`}</label>
              <input
                name="website_or_domain"
                value={formState.website_or_domain ?? ''}
                onChange={handleChange}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                placeholder={t('placeholders.urlExample')}
              />
            </div>
            <div className="sm:col-span-2">
              {(() => { const lbl = t('forms.sector', { default: 'Sector' }) as string; return (
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{lbl === 'forms.sector' ? 'Sector' : lbl}</label>
              ); })()}
              {sectors.length > 0 ? (
                <select name="sector" value={formState.sector ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
                  <option value="">—</option>
                  {sectors.map((s) => (<option key={s.id} value={s.name}>{s.name}</option>))}
                </select>
              ) : (
                <input name="sector" value={formState.sector ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={(t('forms.sector', { default: 'Sector' }) as string) || 'Sector'} />
              )}
            </div>
            <div className="sm:col-span-2">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.notes')}</label>
              <textarea
                name="notes"
                value={formState.notes ?? ''}
                onChange={handleChange}
                rows={4}
                className="w-full resize-none rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
                placeholder={t('placeholders.companyNotes')}
              />
            </div>
          </div>
          {user?.account?.tax_pack === 'france' ? (
          <div className="sm:col-span-2">
            <h3 className="mb-2 text-sm font-semibold text-slate-300">{t('companies.france.header')}</h3>
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.fr_vat_number')}</label>
                <input name="fr_vat_number" value={(formState as any).fr_vat_number ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.fr_vat_number')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.siren')}</label>
                <input name="siren" value={(formState as any).siren ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.siren')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.siret')}</label>
                <input name="siret" value={(formState as any).siret ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.siret')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.rcs_city')}</label>
                <input name="rcs_city" value={(formState as any).rcs_city ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.rcs_city')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.ape')}</label>
                <input name="ape" value={(formState as any).ape ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.ape')} />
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
                <input name="it_vat_number" value={formState.it_vat_number ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_vat_number')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_tax_code')}</label>
                <input name="it_tax_code" value={formState.it_tax_code ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_tax_code')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_pec')}</label>
                <input name="it_pec_email" type="email" value={formState.it_pec_email ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_pec')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_sdi')}</label>
                <input name="it_sdi_code" value={formState.it_sdi_code ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_sdi')} />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.it_regime')}</label>
                <input name="it_regime" value={formState.it_regime ?? ''} onChange={handleChange} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('placeholders.it_regime')} />
              </div>
              <div className="flex items-center gap-3">
                <label className="flex items-center gap-2 text-sm text-slate-200"><input type="checkbox" name="it_split_payment" checked={!!formState.it_split_payment} onChange={handleToggle} /> {t('forms.it_split_payment')}</label>
                <label className="flex items-center gap-2 text-sm text-slate-200"><input type="checkbox" name="it_reverse_charge" checked={!!formState.it_reverse_charge} onChange={handleToggle} /> {t('forms.it_reverse_charge')}</label>
                <label className="flex items-center gap-2 text-sm text-slate-200"><input type="checkbox" name="it_bollo_auto" checked={!!formState.it_bollo_auto} onChange={handleToggle} /> {t('forms.it_bollo_auto')}</label>
              </div>
            </div>
          </div>
          ) : null}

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

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-4 text-base font-semibold text-slate-200">{t('companies.primaryContacts')}</h2>
        {linked.loading ? (
          <div className="text-sm text-slate-400">{t('companies.linked.loading')}</div>
        ) : linked.error ? (
          <div className="text-sm text-red-300">{t('errors.generic')}: {linked.error.message}</div>
        ) : linked.total > 0 ? (
          <ul className="divide-y divide-slate-800 text-sm">
            {linked.contacts.map((c) => (
              <li key={c.id} className="flex items-center justify-between py-2">
                <div className="text-slate-200">
                  <span className="font-medium">{c.first_name} {c.last_name}</span>
                  <span className="ml-2 text-slate-400">{c.email ?? ''}</span>
                </div>
                <button
                  type="button"
                  className="rounded-md border border-red-700/60 px-3 py-1.5 text-xs font-semibold text-red-200 hover:border-red-500"
                  onClick={async () => {
                    try {
                      // Clear primary assignment (company_id) on contact
                      await updateContact(String(c.id), { first_name: c.first_name, last_name: c.last_name, company_id: null });
                      showToast({ variant: 'success', title: t('companies.linked.unlink.success.title'), description: t('companies.linked.unlink.success.desc') });
                      linked.refetch();
                    } catch (e) {
                      showToast({ variant: 'error', title: t('companies.linked.unlink.failed.title'), description: e instanceof Error ? e.message : t('companies.linked.unlink.failed.fallbackDesc') });
                    }
                  }}
                >
                  {t('actions.unlink')}
                </button>
              </li>
            ))}
          </ul>
        ) : (
          <div className="text-sm text-slate-400">{t('companies.linked.empty')}</div>
        )}
      </section>

      <section className="rounded-3xl border border-dashed border-slate-800 bg-slate-900/20 px-6 py-5 text-sm text-slate-400">
        <h2 className="text-base font-semibold text-slate-200">{t('companies.linkContacts')}</h2>
        <div className="mt-3 grid gap-3 sm:grid-cols-2">
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('companies.link.contactIdLabel')}</label>
            <div className="flex gap-2">
              <div className="flex-1">
                <Autocomplete
                  value={contactLinkInput}
                  onChange={(val) => { setContactLinkInput(val); if (val === '') setContactToLink(''); }}
                  onSelect={(opt) => { setContactToLink(opt.id); setContactLinkInput(opt.label); }}
                  fetchOptions={fetchContactOptions}
                  placeholder={t('contacts.search')}
                />
              </div>
              <button
                type="button"
                disabled={linking || !contactToLink || !id}
                onClick={async () => {
                  if (!id || !contactToLink) return;
                  try {
                    setLinking(true);
                    await linkContactToCompany(id, contactToLink);
                    setContactToLink('');
                    setContactLinkInput('');
                    showToast({ variant: 'success', title: t('companies.linked.link.success.title'), description: t('companies.linked.link.success.desc') });
                  } catch (error) {
                    showToast({ variant: 'error', title: t('companies.linked.link.failed.title'), description: error instanceof Error ? error.message : t('companies.linked.link.failed.fallbackDesc') });
                  } finally {
                    setLinking(false);
                  }
                }}
                className="shrink-0 rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-60"
              >
                {linking ? t('actions.linking') : t('actions.link')}
              </button>
            </div>
          </div>
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('companies.unlink.contactIdLabel')}</label>
            <div className="flex gap-2">
              <div className="flex-1">
                <Autocomplete
                  value={contactUnlinkInput}
                  onChange={(val) => { setContactUnlinkInput(val); if (val === '') setContactToUnlink(''); }}
                  onSelect={(opt) => { setContactToUnlink(opt.id); setContactUnlinkInput(opt.label); }}
                  fetchOptions={fetchContactOptions}
                  placeholder={t('contacts.search')}
                />
              </div>
              <button
                type="button"
                disabled={unlinking || !contactToUnlink || !id}
                onClick={async () => {
                  if (!id || !contactToUnlink) return;
                  try {
                    setUnlinking(true);
                    await unlinkContactFromCompany(id, contactToUnlink);
                    setContactToUnlink('');
                    setContactUnlinkInput('');
                    showToast({ variant: 'success', title: t('companies.linked.unlink.success.title'), description: t('companies.linked.unlink.success.desc') });
                  } catch (error) {
                    showToast({ variant: 'error', title: t('companies.linked.unlink.failed.title'), description: error instanceof Error ? error.message : t('companies.linked.unlink.failed.fallbackDesc') });
                  } finally {
                    setUnlinking(false);
                  }
                }}
                className="shrink-0 rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-60"
              >
                {unlinking ? t('actions.unlinking') : t('actions.unlink')}
              </button>
            </div>
          </div>
        </div>
        <p className="mt-4 text-xs text-slate-500">{t('tips.companyLinking')}</p>
      </section>

      <ConfirmDialog
        open={confirmOpen}
        onClose={() => setConfirmOpen(false)}
        onConfirm={confirmDelete}
        confirming={deleting}
        title={t('companies.delete.confirm.title')}
        description={t('companies.delete.confirm.description')}
        confirmText={t('actions.delete')}
      />
    </div>
  );
}
