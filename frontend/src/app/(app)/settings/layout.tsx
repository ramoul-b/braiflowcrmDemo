'use client';

import type { ReactNode } from 'react';
import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect } from 'react';
import { useTranslations } from 'next-intl';
import { useAuth } from '@/hooks/use-auth';
import { SETTINGS_SECTIONS } from '@/config/settings-nav';

export default function SettingsLayout({ children }: { children: ReactNode }): JSX.Element | null {
  const pathname = usePathname();
  const router = useRouter();
  const t = useTranslations();
  const { status, initialised, user } = useAuth();

  useEffect(() => {
    if (initialised && status === 'unauthenticated') router.replace('/login');
  }, [initialised, status, router]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }

  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.settings', { default: 'Settings' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('settings.pageTitle', { default: 'Settings' })}</h1>
        <p className="text-sm text-slate-400">{t('settings.pageSubtitle', { default: 'Manage your workspace configuration.' })}</p>
      </header>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-[240px,1fr]">
        <aside className="space-y-2">
          {SETTINGS_SECTIONS.map((section) => {
            const active = pathname?.startsWith(section.href);
            return (
              <Link
                key={section.key}
                href={section.href}
                className={`flex items-center justify-between rounded-xl border px-4 py-3 text-sm font-medium transition ${
                  active
                    ? 'border-slate-200/60 bg-slate-100 text-slate-900'
                    : 'border-slate-900/60 bg-slate-950/40 text-slate-300 hover:border-slate-700'
                }`}
              >
                <span>{t(section.labelKey, { default: section.label })}</span>
                <span className="text-xs text-slate-500">→</span>
              </Link>
            );
          })}
        </aside>
        <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
          {children}
        </section>
      </div>
    </div>
  );
}
