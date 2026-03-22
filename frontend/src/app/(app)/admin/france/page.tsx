'use client';

import { useEffect, useMemo, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { getFrLegal, updateFrLegal, type FrLegal } from '@/hooks/use-france';

export default function FranceAdminPage(): JSX.Element | null {
  const { user, status, initialised } = useAuth();
  const router = useRouter();
  const t = useTranslations();
  const { showToast } = useToast();
  const [loading, setLoading] = useState(true);
  const [form, setForm] = useState<FrLegal>({});
  const [errors, setErrors] = useState<{ iban?: string; vat?: string }>({});
  const canAccess = status === 'authenticated' && (user?.permissions ?? []).includes('roles.manage') && (user?.account?.tax_pack ?? '') === 'france';

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, router, status]);
  useEffect(() => {
    if (!canAccess) return;
    let cancelled = false;
    (async () => {
      try { setLoading(true); const data = await getFrLegal(); if (!cancelled) setForm(data); }
      catch { /* toast below on submit */ }
      finally { if (!cancelled) setLoading(false); }
    })();
    return () => { cancelled = true; };
  }, [canAccess]);

  if (!initialised || status === 'loading') return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
    </div>
  );
  if (!canAccess) return null;

  const formatIban = (raw: string) => raw.replace(/\s+/g, '').toUpperCase();
  const prettifyIban = (raw: string) => formatIban(raw).replace(/(.{4})/g, '$1 ').trim();
  const validateIban = (raw: string) => {
    const v = formatIban(raw);
    if (v === '') return undefined;
    if (v.length < 15 || v.length > 34) return 'IBAN length invalid';
    if (!/^([A-Z0-9]+)$/.test(v)) return 'IBAN contains invalid chars';
    return undefined;
  };
  const validateVat = (raw: string) => {
    const v = String(raw || '').trim().toUpperCase();
    if (v === '') return undefined;
    // Basic FR VAT format: FR + 2 chars + 9 digits
    if (!/^FR[A-Z0-9]{2}[0-9]{9}$/.test(v)) return 'TVA FR invalide (FR.. + 9 chiffres)';
    return undefined;
  };

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('france.pack.title', { default: 'France Pack' })}</h1>
        <p className="text-sm text-slate-400">{t('france.pack.subtitle', { default: 'Legal mentions and tax details.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="grid gap-4 md:grid-cols-2">
          {[
            { key: 'siren', label: 'SIREN', placeholder: '9 chiffres' },
            { key: 'siret', label: 'SIRET', placeholder: '14 chiffres' },
            { key: 'vat', label: 'TVA intracom', placeholder: 'FR..XXXXXXXXX' },
            { key: 'rcs_city', label: 'RCS Ville', placeholder: 'Paris' },
            { key: 'ape', label: 'Code APE', placeholder: 'ex: 6201Z' },
            { key: 'iban', label: 'IBAN', placeholder: 'FR..' },
            { key: 'bic', label: 'BIC', placeholder: 'BIC 8/11' },
          ].map((f) => (
            <div key={f.key}>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{f.label}</label>
              <input
                value={f.key === 'iban' ? prettifyIban((form as any)[f.key] ?? '') : (form as any)[f.key] ?? ''}
                onChange={(e) => {
                  const val = e.target.value;
                  if (f.key === 'iban') {
                    const raw = formatIban(val);
                    setForm((prev) => ({ ...prev, iban: raw }));
                    setErrors((er) => ({ ...er, iban: validateIban(raw) }));
                  } else if (f.key === 'vat') {
                    const v = val.toUpperCase().replace(/\s+/g, '');
                    setForm((prev) => ({ ...prev, vat: v }));
                    setErrors((er) => ({ ...er, vat: validateVat(v) }));
                  } else {
                    setForm((prev) => ({ ...prev, [f.key]: val } as any));
                  }
                }}
                placeholder={f.placeholder}
                className={`w-full rounded-lg border ${f.key==='iban' && errors.iban ? 'border-red-600' : f.key==='vat' && errors.vat ? 'border-red-600' : 'border-slate-800'} bg-slate-950/70 px-3 py-2 text-sm text-slate-100`}
              />
              {f.key==='iban' && errors.iban ? (<p className="mt-1 text-xs text-red-400">{errors.iban}</p>) : null}
              {f.key==='vat' && errors.vat ? (<p className="mt-1 text-xs text-red-400">{errors.vat}</p>) : null}
            </div>
          ))}
        </div>
        <div className="mt-4 flex justify-end">
          <button
            disabled={loading}
            onClick={async () => {
              try { await updateFrLegal(form); showToast({ variant: 'success', title: t('actions.saved', { default: 'Saved' }) }); }
              catch (e) { showToast({ variant: 'error', title: t('errors.generic', { default: 'Error' }), description: e instanceof Error ? e.message : undefined }); }
            }}
            className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
          >
            {t('actions.save', { default: 'Save' })}
          </button>
        </div>
      </section>
    </div>
  );
}
