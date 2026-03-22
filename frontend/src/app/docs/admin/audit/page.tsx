'use client';

import { useTranslations } from 'next-intl';

export default function DocsAdminAudit(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docsAdmin.audit.title', { default: 'Audit Logs' })}</h1>
      <p>{t('docsAdmin.audit.intro', { default: 'Track sensitive actions (RBAC, account, webhooks, ops) with filters and CSV export.' })}</p>
    </article>
  );
}

