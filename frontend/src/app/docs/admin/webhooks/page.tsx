'use client';

import { useTranslations } from 'next-intl';

export default function DocsAdminWebhooks(): JSX.Element {
  const t = useTranslations();
  return (
    <article className="prose prose-invert max-w-none">
      <h1>{t('docsAdmin.webhooks.title', { default: 'Webhooks' })}</h1>
      <p>{t('docsAdmin.webhooks.intro', { default: 'Configure outgoing webhooks with HMAC signature, rotate secrets and test delivery.' })}</p>
      <h2>{t('docsAdmin.webhooks.security', { default: 'Security' })}</h2>
      <p>{t('docsAdmin.webhooks.security_desc', { default: 'Events are signed with SHA-256 HMAC (header X-Signature). You can restrict by IP allowlist.' })}</p>
    </article>
  );
}

