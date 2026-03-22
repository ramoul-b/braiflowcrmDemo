'use client';

import { useTranslations } from 'next-intl';

export default function PortalDocsReleaseRunbookPage(): JSX.Element {
  const t = useTranslations('docsPortal.releaseRunbook');

  return (
    <article className="space-y-6">
      <header>
        <h2 className="text-2xl font-semibold text-slate-100">{t('title')}</h2>
        <p className="mt-2 text-sm text-slate-400">{t('subtitle')}</p>
      </header>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('preflight.title')}</h3>
        <ol className="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('preflight.i1')}</li>
          <li>{t('preflight.i2')}</li>
          <li>{t('preflight.i3')}</li>
        </ol>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('deploy.title')}</h3>
        <ol className="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('deploy.i1')}</li>
          <li>{t('deploy.i2')}</li>
          <li>{t('deploy.i3')}</li>
        </ol>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('rollback.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('rollback.i1')}</li>
          <li>{t('rollback.i2')}</li>
          <li>{t('rollback.i3')}</li>
        </ul>
      </section>
    </article>
  );
}

