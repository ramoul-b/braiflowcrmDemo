'use client';

import Link from 'next/link';
import { useLocale, useTranslations } from 'next-intl';
import { PORTAL_DOC_CATEGORIES, pickText } from './nav';

export default function PortalDocsPage(): JSX.Element {
  const t = useTranslations('docsPortal');
  const locale = useLocale();

  return (
    <div className="space-y-6">
      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h2 className="text-xl font-semibold text-slate-100">{t('index.overviewTitle')}</h2>
        <p className="mt-2 text-sm text-slate-300">
          {t('index.overviewBody')}
        </p>
      </section>

      <section className="grid grid-cols-1 gap-4 md:grid-cols-2">
        {PORTAL_DOC_CATEGORIES.map((item) => (
          <Link
            key={item.href}
            href={item.href}
            className="rounded-2xl border border-slate-800 bg-slate-950/40 p-5 transition hover:border-slate-600 hover:bg-slate-900/70"
          >
            <h3 className="text-base font-semibold text-slate-100">{pickText(item.title, locale)}</h3>
            <p className="mt-2 text-sm text-slate-300">{pickText(item.description, locale)}</p>
          </Link>
        ))}
      </section>

      <section className="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-5 text-sm text-amber-100">
        <p className="font-semibold">{t('index.standardTitle')}</p>
        <p className="mt-1">
          {t('index.standardBody')}
        </p>
      </section>
    </div>
  );
}
