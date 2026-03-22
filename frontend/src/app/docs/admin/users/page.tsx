'use client';

import { useTranslations } from 'next-intl';

export default function DocsAdminUsers(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docsAdmin.users.title', { default: 'Users' })}</h1>
      <p>{t('docsAdmin.users.intro', { default: 'List, search and add users. Invitations and roles are managed under RBAC.' })}</p>
    </article>
  );
}

