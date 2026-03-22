'use client';

import { useTranslations } from 'next-intl';

export default function QuotesDocs(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.quotes.title')}</h1>
      <p>{t('docs.quotes.intro')}</p>

      <h2 id="approval">{t('docs.quotes.approval.title')}</h2>
      <p>{t('docs.quotes.approval.desc')}</p>

      <h2 id="send">{t('docs.quotes.send.title')}</h2>
      <p>{t('docs.quotes.send.desc')}</p>
    </article>
  );
}

