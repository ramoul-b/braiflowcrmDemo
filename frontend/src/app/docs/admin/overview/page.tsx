'use client';

import { useTranslations } from 'next-intl';

export default function DocsAdminOverview(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docsAdmin.overview.title', { default: 'Admin Overview' })}</h1>
      <p>{t('docsAdmin.overview.intro', { default: 'KPIs and health at a glance.' })}</p>
    </article>
  );
}

