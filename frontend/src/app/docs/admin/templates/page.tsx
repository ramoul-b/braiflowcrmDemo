'use client';

import { useTranslations } from 'next-intl';

export default function DocsAdminTemplates(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docsAdmin.templates.title', { default: 'Email Templates' })}</h1>
      <p>{t('docsAdmin.templates.intro', { default: 'Customize per-locale subjects and bodies for Quotes, Invoices and Portal magic link.' })}</p>
      <h2>{t('docsAdmin.templates.variables', { default: 'Variables' })}</h2>
      <p>{t('admin.templates.vars')}</p>
    </article>
  );
}

