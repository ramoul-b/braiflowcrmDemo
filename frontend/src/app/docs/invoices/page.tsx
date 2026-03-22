'use client';

import { useTranslations } from 'next-intl';

export default function InvoicesDocs(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.invoices.title')}</h1>
      <p>{t('docs.invoices.intro')}</p>

      <h2 id="numbering">{t('docs.invoices.numbering.title')}</h2>
      <p>{t('docs.invoices.numbering.desc')}</p>

      <h2 id="payments">{t('docs.invoices.payments.title')}</h2>
      <p>{t('docs.invoices.payments.desc')}</p>
    </article>
  );
}

