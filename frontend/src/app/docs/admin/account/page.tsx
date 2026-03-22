'use client';

import { useTranslations } from 'next-intl';

export default function DocsAdminAccount(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docsAdmin.account.title', { default: 'Account Settings' })}</h1>
      <p>{t('docsAdmin.account.intro', { default: 'Manage tenant details: company, locale, currency, timezone, country.' })}</p>
    </article>
  );
}

