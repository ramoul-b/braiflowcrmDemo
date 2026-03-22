'use client';

import { useTranslations } from 'next-intl';

export default function NavigationSearch(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.navigationSearch.title')}</h1>
      <p>{t('docs.navigationSearch.intro')}</p>

      <h2 id="cmdk">{t('docs.navigationSearch.cmdk.title')}</h2>
      <p>{t('docs.navigationSearch.cmdk.desc')}</p>

      <h2 id="filters">{t('docs.navigationSearch.filters.title')}</h2>
      <p>{t('docs.navigationSearch.filters.desc')}</p>
    </article>
  );
}

