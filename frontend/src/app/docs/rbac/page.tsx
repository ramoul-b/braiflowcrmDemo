'use client';

import { useTranslations } from 'next-intl';

export default function RbacDocs(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docs.rbac.title')}</h1>
      <p>{t('docs.rbac.intro')}</p>

      <h2 id="roles">{t('docs.rbac.roles.title')}</h2>
      <p>{t('docs.rbac.roles.desc')}</p>

      <h2 id="permissions">{t('docs.rbac.permissions.title')}</h2>
      <p>{t('docs.rbac.permissions.desc')}</p>

      <h2 id="teams">{t('docs.rbac.teams.title')}</h2>
      <p>{t('docs.rbac.teams.desc')}</p>
    </article>
  );
}

