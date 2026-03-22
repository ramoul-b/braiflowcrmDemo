'use client';

import { useTranslations } from 'next-intl';

export default function GettingStarted(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.gettingStarted.title')}</h1>
      <p>{t('docs.gettingStarted.intro')}</p>

      <h2 id="signup">{t('docs.gettingStarted.signup.title')}</h2>
      <p>{t('docs.gettingStarted.signup.desc')}</p>

      <h2 id="country">{t('docs.gettingStarted.country.title')}</h2>
      <p>{t('docs.gettingStarted.country.desc')}</p>

      <h2 id="teams">{t('docs.gettingStarted.teams.title')}</h2>
      <p>{t('docs.gettingStarted.teams.desc')}</p>
    </article>
  );
}

