'use client';

import { useTranslations } from 'next-intl';

export default function ContactsDocs(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.contacts.title')}</h1>
      <p>{t('docs.contacts.intro')}</p>

      <h2 id="create">{t('docs.contacts.create.title')}</h2>
      <p>{t('docs.contacts.create.desc')}</p>

      <h2 id="packs">{t('docs.contacts.packs.title')}</h2>
      <p>{t('docs.contacts.packs.desc')}</p>
    </article>
  );
}

