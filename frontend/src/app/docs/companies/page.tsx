'use client';

import { useTranslations } from 'next-intl';

export default function CompaniesDocs(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.companies.title')}</h1>
      <p>{t('docs.companies.intro')}</p>

      <h2 id="create">{t('docs.companies.create.title')}</h2>
      <p>{t('docs.companies.create.desc')}</p>

      <h2 id="packs">{t('docs.companies.packs.title')}</h2>
      <p>{t('docs.companies.packs.desc')}</p>
    </article>
  );
}

