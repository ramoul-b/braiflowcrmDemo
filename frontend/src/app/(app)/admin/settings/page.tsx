'use client';

import { useEffect } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useTranslations } from 'next-intl';
import { useRouter } from 'next/navigation';
import { BrandingSettingsForm } from '@/components/settings/branding-settings-form';

export default function SettingsAdminPage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const router = useRouter();
  

  useEffect(() => { if (initialised && status === 'unauthenticated') router.replace('/login'); }, [initialised, status, router]);
  if (!initialised || status === 'loading') return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
    </div>
  );
  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('settings.title', { default: 'Branding & Settings' })}</h1>
        <p className="text-sm text-slate-400">{t('settings.subtitle', { default: 'Update your company branding and app settings.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <BrandingSettingsForm />
      </section>
    </div>
  );
}
