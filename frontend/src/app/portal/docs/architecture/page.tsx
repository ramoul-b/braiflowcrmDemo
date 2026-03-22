'use client';

import { useTranslations } from 'next-intl';

export default function PortalDocsArchitecturePage(): JSX.Element {
  const t = useTranslations('docsPortal.architecture');

  return (
    <article className="space-y-6">
      <header>
        <h2 className="text-2xl font-semibold text-slate-100">{t('title')}</h2>
        <p className="mt-2 text-sm text-slate-400">{t('subtitle')}</p>
      </header>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('stack.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('stack.i1')}</li>
          <li>{t('stack.i2')}</li>
          <li>{t('stack.i3')}</li>
        </ul>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('topology.title')}</h3>
        <ol className="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('topology.i1')}</li>
          <li>{t('topology.i2')}</li>
          <li>{t('topology.i3')}</li>
        </ol>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('dataflow.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('dataflow.i1')}</li>
          <li>{t('dataflow.i2')}</li>
          <li>{t('dataflow.i3')}</li>
        </ul>
      </section>
    </article>
  );
}

