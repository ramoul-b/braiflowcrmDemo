'use client';

import { useEffect, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { activateLicense, fetchLicense, LicenseStatus } from '@/hooks/use-license';

export default function LicenseAdminPage(): JSX.Element | null {
  const { user, status, initialised } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const [loading, setLoading] = useState(true);
  const [license, setLicense] = useState<LicenseStatus | null>(null);
  const [token, setToken] = useState('');

  useEffect(() => {
    if (initialised && status === 'unauthenticated') window.location.href = '/login';
  }, [initialised, status]);

  useEffect(() => {
    if (status !== 'authenticated') return;
    let cancelled = false;
    (async () => {
      try {
        setLoading(true);
        const data = await fetchLicense();
        if (!cancelled) setLicense(data);
      } catch (e) {
        console.error(e);
        showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string });
      } finally { if (!cancelled) setLoading(false); }
    })();
    return () => { cancelled = true; };
  }, [showToast, status, t]);

  if (!initialised || status === 'loading') return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default', { default: 'Loading…' })}</span>
    </div>
  );
  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return null;

  const active = license?.status?.active === true;
  const required = !!license?.required;
  const exp = license?.status?.exp ? new Date(license.status.exp * 1000) : null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('license.title', { default: 'License' })}</h1>
        <p className="text-sm text-slate-400">{t('license.subtitle', { default: 'Manage product license status' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-4 text-base font-semibold text-slate-200">{t('license.status', { default: 'Status' })}</h2>
        {loading ? (
          <p className="text-sm text-slate-400">{t('loading.default', { default: 'Loading…' })}</p>
        ) : (
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div className="rounded-xl border border-slate-800 bg-slate-900/50 p-4">
              <div className="text-sm text-slate-400">{t('license.required', { default: 'Required' })}: <span className="font-medium text-slate-200">{required ? t('common.yes', { default: 'Yes' }) : t('common.no', { default: 'No' })}</span></div>
              <div className="text-sm text-slate-400">{t('license.active', { default: 'Active' })}: <span className="font-medium text-slate-200">{active ? t('common.yes', { default: 'Yes' }) : t('common.no', { default: 'No' })}</span></div>
              <div className="text-sm text-slate-400">{t('license.plan', { default: 'Plan' })}: <span className="font-medium text-slate-200">{license?.status?.plan ?? '—'}</span></div>
              <div className="text-sm text-slate-400">{t('license.sub', { default: 'Subject' })}: <span className="font-medium text-slate-200">{license?.status?.sub ?? '—'}</span></div>
              <div className="text-sm text-slate-400">{t('license.exp', { default: 'Expires' })}: <span className="font-medium text-slate-200">{exp ? exp.toISOString() : '—'}</span></div>
              {!active && license?.status?.reason ? (
                <div className="mt-2 text-xs text-slate-500">{t('license.reason', { default: 'Reason' })}: {license.status.reason}</div>
              ) : null}
            </div>
            <div className="rounded-xl border border-slate-800 bg-slate-900/50 p-4">
              <label className="mb-2 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('license.token', { default: 'License token (JWT)' })}</label>
              <textarea value={token} onChange={(e) => setToken(e.target.value)} className="h-28 w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('license.token', { default: 'License token (JWT)' }) as string} />
              <div className="mt-3 flex justify-end">
                <button
                  className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
                  disabled={!token}
                  onClick={async () => {
                    try {
                      const data = await activateLicense(token);
                      setLicense(data);
                      setToken('');
                      if (data.status.active) {
                        showToast({ variant: 'success', title: t('license.activated', { default: 'License activated' }) as string });
                      } else {
                        showToast({ variant: 'error', title: t('license.invalid', { default: 'License invalid' }) as string });
                      }
                    } catch (e) {
                      showToast({ variant: 'error', title: t('license.invalid', { default: 'License invalid' }) as string });
                    }
                  }}
                >{t('license.activate', { default: 'Activate' })}</button>
              </div>
            </div>
          </div>
        )}
      </section>
    </div>
  );
}
