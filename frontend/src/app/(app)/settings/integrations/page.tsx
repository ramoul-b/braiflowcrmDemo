'use client';

import { useTranslations } from 'next-intl';

export default function SettingsIntegrationsPage(): JSX.Element {
  const t = useTranslations();
  return (
    <div className="space-y-2">
      <h2 className="text-xl font-semibold text-slate-100">{t('settings.sections.integrations', { default: 'Integrations' })}</h2>
      <p className="text-sm text-slate-400">{t('settings.integrations.placeholder', { default: 'Connect BraiFlow to external tools and services.' })}</p>
    </div>
  );
}
