'use client';

import { useTranslations } from 'next-intl';

export default function PortalDocsTroubleshootingPage(): JSX.Element {
  const t = useTranslations('docsPortal.troubleshooting');

  return (
    <article className="space-y-6">
      <header>
        <h2 className="text-2xl font-semibold text-slate-100">{t('title')}</h2>
        <p className="mt-2 text-sm text-slate-400">{t('subtitle')}</p>
      </header>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('workflow500.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('workflow500.i1')}</li>
          <li>{t('workflow500.i2')}</li>
          <li>{t('workflow500.i3')}</li>
        </ul>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('pdf404.title')}</h3>
        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
          <li>{t('pdf404.i1')}</li>
          <li>{t('pdf404.i2')}</li>
          <li>{t('pdf404.i3')}</li>
        </ul>
      </section>

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{t('commands.title')}</h3>
        <pre className="mt-3 overflow-x-auto rounded-lg bg-slate-950 p-4 text-xs text-slate-200">
{`php artisan optimize:clear
php artisan config:clear
php artisan migrate --force
pm2 restart crm-frontend
pm2 restart crm-queue`}
        </pre>
      </section>
    </article>
  );
}

