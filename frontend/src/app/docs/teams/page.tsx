'use client';

import { useTranslations } from 'next-intl';

export default function TeamsDocs(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.teams.title')}</h1>
      <p>{t('docs.teams.intro')}</p>

      <h2 id="add">{t('docs.teams.add.title')}</h2>
      <p>{t('docs.teams.add.desc')}</p>

      <h2 id="members">{t('docs.teams.members.title')}</h2>
      <p>{t('docs.teams.members.desc')}</p>
    </article>
  );
}

