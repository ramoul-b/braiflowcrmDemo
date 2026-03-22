'use client';

import { useTranslations } from 'next-intl';

export default function DocsAdminOps(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docsAdmin.ops.title', { default: 'Ops & Monitoring' })}</h1>
      <p>{t('docsAdmin.ops.intro', { default: 'Queues status and retry, search reindex tools, all actions audited.' })}</p>
    </article>
  );
}

