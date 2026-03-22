'use client';

import DocsSidebar from './DocsSidebar';
import { useTranslations } from 'next-intl';
import { LanguageSwitcher } from '@/components/language-switcher';

export default function PortalDocsLayout({ children }: { children: React.ReactNode }): JSX.Element {
  const t = useTranslations('docsPortal');

  return (
    <main className="mx-auto max-w-7xl px-4 py-8">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-6 py-6 shadow-xl shadow-slate-950/20">
        <div className="flex items-start justify-between gap-4">
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('layout.kicker')}</p>
          <LanguageSwitcher />
        </div>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('layout.title')}</h1>
        <p className="mt-2 max-w-3xl text-sm text-slate-400">
          {t('layout.subtitle')}
        </p>
      </header>

      <div className="mt-6 flex gap-6">
        <DocsSidebar />
        <section className="min-w-0 flex-1 rounded-2xl border border-slate-800 bg-slate-900/30 p-6">
          {children}
        </section>
      </div>
    </main>
  );
}
