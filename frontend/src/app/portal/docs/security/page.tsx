'use client';

import { useTranslations } from 'next-intl';

export default function PortalDocsSecurityPage(): JSX.Element {
  const t = useTranslations('docsPortal.security');

  return (
    <article className="space-y-6">
      <header>
        <h2 className="text-2xl font-semibold text-slate-100">{t('title')}</h2>
        <p className="mt-2 text-sm text-slate-400">{t('subtitle')}</p>
      </header>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('auth.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('auth.i1')}</li>
          <li>{t('auth.i2')}</li>
          <li>{t('auth.i3')}</li>
        </ul>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('secrets.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('secrets.i1')}</li>
          <li>{t('secrets.i2')}</li>
          <li>{t('secrets.i3')}</li>
        </ul>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('hardening.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('hardening.i1')}</li>
          <li>{t('hardening.i2')}</li>
          <li>{t('hardening.i3')}</li>
        </ul>
      </section>
    </article>
  );
}

